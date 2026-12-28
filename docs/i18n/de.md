<p align="center">
  <a href="../../README.md">English</a> ·
  <a href="pt_BR.md">Português (BR)</a> ·
  <a href="pt.md">Português (PT)</a> ·
  <a href="es.md">Español</a> ·
  <a href="fr.md">Français</a> ·
  <b>Deutsch</b> ·
  <a href="it.md">Italiano</a> ·
  <a href="nl.md">Nederlands</a> ·
  <a href="ru.md">Русский</a> ·
  <a href="zh.md">中文</a>
</p>

# OpenMeru Mail

Quelloffener Webmail-Dienst für die eigene Domain. Lege Postfächer wie `du@deinedomain.com` in einer Verwaltungsoberfläche an, sende über **Brevo**, empfange über **Cloudflare Email Routing** und behalte eine Kopie jeder Nachricht in **Gmail**.

- Verwaltung unter `/admin` (Postfächer anlegen, suchen, öffnen und löschen, mit einem 6-stelligen Anmeldecode per E-Mail)
- Webmail im Stammverzeichnis der Domain, jedes Postfach sieht nur seine eigene Post
- Texteditor mit Formatierung, Anhänge, Cc/Bcc, Entwürfe, Markierungen, Spam, Papierkorb und Suche
- Zwei-Faktor-Anmeldung (TOTP), Push-Benachrichtigungen, Profilfoto, Signatur und automatische Weiterleitung
- Eigener Name, Logo, Symbol und Farben auf allen Seiten; aktualisiert sich selbst über openmeru.com
- 10 Sprachen: English, Português (BR und PT), Español, Français, Deutsch, Italiano, Nederlands, Русский und 中文
- Helles und dunkles Design, für Mobilgeräte gebaut

Website: <https://openmeru.com>. Live-Demo (nur lesen): [Postfach](https://demo.openmeru.com) und [Verwaltung](https://demo.openmeru.com/admin).

---

## Mit einem KI-Agenten installieren (MCP)

openmeru.com ist auch ein **Model Context Protocol**-Server. Verbinde einen KI-Programmieragenten und bitte ihn, OpenMeru auf deinem Server zu installieren, einzurichten oder zu reparieren. Der Agent führt die Befehle aus; der MCP-Server kennt das Produkt: die genauen Installationsoptionen, die Schritte bei Cloudflare und Brevo, die DNS-Einträge und die Lösungen für die üblichen Fehler.

- Adresse: `https://openmeru.com/mcp`
- Transport: Streamable HTTP (zustandslos, JSON-RPC 2.0 per POST). Kein API-Schlüssel, kein Konto, nichts zu installieren.
- Protokollversion: `2025-03-26`. Funktionen: nur Tools (keine Resources oder Prompts).

### Den Agenten verbinden

| Client | So geht es |
|---|---|
| Codex | `codex mcp add openmeru --url https://openmeru.com/mcp` |
| Cursor | in `~/.cursor/mcp.json` eintragen: `{"mcpServers":{"openmeru":{"url":"https://openmeru.com/mcp"}}}` |
| Windsurf, Zed, andere | jeder Client mit HTTP-MCP-Servern: URL `https://openmeru.com/mcp`, ohne Anmeldung |

Starte den Agenten **auf dem Server, auf dem OpenMeru laufen soll** (per SSH als Benutzer der Website anmelden und dort starten), damit er die Installationsbefehle selbst ausführen kann. Vom eigenen Rechner geht es auch, wenn der Agent den Server per SSH erreicht.

### Was man ihm sagt

> Installiere OpenMeru auf diesem Server für die Domain **deinedomain.com**. Der Administrator ist **admin@deinedomain.com** und das Gmail für die Catch-all-Kopie ist **deinprojekt@gmail.com**. Der Server nutzt CloudPanel.

Auch möglich: *„Aktualisiere OpenMeru“*, *„Es kommt keine Post an, prüfe warum“*, *„Stelle den Versand auf SMTP2GO um“*, *„Gib mir die DNS-Einträge für deinedomain.com“*, *„Richte den Cloudflare Worker ein“*.

### Tools

| Tool | Liefert | Argumente |
|---|---|---|
| `openmeru_overview` | Was OpenMeru ist, was es braucht, wie die Teile zusammenspielen und wie die Installation abläuft. Der Agent liest das zuerst. | – |
| `openmeru_version` | Neueste Version, Repository, Paket (tar.gz), Installer und Versionsadresse. | – |
| `openmeru_install_plan` | Die Schritte in Reihenfolge und die genauen Befehle für eine Domain: Datenbank, Einzeiler-Installer mit allen Optionen, Document Root, HTTPS, Versand, Empfang, Test, Updates. | `domain`*, `otp_email`*, `admin_email`*, `url`, `admin_name`, `db_name`, `db_user`, `panel` (`cloudpanel` oder `plain`), `install_dir` |
| `openmeru_cloudflare_worker` | Quellcode des Email Workers und die Schritte bei Cloudflare: Email Routing, Zieladresse, Worker-Variablen (`GMAIL`, `INBOUND_URL`, `INBOUND_SECRET`), Routing-Regel. | `domain`*, `url`, `gmail` |
| `openmeru_dns_records` | MX, der eine zusammengeführte SPF (Cloudflare + Versanddienst), DKIM, DMARC, der Eintrag der Website sowie Absender und SMTP-Schlüssel bei Brevo. | `domain`*, `provider` (`brevo`, `smtp2go`, `mailgun`, `postmark`, `sendgrid`, `ses`, `resend`, `custom`) |
| `openmeru_commands` | Die artisan-Befehle einer Installation (`openmeru:install`, `openmeru:admin`, `openmeru:smtp`, `openmeru:domain`, `openmeru:update`, Cache-Befehle) und ihre Optionen. | – |
| `openmeru_troubleshoot` | Bekannte Fehler und Lösungen: keine Post, 403 vom Worker, Admin-Code fehlt, Update fehlgeschlagen (git / composer HOME / lokale Änderungen), Uploads abgelehnt, 2FA-Aussperrung, Rechte, zu altes PHP, SPF, Projektseiten auf einer Installation. | `symptom` (freier Text; leer liefert alles) |

\* erforderlich

### Geheimnisse

Der MCP-Server sieht weder deinen Server noch Datenbank oder Passwörter: Er antwortet nur mit Text. Geheimnisse (Datenbankpasswort, Admin-Passwort, SMTP-Schlüssel, `INBOUND_SECRET`) werden auf deinem Server verdeckt in die Fragen des Installers getippt, und die Anweisungen des Servers verlangen vom Agenten, sie nirgends außer in der vom Installer geschriebenen `.env` auszugeben oder zu speichern. Prüfe wie bei jedem Agenten, was er ausführt.

### Von Hand ausprobieren

```bash
curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'

curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"openmeru_dns_records","arguments":{"domain":"yourdomain.com"}}}'
```

Ein `GET https://openmeru.com/mcp` antwortet mit 405 und einer JSON-Beschreibung des Servers samt Verbindungsbefehlen. Nur openmeru.com bietet die MCP-Adresse; deine Installation stellt sie nicht bereit.

## Eigene Ergänzungen der Website

Alles, was auf deiner Startseite (wie bei openmeru.com) erscheinen soll und nicht zum Produkt gehört (Chat, Statistik), kommt in `resources/views/partials/landing-extra.blade.php`. Die Datei wird von git ignoriert und am Ende der Startseite eingebunden, Updates überschreiben sie also nie und werten sie nicht als lokale Änderung.

## So funktioniert es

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

Du betreibst keinen Mailserver (kein Postfix, kein IMAP, kein Port 25). Brevo stellt ausgehende Post zu. Cloudflare nimmt eingehende Post an und übergibt sie an einen kleinen Worker. Der Worker schickt eine Kopie an dein Gmail und übermittelt die Originalnachricht an deinen Server.

## Was du brauchst

| | |
|---|---|
| Einen Server | Ein Linux-VPS mit **PHP 8.5**, **MySQL 8 / MariaDB 10.6+**, **Composer** und nginx oder Apache. [CloudPanel](https://www.cloudpanel.io) macht es einfach. |
| Eine Domain | Ihr DNS muss bei **Cloudflare** liegen (der kostenlose Tarif reicht). |
| Ein Brevo-Konto | Kostenlos: 300 E-Mails pro Tag. <https://www.brevo.com> |
| Ein Gmail-Konto | Erhält eine Kopie jeder eingehenden Nachricht (die Catch-all-Kopie) und die Anmeldecodes für die Verwaltung. Lege eines nur dafür an, z. B. `deinprojekt@gmail.com`. |

PHP-Erweiterungen: `pdo_mysql`, `mbstring`, `openssl`, `sodium`, `gmp` oder `bcmath`, `dom`, `fileinfo`, `curl`, `intl`.

---

## Schritt 1: Gmail für den Catch-all

1. Lege ein Gmail-Konto für das Projekt an, z. B. `deinprojekt@gmail.com`.
2. Du nutzt es zweimal:
   - als **Zieladresse bei Cloudflare**, die eine Kopie jeder Nachricht an eine beliebige Adresse deiner Domain erhält;
   - als **`ADMIN_OTP_EMAIL`**, die bei jeder Anmeldung unter `/admin` den 6-stelligen Code bekommt.

Auch wenn dein Server ausfällt, geht keine Post verloren: Alles liegt in Gmail.

## Schritt 2: Die Anwendung installieren

Lege zuerst eine MySQL-Datenbank mit Benutzer an (CloudPanel: **Databases → Add Database**) und halte Name, Benutzer und Passwort bereit.

Melde dich dann per SSH **als Benutzer der Website** (nicht als root) an und führe aus:

```bash
curl -fsSL https://openmeru.com/install | bash
```

Der Installer:

1. prüft PHP 8.5, die Erweiterungen, Composer und git;
2. klont die Anwendung nach `~/openmeru-app` (mit `--dir` änderbar) und führt `composer install` aus;
3. startet `php artisan openmeru:install`, das nach Domain, öffentlicher URL, Gmail für die Anmeldecodes, Datenbank und erstem Administrator fragt. Passwörter werden verdeckt eingegeben und nie auf der Kommandozeile übergeben;
4. erzeugt `APP_KEY`, `INBOUND_SECRET` und die Push-Schlüssel, legt die Tabellen an, speichert das Brevo-SMTP-Relay, falls du den Schlüssel zur Hand hast, baut die Caches und zeigt, was bei Cloudflare noch zu tun ist.

Dasselbe von Hand (ein frischer Klon hat noch keine beschreibbaren Ordner, lege sie zuerst an):

```bash
git clone https://github.com/WeslleyHarakawa/OpenMeru.git openmeru-app
cd openmeru-app
mkdir -p storage/app/private storage/app/public storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache   # and chown them to the web server user if it is not you
composer install --no-dev --optimize-autoloader
php artisan openmeru:install
```

Ohne diese Ordner antwortet die Anwendung mit 500 („Please provide a valid cache path“).

`openmeru:install` kann jederzeit erneut laufen: Vorhandenes bleibt, gefragt wird nur, was fehlt. Jede Antwort kann auch als Option übergeben werden (`--domain`, `--url`, `--otp-email`, `--db-name`, `--db-user`, `--admin-email`, …; siehe `php artisan openmeru:install --help`), außer Passwörtern.

### Den Webserver auf `public_root` zeigen lassen

Die öffentlichen Dateien liegen in `public_root/` (nicht `public/`). Setze das Document Root der Website auf `~/openmeru-app/public_root`.

Bei CloudPanel liegt die Anwendung meist im Ordner der Website (`~/htdocs/deinedomain.com/openmeru-app`): Unter **Settings → Root Directory** der Website `deinedomain.com/openmeru-app/public_root` eintragen. Kopieren muss man nichts, weder jetzt noch nach Updates.

#### In einem Ordner einer bestehenden Website (`https://deinedomain.com/mail`)

OpenMeru kann auch neben einer anderen Website in einem Unterpfad laufen. Alle Links, Dateien und Formulare folgen dem Ordner; nichts ist an das Stammverzeichnis gebunden.

1. Wie gewohnt installieren, mit der URL inklusive Ordner: `--url=https://deinedomain.com/mail` (oder in `openmeru:install` beantworten; es ist `APP_URL` in `.env`).
2. `public_root` in diesen Ordner der Website legen: ein Symlink genügt — `ln -s ~/openmeru-app/public_root ~/htdocs/deinedomain.com/mail`.
3. Dem Webserver sagen, dass der Ordner an seine eigene `index.php` geht. CloudPanel/nginx: Website → **Vhost** → im Block `server` ergänzen

   ```nginx
   location /mail {
       try_files $uri $uri/ /mail/index.php?$query_string;
   }
   ```

   Apache: Die mitgelieferte `public_root/.htaccess` erledigt das bereits (`AllowOverride All` nötig).
4. Die `INBOUND_URL` des Cloudflare Workers lautet dann `https://deinedomain.com/mail/hooks/inbound`; der Installer zeigt sie an.

Den Ordnernamen bestimmst du (`/mail`, `/webmail`, `/post`…). Start- und Demoseiten erscheinen auf einer Installation nie, egal in welchem Ordner.

nginx braucht die übliche Laravel-Regel `try_files $uri $uri/ /index.php?$query_string;` und HTTPS. Das kostenlose Let's-Encrypt-Zertifikat von CloudPanel funktioniert, der Cloudflare-Proxy ebenfalls.

Öffne `https://deinedomain.com/`: Du solltest die Anmeldeseite sehen, denn auf einer Installation **ist** der Webmail-Dienst das Stammverzeichnis (`/mail`, `/webmail` und `/email` leiten dorthin). Nur openmeru.com behält dort die Projektseite.

**Erledige Schritt 3 (Brevo), bevor du `/admin` öffnest.** Die Anmeldung unter `/admin` verschickt einen 6-stelligen Code per E-Mail, und E-Mail funktioniert erst, wenn das Brevo-Relay gespeichert ist. Ein Postfach kann sich jederzeit im Stammverzeichnis mit E-Mail und Passwort anmelden.

## Schritt 3: Brevo für den Versand

1. Konto anlegen auf <https://www.brevo.com>.
2. **Senders, Domains & Dedicated IPs → Domains → Add a domain**, dann `deinedomain.com` eingeben.
3. Brevo zeigt DNS-Einträge: einen Brevo-Code (TXT), DKIM (TXT oder CNAME) und DMARC (TXT). Jeden unter **Cloudflare → DNS → Records** anlegen. Bei CNAMEs **DNS only** (graue Wolke) wählen. In Brevo auf **Verify** klicken.
4. **SPF:** Die Domain darf nur **einen** SPF-Eintrag haben. Cloudflare und Brevo zu einem zusammenführen:

   ```
   v=spf1 include:_spf.mx.cloudflare.net include:spf.brevo.com ~all
   ```

5. **Senders → Add a sender:** `hello@deinedomain.com`.
6. **SMTP & API → SMTP → Generate a new SMTP key.** **Login** (etwa `xxxx@smtp-brevo.com`) und **Schlüssel** kopieren.
7. In OpenMeru speichern, unter **`/admin` → Einstellungen → SMTP** oder auf der Kommandozeile:

   ```bash
   php artisan openmeru:smtp smtp-relay.brevo.com 587 'your-login@smtp-brevo.com' 'your-smtp-key' hello@yourdomain.com
   ```

   Das SMTP-Passwort wird verschlüsselt in der Datenbank gespeichert. Es landet nie in `.env` oder git.

Brevo akzeptiert nur Absender einer bestätigten Domain, deshalb sendet jedes Postfach als `benutzer@deinedomain.com`.

## Schritt 4: Cloudflare für den Empfang

### 4.1 Email Routing einschalten

1. In Cloudflare die Domain öffnen, dann **Email → Email Routing → Get started / Enable**.
2. Cloudflare seine **MX**-Einträge (`route1/2/3.mx.cloudflare.net`) und den SPF-Eintrag anlegen lassen. SPF wie in Schritt 3.4 zusammenführen.
3. **Destination addresses → Add destination address:** dein Gmail (`deinprojekt@gmail.com`). Die Bestätigungsmail in Gmail öffnen und bestätigen.

### 4.2 Den Email Worker anlegen

1. **Workers & Pages → Create → Worker**, Name `openmeru-mail-inbound`, dann **Deploy**.
2. **Edit code:** alles durch den Inhalt von [`cloudflare-email-worker.js`](https://github.com/WeslleyHarakawa/OpenMeru/blob/main/cloudflare-email-worker.js) ersetzen, dann **Deploy**.
3. **Settings → Variables and Secrets:**

   | Typ | Name | Wert |
   |---|---|---|
   | Text | `GMAIL` | `deinprojekt@gmail.com` |
   | Text | `INBOUND_URL` | `https://deinedomain.com/hooks/inbound` |
   | **Secret** | `INBOUND_SECRET` | derselbe Wert wie `INBOUND_SECRET` in `.env` |

### 4.3 Den Catch-all an den Worker leiten

Es gibt zwei Wege, Post an den Worker zu leiten; beide behalten eine Kopie von allem in Gmail.

- **Catch-all → Worker** (am einfachsten): Jede Adresse der Domain erreicht OpenMeru, neue Postfächer funktionieren sofort. Sinnvoll, wenn sonst nichts Post für diese Domain empfängt.
- **Eine Regel pro Postfach** (am sichersten, wenn die Domain schon anderswohin weiterleitet): Catch-all unverändert lassen und für jedes unter `/admin` angelegte Postfach eine Regel `name@deinedomain.com → Send to a Worker → openmeru-mail-inbound` hinzufügen. Adressen ohne Regel gehen weiter dorthin, wohin sie bisher gingen.


**Email Routing → Routing rules → Catch-all address → Edit**, dann einstellen:

- Action: **Send to a Worker**
- Destination: `openmeru-mail-inbound`
- **Enabled**: ein

Jetzt geht Post an *jede* Adresse `@deinedomain.com` an den Worker. Er kopiert sie nach Gmail und stellt sie dem passenden Postfach zu. Post an eine Adresse ohne Postfach bleibt nur in Gmail.

## Schritt 5: Testen

1. `https://deinedomain.com/admin` öffnen und mit dem angelegten Administrator anmelden. Ein Code kommt in deinem Gmail an.
2. Ein Postfach anlegen, z. B. `test@deinedomain.com`.
3. `https://deinedomain.com/mail` öffnen, mit diesem Postfach anmelden und eine Nachricht an dein Gmail und an dich selbst senden.
4. Aus Gmail antworten. Die Antwort sollte in Sekunden im Posteingang erscheinen, mit einer Kopie in Gmail.

Falls der Empfang scheitert, prüfe:

- **Workers → openmeru-mail-inbound → Logs**: `403` heißt, die Geheimnisse stimmen nicht überein.
- **Email Routing → Activity log.**
- `storage/logs/laravel.log` auf deinem Server.

---

## KI-Assistent

Jedes Postfach kann einen Assistenten bekommen, der E-Mails **schreibt, Antworten entwirft, verbessert, übersetzt und zusammenfasst**, im Editor und beim Lesen. Er ist aus, bis ein Administrator ihn unter **Admin → Einstellungen → KI-Assistent** einschaltet:

- **Eigener Schlüssel**: OpenAI, xAI (Grok) oder OpenRouter wählen und einen Schlüssel dieses Anbieters einfügen. Du zahlst direkt an den Anbieter; das Standardmodell ist im selben Formular änderbar.
- **Oryksa**: Oryksa-Konto anlegen, den OpenMeru-Schlüssel kopieren und hier einfügen. Die ersten 90 Interaktionen jeder Woche sind kostenlos, danach wird jede diesem Konto berechnet. Ein Anbieterschlüssel ist nicht nötig.

Der Schlüssel wird verschlüsselt in der Datenbank gespeichert und nie wieder angezeigt. An den Anbieter gehen nur die geöffnete Nachricht (Betreff, Absender und bis zu 6.000 Zeichen Text) und das Getippte, und nur wenn jemand eine Taste des Assistenten drückt. Im Hintergrund wird nichts gesendet.

Im Editor liest der Assistent nur den selbst geschriebenen Teil; das zitierte Original bleibt unberührt darunter. Die Taste **Zusammenfassen** setzt eine kurze Zusammenfassung über die Nachricht.

Für Proxys oder kompatible Gateways lassen sich die Adressen in `.env` ändern: `OPENMERU_AI_OPENAI_URL`, `OPENMERU_AI_XAI_URL`, `OPENMERU_AI_OPENROUTER_URL`.

## API-Token (Konnektoren wie Oryksa)

Wer ein Postfach besitzt, kann einem externen Werkzeug erlauben, die Post zu lesen und zu senden, ohne das Passwort zu teilen: **Einstellungen → Sicherheit → API-Token**. Dem Token einen Namen geben, einmal kopieren (er wird nur dann angezeigt) und in derselben Liste widerrufen, wenn er nicht mehr gebraucht wird. Die Liste zeigt, wann jeder Token zuletzt benutzt wurde.

Das Werkzeug sendet den Token als `Authorization: Bearer omk_…` an die Postfach-API, ohne Cookie und ohne CSRF-Token. Basis-URL ist deine Installation, z. B. `https://deinedomain.com` oder `https://deinedomain.com/mail`.

| Aufruf | Funktion |
|---|---|
| `GET /api/me` | Das Postfach: Name, Adresse, Signatur, Ordnerzähler |
| `GET /api/messages?folder=inbox&q=&page=1` | Nachrichten eines Ordners (`inbox`, `sent`, `drafts`, `starred`, `archive`, `spam`, `trash`), 50 pro Seite, mit `total`, `page`, `last_page` |
| `GET /api/messages/{id}` | Eine Nachricht mit `text_body`, `html_body` und `attachments[]` (jeweils mit `url`, die denselben Token annimmt) |
| `PATCH /api/messages/{id}` | `{"is_read": true}`, `{"is_starred": true}` oder `{"folder": "archive"}` |
| `DELETE /api/messages/{id}` | In den Papierkorb, oder endgültig löschen, was schon dort liegt |
| `POST /api/send` | `to`, `cc`, `bcc` (durch Kommas getrennt), `subject`, `body`, optional `body_html`, `reply_to_id` |
| `POST /api/drafts` | Dieselben Felder, als Entwurf gespeichert |
| `POST /api/ai` | Der Assistent, wenn er an ist: `{"task": "summarize", "message_id": 12}` oder `{"task": "write", "instruction": "…"}` |

Grenzen: 120 Anfragen pro Minute und Token. Ein falscher oder widerrufener Token erhält `401 invalid_token`; Kontoeinstellungen (Passwort, Zwei-Faktor, Token, Postfach löschen) antworten `403 token_scope` und bleiben der angemeldeten Person vorbehalten. Jeder Token gehört zu einem Postfach und kann, was dieses kann, behandle ihn also wie ein Passwort.

## Updates

Jede Installation fragt einmal täglich `https://openmeru.com/version` ab. Gibt es eine neuere Version, zeigt `/admin` einen Hinweis mit **Jetzt aktualisieren** (bei git-Checkouts: Datenbanksicherung, `git pull`, `composer install`, Migrationen, Caches, mit Protokoll am Bildschirm) und für alles andere den Einzeiler.

Dieselbe Zeile, die installiert, aktualisiert auch. Als Benutzer der Website ausführen:

```bash
curl -fsSL https://openmeru.com/install | bash
```

Sie holt den neuesten Code, führt `composer install` aus, migriert die Datenbank und baut die Caches neu. `.env` und Einstellungen bleiben erhalten. Von Hand:

```bash
cd ~/openmeru-app
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## Befehle

| Befehl | Funktion |
|---|---|
| `php artisan openmeru:install` | Interaktive Einrichtung: `.env`, Schlüssel, Datenbank, Domain, Administrator, SMTP, Caches. Kann erneut laufen |
| `php artisan openmeru:domain example.com` | Setzt die Domain der Postfächer (`.env` und Texte) |
| `php artisan openmeru:admin email "Name"` | Legt ein Administrator-Postfach an oder setzt es zurück; fragt das Passwort verdeckt ab (auch als drittes Argument möglich) |
| `php artisan openmeru:smtp host port login - from` | Speichert das SMTP-Relay (Brevo); `-` fragt den Schlüssel verdeckt ab |

## Sicherheitshinweise

- `/hooks/inbound` weist jede Anfrage ohne den richtigen Header `X-OpenMeru-Secret` ab.
- Die Admin-Anmeldung verlangt das Passwort **und** einen Einmalcode an `ADMIN_OTP_EMAIL`.
- SMTP- und API-Schlüssel sind mit `APP_KEY` verschlüsselt. Sichere deine `.env`.
- `.env` niemals committen.

## Lizenz

MIT © Weslley Harakawa

## Über den Autor

**Weslley Harakawa** ist Software-Unternehmer mit Sitz in Portugal (W8 Atlantic). Er hat OpenMeru geschaffen, einen quelloffenen Webmail-Dienst, der E-Mail ohne eigenen Mailserver sendet und empfängt, und arbeitet selbst an Produkt und Entwicklung mit.

- LinkedIn: <https://www.linkedin.com/in/weslleyharakawa>
- GitHub: <https://github.com/WeslleyHarakawa>

Wenn dir OpenMeru nützt, kannst du [einen Kaffee spendieren](https://buymeacoffee.com/weslleyharakawa). ☕
