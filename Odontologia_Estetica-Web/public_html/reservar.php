<?php
/**
 * Solicitudes de turno — Odontología Estética | Pablo López Requena
 *
 * Endpoint público. Recibe el formulario por POST, valida, guarda la solicitud
 * fuera de public_html y avisa a la clínica por CallMeBot (WhatsApp) con un
 * canal de respaldo (Telegram o email).
 *
 * Requiere PHP 8.1 o superior con curl, mbstring y json.
 */

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');

const APP_ROOT = __DIR__ . '/..';
const CONFIG_FILE = APP_ROOT . '/config/config.php';
const MAX_BODY_BYTES = 20000;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

/**
 * Devuelve una respuesta JSON y termina la ejecución.
 */
function json_response(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Registra un evento sin datos personales.
 */
function app_log(string $dataDir, string $message): void
{
    $logDir = rtrim($dataDir, "/\\") . '/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0700, true);
    }

    if (!is_dir($logDir) || !is_writable($logDir)) {
        error_log('[turnos] ' . $message);
        return;
    }

    $file = $logDir . '/app-' . date('Y-m') . '.log';
    $line = '[' . date('c') . '] ' . $message . PHP_EOL;
    @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    @chmod($file, 0600);
}

/**
 * Limpia un texto recibido por POST.
 */
function clean_text(mixed $value, int $maxLength = 200): string
{
    if (!is_string($value)) {
        return '';
    }

    if (!mb_check_encoding($value, 'UTF-8')) {
        return '';
    }

    $value = strip_tags($value);
    $value = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
    $value = (string) preg_replace('/\s+/u', ' ', $value);
    $value = trim($value);

    return mb_substr($value, 0, $maxLength, 'UTF-8');
}

/**
 * Crea un directorio con permisos restringidos.
 */
function ensure_directory(string $path): bool
{
    if (is_dir($path)) {
        return is_writable($path);
    }

    if (!@mkdir($path, 0700, true) && !is_dir($path)) {
        return false;
    }

    @chmod($path, 0700);
    return is_writable($path);
}

/**
 * Comprueba el origen de la petición cuando el navegador lo envía.
 */
function check_origin(): bool
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    $host = preg_replace('/:\d+$/', '', $host) ?? $host;
    $host = preg_replace('/^www\./i', '', $host) ?? $host;

    $source = (string) ($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '');
    if ($source === '') {
        return true;
    }

    $sourceHost = parse_url($source, PHP_URL_HOST);
    if (!is_string($sourceHost) || $sourceHost === '') {
        return false;
    }

    $sourceHost = preg_replace('/^www\./i', '', $sourceHost) ?? $sourceHost;

    return $host !== '' && strcasecmp($host, $sourceHost) === 0;
}

/**
 * Límite de envíos por IP. Devuelve [permitido, segundos_para_reintentar].
 */
function check_rate_limit(
    string $dataDir,
    string $ipHash,
    int $maxPerWindow,
    int $windowSeconds,
    int $maxPerDay
): array {
    $dir = rtrim($dataDir, "/\\") . '/ratelimit';
    if (!ensure_directory($dir)) {
        return [true, 0];
    }

    $file = $dir . '/' . $ipHash . '.json';
    $now = time();
    $retention = max(7 * 86400, $windowSeconds + 86400);

    $handle = @fopen($file, 'c+');
    if ($handle === false) {
        return [true, 0];
    }

    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        return [true, 0];
    }

    $raw = stream_get_contents($handle);
    $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
    $stamps = is_array($decoded) ? array_values(array_filter($decoded, 'is_int')) : [];

    $stamps = array_values(array_filter(
        $stamps,
        static fn (int $timestamp): bool => $timestamp > ($now - $retention) && $timestamp <= ($now + 60)
    ));

    $inWindow = count(array_filter(
        $stamps,
        static fn (int $timestamp): bool => $timestamp > ($now - $windowSeconds)
    ));
    $inDay = count(array_filter(
        $stamps,
        static fn (int $timestamp): bool => $timestamp > ($now - 86400)
    ));

    if ($inWindow >= $maxPerWindow || $inDay >= $maxPerDay) {
        $retry = 0;
        if ($inWindow >= $maxPerWindow) {
            $recent = array_values(array_filter(
                $stamps,
                static fn (int $timestamp): bool => $timestamp > ($now - $windowSeconds)
            ));
            sort($recent);
            $oldest = $recent[0] ?? $now;
            $retry = max(1, ($oldest + $windowSeconds) - $now);
        } else {
            $recent = array_values(array_filter(
                $stamps,
                static fn (int $timestamp): bool => $timestamp > ($now - 86400)
            ));
            sort($recent);
            $oldest = $recent[0] ?? $now;
            $retry = max(1, ($oldest + 86400) - $now);
        }

        flock($handle, LOCK_UN);
        fclose($handle);
        return [false, $retry];
    }

    $stamps[] = $now;
    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, json_encode($stamps, JSON_UNESCAPED_SLASHES));
    fflush($handle);
    @chmod($file, 0600);
    flock($handle, LOCK_UN);
    fclose($handle);

    // Limpieza ocasional de archivos antiguos.
    try {
        if (random_int(1, 150) === 1) {
            foreach (glob($dir . '/*.json') ?: [] as $oldFile) {
                if (@filemtime($oldFile) < ($now - 7 * 86400)) {
                    @unlink($oldFile);
                }
            }
        }
    } catch (Throwable $ignored) {
        // La limpieza no es crítica.
    }

    return [true, 0];
}

/**
 * Envía el aviso por CallMeBot.
 */
function send_whatsapp(array $config, string $text): bool
{
    $apiKey = trim((string) ($config['CALLMEBOT_APIKEY'] ?? ''));
    $phone = preg_replace('/\D+/', '', (string) ($config['CALLMEBOT_PHONE'] ?? '')) ?? '';

    if ($apiKey === '' || $phone === '' || str_contains($apiKey, 'REEMPLAZAR')) {
        return false;
    }

    $url = (string) ($config['CALLMEBOT_URL'] ?? 'https://api.callmebot.com/whatsapp.php');
    $query = http_build_query(
        [
            'phone' => $phone,
            'text' => $text,
            'apikey' => $apiKey,
        ],
        '',
        '&',
        PHP_QUERY_RFC3986
    );

    $handle = curl_init($url . '?' . $query);
    if ($handle === false) {
        return false;
    }

    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => max(5, (int) ($config['CALLMEBOT_TIMEOUT'] ?? 10)),
        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; ClinicaTurnos/1.0)',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Accept: text/plain, */*'],
    ]);

    $body = curl_exec($handle);
    $error = curl_error($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    curl_close($handle);

    if ($body === false || $error !== '') {
        return false;
    }

    if ($status < 200 || $status >= 300) {
        return false;
    }

    $normalized = mb_strtolower((string) $body, 'UTF-8');
    foreach (['api key', 'apikey', 'invalid', 'not allowed', 'error'] as $needle) {
        if (str_contains($normalized, $needle)) {
            return false;
        }
    }

    return true;
}

/**
 * Envía el aviso por Telegram.
 */
function send_telegram(array $config, string $text): bool
{
    if (empty($config['TELEGRAM_ENABLED'])) {
        return false;
    }

    $token = trim((string) ($config['TELEGRAM_BOT_TOKEN'] ?? ''));
    $chatId = trim((string) ($config['TELEGRAM_CHAT_ID'] ?? ''));

    if ($token === '' || $chatId === '' || str_contains($token, 'REEMPLAZAR')) {
        return false;
    }

    $url = 'https://api.telegram.org/bot' . $token . '/sendMessage';
    $handle = curl_init($url);
    if ($handle === false) {
        return false;
    }

    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'chat_id' => $chatId,
            'text' => $text,
            'disable_web_page_preview' => 'true',
        ]),
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; ClinicaTurnos/1.0)',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $body = curl_exec($handle);
    $error = curl_error($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    curl_close($handle);

    if ($body === false || $error !== '' || $status < 200 || $status >= 300) {
        return false;
    }

    $decoded = json_decode((string) $body, true);
    return is_array($decoded) && ($decoded['ok'] ?? false) === true;
}

/**
 * Envía el aviso por email como último respaldo.
 */
function send_email(array $config, string $subject, string $text): bool
{
    if (empty($config['MAIL_ENABLED'])) {
        return false;
    }

    $to = trim((string) ($config['MAIL_TO'] ?? ''));
    $from = trim((string) ($config['MAIL_FROM'] ?? ''));

    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $safeSubject = str_replace(["\r", "\n"], ' ', $subject);
    $headers = [
        'From: ' . $from,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'X-Mailer: ClinicaTurnos',
    ];

    return @mail($to, $safeSubject, $text, implode("\r\n", $headers));
}

/* --------------------------------------------------------------------------
   Ejecución
   -------------------------------------------------------------------------- */

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        json_response(405, [
            'ok' => false,
            'message' => 'Método no permitido.',
        ]);
    }

    if (!is_file(CONFIG_FILE)) {
        error_log('[turnos] Falta config/config.php');
        json_response(503, [
            'ok' => false,
            'message' => 'El servicio de turnos no está disponible en este momento. Escribinos por WhatsApp.',
        ]);
    }

    /** @var array<string, mixed> $config */
    $config = require CONFIG_FILE;

    if (!is_array($config)) {
        error_log('[turnos] La configuración no devuelve un array.');
        json_response(503, [
            'ok' => false,
            'message' => 'El servicio de turnos no está disponible en este momento. Escribinos por WhatsApp.',
        ]);
    }

    $dataDir = (string) ($config['DATA_DIR'] ?? (APP_ROOT . '/data'));
    $timezoneName = (string) ($config['TIMEZONE'] ?? 'America/Argentina/Buenos_Aires');

    try {
        $timezone = new DateTimeZone($timezoneName);
    } catch (Throwable $error) {
        $timezone = new DateTimeZone('America/Argentina/Buenos_Aires');
    }

    $now = new DateTimeImmutable('now', $timezone);

    if (!check_origin()) {
        app_log($dataDir, 'Origen rechazado.');
        json_response(403, [
            'ok' => false,
            'message' => 'No pudimos verificar el origen de la solicitud. Recargá la página e intentá nuevamente.',
        ]);
    }

    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLength > MAX_BODY_BYTES) {
        app_log($dataDir, 'Solicitud rechazada por tamaño.');
        json_response(413, [
            'ok' => false,
            'message' => 'La solicitud es demasiado grande. Revisá los datos e intentá nuevamente.',
        ]);
    }

    $honeypot = clean_text($_POST['sitio_web'] ?? '', 100);
    if ($honeypot !== '') {
        app_log($dataDir, 'Honeypot activado.');
        json_response(200, [
            'ok' => true,
            'message' => 'Tu solicitud queda pendiente hasta que la clínica la confirme.',
        ]);
    }

    $startedRaw = $_POST['form_started'] ?? '';
    if (is_string($startedRaw) && ctype_digit($startedRaw)) {
        $startedMs = (int) $startedRaw;
        $elapsedMs = (int) round(microtime(true) * 1000) - $startedMs;
        if ($elapsedMs >= 0 && $elapsedMs < 2000) {
            app_log($dataDir, 'Envío demasiado rápido; descartado.');
            json_response(200, [
                'ok' => true,
                'message' => 'Tu solicitud queda pendiente hasta que la clínica la confirme.',
            ]);
        }
    }

    $remoteIp = (string) ($_SERVER['REMOTE_ADDR'] ?? 'desconocida');
    $ipSalt = (string) ($config['IP_SALT'] ?? 'cambiar-este-valor');
    $ipHash = hash_hmac('sha256', $remoteIp, $ipSalt);

    [$allowed, $retryAfter] = check_rate_limit(
        $dataDir,
        $ipHash,
        max(1, (int) ($config['RATE_LIMIT_MAX'] ?? 4)),
        max(60, (int) ($config['RATE_LIMIT_WINDOW'] ?? 3600)),
        max(1, (int) ($config['RATE_LIMIT_DAILY_MAX'] ?? 12))
    );

    if (!$allowed) {
        app_log($dataDir, 'Límite de envíos alcanzado para ' . substr($ipHash, 0, 12) . '.');
        header('Retry-After: ' . $retryAfter);
        json_response(429, [
            'ok' => false,
            'message' => 'Recibimos varias solicitudes desde esta conexión. Esperá unos minutos o escribinos por WhatsApp al +54 261 276-9702.',
        ]);
    }

    $errors = [];

    $tipos = [
        'consulta' => 'Consulta o control',
        'estetica' => 'Estética dental',
        'implantes' => 'Implantes y prótesis',
        'urgencia' => 'Urgencia',
    ];

    $pacientes = [
        'nuevo' => 'Nuevo',
        'control' => 'De control',
    ];

    $coberturas = [
        'particular' => 'Particular',
        'obra_social' => 'Obra social',
        'prepaga' => 'Prepaga',
        'a_definir' => 'No lo sé / consultar',
    ];

    $profesionales = [
        'sin_preferencia' => 'Sin preferencia',
        'pablo_lopez_requena' => 'Pablo López Requena',
    ];

    $franjas = [
        'manana' => 'Mañana (9 a 13 h)',
        'tarde' => 'Tarde (14 a 19 h)',
    ];

    $tipo = clean_text($_POST['tipo'] ?? '', 40);
    if (!isset($tipos[$tipo])) {
        $errors['tipo'] = 'Seleccioná un tipo de consulta válido.';
    }

    $paciente = clean_text($_POST['paciente'] ?? '', 20);
    if (!isset($pacientes[$paciente])) {
        $errors['paciente'] = 'Indicá si el paciente es nuevo o de control.';
    }

    $cobertura = clean_text($_POST['cobertura'] ?? '', 30);
    if (!isset($coberturas[$cobertura])) {
        $errors['cobertura'] = 'Seleccioná una opción de cobertura.';
    }

    $profesional = clean_text($_POST['profesional'] ?? 'sin_preferencia', 40);
    if (!isset($profesionales[$profesional])) {
        $profesional = 'sin_preferencia';
    }

    $franja = clean_text($_POST['franja'] ?? '', 20);
    if (!isset($franjas[$franja])) {
        $errors['franja'] = 'Seleccioná una franja horaria.';
    }

    $nombre = clean_text($_POST['nombre'] ?? '', 80);
    if (mb_strlen($nombre, 'UTF-8') < 2) {
        $errors['nombre'] = 'Ingresá tu nombre y apellido.';
    } elseif (!preg_match("/^[\p{L}\p{M}][\p{L}\p{M}\s.'’\-]{1,79}$/u", $nombre)) {
        $errors['nombre'] = 'Revisá el nombre: solo puede incluir letras, espacios y guiones.';
    }

    $telefono = clean_text($_POST['telefono'] ?? '', 30);
    $telefonoDigits = preg_replace('/\D+/', '', $telefono) ?? '';
    if (
        $telefono === ''
        || !preg_match('/^[0-9+().\s\-]+$/', $telefono)
        || strlen($telefonoDigits) < 8
        || strlen($telefonoDigits) > 20
    ) {
        $errors['telefono'] = 'Ingresá un teléfono válido, con código de área.';
    }

    $fechaRaw = clean_text($_POST['fecha'] ?? '', 10);
    $fecha = null;
    $fechaLabel = '';
    if ($fechaRaw === '') {
        $errors['fecha'] = 'Seleccioná una fecha preferida.';
    } else {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaRaw, $timezone);
        $validFormat = $parsed instanceof DateTimeImmutable && $parsed->format('Y-m-d') === $fechaRaw;

        if (!$validFormat) {
            $errors['fecha'] = 'La fecha no es válida.';
        } else {
            $today = new DateTimeImmutable('today', $timezone);
            $maxDate = $today->modify('+180 days');
            $weekday = (int) $parsed->format('N');

            if ($parsed < $today) {
                $errors['fecha'] = 'Elegí una fecha desde hoy.';
            } elseif ($parsed > $maxDate) {
                $errors['fecha'] = 'Elegí una fecha dentro de los próximos 180 días.';
            } elseif ($weekday === 6 || $weekday === 7) {
                $errors['fecha'] = 'Atendemos de lunes a viernes. Elegí una fecha hábil.';
            } else {
                $fecha = $parsed;
                $dias = [
                    'Monday' => 'lunes',
                    'Tuesday' => 'martes',
                    'Wednesday' => 'miércoles',
                    'Thursday' => 'jueves',
                    'Friday' => 'viernes',
                ];
                $fechaLabel = $parsed->format('d/m/Y') . ' (' . ($dias[$parsed->format('l')] ?? '') . ')';
            }
        }
    }

    $privacidad = (string) ($_POST['privacidad'] ?? '');
    if ($privacidad !== '1') {
        $errors['privacidad'] = 'Tenés que aceptar la política de privacidad.';
    }

    if ($errors !== []) {
        json_response(422, [
            'ok' => false,
            'message' => 'Revisá los datos marcados e intentá nuevamente.',
            'errors' => $errors,
        ]);
    }

    $id = bin2hex(random_bytes(8));
    $tipoLabel = $tipos[$tipo];
    $pacienteLabel = $pacientes[$paciente];
    $coberturaLabel = $coberturas[$cobertura];
    $profesionalLabel = $profesionales[$profesional];
    $franjaLabel = $franjas[$franja];

    $record = [
        'id' => $id,
        'creado_en' => $now->format(DateTimeInterface::ATOM),
        'nombre' => $nombre,
        'telefono' => $telefono,
        'tipo' => $tipo,
        'tipo_label' => $tipoLabel,
        'paciente' => $paciente,
        'cobertura' => $cobertura,
        'profesional' => $profesional,
        'fecha' => $fecha instanceof DateTimeImmutable ? $fecha->format('Y-m-d') : $fechaRaw,
        'franja' => $franja,
        'franja_label' => $franjaLabel,
        'origen' => 'formulario_web',
        'ip_hash' => substr($ipHash, 0, 16),
        'user_agent' => mb_substr(clean_text($_SERVER['HTTP_USER_AGENT'] ?? '', 180), 0, 180, 'UTF-8'),
    ];

    $stored = false;
    if (ensure_directory($dataDir)) {
        $storageFile = rtrim($dataDir, "/\\") . '/solicitudes-' . $now->format('Y-m') . '.jsonl';
        $line = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($line !== false) {
            $stored = @file_put_contents($storageFile, $line . PHP_EOL, FILE_APPEND | LOCK_EX) !== false;
            if ($stored) {
                @chmod($storageFile, 0600);
            }
        }
    }

    if (!$stored) {
        app_log($dataDir, 'No se pudo guardar la solicitud ' . $id . '.');
    }

    $message = implode("\n", [
        'Nueva solicitud de turno',
        'Nombre: ' . $nombre,
        'Teléfono: ' . $telefono,
        'Tipo de consulta: ' . $tipoLabel,
        'Paciente: ' . $pacienteLabel,
        'Cobertura: ' . $coberturaLabel,
        'Profesional: ' . $profesionalLabel,
        'Fecha preferida: ' . $fechaLabel,
        'Franja: ' . $franjaLabel,
        'Solicitud pendiente de confirmación. Ref: ' . $id,
    ]);

    $whatsappOk = send_whatsapp($config, $message);
    if (!$whatsappOk) {
        app_log($dataDir, 'CallMeBot no confirmó el envío. Ref: ' . $id . '. Se intentará el canal de respaldo.');
    }

    $backupOk = false;
    $shouldTryBackup = !$whatsappOk || !empty($config['SEND_BACKUP_ALWAYS']);

    if ($shouldTryBackup) {
        if (!empty($config['TELEGRAM_ENABLED'])) {
            $backupOk = send_telegram($config, $message);
            if (!$backupOk) {
                app_log($dataDir, 'Telegram no confirmó el envío. Ref: ' . $id . '.');
            }
        }

        if (!$backupOk && !empty($config['MAIL_ENABLED'])) {
            $backupOk = send_email($config, 'Nueva solicitud de turno - ' . $nombre, $message);
            if (!$backupOk) {
                app_log($dataDir, 'Email no confirmó el envío. Ref: ' . $id . '.');
            }
        }
    }

    if (!$stored && !$whatsappOk && !$backupOk) {
        app_log($dataDir, 'Solicitud perdida: sin guardado ni aviso. Ref: ' . $id . '.');
        json_response(500, [
            'ok' => false,
            'message' => 'No pudimos registrar la solicitud. Escribinos por WhatsApp al +54 261 276-9702.',
        ]);
    }

    $whatsappNumber = preg_replace('/\D+/', '', (string) ($config['WHATSAPP_NUMBER'] ?? '5492612769702')) ?? '5492612769702';
    $clientMessage = 'Hola, soy ' . $nombre . '. Envié una solicitud de turno para el ' . $fechaLabel
        . ', franja ' . $franjaLabel . '. Quedo a la espera de la confirmación.';
    $clientWhatsappUrl = 'https://wa.me/' . $whatsappNumber . '?text=' . rawurlencode($clientMessage);

    json_response(200, [
        'ok' => true,
        'message' => 'Tu solicitud queda pendiente hasta que la clínica la confirme.',
        'whatsapp_url' => $clientWhatsappUrl,
    ]);
} catch (Throwable $error) {
    error_log('[turnos] Error no controlado: ' . $error->getMessage());
    json_response(500, [
        'ok' => false,
        'message' => 'No pudimos procesar la solicitud. Escribinos por WhatsApp al +54 261 276-9702.',
    ]);
}
