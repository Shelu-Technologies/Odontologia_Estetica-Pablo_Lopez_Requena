# Sitio web — Odontología Estética | Pablo López Requena

Sitio de una página para el consultorio de Pablo López Requena, odontólogo en
Ciudad de Mendoza. Está hecho con HTML, CSS y JavaScript sin dependencias de
build, más un endpoint PHP para recibir solicitudes de turno.

La carpeta `public_html/` es la raíz pública del sitio. `config/` y `data/`
quedan un nivel por encima y **nunca** deben quedar dentro de `public_html/`.

> Antes de publicar, revisá `REVISION.md`. Allí están los datos que faltan
> confirmar, los placeholders y el checklist de comunicación profesional.

---

## 1. Contenido del sitio

- Hero con nombre, especialidades, dirección, horarios y estado abierto/cerrado.
- Presentación del enfoque de trabajo.
- Dos especialidades: estética dental e implantes y prótesis.
- Equipo profesional con nombre, profesión, matrícula y domicilio.
- Primera consulta y pasos del proceso.
- Coberturas (obra social, prepaga y particular, sin listar prestadores).
- Tecnología, bioseguridad y galería del espacio/equipamiento.
- Valoración de Google (5.0 · 205 reseñas), sin reproducir textos ni fotos de pacientes.
- Formulario de solicitud de turno con validación en cliente y servidor.
- Urgencias, ubicación con mapa y horarios, preguntas frecuentes y footer.
- Página de política de privacidad.
- SEO: metadatos, Open Graph, JSON-LD `Dentist`, `robots.txt`, `sitemap.xml`,
  favicons y manifest.

---

## 2. Estructura

```text
Odontologia_Estetica-Web/
├─ public_html/                 ← raíz pública (document root)
│  ├─ index.html
│  ├─ privacidad.html
│  ├─ reservar.php              ← endpoint POST del formulario
│  ├─ css/styles.css
│  ├─ js/main.js
│  ├─ assets/
│  │  ├─ fonts/                 ← Marcellus + Manrope (WOFF2, self-hosted)
│  │  └─ img/                   ← WebP, OG, favicons
│  ├─ .htaccess                 ← caché, compresión, cabeceras, bloqueos
│  ├─ robots.txt
│  ├─ sitemap.xml
│  └─ site.webmanifest
├─ config/
│  ├─ config.example.php        ← plantilla con valores ficticios
│  └─ .htaccess                 ← deniega acceso si quedara en la web
├─ data/                        ← se completa en runtime; fuera de la web
│  ├─ .htaccess
│  └─ index.html
├─ .gitignore
├─ README.md
└─ REVISION.md
```

En producción, `config/` y `data/` van al mismo nivel que `public_html/`, no
adentro. El backend calcula esa ruta con `dirname(__DIR__)`, así que la
estructura relativa debe conservarse.

---

## 3. Probar en local

Requisitos: PHP 8.1 o superior con `curl`, `mbstring` y `json`. En Windows,
XAMPP o Laragon ya los incluyen.

```powershell
cd Odontologia_Estetica-Web
Copy-Item config\config.example.php config\config.php
C:\xampp\php\php.exe -S 127.0.0.1:8099 -t public_html
```

Abrí `http://127.0.0.1:8099/`.

Para probar el envío sin credenciales reales, dejá `CALLMEBOT_APIKEY` con el
valor de ejemplo. La solicitud se guarda igual en `data/` y el aviso por
WhatsApp falla en silencio (queda registrado en `data/logs/`).

No uses el servidor integrado de PHP en producción: en Hostinger se sirve con
Apache y PHP-FPM.

---

## 4. Publicación en Hostinger

1. Entrá a hPanel → **Sitios web** → **Administrar** → **Archivo**.
2. Subí **el contenido de `public_html/`** dentro de la carpeta `public_html`
   del dominio. No subas la carpeta contenedora `Odontologia_Estetica-Web/`.
3. Subí `config/` y `data/` **un nivel por encima** de `public_html/`.
   La ruta suele ser:

   ```text
   /home/uXXXXXX/domains/tudominio.com/
   ├─ public_html/
   ├─ config/
   └─ data/
   ```

   Si el hosting muestra `public_html` directamente en la raíz del home, la
   estructura es:

   ```text
   /home/uXXXXXX/
   ├─ public_html/
   ├─ config/
   └─ data/
   ```

4. Copiá `config/config.example.php` a `config/config.php` y completá los
   valores reales. El archivo `config.php` no se sube al repositorio.
5. En hPanel → **Avanzado** → **Configuración de PHP**, elegí PHP 8.1 o
   superior. Verificá que `curl`, `mbstring` y `json` estén activos.
6. Activá el certificado SSL. Cuando esté activo, descomentá el bloque de
   redirección HTTPS al final de `public_html/.htaccess`.
7. Ajustá permisos:
   - `config/`: `700` (o `750` si el hosting lo requiere).
   - `config/config.php`: `600` (o `640`).
   - `data/`: `700`; el PHP debe poder escribir ahí.
   - Archivos creados por el backend: `600`.
   Si el formulario devuelve un error de escritura, revisá el usuario de PHP y
   los permisos antes de bajar la seguridad a `777`.
8. Abrí `https://tudominio.com/reservar.php` con el navegador. Debe devolver
   `405` en JSON (`Método no permitido`), no un error 500 ni el código fuente.
9. Reemplazá el dominio de ejemplo en `index.html`, `sitemap.xml` y `robots.txt`
   si el dominio final no es `pablolopezrequena.com`.
10. Enviá una solicitud real de prueba y confirmá:
    - que aparece el panel “Solicitud enviada”;
    - que se crea `data/solicitudes-AAAA-MM.jsonl`;
    - que llega el WhatsApp de CallMeBot;
    - que el canal de respaldo también recibe el aviso.

### Estructura final esperada

```text
/home/uXXXXXX/domains/tudominio.com/
├─ public_html/
│  ├─ index.html
│  ├─ reservar.php
│  ├─ css/
│  ├─ js/
│  └─ assets/
├─ config/
│  └─ config.php
└─ data/
   ├─ solicitudes-2026-12.jsonl
   ├─ logs/
   └─ ratelimit/
```

---

## 5. Configuración del backend

`config/config.php` devuelve un array con estas claves:

| Clave | Para qué sirve |
| --- | --- |
| `CLINIC_NAME` | Nombre que aparece en los avisos. |
| `PUBLIC_PHONE` | Teléfono público usado en mensajes y respuestas. |
| `WHATSAPP_NUMBER` | Número de WhatsApp del sitio, con código de país y sin `+`. |
| `CALLMEBOT_URL` | Endpoint de CallMeBot. Normalmente no se cambia. |
| `CALLMEBOT_PHONE` | Número que recibe el aviso, con código de país y sin `+`. |
| `CALLMEBOT_APIKEY` | API key obtenida al registrar el número en CallMeBot. |
| `CALLMEBOT_TIMEOUT` | Segundos de espera para CallMeBot. |
| `TELEGRAM_ENABLED` | Activa el respaldo por Telegram. |
| `TELEGRAM_BOT_TOKEN` | Token del bot creado con BotFather. |
| `TELEGRAM_CHAT_ID` | ID del chat que recibe los avisos. |
| `MAIL_ENABLED` | Activa el respaldo por email. |
| `MAIL_TO` / `MAIL_FROM` | Destino y remitente del correo. |
| `SEND_BACKUP_ALWAYS` | Si es `true`, envía el respaldo aunque CallMeBot funcione. |
| `DATA_DIR` | Carpeta de datos fuera de `public_html`. |
| `TIMEZONE` | Zona horaria para fechas y logs. |
| `IP_SALT` | Cadena aleatoria larga para hashear IPs. |
| `RATE_LIMIT_MAX` | Envíos permitidos por ventana (por defecto 4). |
| `RATE_LIMIT_WINDOW` | Duración de la ventana en segundos (3600). |
| `RATE_LIMIT_DAILY_MAX` | Máximo diario por IP (12). |
| `DEBUG` | Dejar en `false` en producción. |

Generá `IP_SALT` con algo como:

```powershell
-join ((48..57) + (65..90) + (97..122) | Get-Random -Count 64 | ForEach-Object {[char]$_})
```

El backend guarda la IP como hash; no guarda la IP en claro.

---

## 6. Activar CallMeBot (WhatsApp)

CallMeBot es el canal principal. El aviso se envía al número de la clínica, no
al paciente.

1. Agendá el número de CallMeBot: **+34 621 03 64 72**.
2. Desde el WhatsApp que va a recibir los avisos, enviá exactamente:

   ```text
   I allow callmebot to send me messages
   ```

3. CallMeBot responde con una API key. Guardala.
4. En `config/config.php` completá:

   ```php
   'CALLMEBOT_PHONE' => '5492612769702',
   'CALLMEBOT_APIKEY' => 'LA_API_KEY_REAL',
   ```

5. Probá el servicio desde una terminal (reemplazá la key):

   ```powershell
   curl "https://api.callmebot.com/whatsapp.php?phone=5492612769702&text=Prueba%20de%20aviso&apikey=LA_API_KEY_REAL"
   ```

6. Si el mensaje llega, enviá una solicitud desde el sitio y revisá
   `data/logs/app-AAAA-MM.log`.

Notas:

- La API key es secreta. No va en HTML, JavaScript ni en el repositorio.
- Si CallMeBot falla, la solicitud **igual se guarda** y se intenta el respaldo.
- CallMeBot tiene límites de uso. Para un consultorio con pocas solicitudes por
  día suele alcanzar; si el volumen crece, migrá a la API oficial de WhatsApp
  Business o a un proveedor transaccional.

---

## 7. Activar Telegram (respaldo)

1. En Telegram, hablá con **@BotFather** y creá un bot con `/newbot`.
2. Copiá el token.
3. Enviá `/start` al bot desde la cuenta que recibirá los avisos.
4. Abrí en el navegador:

   ```text
   https://api.telegram.org/bot<TOKEN>/getUpdates
   ```

5. Buscá `"chat":{"id":...}` y copiá ese número.
6. En `config/config.php`:

   ```php
   'TELEGRAM_ENABLED' => true,
   'TELEGRAM_BOT_TOKEN' => '123456:ABC...',
   'TELEGRAM_CHAT_ID' => '123456789',
   ```

7. Enviá una solicitud de prueba. El aviso debe llegar al chat.

---

## 8. Activar email (respaldo opcional)

El backend usa `mail()` de PHP. En hosting compartido puede funcionar, pero la
entrega no es tan confiable como un servicio SMTP.

```php
'MAIL_ENABLED' => true,
'MAIL_TO' => 'turnos@tudominio.com',
'MAIL_FROM' => 'sitio@tudominio.com',
```

Revisá spam, SPF y DKIM del dominio. Si `mail()` está deshabilitado, usá
Telegram como respaldo o integrá un proveedor SMTP.

---

## 9. Pruebas del formulario

### Endpoint

```powershell
# GET: debe devolver 405
curl -i https://tudominio.com/reservar.php
```

```powershell
# POST válido: usá una fecha futura de lunes a viernes
curl -i -X POST https://tudominio.com/reservar.php `
  -H "Origin: https://tudominio.com" `
  -H "Accept: application/json" `
  -d "tipo=estetica" `
  -d "paciente=nuevo" `
  -d "cobertura=particular" `
  -d "profesional=pablo_lopez_requena" `
  -d "fecha=2026-12-04" `
  -d "franja=manana" `
  -d "nombre=Prueba Tecnica" `
  -d "telefono=2615551234" `
  -d "privacidad=1" `
  -d "sitio_web=" `
  -d "form_started=1700000000000"
```

Respuesta esperada: `200` con `"ok":true`, `"message"` y `"whatsapp_url"`.

Casos que deben fallar:

| Caso | Respuesta |
| --- | --- |
| Sin `privacidad` | `422` |
| Tipo de consulta no permitido | `422` |
| Fecha pasada | `422` |
| Sábado o domingo | `422` |
| Honeypot completado | `200` simulado, sin guardar |
| Envío demasiado rápido | `200` simulado, sin guardar |
| Más de 4 envíos por hora desde la misma IP | `429` con `Retry-After` |

El honeypot y el control de tiempo devuelven una respuesta aparentemente exitosa
para no dar señales a los bots, pero no almacenan ni notifican.

### Interfaz

- Menú móvil: abre, cierra con Escape, mantiene el foco dentro y lo devuelve al
  botón.
- Estado abierto/cerrado: se actualiza cada minuto y marca el día actual.
- Botones “Consultar” de cada especialidad: preseleccionan el tipo de consulta
  y llevan al formulario.
- Fecha: bloquea sábados, domingos y fechas pasadas.
- Envío correcto: muestra “Solicitud enviada”, el botón de WhatsApp y
  “Enviar otra solicitud”.
- Envío con error: muestra el mensaje del servidor y enfoca el primer campo.
- Sin JavaScript: aparece un aviso con teléfono y WhatsApp.

---

## 10. Datos, privacidad y respaldo

- Solicitudes: `data/solicitudes-AAAA-MM.jsonl` (una línea JSON por solicitud).
- Logs técnicos sin datos personales: `data/logs/app-AAAA-MM.log`.
- Límites por IP: `data/ratelimit/<hash>.json`.
- Los archivos están fuera de `public_html` y además protegidos por `.htaccess`.
- La política de privacidad está en `public_html/privacidad.html`.

Recomendaciones:

- Definí un plazo de conservación y borrá o anonimizá las solicitudes que ya no
  sean necesarias.
- Hacé copias de seguridad cifradas y guardalas fuera del servidor.
- No descargues la carpeta `data/` a equipos compartidos.
- No incorpores datos clínicos al formulario ni a los avisos.
- Si cambiás de proveedor de WhatsApp/Telegram/email, actualizá la política de
  privacidad.
- Ante un incidente de seguridad, seguí el procedimiento legal aplicable y
  documentá las medidas adoptadas.

---

## 11. Mantenimiento

- Reemplazá `MP [completar]` por la matrícula real.
- Confirmá el teléfono, la dirección y los horarios.
- Reemplazá las imágenes abstractas por fotos reales del consultorio y del
  equipo (con autorización). No uses fotos de pacientes.
- Si cambiás la cantidad de reseñas o el puntaje, actualizá el HTML, el JSON-LD
  y `og-image.jpg`.
- Actualizá `sitemap.xml` y `robots.txt` si cambia el dominio.
- Revisá el formulario una vez por mes y mirá los logs.
- Si actualizás el CSS o el JS, subí el parámetro `?v=` en `index.html` y
  `privacidad.html` (por ejemplo `20261203`). `.htaccess` cachea esos archivos
  30 días; sin ese cambio, los usuarios recurrentes pueden seguir viendo la
  versión anterior.

---

## 12. Problemas frecuentes

**El formulario devuelve 500.**
Falta `config/config.php`, la versión de PHP es anterior a 8.1 o `data/` no
tiene permisos de escritura. Mirá el error log de Hostinger.

**El formulario devuelve 422.**
Revisá los campos marcados. Las fechas deben ser futuras y de lunes a viernes.

**El formulario devuelve 429.**
Se superó el límite por IP. Esperá o cambiá los límites en `config.php`.

**No llega el WhatsApp.**
Verificá que el número esté registrado en CallMeBot, que la API key sea correcta
y que el hosting permita salidas HTTP. La solicitud igual queda guardada. Mirá
`data/logs/`.

**El mapa no carga.**
Google Maps puede tardar o bloquear el iframe por red/cookies. El sitio incluye
un enlace alternativo “abrí la ubicación en Google Maps”.

**Los cambios de CSS no se ven.**
Es la caché de `.htaccess` (30 días). Verificá que hayas subido el `?v=` en
`index.html` y `privacidad.html`, o probá en incógnito.

---

## 13. Antes de publicar

- [ ] Matrícula real reemplazando `MP [completar]`.
- [ ] Teléfono de urgencias y horario confirmados.
- [ ] Coberturas y equipamiento confirmados.
- [ ] Fotos reales y autorizadas.
- [ ] Dominio final en canonical, OG, JSON-LD, sitemap y robots.
- [ ] `config/config.php` completo y fuera de `public_html`.
- [ ] CallMeBot, Telegram/email probados con credenciales reales.
- [ ] SSL activo y redirección HTTPS.
- [ ] Formulario probado en desktop y móvil.
- [ ] Política de privacidad revisada.
- [ ] Checklist de `REVISION.md` completo.

---

## 14. Créditos técnicos

- Tipografías: Marcellus y Manrope (subset latino, WOFF2).
- Sin frameworks, sin trackers y sin cookies propias.
- Imágenes abstractas generadas como placeholder; reemplazar por material real.
- Backend: PHP 8.1+, almacenamiento JSONL, CallMeBot + Telegram/email.
