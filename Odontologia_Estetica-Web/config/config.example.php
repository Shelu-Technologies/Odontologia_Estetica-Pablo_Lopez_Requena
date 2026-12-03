<?php
/**
 * Configuración del backend de turnos — EJEMPLO
 *
 * Copiá este archivo como config/config.php y completá los valores reales.
 * El archivo config.php NO debe subirse al repositorio ni quedar dentro de
 * public_html. En Hostinger, la estructura recomendada es:
 *
 *   /home/uXXXXXX/config/config.php
 *   /home/uXXXXXX/data/
 *   /home/uXXXXXX/public_html/
 */

declare(strict_types=1);

return [
    // Nombre y teléfonos públicos de la clínica
    'CLINIC_NAME' => 'Odontología Estética | Pablo López Requena',
    'PUBLIC_PHONE' => '+54 261 276-9702',
    'WHATSAPP_NUMBER' => '5492612769702',

    // CallMeBot: número que recibe los avisos y API key.
    // El número debe estar registrado previamente en CallMeBot.
    'CALLMEBOT_URL' => 'https://api.callmebot.com/whatsapp.php',
    'CALLMEBOT_PHONE' => '5492612769702',
    'CALLMEBOT_APIKEY' => 'REEMPLAZAR_POR_API_KEY',
    'CALLMEBOT_TIMEOUT' => 10,

    // Canal de respaldo: Telegram
    // Crear un bot con @BotFather, obtener el token y el chat_id.
    'TELEGRAM_ENABLED' => false,
    'TELEGRAM_BOT_TOKEN' => 'REEMPLAZAR_TOKEN',
    'TELEGRAM_CHAT_ID' => 'REEMPLAZAR_CHAT_ID',

    // Canal de respaldo alternativo: email (si Telegram falla o no está activo)
    'MAIL_ENABLED' => false,
    'MAIL_TO' => 'turnos@ejemplo.com',
    'MAIL_FROM' => 'sitio@ejemplo.com',

    // Enviar SIEMPRE el respaldo además de WhatsApp (recomendado).
    // Si lo ponés en false, el respaldo se usa solo cuando CallMeBot falla.
    'SEND_BACKUP_ALWAYS' => true,

    // Almacenamiento fuera de public_html
    'DATA_DIR' => dirname(__DIR__) . '/data',
    'TIMEZONE' => 'America/Argentina/Buenos_Aires',

    // Seguridad: cambiar por una cadena aleatoria larga.
    'IP_SALT' => 'CAMBIAR_POR_UNA_CADENA_ALEATORIA_DE_64_CARACTERES',

    // Límites anti-spam
    'RATE_LIMIT_MAX' => 4,
    'RATE_LIMIT_WINDOW' => 3600,
    'RATE_LIMIT_DAILY_MAX' => 12,

    // Dejar en false en producción.
    'DEBUG' => false,
];
