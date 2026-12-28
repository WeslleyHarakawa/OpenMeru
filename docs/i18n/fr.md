<p align="center">
  <a href="../../README.md">English</a> ·
  <a href="pt_BR.md">Português (BR)</a> ·
  <a href="pt.md">Português (PT)</a> ·
  <a href="es.md">Español</a> ·
  <b>Français</b> ·
  <a href="de.md">Deutsch</a> ·
  <a href="it.md">Italiano</a> ·
  <a href="nl.md">Nederlands</a> ·
  <a href="ru.md">Русский</a> ·
  <a href="zh.md">中文</a>
</p>

# OpenMeru Mail

Webmail open source pour votre propre domaine. Créez des boîtes `vous@votredomaine.com` depuis un panneau d'administration, envoyez avec **Brevo**, recevez avec **Cloudflare Email Routing** et gardez une copie de chaque message dans **Gmail**.

- Panneau d'administration sur `/admin` (créer, chercher, ouvrir et supprimer des boîtes, avec un code de connexion à 6 chiffres envoyé par e-mail)
- Webmail à la racine de votre domaine, où chaque boîte ne voit que son propre courrier
- Éditeur de texte enrichi, pièces jointes, Cc/Cci, brouillons, favoris, spam, corbeille et recherche
- Double authentification (TOTP), notifications push, photo de profil, signature et transfert automatique
- Votre nom, logo, icône et couleurs sur tous les écrans ; mise à jour automatique depuis openmeru.com
- 10 langues : English, Português (BR et PT), Español, Français, Deutsch, Italiano, Nederlands, Русский et 中文
- Thèmes clair et sombre, pensé pour le mobile

Site : <https://openmeru.com>. Démo en ligne (lecture seule) : [boîte mail](https://demo.openmeru.com) et [administration](https://demo.openmeru.com/admin).

---

## Installer avec un agent IA (MCP)

openmeru.com est aussi un serveur **Model Context Protocol**. Connectez-y un agent de code IA et demandez-lui d'installer, de configurer ou de réparer OpenMeru sur votre serveur. L'agent exécute les commandes ; le serveur MCP connaît le produit : les options exactes de l'installateur, les étapes Cloudflare et Brevo, les enregistrements DNS et les solutions aux pannes courantes.

- Adresse : `https://openmeru.com/mcp`
- Transport : Streamable HTTP (sans état, JSON-RPC 2.0 en POST). Pas de clé d'API, pas de compte, rien à installer de votre côté.
- Version du protocole : `2025-03-26`. Capacités : outils uniquement (ni resources ni prompts).

### Connecter votre agent

| Client | Comment |
|---|---|
| Codex | `codex mcp add openmeru --url https://openmeru.com/mcp` |
| Cursor | ajoutez dans `~/.cursor/mcp.json` : `{"mcpServers":{"openmeru":{"url":"https://openmeru.com/mcp"}}}` |
| Windsurf, Zed, autres | tout client compatible avec les serveurs MCP en HTTP : URL `https://openmeru.com/mcp`, sans authentification |

Lancez l'agent **sur le serveur où vivra OpenMeru** (connectez-vous en SSH avec l'utilisateur du site et démarrez-le là), pour qu'il exécute lui-même les commandes d'installation. Depuis votre ordinateur, cela marche aussi si l'agent peut atteindre le serveur en SSH.

### Quoi lui dire

> Installe OpenMeru sur ce serveur pour le domaine **votredomaine.com**. L'administrateur est **admin@votredomaine.com** et le Gmail pour la copie catch-all est **votreprojet@gmail.com**. Le serveur utilise CloudPanel.

Cela marche aussi : *« Mets OpenMeru à jour »*, *« Le courrier n'arrive pas, trouve pourquoi »*, *« Passe l'envoi sur SMTP2GO »*, *« Donne-moi les enregistrements DNS de votredomaine.com »*, *« Configure le Worker Cloudflare »*.

### Outils

| Outil | Ce qu'il renvoie | Arguments |
|---|---|---|
| `openmeru_overview` | Ce qu'est OpenMeru, ce qu'il faut, comment les pièces s'assemblent, le déroulement de l'installation. L'agent le lit en premier. | – |
| `openmeru_version` | Dernière version, dépôt, paquet (tar.gz), installateur et adresse des versions. | – |
| `openmeru_install_plan` | Les étapes dans l'ordre et les commandes exactes pour un domaine : base de données, installateur en une ligne avec toutes les options, racine web, HTTPS, envoi, réception, test, mises à jour. | `domain`*, `otp_email`*, `admin_email`*, `url`, `admin_name`, `db_name`, `db_user`, `panel` (`cloudpanel` ou `plain`), `install_dir` |
| `openmeru_cloudflare_worker` | Le code de l'Email Worker et les étapes Cloudflare : Email Routing, adresse de destination, variables du Worker (`GMAIL`, `INBOUND_URL`, `INBOUND_SECRET`), règle de routage. | `domain`*, `url`, `gmail` |
| `openmeru_dns_records` | MX, le SPF unique et fusionné (Cloudflare + relais), DKIM, DMARC, l'enregistrement du site et la configuration expéditeur / clé SMTP chez Brevo. | `domain`*, `provider` (`brevo`, `smtp2go`, `mailgun`, `postmark`, `sendgrid`, `ses`, `resend`, `custom`) |
| `openmeru_commands` | Les commandes artisan d'une installation (`openmeru:install`, `openmeru:admin`, `openmeru:smtp`, `openmeru:domain`, `openmeru:update`, commandes de cache) et leurs options. | – |
| `openmeru_troubleshoot` | Pannes connues et solutions : courrier qui n'arrive pas, 403 du Worker, code administrateur non reçu, mise à jour en échec (git / HOME de composer / modifications locales), envois de fichiers refusés, blocage 2FA, permissions, PHP trop ancien, SPF, pages du projet visibles sur une installation. | `symptom` (texte libre ; vide renvoie tout) |

\* obligatoire

### Secrets

Le serveur MCP ne voit jamais votre serveur, votre base de données ni vos mots de passe : il ne répond qu'avec du texte. Les secrets (mot de passe de la base, de l'administrateur, clé SMTP, `INBOUND_SECRET`) sont saisis sans affichage dans les questions de l'installateur, sur votre serveur, et les instructions du serveur demandent à l'agent de ne les afficher ni les stocker ailleurs que dans le `.env` écrit par l'installateur. Vérifiez ce que votre agent exécute, comme avec tout agent.

### Essayer à la main

```bash
curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'

curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"openmeru_dns_records","arguments":{"domain":"yourdomain.com"}}}'
```

Un `GET https://openmeru.com/mcp` répond 405 avec une description JSON du serveur et les commandes de connexion. Seul openmeru.com propose l'adresse MCP ; votre installation ne l'expose pas.

## Ajouts propres au site

Tout ce que vous voulez sur votre page d'accueil (façon openmeru.com) et qui ne fait pas partie du produit (un chat, des statistiques) va dans `resources/views/partials/landing-extra.blade.php`. Le fichier est ignoré par git et inclus à la fin de la page : les mises à jour ne l'écrasent jamais et ne le voient pas comme une modification locale.

## Comment ça marche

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

Vous ne gérez pas de serveur de messagerie (ni Postfix, ni IMAP, ni port 25). Brevo livre ce que vous envoyez. Cloudflare accepte ce qui arrive et le remet à un petit Worker. Le Worker envoie une copie à votre Gmail et transmet le message brut à votre serveur.

## Ce qu'il vous faut

| | |
|---|---|
| Un serveur | N'importe quel VPS Linux avec **PHP 8.5**, **MySQL 8 / MariaDB 10.6+**, **Composer** et nginx ou Apache. [CloudPanel](https://www.cloudpanel.io) simplifie cela. |
| Un domaine | Son DNS doit être géré par **Cloudflare** (l'offre gratuite suffit). |
| Un compte Brevo | Offre gratuite : 300 e-mails par jour. <https://www.brevo.com> |
| Un compte Gmail | Reçoit une copie de chaque message entrant (la copie catch-all) et les codes de connexion administrateur. Créez-en un dédié, par exemple `votreprojet@gmail.com`. |

Extensions PHP : `pdo_mysql`, `mbstring`, `openssl`, `sodium`, `gmp` ou `bcmath`, `dom`, `fileinfo`, `curl`, `intl`.

---

## Étape 1 : un Gmail pour le catch-all

1. Créez un compte Gmail pour le projet, par exemple `votreprojet@gmail.com`.
2. Il servira deux fois :
   - comme **adresse de destination Cloudflare**, qui reçoit une copie de tout message envoyé à une adresse de votre domaine ;
   - comme **`ADMIN_OTP_EMAIL`**, qui reçoit le code à 6 chiffres à chaque connexion à `/admin`.

Même si votre serveur est en panne, aucun courrier n'est perdu : tout est dans Gmail.

## Étape 2 : installer l'application sur le serveur

Créez d'abord une base MySQL et un utilisateur (CloudPanel : **Databases → Add Database**) et gardez le nom, l'utilisateur et le mot de passe à portée de main.

Connectez-vous ensuite en SSH **avec l'utilisateur du site** (pas root) et lancez :

```bash
curl -fsSL https://openmeru.com/install | bash
```

L'installateur :

1. vérifie PHP 8.5, les extensions, Composer et git ;
2. clone l'application dans `~/openmeru-app` (`--dir` pour changer) et lance `composer install` ;
3. démarre `php artisan openmeru:install`, qui demande le domaine, l'URL publique, le Gmail des codes de connexion, la base de données et le premier administrateur. Les mots de passe sont saisis sans affichage et ne passent jamais en ligne de commande ;
4. génère `APP_KEY`, `INBOUND_SECRET` et les clés push, crée les tables, enregistre le relais SMTP Brevo si vous avez la clé, construit les caches et affiche ce qui reste à faire dans Cloudflare.

La même chose à la main (un clone neuf n'a pas encore les dossiers inscriptibles : créez-les d'abord) :

```bash
git clone https://github.com/WeslleyHarakawa/OpenMeru.git openmeru-app
cd openmeru-app
mkdir -p storage/app/private storage/app/public storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache   # and chown them to the web server user if it is not you
composer install --no-dev --optimize-autoloader
php artisan openmeru:install
```

Sans ces dossiers l'application répond 500 (« Please provide a valid cache path »).

`openmeru:install` peut être relancé à tout moment : il garde ce qui est déjà réglé et ne demande que ce qui manque. Chaque réponse peut aussi être donnée en option (`--domain`, `--url`, `--otp-email`, `--db-name`, `--db-user`, `--admin-email`, … ; voir `php artisan openmeru:install --help`), sauf les mots de passe.

### Pointer le serveur web sur `public_root`

Les fichiers publics sont dans `public_root/` (pas `public/`). Définissez la racine du site sur `~/openmeru-app/public_root`.

Sur CloudPanel, l'application est en général dans le dossier du site (`~/htdocs/votredomaine.com/openmeru-app`) : allez dans **Settings → Root Directory** du site et mettez `votredomaine.com/openmeru-app/public_root`. Rien à copier, ni maintenant ni après les mises à jour.

#### Dans un dossier d'un site existant (`https://votredomaine.com/mail`)

OpenMeru peut aussi cohabiter avec un autre site, dans un sous-chemin. Tous les liens, ressources et formulaires suivent le dossier ; rien n'est lié à la racine du domaine.

1. Installez comme d'habitude, avec l'URL contenant le dossier : `--url=https://votredomaine.com/mail` (ou répondez-le dans `openmeru:install` ; c'est `APP_URL` dans `.env`).
2. Placez `public_root` dans ce dossier du site : un lien symbolique suffit — `ln -s ~/openmeru-app/public_root ~/htdocs/votredomaine.com/mail`.
3. Indiquez au serveur web de diriger le dossier vers son propre `index.php`. CloudPanel/nginx : le site → **Vhost** → dans le bloc `server`, ajoutez

   ```nginx
   location /mail {
       try_files $uri $uri/ /mail/index.php?$query_string;
   }
   ```

   Apache : le `public_root/.htaccess` fourni le fait déjà (`AllowOverride All` requis).
4. L'`INBOUND_URL` du Worker Cloudflare devient `https://votredomaine.com/mail/hooks/inbound` ; l'installateur l'affiche.

Le nom du dossier est libre (`/mail`, `/webmail`, `/courrier`…). Les pages de présentation et de démo n'apparaissent jamais sur une installation, quel que soit le dossier.

nginx a besoin de la règle Laravel habituelle, `try_files $uri $uri/ /index.php?$query_string;`, et de HTTPS. Le certificat gratuit Let's Encrypt de CloudPanel convient, tout comme le proxy de Cloudflare.

Ouvrez `https://votredomaine.com/` : vous devez voir la page de connexion, car sur une installation le webmail **est** la racine du site (`/mail`, `/webmail` et `/email` y redirigent). Seul openmeru.com garde la page du projet à la racine.

**Faites l'étape 3 (Brevo) avant d'ouvrir `/admin`.** La connexion à `/admin` envoie un code à 6 chiffres par e-mail, et l'e-mail ne fonctionne qu'une fois le relais Brevo enregistré. Une boîte peut se connecter à la racine avec son e-mail et son mot de passe à tout moment.

## Étape 3 : Brevo, pour l'envoi

1. Créez un compte sur <https://www.brevo.com>.
2. **Senders, Domains & Dedicated IPs → Domains → Add a domain**, puis saisissez `votredomaine.com`.
3. Brevo affiche les enregistrements DNS : un code Brevo (TXT), DKIM (TXT ou CNAME) et DMARC (TXT). Ajoutez-les dans **Cloudflare → DNS → Records**. Choisissez **DNS only** (nuage gris) pour les CNAME. Cliquez sur **Verify** dans Brevo.
4. **SPF :** le domaine ne peut avoir qu'**un** enregistrement SPF. Fusionnez celui de Cloudflare et celui de Brevo :

   ```
   v=spf1 include:_spf.mx.cloudflare.net include:spf.brevo.com ~all
   ```

5. **Senders → Add a sender :** `hello@votredomaine.com`.
6. **SMTP & API → SMTP → Generate a new SMTP key.** Copiez l'**identifiant** (du type `xxxx@smtp-brevo.com`) et la **clé**.
7. Enregistrez-les dans OpenMeru, dans **`/admin` → Paramètres → SMTP** ou en ligne de commande :

   ```bash
   php artisan openmeru:smtp smtp-relay.brevo.com 587 'your-login@smtp-brevo.com' 'your-smtp-key' hello@yourdomain.com
   ```

   Le mot de passe SMTP est stocké chiffré dans la base. Il ne va jamais dans `.env` ni dans git.

Brevo n'accepte que les expéditeurs d'un domaine vérifié : chaque boîte envoie donc en tant que `utilisateur@votredomaine.com`.

## Étape 4 : Cloudflare, pour la réception

### 4.1 Activer Email Routing

1. Dans Cloudflare, ouvrez votre domaine puis **Email → Email Routing → Get started / Enable**.
2. Laissez Cloudflare ajouter ses enregistrements **MX** (`route1/2/3.mx.cloudflare.net`) et son SPF. Fusionnez le SPF comme à l'étape 3.4.
3. **Destination addresses → Add destination address :** votre Gmail (`votreprojet@gmail.com`). Ouvrez l'e-mail de vérification dans Gmail et confirmez.

### 4.2 Créer l'Email Worker

1. **Workers & Pages → Create → Worker**, nommez-le `openmeru-mail-inbound`, puis **Deploy**.
2. **Edit code :** remplacez tout par le contenu de [`cloudflare-email-worker.js`](https://github.com/WeslleyHarakawa/OpenMeru/blob/main/cloudflare-email-worker.js), puis **Deploy**.
3. **Settings → Variables and Secrets :**

   | Type | Nom | Valeur |
   |---|---|---|
   | Texte | `GMAIL` | `votreprojet@gmail.com` |
   | Texte | `INBOUND_URL` | `https://votredomaine.com/hooks/inbound` |
   | **Secret** | `INBOUND_SECRET` | la même valeur que `INBOUND_SECRET` dans `.env` |

### 4.3 Envoyer le catch-all au Worker

Il y a deux façons de router le courrier vers le Worker ; les deux gardent une copie de tout dans Gmail.

- **Catch-all → Worker** (le plus simple) : toutes les adresses du domaine arrivent dans OpenMeru et les nouvelles boîtes fonctionnent dès leur création. À utiliser si rien d'autre ne reçoit de courrier sur ce domaine.
- **Une règle par boîte** (le plus sûr si le domaine transfère déjà du courrier ailleurs) : laissez le catch-all tel quel et ajoutez une règle `nom@votredomaine.com → Send to a Worker → openmeru-mail-inbound` pour chaque boîte créée dans `/admin`. Les adresses sans règle continuent d'aller où elles allaient.


**Email Routing → Routing rules → Catch-all address → Edit**, puis réglez :

- Action : **Send to a Worker**
- Destination : `openmeru-mail-inbound`
- **Enabled** : activé

Désormais le courrier envoyé à *n'importe quelle* adresse `@votredomaine.com` va au Worker. Il le copie dans Gmail et le remet dans la boîte correspondante. Le courrier destiné à une adresse sans boîte reste seulement dans Gmail.

## Étape 5 : tester

1. Ouvrez `https://votredomaine.com/admin` et connectez-vous avec l'administrateur créé. Un code arrive dans votre Gmail.
2. Créez une boîte, par exemple `test@votredomaine.com`.
3. Ouvrez `https://votredomaine.com/mail`, connectez-vous avec cette boîte et envoyez un message à votre Gmail et à vous-même.
4. Répondez depuis Gmail. La réponse doit apparaître dans la boîte de réception en quelques secondes, avec une copie dans Gmail.

Si la réception échoue, vérifiez :

- **Workers → openmeru-mail-inbound → Logs** : un `403` signifie que les secrets ne correspondent pas.
- **Email Routing → Activity log.**
- `storage/logs/laravel.log` sur votre serveur.

---

## Assistant IA

Chaque boîte peut disposer d'un assistant qui **écrit, prépare des réponses, améliore, traduit et résume** le courrier, depuis l'éditeur et la lecture. Il est désactivé tant qu'un administrateur ne l'active pas dans **Admin → Paramètres → Assistant IA** :

- **Votre propre clé** : choisissez OpenAI, xAI (Grok) ou OpenRouter et collez une clé de ce fournisseur. Vous le payez directement ; le modèle par défaut se change dans le même formulaire.
- **Oryksa** : créez un compte Oryksa, copiez la clé OpenMeru et collez-la ici. Les 90 premières interactions de chaque semaine sont gratuites, ensuite chacune est facturée sur ce compte. Aucune clé de fournisseur n'est nécessaire.

La clé est stockée chiffrée dans la base et n'est plus jamais affichée. Seuls le message ouvert (objet, expéditeur et jusqu'à 6 000 caractères du texte) et ce que l'utilisateur a tapé sont envoyés au fournisseur, et uniquement quand quelqu'un appuie sur un bouton de l'assistant. Rien n'est envoyé en arrière-plan.

Dans l'éditeur, l'assistant ne lit que la partie écrite par l'utilisateur ; l'original cité reste intact sous le résultat. Le bouton **Résumer** ajoute un court résumé au-dessus du message.

Pour un proxy ou une passerelle compatible, les adresses se changent dans `.env` : `OPENMERU_AI_OPENAI_URL`, `OPENMERU_AI_XAI_URL`, `OPENMERU_AI_OPENROUTER_URL`.

## Jetons d'API (connecteurs comme Oryksa)

Le propriétaire d'une boîte peut laisser un outil externe lire et envoyer son courrier sans partager le mot de passe : **Paramètres → Sécurité → Jetons d'API**. Nommez le jeton, copiez-le une fois (il n'est affiché qu'à ce moment) et révoquez-le dans la même liste quand il ne sert plus. La liste indique la dernière utilisation de chaque jeton.

L'outil envoie le jeton comme `Authorization: Bearer omk_…` sur l'API de la boîte, sans cookie ni jeton CSRF. L'URL de base est votre installation, par exemple `https://votredomaine.com` ou `https://votredomaine.com/mail`.

| Appel | Ce qu'il fait |
|---|---|
| `GET /api/me` | La boîte : nom, adresse, signature, compteurs des dossiers |
| `GET /api/messages?folder=inbox&q=&page=1` | Messages d'un dossier (`inbox`, `sent`, `drafts`, `starred`, `archive`, `spam`, `trash`), 50 par page, avec `total`, `page`, `last_page` |
| `GET /api/messages/{id}` | Un message avec `text_body`, `html_body` et `attachments[]` (chacun a une `url` qui accepte le même jeton) |
| `PATCH /api/messages/{id}` | `{"is_read": true}`, `{"is_starred": true}` ou `{"folder": "archive"}` |
| `DELETE /api/messages/{id}` | Met à la corbeille, ou supprime un message qui s'y trouve déjà |
| `POST /api/send` | `to`, `cc`, `bcc` (séparés par des virgules), `subject`, `body`, en option `body_html`, `reply_to_id` |
| `POST /api/drafts` | Les mêmes champs, enregistré en brouillon |
| `POST /api/ai` | L'assistant, s'il est activé : `{"task": "summarize", "message_id": 12}` ou `{"task": "write", "instruction": "…"}` |

Limites : 120 requêtes par minute et par jeton. Un jeton faux ou révoqué reçoit `401 invalid_token` ; les réglages du compte (mot de passe, double authentification, jetons, suppression de la boîte) répondent `403 token_scope` et restent au propriétaire connecté. Chaque jeton appartient à une boîte et peut faire ce qu'elle peut faire : traitez-le comme un mot de passe.

## Mises à jour

Chaque installation interroge `https://openmeru.com/version` une fois par jour. Quand une version plus récente sort, `/admin` affiche une bannière avec **Mettre à jour** (sur les installations git : sauvegarde de la base, `git pull`, `composer install`, migrations, caches, avec le journal à l'écran) et la commande en une ligne pour le reste.

La ligne qui installe sert aussi à mettre à jour. Lancez-la avec l'utilisateur du site :

```bash
curl -fsSL https://openmeru.com/install | bash
```

Elle récupère le code récent, lance `composer install`, migre la base et reconstruit les caches. `.env` et vos réglages sont conservés. À la main :

```bash
cd ~/openmeru-app
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## Commandes

| Commande | Ce qu'elle fait |
|---|---|
| `php artisan openmeru:install` | Configuration interactive : `.env`, clés, base, domaine, administrateur, SMTP, caches. Peut être relancée |
| `php artisan openmeru:domain example.com` | Définit le domaine des boîtes (`.env` et textes) |
| `php artisan openmeru:admin email "Nom"` | Crée ou réinitialise une boîte administrateur ; demande le mot de passe sans l'afficher (possible aussi en troisième argument) |
| `php artisan openmeru:smtp host port login - from` | Enregistre le relais SMTP (Brevo) ; `-` demande la clé sans l'afficher |

## Notes de sécurité

- `/hooks/inbound` rejette toute requête sans l'en-tête `X-OpenMeru-Secret` correct.
- La connexion administrateur exige le mot de passe **et** un code à usage unique envoyé à `ADMIN_OTP_EMAIL`.
- Les clés SMTP et d'API sont chiffrées avec `APP_KEY`. Sauvegardez votre `.env`.
- Ne versionnez jamais `.env`.

## Licence

MIT © Weslley Harakawa

## À propos de l'auteur

**Weslley Harakawa** est un entrepreneur logiciel basé au Portugal (W8 Atlantic). Il a créé OpenMeru, un webmail open source qui envoie et reçoit du courrier sans gérer de serveur de messagerie, et travaille directement sur le produit et l'ingénierie.

- LinkedIn : <https://www.linkedin.com/in/weslleyharakawa>
- GitHub : <https://github.com/WeslleyHarakawa>

Si OpenMeru vous est utile, vous pouvez [offrir un café](https://buymeacoffee.com/weslleyharakawa). ☕
