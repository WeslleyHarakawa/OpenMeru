<p align="center">
  <a href="../../README.md">English</a> ·
  <a href="pt_BR.md">Português (BR)</a> ·
  <a href="pt.md">Português (PT)</a> ·
  <a href="es.md">Español</a> ·
  <a href="fr.md">Français</a> ·
  <a href="de.md">Deutsch</a> ·
  <b>Italiano</b> ·
  <a href="nl.md">Nederlands</a> ·
  <a href="ru.md">Русский</a> ·
  <a href="zh.md">中文</a>
</p>

# OpenMeru Mail

Webmail open source per il tuo dominio. Crea caselle `tu@tuodominio.com` da un pannello di amministrazione, invia con **Brevo**, ricevi con **Cloudflare Email Routing** e conserva una copia di ogni messaggio in **Gmail**.

- Pannello di amministrazione su `/admin` (creare, cercare, aprire ed eliminare caselle, con un codice di accesso di 6 cifre inviato per e-mail)
- Webmail alla radice del dominio, dove ogni casella vede solo la propria posta
- Editor di testo formattato, allegati, Cc/Ccn, bozze, speciali, spam, cestino e ricerca
- Verifica in due passaggi (TOTP), notifiche push, foto del profilo, firma e inoltro automatico
- Il tuo nome, logo, icona e colori in tutte le schermate; si aggiorna da solo da openmeru.com
- 10 lingue: English, Português (BR e PT), Español, Français, Deutsch, Italiano, Nederlands, Русский e 中文
- Temi chiaro e scuro, pensato per il cellulare

Sito: <https://openmeru.com>. Demo dal vivo (sola lettura): [casella](https://demo.openmeru.com) e [amministrazione](https://demo.openmeru.com/admin).

---

## Installare con un agente IA (MCP)

openmeru.com è anche un server **Model Context Protocol**. Collega un agente di programmazione IA e chiedigli di installare, configurare o riparare OpenMeru sul tuo server. L'agente esegue i comandi; il server MCP conosce il prodotto: le opzioni esatte dell'installatore, i passaggi su Cloudflare e Brevo, i record DNS e le soluzioni ai guasti più comuni.

- Indirizzo: `https://openmeru.com/mcp`
- Trasporto: Streamable HTTP (senza stato, JSON-RPC 2.0 via POST). Nessuna chiave API, nessun account, niente da installare da parte tua.
- Versione del protocollo: `2025-03-26`. Funzionalità: solo strumenti (niente resources né prompts).

### Collega il tuo agente

| Client | Come |
|---|---|
| Codex | `codex mcp add openmeru --url https://openmeru.com/mcp` |
| Cursor | aggiungi in `~/.cursor/mcp.json`: `{"mcpServers":{"openmeru":{"url":"https://openmeru.com/mcp"}}}` |
| Windsurf, Zed, altri | qualsiasi client che supporti server MCP via HTTP: URL `https://openmeru.com/mcp`, senza autenticazione |

Esegui l'agente **sul server dove vivrà OpenMeru** (entra in SSH con l'utente del sito e avvialo lì), così esegue da sé i comandi di installazione. Funziona anche dal tuo portatile se l'agente raggiunge il server in SSH.

### Cosa dirgli

> Installa OpenMeru su questo server per il dominio **tuodominio.com**. L'amministratore è **admin@tuodominio.com** e il Gmail per la copia catch-all è **tuoprogetto@gmail.com**. Il server usa CloudPanel.

Funziona anche: *"Aggiorna OpenMeru"*, *"La posta non arriva, controlla perché"*, *"Passa l'invio a SMTP2GO"*, *"Dammi i record DNS di tuodominio.com"*, *"Configura il Worker di Cloudflare"*.

### Strumenti

| Strumento | Cosa restituisce | Argomenti |
|---|---|---|
| `openmeru_overview` | Cos'è OpenMeru, cosa serve, come si incastrano le parti, il flusso di installazione. L'agente lo legge per primo. | – |
| `openmeru_version` | Ultima versione, repository, pacchetto (tar.gz), installatore e indirizzo delle versioni. | – |
| `openmeru_install_plan` | I passaggi in ordine e i comandi esatti per un dominio: database, installatore in una riga con tutte le opzioni, document root, HTTPS, invio, ricezione, prova, aggiornamenti. | `domain`*, `otp_email`*, `admin_email`*, `url`, `admin_name`, `db_name`, `db_user`, `panel` (`cloudpanel` o `plain`), `install_dir` |
| `openmeru_cloudflare_worker` | Il codice dell'Email Worker e i passaggi su Cloudflare: Email Routing, indirizzo di destinazione, variabili del Worker (`GMAIL`, `INBOUND_URL`, `INBOUND_SECRET`), regola di instradamento. | `domain`*, `url`, `gmail` |
| `openmeru_dns_records` | MX, l'unico SPF unito (Cloudflare + invio), DKIM, DMARC, il record del sito e la configurazione di mittente e chiave SMTP su Brevo. | `domain`*, `provider` (`brevo`, `smtp2go`, `mailgun`, `postmark`, `sendgrid`, `ses`, `resend`, `custom`) |
| `openmeru_commands` | I comandi artisan di un'installazione (`openmeru:install`, `openmeru:admin`, `openmeru:smtp`, `openmeru:domain`, `openmeru:update`, comandi di cache) e le loro opzioni. | – |
| `openmeru_troubleshoot` | Guasti noti e soluzioni: posta che non arriva, 403 dal Worker, codice amministratore non ricevuto, aggiornamento fallito (git / HOME di composer / modifiche locali), caricamenti rifiutati, blocco 2FA, permessi, PHP troppo vecchio, SPF, pagine del progetto visibili su un'installazione. | `symptom` (testo libero; vuoto restituisce tutto) |

\* obbligatorio

### Segreti

Il server MCP non vede mai il tuo server, il database o le password: risponde solo con testo. I segreti (password del database, dell'amministratore, chiave SMTP, `INBOUND_SECRET`) si digitano senza essere mostrati nelle domande dell'installatore, sul tuo server, e le istruzioni del server chiedono all'agente di non stamparli né salvarli altrove che nel `.env` scritto dall'installatore. Controlla cosa esegue il tuo agente, come con qualsiasi agente.

### Provalo a mano

```bash
curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'

curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"openmeru_dns_records","arguments":{"domain":"yourdomain.com"}}}'
```

Un `GET https://openmeru.com/mcp` risponde 405 con una descrizione JSON del server e i comandi di collegamento. Solo openmeru.com offre l'indirizzo MCP; la tua installazione non lo espone.

## Aggiunte locali del sito

Tutto ciò che vuoi sulla tua pagina iniziale (in stile openmeru.com) e che non fa parte del prodotto (una chat, le statistiche) va in `resources/views/partials/landing-extra.blade.php`. Il file è ignorato da git e incluso in fondo alla pagina, quindi gli aggiornamenti non lo sovrascrivono mai né lo vedono come modifica locale.

## Come funziona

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

Non gestisci un server di posta (niente Postfix, niente IMAP, niente porta 25). Brevo consegna quello che invii. Cloudflare accetta quello che arriva e lo passa a un piccolo Worker. Il Worker manda una copia al tuo Gmail e inoltra il messaggio originale al tuo server.

## Cosa ti serve

| | |
|---|---|
| Un server | Qualsiasi VPS Linux con **PHP 8.5**, **MySQL 8 / MariaDB 10.6+**, **Composer** e nginx o Apache. [CloudPanel](https://www.cloudpanel.io) semplifica tutto. |
| Un dominio | Il DNS deve essere gestito da **Cloudflare** (basta il piano gratuito). |
| Un account Brevo | Piano gratuito: 300 e-mail al giorno. <https://www.brevo.com> |
| Un account Gmail | Riceve una copia di ogni messaggio in arrivo (la copia catch-all) e i codici di accesso dell'amministratore. Creane uno apposta, per esempio `tuoprogetto@gmail.com`. |

Estensioni PHP: `pdo_mysql`, `mbstring`, `openssl`, `sodium`, `gmp` o `bcmath`, `dom`, `fileinfo`, `curl`, `intl`.

---

## Passo 1: Gmail per il catch-all

1. Crea un account Gmail per il progetto, per esempio `tuoprogetto@gmail.com`.
2. Lo userai due volte:
   - come **indirizzo di destinazione su Cloudflare**, che riceve una copia di ogni messaggio inviato a qualsiasi indirizzo del tuo dominio;
   - come **`ADMIN_OTP_EMAIL`**, che riceve il codice di 6 cifre ogni volta che qualcuno accede a `/admin`.

Anche se il server è fuori uso, nessuna mail va persa: è tutto in Gmail.

## Passo 2: Installa l'applicazione sul server

Crea prima un database MySQL e un utente (CloudPanel: **Databases → Add Database**) e tieni a portata nome, utente e password.

Poi accedi in SSH **con l'utente del sito** (non root) ed esegui:

```bash
curl -fsSL https://openmeru.com/install | bash
```

L'installatore:

1. controlla PHP 8.5, le estensioni, Composer e git;
2. clona l'applicazione in `~/openmeru-app` (`--dir` per cambiarlo) ed esegue `composer install`;
3. avvia `php artisan openmeru:install`, che chiede dominio, URL pubblico, Gmail per i codici di accesso, database e primo amministratore. Le password si digitano senza essere mostrate e non passano mai sulla riga di comando;
4. genera `APP_KEY`, `INBOUND_SECRET` e le chiavi push, crea le tabelle, salva il relay SMTP di Brevo se hai la chiave a portata, costruisce le cache e mostra cosa resta da fare in Cloudflare.

La stessa cosa a mano (un clone nuovo non ha ancora le cartelle scrivibili, quindi creale prima):

```bash
git clone https://github.com/WeslleyHarakawa/OpenMeru.git openmeru-app
cd openmeru-app
mkdir -p storage/app/private storage/app/public storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache   # and chown them to the web server user if it is not you
composer install --no-dev --optimize-autoloader
php artisan openmeru:install
```

Senza quelle cartelle l'applicazione risponde 500 ("Please provide a valid cache path").

`openmeru:install` si può rieseguire in qualsiasi momento: conserva ciò che è già impostato e chiede solo ciò che manca. Ogni risposta si può anche passare come opzione (`--domain`, `--url`, `--otp-email`, `--db-name`, `--db-user`, `--admin-email`, …; vedi `php artisan openmeru:install --help`), tranne le password.

### Punta il server web su `public_root`

I file pubblici stanno in `public_root/` (non `public/`). Imposta la document root del sito su `~/openmeru-app/public_root`.

Su CloudPanel l'applicazione di solito è dentro la cartella del sito (`~/htdocs/tuodominio.com/openmeru-app`): vai in **Settings → Root Directory** del sito e imposta `tuodominio.com/openmeru-app/public_root`. Non c'è niente da copiare, né ora né dopo gli aggiornamenti.

#### In una cartella di un sito esistente (`https://tuodominio.com/mail`)

OpenMeru può anche convivere con un altro sito, in un sottopercorso. Tutti i link, le risorse e i moduli seguono la cartella; nulla è legato alla radice del dominio.

1. Installa come sempre, con l'URL che include la cartella: `--url=https://tuodominio.com/mail` (o rispondi in `openmeru:install`; è `APP_URL` in `.env`).
2. Metti `public_root` in quella cartella del sito: basta un link simbolico — `ln -s ~/openmeru-app/public_root ~/htdocs/tuodominio.com/mail`.
3. Di' al server web di instradare la cartella al proprio `index.php`. CloudPanel/nginx: il sito → **Vhost** → dentro il blocco `server` aggiungi

   ```nginx
   location /mail {
       try_files $uri $uri/ /mail/index.php?$query_string;
   }
   ```

   Apache: il `public_root/.htaccess` incluso lo fa già (serve `AllowOverride All`).
4. L'`INBOUND_URL` del Worker di Cloudflare diventa `https://tuodominio.com/mail/hooks/inbound`; l'installatore lo mostra.

Il nome della cartella lo scegli tu (`/mail`, `/webmail`, `/posta`…). Le pagine di presentazione e demo non compaiono mai su un'installazione, qualunque sia la cartella.

nginx richiede la solita regola di Laravel, `try_files $uri $uri/ /index.php?$query_string;`, e HTTPS. Il certificato gratuito Let's Encrypt di CloudPanel va bene, così come il proxy di Cloudflare.

Apri `https://tuodominio.com/`: dovresti vedere la pagina di accesso, perché su un'installazione la webmail **è** la radice del sito (`/mail`, `/webmail` e `/email` reindirizzano lì). Solo openmeru.com tiene la pagina del progetto alla radice.

**Fai il Passo 3 (Brevo) prima di aprire `/admin`.** L'accesso a `/admin` invia un codice di 6 cifre per e-mail, e l'e-mail funziona solo dopo aver salvato il relay di Brevo. Una casella può entrare dalla radice con e-mail e password in qualsiasi momento.

## Passo 3: Brevo, per inviare

1. Crea un account su <https://www.brevo.com>.
2. **Senders, Domains & Dedicated IPs → Domains → Add a domain**, poi scrivi `tuodominio.com`.
3. Brevo mostra i record DNS: un codice Brevo (TXT), DKIM (TXT o CNAME) e DMARC (TXT). Aggiungili in **Cloudflare → DNS → Records**. Scegli **DNS only** (nuvola grigia) per i CNAME. Clicca **Verify** in Brevo.
4. **SPF:** il dominio può avere **un solo** record SPF. Unisci quello di Cloudflare e quello di Brevo:

   ```
   v=spf1 include:_spf.mx.cloudflare.net include:spf.brevo.com ~all
   ```

5. **Senders → Add a sender:** `hello@tuodominio.com`.
6. **SMTP & API → SMTP → Generate a new SMTP key.** Copia il **login** (tipo `xxxx@smtp-brevo.com`) e la **chiave**.
7. Salvali in OpenMeru, in **`/admin` → Impostazioni → SMTP** o da riga di comando:

   ```bash
   php artisan openmeru:smtp smtp-relay.brevo.com 587 'your-login@smtp-brevo.com' 'your-smtp-key' hello@yourdomain.com
   ```

   La password SMTP è conservata cifrata nel database. Non finisce mai in `.env` né in git.

Brevo accetta solo mittenti di un dominio verificato, quindi ogni casella invia come `utente@tuodominio.com`.

## Passo 4: Cloudflare, per ricevere

### 4.1 Attiva Email Routing

1. In Cloudflare apri il dominio, poi **Email → Email Routing → Get started / Enable**.
2. Lascia che Cloudflare aggiunga i record **MX** (`route1/2/3.mx.cloudflare.net`) e il record SPF. Unisci l'SPF come al passo 3.4.
3. **Destination addresses → Add destination address:** il tuo Gmail (`tuoprogetto@gmail.com`). Apri l'e-mail di verifica in Gmail e conferma.

### 4.2 Crea l'Email Worker

1. **Workers & Pages → Create → Worker**, chiamalo `openmeru-mail-inbound`, poi **Deploy**.
2. **Edit code:** sostituisci tutto con il contenuto di [`cloudflare-email-worker.js`](https://github.com/WeslleyHarakawa/OpenMeru/blob/main/cloudflare-email-worker.js), poi **Deploy**.
3. **Settings → Variables and Secrets:**

   | Tipo | Nome | Valore |
   |---|---|---|
   | Testo | `GMAIL` | `tuoprogetto@gmail.com` |
   | Testo | `INBOUND_URL` | `https://tuodominio.com/hooks/inbound` |
   | **Secret** | `INBOUND_SECRET` | lo stesso valore di `INBOUND_SECRET` in `.env` |

### 4.3 Manda il catch-all al Worker

Ci sono due modi per instradare la posta al Worker; entrambi conservano una copia di tutto in Gmail.

- **Catch-all → Worker** (il più semplice): ogni indirizzo del dominio arriva a OpenMeru e le nuove caselle funzionano appena create. Usalo se nient'altro riceve posta su quel dominio.
- **Una regola per casella** (il più sicuro se il dominio inoltra già la posta altrove): lascia il catch-all com'è e aggiungi una regola `nome@tuodominio.com → Send to a Worker → openmeru-mail-inbound` per ogni casella creata in `/admin`. Gli indirizzi senza regola continuano ad andare dove andavano.


**Email Routing → Routing rules → Catch-all address → Edit**, poi imposta:

- Action: **Send to a Worker**
- Destination: `openmeru-mail-inbound`
- **Enabled**: attivo

Ora la posta inviata a *qualsiasi* indirizzo `@tuodominio.com` va al Worker, che la copia in Gmail e la consegna alla casella corrispondente. La posta per un indirizzo senza casella resta solo in Gmail.

## Passo 5: Prova

1. Apri `https://tuodominio.com/admin` ed entra con l'amministratore creato. Un codice arriva nel tuo Gmail.
2. Crea una casella, per esempio `prova@tuodominio.com`.
3. Apri `https://tuodominio.com/mail`, entra con quella casella e invia un messaggio al tuo Gmail e a te stesso.
4. Rispondi da Gmail. La risposta deve comparire in posta in arrivo in pochi secondi, con una copia in Gmail.

Se la ricezione non funziona, controlla:

- **Workers → openmeru-mail-inbound → Logs**: un `403` significa che i segreti non coincidono.
- **Email Routing → Activity log.**
- `storage/logs/laravel.log` sul tuo server.

---

## Assistente IA

Ogni casella può avere un assistente che **scrive, prepara risposte, migliora, traduce e riassume** la posta, dall'editor e dalla lettura. È spento finché un amministratore non lo attiva in **Admin → Impostazioni → Assistente IA**:

- **La tua chiave**: scegli OpenAI, xAI (Grok) o OpenRouter e incolla una chiave di quel fornitore. Paghi direttamente il fornitore; il modello predefinito si cambia nello stesso modulo.
- **Oryksa**: crea un account Oryksa, copia la chiave OpenMeru e incollala qui. Le prime 90 interazioni di ogni settimana sono gratuite, poi ognuna è addebitata su quell'account. Non serve la chiave di un fornitore.

La chiave è conservata cifrata nel database e non viene più mostrata. Al fornitore vanno solo il messaggio aperto (oggetto, mittente e fino a 6.000 caratteri di testo) e ciò che l'utente ha scritto, e solo quando qualcuno preme un pulsante dell'assistente. Nulla viene inviato in background.

Nell'editor l'assistente legge solo la parte scritta dall'utente; l'originale citato resta intatto sotto il risultato. Il pulsante **Riassumi** aggiunge un breve riassunto sopra il messaggio.

Per proxy o gateway compatibili gli indirizzi si cambiano in `.env`: `OPENMERU_AI_OPENAI_URL`, `OPENMERU_AI_XAI_URL`, `OPENMERU_AI_OPENROUTER_URL`.

## Token API (connettori come Oryksa)

Il proprietario di una casella può permettere a uno strumento esterno di leggere e inviare la sua posta senza condividere la password: **Impostazioni → Sicurezza → Token API**. Dai un nome al token, copialo una volta (viene mostrato solo allora) e revocalo dallo stesso elenco quando non serve più. L'elenco indica l'ultimo utilizzo di ogni token.

Lo strumento invia il token come `Authorization: Bearer omk_…` all'API della casella, senza cookie né token CSRF. L'URL di base è la tua installazione, per esempio `https://tuodominio.com` o `https://tuodominio.com/mail`.

| Chiamata | Cosa fa |
|---|---|
| `GET /api/me` | La casella: nome, indirizzo, firma, conteggi delle cartelle |
| `GET /api/messages?folder=inbox&q=&page=1` | Messaggi di una cartella (`inbox`, `sent`, `drafts`, `starred`, `archive`, `spam`, `trash`), 50 per pagina, con `total`, `page`, `last_page` |
| `GET /api/messages/{id}` | Un messaggio con `text_body`, `html_body` e `attachments[]` (ognuno con un `url` che accetta lo stesso token) |
| `PATCH /api/messages/{id}` | `{"is_read": true}`, `{"is_starred": true}` o `{"folder": "archive"}` |
| `DELETE /api/messages/{id}` | Sposta nel cestino, o elimina un messaggio già nel cestino |
| `POST /api/send` | `to`, `cc`, `bcc` (separati da virgole), `subject`, `body`, facoltativi `body_html`, `reply_to_id` |
| `POST /api/drafts` | Gli stessi campi, salvato come bozza |
| `POST /api/ai` | L'assistente, se attivo: `{"task": "summarize", "message_id": 12}` o `{"task": "write", "instruction": "…"}` |

Limiti: 120 richieste al minuto per token. Un token errato o revocato riceve `401 invalid_token`; le impostazioni dell'account (password, due passaggi, token, eliminazione della casella) rispondono `403 token_scope` e restano al proprietario collegato. Ogni token appartiene a una casella e può fare ciò che quella casella può fare: trattalo come una password.

## Aggiornamenti

Ogni installazione interroga `https://openmeru.com/version` una volta al giorno. Quando esce una versione più nuova, `/admin` mostra un avviso con **Aggiorna ora** (sui checkout git: backup del database, `git pull`, `composer install`, migrazioni, cache, con il registro a schermo) e il comando in una riga per tutto il resto.

La stessa riga che installa aggiorna anche. Eseguila con l'utente del sito:

```bash
curl -fsSL https://openmeru.com/install | bash
```

Scarica il codice più recente, esegue `composer install`, migra il database e ricostruisce le cache. `.env` e le impostazioni restano. A mano:

```bash
cd ~/openmeru-app
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## Comandi

| Comando | Cosa fa |
|---|---|
| `php artisan openmeru:install` | Configurazione interattiva: `.env`, chiavi, database, dominio, amministratore, SMTP, cache. Si può rieseguire |
| `php artisan openmeru:domain example.com` | Imposta il dominio delle caselle (`.env` e testi) |
| `php artisan openmeru:admin email "Nome"` | Crea o reimposta una casella amministratore; chiede la password senza mostrarla (si può passare anche come terzo argomento) |
| `php artisan openmeru:smtp host port login - from` | Salva il relay SMTP (Brevo); `-` chiede la chiave senza mostrarla |

## Note di sicurezza

- `/hooks/inbound` rifiuta ogni richiesta senza l'intestazione `X-OpenMeru-Secret` corretta.
- L'accesso amministratore richiede la password **e** un codice monouso inviato a `ADMIN_OTP_EMAIL`.
- Le chiavi SMTP e API sono cifrate con `APP_KEY`. Fai il backup del tuo `.env`.
- Non mettere mai `.env` in git.

## Licenza

MIT © Weslley Harakawa

## L'autore

**Weslley Harakawa** è un imprenditore del software che vive in Portogallo (W8 Atlantic). Ha creato OpenMeru, una webmail open source che invia e riceve posta senza gestire un server di posta, e lavora direttamente su prodotto e sviluppo.

- LinkedIn: <https://www.linkedin.com/in/weslleyharakawa>
- GitHub: <https://github.com/WeslleyHarakawa>

Se OpenMeru ti è utile, puoi [offrire un caffè](https://buymeacoffee.com/weslleyharakawa). ☕
