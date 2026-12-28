<p align="center">
  <a href="../../README.md">English</a> ·
  <a href="pt_BR.md">Português (BR)</a> ·
  <a href="pt.md">Português (PT)</a> ·
  <b>Español</b> ·
  <a href="fr.md">Français</a> ·
  <a href="de.md">Deutsch</a> ·
  <a href="it.md">Italiano</a> ·
  <a href="nl.md">Nederlands</a> ·
  <a href="ru.md">Русский</a> ·
  <a href="zh.md">中文</a>
</p>

# OpenMeru Mail

Webmail de código abierto para tu propio dominio. Crea buzones `tu@tudominio.com` desde un panel de administración, envía con **Brevo**, recibe con **Cloudflare Email Routing** y guarda una copia de cada mensaje en **Gmail**.

- Panel de administración en `/admin` (crear, buscar, abrir y borrar buzones, con un código de acceso de 6 dígitos enviado por correo)
- Webmail en la raíz de tu dominio, donde cada buzón ve solo su propio correo
- Editor de texto enriquecido, adjuntos, Cc/Cco, borradores, destacados, spam, papelera y búsqueda
- Verificación en dos pasos (TOTP), notificaciones push, foto de perfil, firma y reenvío automático
- Tu nombre, logotipo, icono y colores en todas las pantallas; se actualiza solo desde openmeru.com
- 10 idiomas: English, Português (BR y PT), Español, Français, Deutsch, Italiano, Nederlands, Русский y 中文
- Temas claro y oscuro, pensado para el móvil

Sitio web: <https://openmeru.com>. Demo en vivo (solo lectura): [buzón](https://demo.openmeru.com) y [administración](https://demo.openmeru.com/admin).

---

## Instalar con un agente de IA (MCP)

openmeru.com es también un servidor **Model Context Protocol**. Conecta un agente de programación con IA y pídele que instale, configure o repare OpenMeru en tu servidor. El agente ejecuta los comandos; el servidor MCP conoce el producto: las opciones exactas del instalador, los pasos en Cloudflare y Brevo, los registros DNS y la solución de los fallos habituales.

- Dirección: `https://openmeru.com/mcp`
- Transporte: Streamable HTTP (sin estado, JSON-RPC 2.0 por POST). Sin clave de API, sin cuenta, nada que instalar por tu parte.
- Versión del protocolo: `2025-03-26`. Capacidades: solo herramientas (sin resources ni prompts).

### Conecta tu agente

| Cliente | Cómo |
|---|---|
| Codex | `codex mcp add openmeru --url https://openmeru.com/mcp` |
| Cursor | añade en `~/.cursor/mcp.json`: `{"mcpServers":{"openmeru":{"url":"https://openmeru.com/mcp"}}}` |
| Windsurf, Zed y otros | cualquier cliente que admita servidores MCP por HTTP: URL `https://openmeru.com/mcp`, sin autenticación |

Ejecuta el agente **en el servidor donde vivirá OpenMeru** (entra por SSH con el usuario del sitio y arráncalo allí), para que ejecute él mismo los comandos de instalación. En tu portátil también funciona si el agente puede llegar al servidor por SSH.

### Qué decirle

> Instala OpenMeru en este servidor para el dominio **tudominio.com**. El administrador es **admin@tudominio.com** y el Gmail para la copia catch-all es **tuproyecto@gmail.com**. El servidor usa CloudPanel.

También funciona: *"Actualiza OpenMeru"*, *"No llega el correo, mira por qué"*, *"Cambia el envío a SMTP2GO"*, *"Dame los registros DNS de tudominio.com"*, *"Configura el Worker de Cloudflare"*.

### Herramientas

| Herramienta | Qué devuelve | Argumentos |
|---|---|---|
| `openmeru_overview` | Qué es OpenMeru, qué necesita, cómo encajan las piezas y el proceso de instalación. El agente lee esto primero. | – |
| `openmeru_version` | Última versión, repositorio, paquete (tar.gz), instalador y dirección de versiones. | – |
| `openmeru_install_plan` | Los pasos ordenados y los comandos exactos para un dominio: base de datos, instalador de una línea con todas las opciones, document root, HTTPS, envío, recepción, prueba y actualizaciones. | `domain`*, `otp_email`*, `admin_email`*, `url`, `admin_name`, `db_name`, `db_user`, `panel` (`cloudpanel` o `plain`), `install_dir` |
| `openmeru_cloudflare_worker` | El código del Email Worker y los pasos en Cloudflare: Email Routing, dirección de destino, variables del Worker (`GMAIL`, `INBOUND_URL`, `INBOUND_SECRET`) y regla de enrutado. | `domain`*, `url`, `gmail` |
| `openmeru_dns_records` | MX, el SPF único y combinado (Cloudflare + envío), DKIM, DMARC, el registro del sitio y la configuración del remitente y la clave SMTP en Brevo. | `domain`*, `provider` (`brevo`, `smtp2go`, `mailgun`, `postmark`, `sendgrid`, `ses`, `resend`, `custom`) |
| `openmeru_commands` | Los comandos artisan de una instalación (`openmeru:install`, `openmeru:admin`, `openmeru:smtp`, `openmeru:domain`, `openmeru:update`, comandos de caché) y sus opciones. | – |
| `openmeru_troubleshoot` | Fallos conocidos y soluciones: correo que no llega, 403 del Worker, código de administrador no recibido, actualización fallida (git / HOME de composer / cambios locales), subidas rechazadas, bloqueo por dos pasos, permisos, PHP antiguo, SPF, páginas del proyecto visibles en una instalación. | `symptom` (texto libre; vacío devuelve todo) |

\* obligatorio

### Secretos

El servidor MCP nunca ve tu servidor, tu base de datos ni tus contraseñas: solo responde con texto. Los secretos (contraseña de la base de datos, del administrador, clave SMTP, `INBOUND_SECRET`) se escriben en las preguntas del instalador sin mostrarse en pantalla, en tu servidor, y las instrucciones del servidor piden al agente que no los muestre ni los guarde en ningún sitio salvo el `.env` que escribe el instalador. Revisa lo que ejecuta tu agente, como con cualquier agente.

### Probarlo a mano

```bash
curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'

curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"openmeru_dns_records","arguments":{"domain":"yourdomain.com"}}}'
```

Un `GET https://openmeru.com/mcp` responde 405 con una descripción JSON del servidor y los comandos de conexión. Solo openmeru.com ofrece la dirección MCP; tu instalación no la expone.

## Añadidos propios del sitio

Todo lo que quieras en tu portada (al estilo de openmeru.com) que no forme parte del producto (un chat, analíticas) va en `resources/views/partials/landing-extra.blade.php`. El archivo está ignorado por git y se incluye al final de la portada, así que las actualizaciones nunca lo sobrescriben ni lo ven como un cambio local.

## Cómo funciona

```
               sending                                    receiving
 Webmail ──SMTP──▶ Brevo ──▶ the world      the world ──▶ Cloudflare Email Routing (catch-all)
                                                              │
                                                              ▼
                                                    Email Worker ──▶ Gmail (backup copy)
                                                              │
                                              POST /hooks/inbound (shared secret)
                                                              ▼
                                                      OpenMeru Mail ──▶ mailbox
```

No mantienes un servidor de correo (sin Postfix, sin IMAP, sin puerto 25). Brevo entrega lo que envías. Cloudflare acepta lo que llega y se lo pasa a un pequeño Worker. El Worker envía una copia a tu Gmail y publica el mensaje original en tu servidor.

## Qué necesitas

| | |
|---|---|
| Un servidor | Cualquier VPS Linux con **PHP 8.5**, **MySQL 8 / MariaDB 10.6+**, **Composer** y nginx o Apache. [CloudPanel](https://www.cloudpanel.io) lo facilita. |
| Un dominio | Su DNS debe gestionarlo **Cloudflare** (basta el plan gratuito). |
| Una cuenta de Brevo | Plan gratuito: 300 correos al día. <https://www.brevo.com> |
| Una cuenta de Gmail | Recibe una copia de cada mensaje entrante (la copia catch-all) y los códigos de acceso del administrador. Crea una solo para esto, por ejemplo `tuproyecto@gmail.com`. |

Extensiones de PHP: `pdo_mysql`, `mbstring`, `openssl`, `sodium`, `gmp` o `bcmath`, `dom`, `fileinfo`, `curl`, `intl`.

---

## Paso 1: Gmail para el catch-all

1. Crea una cuenta de Gmail para el proyecto, por ejemplo `tuproyecto@gmail.com`.
2. La usarás dos veces:
   - como **dirección de destino en Cloudflare**, que recibe una copia de cada mensaje enviado a cualquier dirección de tu dominio;
   - como **`ADMIN_OTP_EMAIL`**, que recibe el código de 6 dígitos cada vez que alguien entra en `/admin`.

Aunque el servidor esté caído, no se pierde ningún correo: todo está en Gmail.

## Paso 2: Instalar la aplicación en el servidor

Primero crea una base de datos MySQL y un usuario (CloudPanel: **Databases → Add Database**) y ten a mano el nombre, el usuario y la contraseña.

Después entra en el servidor por SSH **con el usuario del sitio** (no como root) y ejecuta:

```bash
curl -fsSL https://openmeru.com/install | bash
```

El instalador:

1. comprueba PHP 8.5, las extensiones, Composer y git;
2. clona la aplicación en `~/openmeru-app` (`--dir` para cambiarlo) y ejecuta `composer install`;
3. arranca `php artisan openmeru:install`, que pregunta el dominio, la URL pública, el Gmail de los códigos de acceso, la base de datos y el primer administrador. Las contraseñas se escriben sin mostrarse y nunca van en la línea de comandos;
4. genera `APP_KEY`, `INBOUND_SECRET` y las claves push, crea las tablas, guarda el relay SMTP de Brevo si tienes la clave, construye las cachés y muestra lo que queda por hacer en Cloudflare.

Lo mismo a mano (un clon nuevo aún no tiene las carpetas con escritura, así que créalas primero):

```bash
git clone https://github.com/WeslleyHarakawa/OpenMeru.git openmeru-app
cd openmeru-app
mkdir -p storage/app/private storage/app/public storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache   # and chown them to the web server user if it is not you
composer install --no-dev --optimize-autoloader
php artisan openmeru:install
```

Sin esas carpetas la aplicación responde 500 ("Please provide a valid cache path").

`openmeru:install` puede ejecutarse de nuevo en cualquier momento: conserva lo ya configurado y solo pregunta lo que falta. Cada respuesta también puede darse como opción (`--domain`, `--url`, `--otp-email`, `--db-name`, `--db-user`, `--admin-email`, …; consulta `php artisan openmeru:install --help`), salvo las contraseñas.

### Apunta el servidor web a `public_root`

Los archivos públicos están en `public_root/` (no en `public/`). Pon como document root del sitio `~/openmeru-app/public_root`.

En CloudPanel la aplicación suele estar dentro de la carpeta del sitio (`~/htdocs/tudominio.com/openmeru-app`): ve a **Settings → Root Directory** del sitio y pon `tudominio.com/openmeru-app/public_root`. No hay que copiar nada, ni ahora ni tras las actualizaciones.

#### En una carpeta de un sitio existente (`https://tudominio.com/mail`)

OpenMeru también puede convivir con otro sitio, en una subruta. Todos los enlaces, recursos y formularios siguen la carpeta; nada está fijado a la raíz del dominio.

1. Instala como siempre, con la URL que incluye la carpeta: `--url=https://tudominio.com/mail` (o respóndelo en `openmeru:install`; es `APP_URL` en `.env`).
2. Pon `public_root` en esa carpeta del sitio: basta un enlace simbólico — `ln -s ~/openmeru-app/public_root ~/htdocs/tudominio.com/mail`.
3. Indica al servidor web que dirija la carpeta a su propio `index.php`. CloudPanel/nginx: el sitio → **Vhost** → dentro del bloque `server` añade

   ```nginx
   location /mail {
       try_files $uri $uri/ /mail/index.php?$query_string;
   }
   ```

   Apache: el `public_root/.htaccess` incluido ya lo hace (se necesita `AllowOverride All`).
4. El `INBOUND_URL` del Worker de Cloudflare pasa a ser `https://tudominio.com/mail/hooks/inbound`; el instalador lo muestra.

El nombre de la carpeta lo eliges tú (`/mail`, `/webmail`, `/correo`…). Las páginas de presentación y demo nunca aparecen en una instalación, sea cual sea la carpeta.

nginx necesita la regla habitual de Laravel, `try_files $uri $uri/ /index.php?$query_string;`, y HTTPS. El certificado gratuito Let's Encrypt de CloudPanel sirve, y también el proxy de Cloudflare.

Abre `https://tudominio.com/` y deberías ver la página de acceso: en una instalación el webmail **es** la raíz del sitio (`/mail`, `/webmail` y `/email` redirigen allí). Solo openmeru.com mantiene la página del proyecto en la raíz.

**Haz el Paso 3 (Brevo) antes de abrir `/admin`.** Entrar en `/admin` envía un código de 6 dígitos por correo, y el correo solo funciona cuando el relay de Brevo está guardado. Un buzón puede entrar en la raíz solo con correo y contraseña en cualquier momento.

## Paso 3: Brevo, para enviar

1. Crea una cuenta en <https://www.brevo.com>.
2. **Senders, Domains & Dedicated IPs → Domains → Add a domain** y escribe `tudominio.com`.
3. Brevo muestra los registros DNS: un código Brevo (TXT), DKIM (TXT o CNAME) y DMARC (TXT). Añade cada uno en **Cloudflare → DNS → Records**. Elige **DNS only** (nube gris) para los CNAME. Pulsa **Verify** en Brevo.
4. **SPF:** el dominio solo puede tener **un** registro SPF. Une el de Cloudflare y el de Brevo en uno:

   ```
   v=spf1 include:_spf.mx.cloudflare.net include:spf.brevo.com ~all
   ```

5. **Senders → Add a sender:** `hello@tudominio.com`.
6. **SMTP & API → SMTP → Generate a new SMTP key.** Copia el **login** (algo como `xxxx@smtp-brevo.com`) y la **clave**.
7. Guárdalos en OpenMeru, en **`/admin` → Ajustes → SMTP** o por línea de comandos:

   ```bash
   php artisan openmeru:smtp smtp-relay.brevo.com 587 'your-login@smtp-brevo.com' 'your-smtp-key' hello@yourdomain.com
   ```

   La contraseña SMTP se guarda cifrada en la base de datos. Nunca va al `.env` ni a git.

Brevo solo acepta remitentes de un dominio verificado, así que cada buzón envía como `usuario@tudominio.com`.

## Paso 4: Cloudflare, para recibir

### 4.1 Activa Email Routing

1. En Cloudflare, abre tu dominio y ve a **Email → Email Routing → Get started / Enable**.
2. Deja que Cloudflare añada sus registros **MX** (`route1/2/3.mx.cloudflare.net`) y su registro SPF. Une el SPF como en el paso 3.4.
3. **Destination addresses → Add destination address:** tu Gmail (`tuproyecto@gmail.com`). Abre el correo de verificación en Gmail y confirma.

### 4.2 Crea el Email Worker

1. **Workers & Pages → Create → Worker**, ponle el nombre `openmeru-mail-inbound` y pulsa **Deploy**.
2. **Edit code:** sustituye todo por el contenido de [`cloudflare-email-worker.js`](https://github.com/WeslleyHarakawa/OpenMeru/blob/main/cloudflare-email-worker.js) y pulsa **Deploy**.
3. **Settings → Variables and Secrets:**

   | Tipo | Nombre | Valor |
   |---|---|---|
   | Texto | `GMAIL` | `tuproyecto@gmail.com` |
   | Texto | `INBOUND_URL` | `https://tudominio.com/hooks/inbound` |
   | **Secret** | `INBOUND_SECRET` | el mismo valor que `INBOUND_SECRET` en `.env` |

### 4.3 Envía el catch-all al Worker

Hay dos formas de dirigir el correo al Worker; las dos guardan copia de todo en Gmail.

- **Catch-all → Worker** (la más sencilla): todas las direcciones del dominio llegan a OpenMeru y los buzones nuevos funcionan en cuanto se crean. Úsala si nada más recibe correo en ese dominio.
- **Una regla por buzón** (la más segura si el dominio ya reenvía correo a otro sitio): deja el catch-all como está y añade una regla `nombre@tudominio.com → Send to a Worker → openmeru-mail-inbound` por cada buzón creado en `/admin`. Las direcciones sin regla siguen yendo donde iban.


**Email Routing → Routing rules → Catch-all address → Edit** y configura:

- Action: **Send to a Worker**
- Destination: `openmeru-mail-inbound`
- **Enabled**: activado

Ahora el correo enviado a *cualquier* dirección `@tudominio.com` va al Worker. El Worker lo copia a Gmail y lo entrega en el buzón correspondiente. El correo a una dirección sin buzón se queda solo en Gmail.

## Paso 5: Pruébalo

1. Abre `https://tudominio.com/admin` y entra con el administrador que creaste. Llega un código a tu Gmail.
2. Crea un buzón, por ejemplo `prueba@tudominio.com`.
3. Abre `https://tudominio.com/mail`, entra con ese buzón y envía un mensaje a tu Gmail y a ti mismo.
4. Responde desde Gmail. La respuesta debe aparecer en la bandeja de entrada en segundos, con copia en Gmail.

Si falla la recepción, revisa:

- **Workers → openmeru-mail-inbound → Logs**: un `403` significa que los secretos no coinciden.
- **Email Routing → Activity log.**
- `storage/logs/laravel.log` en tu servidor.

---

## Asistente de IA

Cada buzón puede tener un asistente que **escribe, redacta respuestas, mejora, traduce y resume** correos, desde el editor y el lector. Está desactivado hasta que un administrador lo activa en **Admin → Ajustes → Asistente de IA**:

- **Tu propia clave**: elige OpenAI, xAI (Grok) u OpenRouter y pega una clave de ese proveedor. Pagas directamente al proveedor; el modelo por defecto se cambia en el mismo formulario.
- **Oryksa**: crea una cuenta Oryksa, copia la clave de OpenMeru y pégala aquí. Las primeras 90 interacciones de cada semana son gratis; después cada una se cobra en esa cuenta. No hace falta clave de proveedor.

La clave se guarda cifrada en la base de datos y no se vuelve a mostrar. Al proveedor solo van el mensaje abierto (asunto, remitente y hasta 6.000 caracteres del texto) y lo que el usuario escribió, y solo cuando alguien pulsa un botón del asistente. No se envía nada en segundo plano.

En el editor el asistente lee solo la parte escrita por el usuario; el original citado queda intacto debajo del resultado. El botón **Resumir** del lector añade un resumen breve sobre el mensaje.

Para proxies o pasarelas compatibles se pueden cambiar las direcciones en `.env`: `OPENMERU_AI_OPENAI_URL`, `OPENMERU_AI_XAI_URL`, `OPENMERU_AI_OPENROUTER_URL`.

## Tokens de API (conectores como Oryksa)

El dueño de un buzón puede permitir que una herramienta externa lea y envíe su correo sin compartir la contraseña: **Ajustes → Seguridad → Tokens de API**. Ponle nombre al token, cópialo una vez (solo se muestra entonces) y revócalo en la misma lista cuando ya no haga falta. La lista muestra cuándo se usó cada token por última vez.

La herramienta envía el token como `Authorization: Bearer omk_…` en la API del buzón, sin cookie ni token CSRF. La URL base es tu instalación, por ejemplo `https://tudominio.com` o `https://tudominio.com/mail`.

| Llamada | Qué hace |
|---|---|
| `GET /api/me` | El buzón: nombre, dirección, firma y recuento de carpetas |
| `GET /api/messages?folder=inbox&q=&page=1` | Mensajes de una carpeta (`inbox`, `sent`, `drafts`, `starred`, `archive`, `spam`, `trash`), 50 por página, con `total`, `page`, `last_page` |
| `GET /api/messages/{id}` | Un mensaje con `text_body`, `html_body` y `attachments[]` (cada uno con una `url` que acepta el mismo token) |
| `PATCH /api/messages/{id}` | `{"is_read": true}`, `{"is_starred": true}` o `{"folder": "archive"}` |
| `DELETE /api/messages/{id}` | Lo mueve a la papelera, o borra un mensaje que ya está en ella |
| `POST /api/send` | `to`, `cc`, `bcc` (separados por comas), `subject`, `body`, opcionales `body_html`, `reply_to_id` |
| `POST /api/drafts` | Los mismos campos, guardado como borrador |
| `POST /api/ai` | El asistente, si está activo: `{"task": "summarize", "message_id": 12}` o `{"task": "write", "instruction": "…"}` |

Límites: 120 peticiones por minuto por token. Un token erróneo o revocado recibe `401 invalid_token`; los ajustes de la cuenta (contraseña, dos pasos, tokens, borrar el buzón) responden `403 token_scope` y quedan para el dueño que inició sesión. Cada token pertenece a un buzón y puede hacer lo que ese buzón puede hacer, así que trátalo como una contraseña.

## Actualizaciones

Cada instalación consulta `https://openmeru.com/version` una vez al día. Cuando hay una versión nueva, `/admin` muestra un aviso con **Actualizar ahora** (en instalaciones con git: copia de la base de datos, `git pull`, `composer install`, migraciones y cachés, con el registro en pantalla) y el comando de una línea para el resto.

La misma línea que instala también actualiza. Ejecútala con el usuario del sitio:

```bash
curl -fsSL https://openmeru.com/install | bash
```

Descarga el código más reciente, ejecuta `composer install`, migra la base de datos y reconstruye las cachés. Se conservan `.env` y tus ajustes. A mano:

```bash
cd ~/openmeru-app
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## Comandos

| Comando | Qué hace |
|---|---|
| `php artisan openmeru:install` | Configuración interactiva: `.env`, claves, base de datos, dominio, administrador, SMTP, cachés. Se puede repetir |
| `php artisan openmeru:domain example.com` | Define el dominio de los buzones (`.env` y textos) |
| `php artisan openmeru:admin email "Nombre"` | Crea o restablece un buzón de administrador; pide la contraseña sin mostrarla (también puede darse como tercer argumento) |
| `php artisan openmeru:smtp host port login - from` | Guarda el relay SMTP (Brevo); `-` pide la clave sin mostrarla |

## Notas de seguridad

- `/hooks/inbound` rechaza cualquier petición sin la cabecera `X-OpenMeru-Secret` correcta.
- El acceso de administrador exige la contraseña **y** un código de un solo uso enviado a `ADMIN_OTP_EMAIL`.
- Las claves SMTP y de API se cifran con `APP_KEY`. Haz copia de tu `.env`.
- No subas nunca `.env` a git.

## Licencia

MIT © Weslley Harakawa

## Sobre el autor

**Weslley Harakawa** es un emprendedor de software afincado en Portugal (W8 Atlantic). Creó OpenMeru, un webmail de código abierto que envía y recibe correo sin mantener un servidor de correo, y trabaja directamente en el producto y la ingeniería.

- LinkedIn: <https://www.linkedin.com/in/weslleyharakawa>
- GitHub: <https://github.com/WeslleyHarakawa>

Si OpenMeru te resulta útil, puedes [invitar a un café](https://buymeacoffee.com/weslleyharakawa). ☕
