<p align="center">
  <a href="../../README.md">English</a> ·
  <a href="pt_BR.md">Português (BR)</a> ·
  <a href="pt.md">Português (PT)</a> ·
  <a href="es.md">Español</a> ·
  <a href="fr.md">Français</a> ·
  <a href="de.md">Deutsch</a> ·
  <a href="it.md">Italiano</a> ·
  <b>Nederlands</b> ·
  <a href="ru.md">Русский</a> ·
  <a href="zh.md">中文</a>
</p>

# OpenMeru Mail

Opensource webmail voor je eigen domein. Maak mailboxen als `jij@jouwdomein.com` aan in een beheerpaneel, verstuur via **Brevo**, ontvang via **Cloudflare Email Routing** en bewaar een kopie van elk bericht in **Gmail**.

- Beheerpaneel op `/admin` (mailboxen aanmaken, zoeken, openen en verwijderen, met een 6-cijferige inlogcode per e-mail)
- Webmail op de hoofdmap van je domein, waar elke mailbox alleen zijn eigen post ziet
- Teksteditor met opmaak, bijlagen, Cc/Bcc, concepten, sterren, spam, prullenbak en zoeken
- Tweestapsverificatie (TOTP), pushmeldingen, profielfoto, handtekening en automatisch doorsturen
- Je eigen naam, logo, icoon en kleuren op elk scherm; werkt zichzelf bij via openmeru.com
- 10 talen: English, Português (BR en PT), Español, Français, Deutsch, Italiano, Nederlands, Русский en 中文
- Licht en donker thema, gemaakt voor mobiel

Website: <https://openmeru.com>. Live demo (alleen lezen): [mailbox](https://demo.openmeru.com) en [beheer](https://demo.openmeru.com/admin).

---

## Installeren met een AI-agent (MCP)

openmeru.com is ook een **Model Context Protocol**-server. Koppel een AI-programmeeragent en vraag hem OpenMeru op je server te installeren, in te stellen of te repareren. De agent voert de opdrachten uit; de MCP-server kent het product: de exacte opties van de installer, de stappen bij Cloudflare en Brevo, de DNS-records en de oplossingen voor veelvoorkomende fouten.

- Adres: `https://openmeru.com/mcp`
- Transport: Streamable HTTP (stateless, JSON-RPC 2.0 via POST). Geen API-sleutel, geen account, niets te installeren aan jouw kant.
- Protocolversie: `2025-03-26`. Mogelijkheden: alleen tools (geen resources of prompts).

### Je agent koppelen

| Client | Hoe |
|---|---|
| Codex | `codex mcp add openmeru --url https://openmeru.com/mcp` |
| Cursor | voeg toe aan `~/.cursor/mcp.json`: `{"mcpServers":{"openmeru":{"url":"https://openmeru.com/mcp"}}}` |
| Windsurf, Zed, andere | elke client die HTTP-MCP-servers ondersteunt: URL `https://openmeru.com/mcp`, zonder aanmelding |

Draai de agent **op de server waar OpenMeru komt te staan** (log via SSH in als de gebruiker van de site en start hem daar), zodat hij de installatieopdrachten zelf kan uitvoeren. Vanaf je laptop werkt ook, als de agent de server via SSH kan bereiken.

### Wat je zegt

> Installeer OpenMeru op deze server voor het domein **jouwdomein.com**. De beheerder is **admin@jouwdomein.com** en de Gmail voor de catch-all-kopie is **jouwproject@gmail.com**. De server draait CloudPanel.

Dit werkt ook: *"Werk OpenMeru bij"*, *"Er komt geen mail binnen, zoek uit waarom"*, *"Zet het verzenden om naar SMTP2GO"*, *"Geef me de DNS-records voor jouwdomein.com"*, *"Stel de Cloudflare Worker in"*.

### Tools

| Tool | Wat het teruggeeft | Argumenten |
|---|---|---|
| `openmeru_overview` | Wat OpenMeru is, wat nodig is, hoe de onderdelen samenwerken en hoe de installatie verloopt. De agent leest dit eerst. | – |
| `openmeru_version` | Nieuwste versie, repository, pakket (tar.gz), installer en versieadres. | – |
| `openmeru_install_plan` | De stappen op volgorde en de exacte opdrachten voor een domein: database, installer in één regel met alle opties, document root, HTTPS, verzenden, ontvangen, testen, updates. | `domain`*, `otp_email`*, `admin_email`*, `url`, `admin_name`, `db_name`, `db_user`, `panel` (`cloudpanel` of `plain`), `install_dir` |
| `openmeru_cloudflare_worker` | De broncode van de Email Worker en de stappen bij Cloudflare: Email Routing, bestemmingsadres, Worker-variabelen (`GMAIL`, `INBOUND_URL`, `INBOUND_SECRET`), routeringsregel. | `domain`*, `url`, `gmail` |
| `openmeru_dns_records` | MX, de ene samengevoegde SPF (Cloudflare + verzenddienst), DKIM, DMARC, het record van de site en de instelling van afzender en SMTP-sleutel bij Brevo. | `domain`*, `provider` (`brevo`, `smtp2go`, `mailgun`, `postmark`, `sendgrid`, `ses`, `resend`, `custom`) |
| `openmeru_commands` | De artisan-opdrachten van een installatie (`openmeru:install`, `openmeru:admin`, `openmeru:smtp`, `openmeru:domain`, `openmeru:update`, cache-opdrachten) en hun opties. | – |
| `openmeru_troubleshoot` | Bekende fouten en oplossingen: mail komt niet aan, 403 van de Worker, beheerderscode niet ontvangen, update mislukt (git / composer HOME / lokale wijzigingen), uploads geweigerd, buitengesloten door 2FA, rechten, te oude PHP, SPF, projectpagina's op een installatie. | `symptom` (vrije tekst; leeg geeft alles) |

\* verplicht

### Geheimen

De MCP-server ziet nooit je server, database of wachtwoorden: hij antwoordt alleen met tekst. Geheimen (databasewachtwoord, beheerderswachtwoord, SMTP-sleutel, `INBOUND_SECRET`) typ je onzichtbaar in bij de vragen van de installer, op je eigen server, en de instructies van de server vragen de agent ze nergens te tonen of op te slaan behalve in de `.env` die de installer schrijft. Controleer wat je agent uitvoert, zoals bij elke agent.

### Zelf proberen

```bash
curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'

curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"openmeru_dns_records","arguments":{"domain":"yourdomain.com"}}}'
```

Een `GET https://openmeru.com/mcp` antwoordt met 405 en een JSON-beschrijving van de server met de koppelopdrachten. Alleen openmeru.com biedt het MCP-adres; je eigen installatie niet.

## Eigen toevoegingen aan de site

Alles wat je op je startpagina (zoals openmeru.com) wilt en niet bij het product hoort (een chat, statistieken) zet je in `resources/views/partials/landing-extra.blade.php`. Het bestand wordt door git genegeerd en onderaan de pagina ingevoegd, dus updates overschrijven het nooit en zien het niet als lokale wijziging.

## Hoe het werkt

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

Je beheert geen mailserver (geen Postfix, geen IMAP, geen poort 25). Brevo bezorgt wat je verstuurt. Cloudflare neemt binnenkomende mail aan en geeft die aan een kleine Worker. De Worker stuurt een kopie naar je Gmail en levert het originele bericht af bij je server.

## Wat je nodig hebt

| | |
|---|---|
| Een server | Een Linux-VPS met **PHP 8.5**, **MySQL 8 / MariaDB 10.6+**, **Composer** en nginx of Apache. [CloudPanel](https://www.cloudpanel.io) maakt het makkelijk. |
| Een domein | De DNS moet bij **Cloudflare** staan (het gratis abonnement is genoeg). |
| Een Brevo-account | Gratis: 300 e-mails per dag. <https://www.brevo.com> |
| Een Gmail-account | Ontvangt een kopie van elk binnenkomend bericht (de catch-all-kopie) en de inlogcodes van de beheerder. Maak er een speciaal voor aan, bijvoorbeeld `jouwproject@gmail.com`. |

PHP-extensies: `pdo_mysql`, `mbstring`, `openssl`, `sodium`, `gmp` of `bcmath`, `dom`, `fileinfo`, `curl`, `intl`.

---

## Stap 1: Gmail voor de catch-all

1. Maak een Gmail-account voor het project, bijvoorbeeld `jouwproject@gmail.com`.
2. Je gebruikt het twee keer:
   - als **bestemmingsadres bij Cloudflare**, dat een kopie krijgt van elk bericht aan een willekeurig adres op je domein;
   - als **`ADMIN_OTP_EMAIL`**, dat de 6-cijferige code krijgt telkens als iemand inlogt op `/admin`.

Ook als je server uitvalt, gaat er geen mail verloren: alles staat in Gmail.

## Stap 2: De app op je server installeren

Maak eerst een MySQL-database en gebruiker aan (CloudPanel: **Databases → Add Database**) en houd naam, gebruiker en wachtwoord bij de hand.

Log daarna via SSH in **als de gebruiker van de site** (niet als root) en voer uit:

```bash
curl -fsSL https://openmeru.com/install | bash
```

De installer:

1. controleert PHP 8.5, de extensies, Composer en git;
2. kloont de app naar `~/openmeru-app` (met `--dir` te wijzigen) en voert `composer install` uit;
3. start `php artisan openmeru:install`, dat vraagt om je domein, de openbare URL, de Gmail voor de inlogcodes, de database en de eerste beheerder. Wachtwoorden typ je onzichtbaar en gaan nooit via de opdrachtregel;
4. maakt `APP_KEY`, `INBOUND_SECRET` en de pushsleutels aan, maakt de tabellen, bewaart de SMTP-relay van Brevo als je de sleutel bij de hand hebt, bouwt de caches en toont wat er bij Cloudflare nog moet gebeuren.

Hetzelfde met de hand (een verse kloon heeft nog geen beschrijfbare mappen, maak die eerst):

```bash
git clone https://github.com/WeslleyHarakawa/OpenMeru.git openmeru-app
cd openmeru-app
mkdir -p storage/app/private storage/app/public storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache   # and chown them to the web server user if it is not you
composer install --no-dev --optimize-autoloader
php artisan openmeru:install
```

Zonder die mappen antwoordt de app met 500 ("Please provide a valid cache path").

`openmeru:install` kun je altijd opnieuw uitvoeren: wat al is ingesteld blijft, en er wordt alleen gevraagd wat ontbreekt. Elk antwoord kan ook als optie (`--domain`, `--url`, `--otp-email`, `--db-name`, `--db-user`, `--admin-email`, …; zie `php artisan openmeru:install --help`), behalve wachtwoorden.

### Laat de webserver naar `public_root` wijzen

De openbare bestanden staan in `public_root/` (niet `public/`). Stel de document root van de site in op `~/openmeru-app/public_root`.

Bij CloudPanel staat de app meestal in de map van de site (`~/htdocs/jouwdomein.com/openmeru-app`): ga naar **Settings → Root Directory** van de site en vul `jouwdomein.com/openmeru-app/public_root` in. Er hoeft niets gekopieerd te worden, nu niet en na updates niet.

#### In een map van een bestaande site (`https://jouwdomein.com/mail`)

OpenMeru kan ook naast een andere site staan, in een submap. Alle links, bestanden en formulieren volgen de map; niets is vastgezet op de hoofdmap van het domein.

1. Installeer zoals gewoonlijk, met de URL inclusief map: `--url=https://jouwdomein.com/mail` (of geef dat op in `openmeru:install`; het is `APP_URL` in `.env`).
2. Zet `public_root` in die map van de site: een symlink is genoeg — `ln -s ~/openmeru-app/public_root ~/htdocs/jouwdomein.com/mail`.
3. Laat de webserver de map naar zijn eigen `index.php` sturen. CloudPanel/nginx: de site → **Vhost** → voeg binnen het `server`-blok toe

   ```nginx
   location /mail {
       try_files $uri $uri/ /mail/index.php?$query_string;
   }
   ```

   Apache: de meegeleverde `public_root/.htaccess` doet dit al (`AllowOverride All` nodig).
4. De `INBOUND_URL` van de Cloudflare Worker wordt dan `https://jouwdomein.com/mail/hooks/inbound`; de installer toont die.

De mapnaam kies je zelf (`/mail`, `/webmail`, `/post`…). De presentatie- en demopagina's verschijnen nooit op een installatie, welke map het ook is.

nginx heeft de gebruikelijke Laravel-regel `try_files $uri $uri/ /index.php?$query_string;` en HTTPS nodig. Het gratis Let's Encrypt-certificaat van CloudPanel werkt, de proxy van Cloudflare ook.

Open `https://jouwdomein.com/` en je ziet de inlogpagina: op een installatie **is** de webmail de hoofdmap van de site (`/mail`, `/webmail` en `/email` verwijzen daarheen). Alleen openmeru.com houdt daar de projectpagina.

**Doe stap 3 (Brevo) voordat je `/admin` opent.** Inloggen op `/admin` verstuurt een 6-cijferige code per e-mail, en e-mail werkt pas als de Brevo-relay is opgeslagen. Een mailbox kan altijd op de hoofdmap inloggen met alleen e-mail en wachtwoord.

## Stap 3: Brevo, om te verzenden

1. Maak een account op <https://www.brevo.com>.
2. **Senders, Domains & Dedicated IPs → Domains → Add a domain** en vul `jouwdomein.com` in.
3. Brevo toont DNS-records: een Brevo-code (TXT), DKIM (TXT of CNAME) en DMARC (TXT). Voeg ze toe in **Cloudflare → DNS → Records**. Kies **DNS only** (grijze wolk) bij CNAME's. Klik in Brevo op **Verify**.
4. **SPF:** je domein mag maar **één** SPF-record hebben. Voeg die van Cloudflare en Brevo samen:

   ```
   v=spf1 include:_spf.mx.cloudflare.net include:spf.brevo.com ~all
   ```

5. **Senders → Add a sender:** `hello@jouwdomein.com`.
6. **SMTP & API → SMTP → Generate a new SMTP key.** Kopieer de **login** (zoiets als `xxxx@smtp-brevo.com`) en de **sleutel**.
7. Sla ze op in OpenMeru, onder **`/admin` → Instellingen → SMTP** of via de opdrachtregel:

   ```bash
   php artisan openmeru:smtp smtp-relay.brevo.com 587 'your-login@smtp-brevo.com' 'your-smtp-key' hello@yourdomain.com
   ```

   Het SMTP-wachtwoord wordt versleuteld in de database bewaard. Het komt nooit in `.env` of git.

Brevo accepteert alleen afzenders van een geverifieerd domein, dus elke mailbox verstuurt als `gebruiker@jouwdomein.com`.

## Stap 4: Cloudflare, om te ontvangen

### 4.1 Email Routing aanzetten

1. Open in Cloudflare je domein en ga naar **Email → Email Routing → Get started / Enable**.
2. Laat Cloudflare zijn **MX**-records (`route1/2/3.mx.cloudflare.net`) en het SPF-record toevoegen. Voeg de SPF samen zoals in stap 3.4.
3. **Destination addresses → Add destination address:** je Gmail (`jouwproject@gmail.com`). Open de verificatiemail in Gmail en bevestig.

### 4.2 De Email Worker maken

1. **Workers & Pages → Create → Worker**, noem hem `openmeru-mail-inbound`, dan **Deploy**.
2. **Edit code:** vervang alles door de inhoud van [`cloudflare-email-worker.js`](https://github.com/WeslleyHarakawa/OpenMeru/blob/main/cloudflare-email-worker.js), dan **Deploy**.
3. **Settings → Variables and Secrets:**

   | Type | Naam | Waarde |
   |---|---|---|
   | Tekst | `GMAIL` | `jouwproject@gmail.com` |
   | Tekst | `INBOUND_URL` | `https://jouwdomein.com/hooks/inbound` |
   | **Secret** | `INBOUND_SECRET` | dezelfde waarde als `INBOUND_SECRET` in `.env` |

### 4.3 De catch-all naar de Worker sturen

Je kunt mail op twee manieren naar de Worker sturen; beide bewaren een kopie van alles in Gmail.

- **Catch-all → Worker** (het eenvoudigst): elk adres op het domein komt bij OpenMeru en nieuwe mailboxen werken meteen. Gebruik dit als niets anders mail op dit domein ontvangt.
- **Eén regel per mailbox** (het veiligst als het domein al mail ergens anders heen stuurt): laat de catch-all zoals hij is en voeg voor elke mailbox uit `/admin` een regel `naam@jouwdomein.com → Send to a Worker → openmeru-mail-inbound` toe. Adressen zonder regel blijven gaan waar ze heen gingen.


**Email Routing → Routing rules → Catch-all address → Edit** en stel in:

- Action: **Send to a Worker**
- Destination: `openmeru-mail-inbound`
- **Enabled**: aan

Mail aan *elk* adres `@jouwdomein.com` gaat nu naar de Worker. Die kopieert het naar Gmail en bezorgt het in de juiste mailbox. Mail aan een adres zonder mailbox blijft alleen in Gmail.

## Stap 5: Testen

1. Open `https://jouwdomein.com/admin` en log in met de aangemaakte beheerder. Er komt een code in je Gmail.
2. Maak een mailbox, bijvoorbeeld `test@jouwdomein.com`.
3. Open `https://jouwdomein.com/mail`, log in met die mailbox en stuur een bericht naar je Gmail en naar jezelf.
4. Antwoord vanuit Gmail. Het antwoord hoort binnen enkele seconden in de inbox te staan, met een kopie in Gmail.

Als ontvangen mislukt, controleer:

- **Workers → openmeru-mail-inbound → Logs**: een `403` betekent dat de geheimen niet overeenkomen.
- **Email Routing → Activity log.**
- `storage/logs/laravel.log` op je server.

---

## AI-assistent

Elke mailbox kan een assistent krijgen die mail **schrijft, antwoorden opstelt, verbetert, vertaalt en samenvat**, in de editor en bij het lezen. Hij staat uit tot een beheerder hem aanzet onder **Admin → Instellingen → AI-assistent**:

- **Je eigen sleutel**: kies OpenAI, xAI (Grok) of OpenRouter en plak een sleutel van die aanbieder. Je betaalt de aanbieder direct; het standaardmodel wijzig je in hetzelfde formulier.
- **Oryksa**: maak een Oryksa-account, kopieer de OpenMeru-sleutel en plak die hier. De eerste 90 interacties per week zijn gratis, daarna wordt elke interactie op dat account berekend. Een sleutel van een aanbieder is niet nodig.

De sleutel wordt versleuteld in de database bewaard en nooit meer getoond. Alleen het geopende bericht (onderwerp, afzender en maximaal 6.000 tekens tekst) en wat de gebruiker typte gaan naar de aanbieder, en alleen als iemand op een knop van de assistent drukt. Er wordt niets op de achtergrond verstuurd.

In de editor leest de assistent alleen wat de gebruiker schreef; het geciteerde origineel blijft ongewijzigd eronder. De knop **Samenvatten** zet een korte samenvatting boven het bericht.

Voor proxy's of compatibele gateways wijzig je de adressen in `.env`: `OPENMERU_AI_OPENAI_URL`, `OPENMERU_AI_XAI_URL`, `OPENMERU_AI_OPENROUTER_URL`.

## API-tokens (connectoren zoals Oryksa)

De eigenaar van een mailbox kan een extern hulpmiddel zijn mail laten lezen en versturen zonder het wachtwoord te delen: **Instellingen → Beveiliging → API-tokens**. Geef het token een naam, kopieer het één keer (het wordt alleen dan getoond) en trek het in dezelfde lijst in als het niet meer nodig is. De lijst toont wanneer elk token voor het laatst is gebruikt.

Het hulpmiddel stuurt het token als `Authorization: Bearer omk_…` naar de mailbox-API, zonder cookie en zonder CSRF-token. De basis-URL is je installatie, bijvoorbeeld `https://jouwdomein.com` of `https://jouwdomein.com/mail`.

| Aanroep | Wat het doet |
|---|---|
| `GET /api/me` | De mailbox: naam, adres, handtekening, aantallen per map |
| `GET /api/messages?folder=inbox&q=&page=1` | Berichten van een map (`inbox`, `sent`, `drafts`, `starred`, `archive`, `spam`, `trash`), 50 per pagina, met `total`, `page`, `last_page` |
| `GET /api/messages/{id}` | Eén bericht met `text_body`, `html_body` en `attachments[]` (elk met een `url` die hetzelfde token accepteert) |
| `PATCH /api/messages/{id}` | `{"is_read": true}`, `{"is_starred": true}` of `{"folder": "archive"}` |
| `DELETE /api/messages/{id}` | Verplaatst naar de prullenbak, of verwijdert een bericht dat daar al staat |
| `POST /api/send` | `to`, `cc`, `bcc` (gescheiden door komma's), `subject`, `body`, optioneel `body_html`, `reply_to_id` |
| `POST /api/drafts` | Dezelfde velden, opgeslagen als concept |
| `POST /api/ai` | De assistent, als die aan staat: `{"task": "summarize", "message_id": 12}` of `{"task": "write", "instruction": "…"}` |

Limieten: 120 verzoeken per minuut per token. Een fout of ingetrokken token krijgt `401 invalid_token`; accountinstellingen (wachtwoord, tweestaps, tokens, mailbox verwijderen) antwoorden `403 token_scope` en blijven voor de ingelogde eigenaar. Elk token hoort bij één mailbox en kan wat die mailbox kan, behandel het dus als een wachtwoord.

## Updates

Elke installatie vraagt eenmaal per dag `https://openmeru.com/version` op. Is er een nieuwere versie, dan toont `/admin` een melding met **Nu bijwerken** (bij git-checkouts: databaseback-up, `git pull`, `composer install`, migraties, caches, met het logboek op het scherm) en voor de rest de opdracht in één regel.

Dezelfde regel die installeert, werkt ook bij. Voer hem uit als de gebruiker van de site:

```bash
curl -fsSL https://openmeru.com/install | bash
```

Hij haalt de nieuwste code op, voert `composer install` uit, migreert de database en bouwt de caches opnieuw. `.env` en je instellingen blijven behouden. Met de hand:

```bash
cd ~/openmeru-app
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## Opdrachten

| Opdracht | Wat het doet |
|---|---|
| `php artisan openmeru:install` | Interactieve installatie: `.env`, sleutels, database, domein, beheerder, SMTP, caches. Kan opnieuw |
| `php artisan openmeru:domain example.com` | Stelt het domein van de mailboxen in (`.env` en teksten) |
| `php artisan openmeru:admin email "Naam"` | Maakt of herstelt een beheerdersmailbox; vraagt het wachtwoord onzichtbaar (kan ook als derde argument) |
| `php artisan openmeru:smtp host port login - from` | Bewaart de SMTP-relay (Brevo); `-` vraagt de sleutel onzichtbaar |

## Beveiliging

- `/hooks/inbound` weigert elk verzoek zonder de juiste header `X-OpenMeru-Secret`.
- Inloggen als beheerder vraagt het wachtwoord **en** een eenmalige code naar `ADMIN_OTP_EMAIL`.
- SMTP- en API-sleutels zijn versleuteld met `APP_KEY`. Maak een back-up van je `.env`.
- Zet `.env` nooit in git.

## Licentie

MIT © Weslley Harakawa

## Over de auteur

**Weslley Harakawa** is een softwareondernemer in Portugal (W8 Atlantic). Hij maakte OpenMeru, een opensource webmail die e-mail verstuurt en ontvangt zonder eigen mailserver, en werkt zelf mee aan product en techniek.

- LinkedIn: <https://www.linkedin.com/in/weslleyharakawa>
- GitHub: <https://github.com/WeslleyHarakawa>

Heb je iets aan OpenMeru, dan kun je [op een koffie trakteren](https://buymeacoffee.com/weslleyharakawa). ☕
