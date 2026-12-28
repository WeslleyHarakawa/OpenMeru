<p align="center">
  <a href="https://openmeru.com"><picture>
    <source media="(prefers-color-scheme: dark)" srcset="public_root/assets/brand/logo-dark.png">
    <img src="public_root/assets/brand/logo-light.png" alt="OpenMeru" width="420">
  </picture></a>
</p>

<p align="center">
  <a href="https://buymeacoffee.com/weslleyharakawa"><img src="https://img.shields.io/badge/Donate-Buy%20me%20a%20coffee-d2151a?logo=buymeacoffee&logoColor=white" alt="Donate: buy me a coffee"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-111?logo=opensourceinitiative&logoColor=white" alt="MIT license"></a>
  <a href="https://openmeru.com/changelog"><img src="https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fopenmeru.com%2Fversion&query=%24.version&label=version&color=d2151a" alt="Latest version"></a>
  <a href="https://demo.openmeru.com"><img src="https://img.shields.io/badge/demo-live-111" alt="Live demo"></a>
</p>

<p align="center">
  <b>English</b> ·
  <a href="docs/i18n/pt_BR.md">Português (BR)</a> ·
  <a href="docs/i18n/pt.md">Português (PT)</a> ·
  <a href="docs/i18n/es.md">Español</a> ·
  <a href="docs/i18n/fr.md">Français</a> ·
  <a href="docs/i18n/de.md">Deutsch</a> ·
  <a href="docs/i18n/it.md">Italiano</a> ·
  <a href="docs/i18n/nl.md">Nederlands</a> ·
  <a href="docs/i18n/ru.md">Русский</a> ·
  <a href="docs/i18n/zh.md">中文</a>
</p>

# OpenMeru Mail

Open-source webmail for your own domain. Create `you@yourdomain.com` mailboxes from an admin panel, send through **Brevo**, receive through **Cloudflare Email Routing**, and keep a backup copy of every message in **Gmail**.

- Admin panel at `/admin` (create, search, open and delete mailboxes, with a 6-digit sign-in code sent by email)
- Webmail at the root of your domain, where each mailbox sees only its own mail
- Rich-text editor, attachments, Cc/Bcc, drafts, stars, spam, trash and search
- Two-factor authentication (TOTP), push notifications, profile photo, signature and auto-forwarding
- Your name, logo, icon and colours on every screen; self-updating from openmeru.com
- 10 languages: English, Português (BR and PT), Español, Français, Deutsch, Italiano, Nederlands, Русский and 中文
- Light and dark themes, built for mobile

Website: <https://openmeru.com>. Live demo (read-only): [mailbox](https://demo.openmeru.com) and [admin](https://demo.openmeru.com/admin).

## Screenshots

| Webmail | Admin |
|---|---|
| [![The inbox, with a message open](docs/screenshots/inbox.png)](https://demo.openmeru.com) | [![The admin panel: mailboxes and settings](docs/screenshots/admin.png)](https://demo.openmeru.com/admin) |

---

## Install with an AI agent (MCP)

openmeru.com is also a **Model Context Protocol** server. Connect an AI coding agent to it and ask the agent to install, configure or fix OpenMeru on your server. The agent runs the commands; the MCP server knows the product: the exact installer flags, the Cloudflare and Brevo steps, the DNS records and the fixes for the usual failures.

- Endpoint: `https://openmeru.com/mcp`
- Transport: Streamable HTTP (stateless, JSON-RPC 2.0 over POST). No API key, no account, nothing to install on your side.
- Protocol version: `2025-03-26`. Capabilities: tools only (no resources or prompts).

### Connect your agent

| Client | How |
|---|---|
| Codex | `codex mcp add openmeru --url https://openmeru.com/mcp` |
| Cursor | add to `~/.cursor/mcp.json`: `{"mcpServers":{"openmeru":{"url":"https://openmeru.com/mcp"}}}` |
| Windsurf, Zed, others | any client that supports HTTP MCP servers: URL `https://openmeru.com/mcp`, no auth |

Run the agent **on the server where OpenMeru will live** (SSH in as the site user and start it there), so it can execute the install commands itself. Running it on your laptop also works if the agent can reach the server over SSH.

### What to say

> Install OpenMeru on this server for the domain **yourdomain.com**. The admin is **admin@yourdomain.com** and the Gmail for the catch-all copy is **yourproject@gmail.com**. The server runs CloudPanel.

Other things that work: *"Update OpenMeru"*, *"Mail is not arriving, check why"*, *"Switch sending to SMTP2GO"*, *"Give me the DNS records for yourdomain.com"*, *"Set up the Cloudflare Worker"*.

### Tools

| Tool | What it returns | Arguments |
|---|---|---|
| `openmeru_overview` | What OpenMeru is, what it needs, how the pieces fit, the install flow. The agent reads this first. | – |
| `openmeru_version` | Latest version, repository, package (tar.gz), installer and version-feed URLs. | – |
| `openmeru_install_plan` | The ordered steps and exact shell commands for a given domain: database, one-line installer with every flag filled in, document root, HTTPS, sending, receiving, test, updates. | `domain`*, `otp_email`*, `admin_email`*, `url`, `admin_name`, `db_name`, `db_user`, `panel` (`cloudpanel` or `plain`), `install_dir` |
| `openmeru_cloudflare_worker` | The Email Worker source code plus the Cloudflare steps: Email Routing, destination address, Worker variables (`GMAIL`, `INBOUND_URL`, `INBOUND_SECRET`), routing rule. | `domain`*, `url`, `gmail` |
| `openmeru_dns_records` | MX, the single merged SPF (Cloudflare + relay), DKIM, DMARC, the site record, and the Brevo sender/SMTP-key setup. | `domain`*, `provider` (`brevo`, `smtp2go`, `mailgun`, `postmark`, `sendgrid`, `ses`, `resend`, `custom`) |
| `openmeru_commands` | The artisan commands of an install (`openmeru:install`, `openmeru:admin`, `openmeru:smtp`, `openmeru:domain`, `openmeru:update`, cache commands) and their flags. | – |
| `openmeru_troubleshoot` | Known failures and fixes: mail not arriving, 403 from the Worker, admin code not received, update failed (git / composer HOME / local changes), uploads refused, 2FA lock-out, permissions, PHP too old, SPF, project pages showing on an install. | `symptom` (free text; empty returns all) |

\* required

### Secrets

The MCP server never sees your server, database or passwords: it only answers with text. Secrets (database password, admin password, SMTP key, `INBOUND_SECRET`) are typed into the installer's prompts without echo, on your server, and the server's instructions tell the agent not to print or store them anywhere but the `.env` the installer writes. Review what your agent runs, as with any agent.

### Try it by hand

```bash
curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'

curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"openmeru_dns_records","arguments":{"domain":"yourdomain.com"}}}'
```

A `GET https://openmeru.com/mcp` answers 405 with a JSON description of the server and the connection commands. Only openmeru.com serves the MCP endpoint; your own install does not expose it.

## Site-local additions

Anything you want on your openmeru.com-style landing that is not part of the product (a chat widget, analytics) goes in `resources/views/partials/landing-extra.blade.php`. The file is git-ignored and included at the end of the landing, so updates never overwrite it and never see it as a local change.

## How it works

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

You don't run a mail server (no Postfix, no IMAP, no port 25). Brevo delivers outgoing mail. Cloudflare accepts incoming mail and hands it to a small Worker. The Worker sends a copy to your Gmail and posts the raw message to your server.

## What you need

| | |
|---|---|
| A server | Any Linux VPS with **PHP 8.5**, **MySQL 8 / MariaDB 10.6+**, **Composer** and nginx or Apache. [CloudPanel](https://www.cloudpanel.io) makes this easy. |
| A domain | Its DNS must be managed by **Cloudflare** (the free plan is enough). |
| A Brevo account | Free plan: 300 emails per day. <https://www.brevo.com> |
| A Gmail account | Receives a backup copy of every incoming message (the catch-all copy) and the admin sign-in codes. Create a new one just for this, for example `yourproject@gmail.com`. |

PHP extensions: `pdo_mysql`, `mbstring`, `openssl`, `sodium`, `gmp` or `bcmath`, `dom`, `fileinfo`, `curl`, `intl`.

---

## Step 1: Gmail for the catch-all

1. Create a Gmail account for the project, for example `yourproject@gmail.com`.
2. You'll use it twice:
   - as the **Cloudflare destination address**, which receives a copy of every message sent to any address on your domain;
   - as **`ADMIN_OTP_EMAIL`**, which receives the 6-digit code each time someone signs in to `/admin`.

Even if your server is down, no mail is lost: it's all in Gmail.

## Step 2: Install the app on your server

Create a MySQL database and user first (CloudPanel: **Databases → Add Database**) and keep the name, user and password at hand.

Then sign in to your server over SSH **as the site user** (not root) and run:

```bash
curl -fsSL https://openmeru.com/install | bash
```

The installer:

1. checks PHP 8.5, the extensions, Composer and git;
2. clones the app into `~/openmeru-app` (`--dir` to change it) and runs `composer install`;
3. starts `php artisan openmeru:install`, which asks for your domain, the public URL, the Gmail for the sign-in codes, the database and the first admin. Passwords are typed without echo and never passed on the command line;
4. generates `APP_KEY`, `INBOUND_SECRET` and the push keys, creates the tables, saves the Brevo SMTP relay if you have the key at hand, builds the caches, and prints what is left to do in Cloudflare.

The same thing by hand (a fresh clone has no writable folders yet, so create them first):

```bash
git clone https://github.com/WeslleyHarakawa/OpenMeru.git openmeru-app
cd openmeru-app
mkdir -p storage/app/private storage/app/public storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache   # and chown them to the web server user if it is not you
composer install --no-dev --optimize-autoloader
php artisan openmeru:install
```

Without those folders the app answers 500 ("Please provide a valid cache path").

`openmeru:install` can be run again at any time: it keeps what is already set and only asks for what is missing. Every answer can also be given as an option (`--domain`, `--url`, `--otp-email`, `--db-name`, `--db-user`, `--admin-email`, …; `php artisan openmeru:install --help`), except passwords.

### Point the web server at `public_root`

The public files live in `public_root/` (not `public/`). Set the site's document root to `~/openmeru-app/public_root`.

On CloudPanel the app is usually inside the site folder (`~/htdocs/yourdomain.com/openmeru-app`): go to the site's **Settings → Root Directory** and set it to `yourdomain.com/openmeru-app/public_root`. Nothing needs to be copied, now or after updates.

#### Under a folder of an existing site (`https://yourdomain.com/mail`)

OpenMeru can also live next to another site, at a sub-path. Every link, asset and form follows the folder; nothing is hard-coded to the domain root.

1. Install as usual, with the URL that includes the folder: `--url=https://yourdomain.com/mail` (or answer it in `openmeru:install`; it is `APP_URL` in `.env`).
2. Put `public_root` at that folder of the site: a symlink is enough — `ln -s ~/openmeru-app/public_root ~/htdocs/yourdomain.com/mail`.
3. Tell the web server to route the folder to its own `index.php`. CloudPanel/nginx: the site → **Vhost** → inside the `server` block add

   ```nginx
   location /mail {
       try_files $uri $uri/ /mail/index.php?$query_string;
   }
   ```

   Apache: the shipped `public_root/.htaccess` already does it (`AllowOverride All` needed).
4. The Cloudflare Worker's `INBOUND_URL` is then `https://yourdomain.com/mail/hooks/inbound`; the installer prints it.

The folder name is yours (`/mail`, `/webmail`, `/correio`…). The landing/demo pages never show on an install, whatever the folder.

nginx needs the usual Laravel rule, `try_files $uri $uri/ /index.php?$query_string;`, and HTTPS. CloudPanel's free Let's Encrypt certificate works, and so does Cloudflare's proxy.

Open `https://yourdomain.com/` and you should see the sign-in page: on an install the webmail **is** the site root (`/mail`, `/webmail` and `/email` redirect there). Only openmeru.com itself keeps its project page at the root.

**Do Step 3 (Brevo) before opening `/admin`.** Signing in to `/admin` sends a 6-digit code by e-mail, and e-mail only works once the Brevo relay is saved. A mailbox can sign in at the root with just e-mail and password at any time.

## Step 3: Brevo, for sending

1. Create an account at <https://www.brevo.com>.
2. **Senders, Domains & Dedicated IPs → Domains → Add a domain**, then enter `yourdomain.com`.
3. Brevo shows DNS records: a Brevo code (TXT), DKIM (TXT or CNAME) and DMARC (TXT). Add each one in **Cloudflare → DNS → Records**. Choose **DNS only** (grey cloud) for CNAMEs. Click **Verify** in Brevo.
4. **SPF:** your domain may have only **one** SPF record. Merge Cloudflare's and Brevo's into one:

   ```
   v=spf1 include:_spf.mx.cloudflare.net include:spf.brevo.com ~all
   ```

5. **Senders → Add a sender:** `hello@yourdomain.com`.
6. **SMTP & API → SMTP → Generate a new SMTP key.** Copy the **login** (something like `xxxx@smtp-brevo.com`) and the **key**.
7. Save them in OpenMeru, either in **`/admin` → Settings → SMTP** or on the command line:

   ```bash
   php artisan openmeru:smtp smtp-relay.brevo.com 587 'your-login@smtp-brevo.com' 'your-smtp-key' hello@yourdomain.com
   ```

   The SMTP password is stored encrypted in the database. It never goes in `.env` or in git.

Brevo accepts only senders on a verified domain, so every mailbox sends as `user@yourdomain.com`.

## Step 4: Cloudflare, for receiving

### 4.1 Turn on Email Routing

1. In Cloudflare, open your domain, then **Email → Email Routing → Get started / Enable**.
2. Let Cloudflare add its **MX** records (`route1/2/3.mx.cloudflare.net`) and its SPF record. Merge the SPF as shown in step 3.4.
3. **Destination addresses → Add destination address:** your Gmail (`yourproject@gmail.com`). Open the verification email in Gmail and confirm.

### 4.2 Create the Email Worker

1. **Workers & Pages → Create → Worker**, then name it `openmeru-mail-inbound`, then **Deploy**.
2. **Edit code:** replace everything with the contents of [`cloudflare-email-worker.js`](cloudflare-email-worker.js), then **Deploy**.
3. **Settings → Variables and Secrets:**

   | Type | Name | Value |
   |---|---|---|
   | Text | `GMAIL` | `yourproject@gmail.com` |
   | Text | `INBOUND_URL` | `https://yourdomain.com/hooks/inbound` |
   | **Secret** | `INBOUND_SECRET` | the same value as `INBOUND_SECRET` in `.env` |

### 4.3 Send the catch-all to the Worker

You have two ways to route mail to the Worker; both keep a copy of everything in Gmail.

- **Catch-all → Worker** (simplest): every address on the domain reaches OpenMeru, new mailboxes work the moment you create them. Use it when nothing else receives mail on this domain.
- **One rule per mailbox** (safest when the domain already forwards mail elsewhere): leave the catch-all as it is and add a routing rule `name@yourdomain.com → Send to a Worker → openmeru-mail-inbound` for each mailbox you create in `/admin`. Addresses without a rule keep going wherever they went before.


**Email Routing → Routing rules → Catch-all address → Edit**, then set:

- Action: **Send to a Worker**
- Destination: `openmeru-mail-inbound`
- **Enabled**: on

Now mail sent to *any* address `@yourdomain.com` goes to the Worker. The Worker copies it to Gmail and delivers it to the matching mailbox. Mail to an address that has no mailbox stays in Gmail only.

## Step 5: Test it

1. Open `https://yourdomain.com/admin` and sign in with the admin you created. A code arrives in your Gmail.
2. Create a mailbox, for example `test@yourdomain.com`.
3. Open `https://yourdomain.com/mail`, sign in as that mailbox, and send a message to your Gmail and to yourself.
4. Reply from Gmail. The reply should appear in the inbox within seconds, with a copy in Gmail.

If receiving fails, check:

- **Workers → openmeru-mail-inbound → Logs**: a `403` means the secrets don't match.
- **Email Routing → Activity log.**
- `storage/logs/laravel.log` on your server.

---

## AI assistant

Every mailbox can get an assistant that **writes, drafts replies, improves, translates and summarizes** mail, from the composer and the reader. It is off until an admin turns it on in **Admin → Settings → AI assistant**:

- **Your own key**: pick OpenAI, xAI (Grok) or OpenRouter and paste a key from that provider. You pay the provider directly; the default model can be changed in the same form.
- **Oryksa**: create an Oryksa account, copy the OpenMeru key from it and paste it here. The first 90 interactions each week are free, after that each interaction is billed to that account. No provider key is needed.

The key is stored encrypted in the database and never shown again. Only the open message (subject, sender and up to 6,000 characters of its text) and what the user typed are sent to the provider, and only when someone presses one of the assistant buttons. Nothing is sent in the background.

In the composer the assistant only reads the part the user wrote; the quoted original stays below the result untouched. The reader's **Summarize** button adds a short summary above the message.

Endpoint overrides, for proxies or compatible gateways: `OPENMERU_AI_OPENAI_URL`, `OPENMERU_AI_XAI_URL`, `OPENMERU_AI_OPENROUTER_URL` in `.env`.

## API tokens (connectors such as Oryksa)

A mailbox owner can let an external tool read and send their mail without sharing the password: **Settings → Security → API tokens**. Give the token a name, copy it once (it is only shown then) and revoke it from the same list when it is no longer needed. Changing or resetting the mailbox password revokes all of its tokens. The list shows when each token was last used.

The tool sends the token as `Authorization: Bearer omk_…` on the mailbox API, with no cookie and no CSRF token. Base URL is your install, for example `https://yourdomain.com` or `https://yourdomain.com/mail`.

| Call | What it does |
|---|---|
| `GET /api/me` | The mailbox: name, address, signature, folder counts |
| `GET /api/messages?folder=inbox&q=&page=1` | Messages of a folder (`inbox`, `sent`, `drafts`, `starred`, `archive`, `spam`, `trash`), 50 per page, with `total`, `page`, `last_page` |
| `GET /api/messages/{id}` | One message with `text_body`, `html_body` and `attachments[]` (each has a `url` that accepts the same token) |
| `PATCH /api/messages/{id}` | `{"is_read": true}`, `{"is_starred": true}` or `{"folder": "archive"}` |
| `DELETE /api/messages/{id}` | Moves to trash, or deletes a message already in trash |
| `POST /api/send` | `to`, `cc`, `bcc` (comma-separated), `subject`, `body`, optional `body_html`, `reply_to_id` |
| `POST /api/drafts` | Same fields, saved as a draft |
| `POST /api/ai` | The assistant, when it is on: `{"task": "summarize", "message_id": 12}` or `{"task": "write", "instruction": "…"}` |

Limits: 120 requests a minute per token. A wrong or revoked token gets `401 invalid_token`; account settings (password, two-factor, tokens, deleting the mailbox) answer `403 token_scope` and stay with the signed-in owner. Each token belongs to one mailbox and can do what that mailbox can do, so treat it like a password.

## Updating

Every install asks `https://openmeru.com/version` once a day. When a newer version is out, `/admin` shows a banner with **Update now** (on git checkouts: database backup, `git pull`, `composer install`, migrations, caches, with the log on screen) and the one-line command for everything else.

The same line that installs also updates. Run it as the site user:

```bash
curl -fsSL https://openmeru.com/install | bash
```

It pulls the latest code, runs `composer install`, migrates the database and rebuilds the caches. `.env` and your settings are kept. By hand:

```bash
cd ~/openmeru-app
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

The daily update check tells openmeru.com the install's version and mail domain, and the server's IP address and country are recorded with it. The check also sends the business name (if you set one) the first admin's e-mail address and the number of mailboxes, so the project knows who uses it and can reach you: switch that off in /admin → Settings → Updates. No mailbox list or message data is sent. `OPENMERU_UPDATE_CHECK=false` in `.env` switches the whole check off.

## Commands

| Command | What it does |
|---|---|
| `php artisan openmeru:install` | Interactive setup: `.env`, keys, database, domain, admin, SMTP, caches. Safe to run again |
| `php artisan openmeru:domain example.com` | Sets the mailbox domain (`.env` and texts) |
| `php artisan openmeru:admin email "Name"` | Creates or resets an admin mailbox; asks for the password without echo (it can also be given as a third argument) |
| `php artisan openmeru:smtp host port login - from` | Saves the SMTP relay (Brevo); `-` asks for the key without echo |

## Security notes

- `/hooks/inbound` rejects any request without the correct `X-OpenMeru-Secret` header.
- Admin sign-in needs the password **and** a one-time code sent to `ADMIN_OTP_EMAIL`.
- SMTP and API keys are encrypted with `APP_KEY`. Back up your `.env`.
- Never commit `.env`.

## License

MIT © Weslley Harakawa

## About the author

**Weslley Harakawa** is a software entrepreneur based in Portugal (W8 Atlantic). He created OpenMeru, an open-source webmail that sends and receives e-mail without running a mail server, and works hands-on across product and engineering.

- LinkedIn: <https://www.linkedin.com/in/weslleyharakawa>
- GitHub: <https://github.com/WeslleyHarakawa>

If OpenMeru is useful to you, you can [buy me a coffee](https://buymeacoffee.com/weslleyharakawa). ☕
