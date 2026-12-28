<p align="center">
  <a href="../../README.md">English</a> ·
  <a href="pt_BR.md">Português (BR)</a> ·
  <b>Português (PT)</b> ·
  <a href="es.md">Español</a> ·
  <a href="fr.md">Français</a> ·
  <a href="de.md">Deutsch</a> ·
  <a href="it.md">Italiano</a> ·
  <a href="nl.md">Nederlands</a> ·
  <a href="ru.md">Русский</a> ·
  <a href="zh.md">中文</a>
</p>

# OpenMeru Mail

Webmail de código aberto para o seu próprio domínio. Crie caixas `voce@seudominio.com` em um painel de administração, envie pela **Brevo**, receba pelo **Cloudflare Email Routing** e guarde uma cópia de cada mensagem no **Gmail**.

- Painel de administração em `/admin` (criar, pesquisar, abrir e eliminar caixas, com um código de acesso de 6 dígitos enviado por e-mail)
- Webmail na raiz do seu domínio, onde cada caixa vê apenas o próprio e-mail
- Editor de texto formatado, anexos, Cc/Cco, rascunhos, estrelas, spam, lixo e pesquisa
- Verificação em duas etapas (TOTP), notificações push, foto de perfil, assinatura e encaminhamento automático
- Seu nome, logotipo, ícone e cores em todas as páginas; atualiza-se sozinho a partir do openmeru.com
- 10 idiomas: English, Português (BR e PT), Español, Français, Deutsch, Italiano, Nederlands, Русский e 中文
- Temas claro e escuro, feito para o telemóvel

Site: <https://openmeru.com>. Demonstração ao vivo (somente leitura): [caixa de correio](https://demo.openmeru.com) e [administração](https://demo.openmeru.com/admin).

---

## Instalar com um agente de IA (MCP)

O openmeru.com também é um servidor **Model Context Protocol**. Conecte um agente de programação com IA e peça para ele instalar, configurar ou consertar o OpenMeru no seu servidor. O agente executa os comandos; o servidor MCP conhece o produto: as opções exatas do instalador, os passos na Cloudflare e na Brevo, os registos DNS e a solução das falhas mais comuns.

- Endereço: `https://openmeru.com/mcp`
- Transporte: Streamable HTTP (sem estado, JSON-RPC 2.0 por POST). Sem chave de API, sem conta, nada para instalar do seu lado.
- Versão do protocolo: `2025-03-26`. Recursos: apenas ferramentas (sem resources nem prompts).

### Conectar o seu agente

| Cliente | Como |
|---|---|
| Codex | `codex mcp add openmeru --url https://openmeru.com/mcp` |
| Cursor | adicione em `~/.cursor/mcp.json`: `{"mcpServers":{"openmeru":{"url":"https://openmeru.com/mcp"}}}` |
| Windsurf, Zed e outros | qualquer cliente com suporte a servidores MCP por HTTP: URL `https://openmeru.com/mcp`, sem autenticação |

Execute o agente **no servidor onde o OpenMeru vai ficar** (entre por SSH com o utilizador do site e inicie-o ali), para que ele mesmo execute os comandos de instalação. No seu computador também funciona, se o agente conseguir acessar o servidor por SSH.

### O que dizer

> Instale o OpenMeru neste servidor para o domínio **seudominio.com**. O administrador é **admin@seudominio.com** e o Gmail da cópia catch-all é **seuprojeto@gmail.com**. O servidor usa CloudPanel.

Também funciona: *"Atualize o OpenMeru"*, *"O e-mail não está chegando, veja por quê"*, *"Passe o envio para a SMTP2GO"*, *"Dê-me os registos DNS de seudominio.com"*, *"Configure o Worker da Cloudflare"*.

### Ferramentas

| Ferramenta | O que devolve | Argumentos |
|---|---|---|
| `openmeru_overview` | O que é o OpenMeru, do que precisa, como as peças se encaixam e o fluxo de instalação. O agente lê isto primeiro. | – |
| `openmeru_version` | Versão mais recente, repositório, pacote (tar.gz), instalador e endereço da versão. | – |
| `openmeru_install_plan` | Os passos em ordem e os comandos exatos para um domínio: banco de dados, instalador de uma linha com todas as opções, document root, HTTPS, envio, recebimento, teste e atualizações. | `domain`*, `otp_email`*, `admin_email`*, `url`, `admin_name`, `db_name`, `db_user`, `panel` (`cloudpanel` ou `plain`), `install_dir` |
| `openmeru_cloudflare_worker` | O código do Email Worker e os passos na Cloudflare: Email Routing, endereço de destino, variáveis do Worker (`GMAIL`, `INBOUND_URL`, `INBOUND_SECRET`) e regra de roteamento. | `domain`*, `url`, `gmail` |
| `openmeru_dns_records` | MX, o SPF único e combinado (Cloudflare + envio), DKIM, DMARC, o registo do site e a configuração do remetente e da chave SMTP na Brevo. | `domain`*, `provider` (`brevo`, `smtp2go`, `mailgun`, `postmark`, `sendgrid`, `ses`, `resend`, `custom`) |
| `openmeru_commands` | Os comandos artisan de uma instalação (`openmeru:install`, `openmeru:admin`, `openmeru:smtp`, `openmeru:domain`, `openmeru:update`, comandos de cache) e suas opções. | – |
| `openmeru_troubleshoot` | Falhas conhecidas e soluções: e-mail que não chega, 403 do Worker, código de administrador não recebido, atualização com erro (git / HOME do composer / alterações locais), envios de ficheiros recusados, bloqueio por duas etapas, permissões, PHP antigo, SPF, páginas do projeto aparecendo em uma instalação. | `symptom` (texto livre; vazio devolve tudo) |

\* obrigatório

### Segredos

O servidor MCP nunca vê o seu servidor, banco de dados ou palavras-passe: ele só responde com texto. Os segredos (palavra-passe do banco, palavra-passe do administrador, chave SMTP, `INBOUND_SECRET`) são digitados nas perguntas do instalador, sem aparecer no ecrã, no seu servidor, e as instruções do servidor mandam o agente não mostrá-los nem guardá-los em nenhum lugar além do `.env` escrito pelo instalador. Revise o que o seu agente executa, como com qualquer agente.

### Testar à mão

```bash
curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'

curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"openmeru_dns_records","arguments":{"domain":"yourdomain.com"}}}'
```

Um `GET https://openmeru.com/mcp` responde 405 com uma descrição JSON do servidor e os comandos de conexão. Somente o openmeru.com oferece o endereço MCP; a sua instalação não o expõe.

## Adições locais do site

Tudo o que quiser na página inicial (no estilo do openmeru.com) e que não faça parte do produto (um chat, estatísticas) vai em `resources/views/partials/landing-extra.blade.php`. O ficheiro é ignorado pelo git e incluído no fim da página, portanto as atualizações nunca o sobrescrevem nem o veem como alteração local.

## Como funciona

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

Não mantém um servidor de e-mail (sem Postfix, sem IMAP, sem porta 25). A Brevo entrega o que envia. A Cloudflare aceita o que chega e entrega a um pequeno Worker. O Worker envia uma cópia para o seu Gmail e publica a mensagem original no seu servidor.

## Do que precisa

| | |
|---|---|
| Um servidor | Qualquer VPS Linux com **PHP 8.5**, **MySQL 8 / MariaDB 10.6+**, **Composer** e nginx ou Apache. O [CloudPanel](https://www.cloudpanel.io) facilita. |
| Um domínio | O DNS precisa ser gerido pela **Cloudflare** (o plano gratuito basta). |
| Uma conta Brevo | Plano gratuito: 300 e-mails por dia. <https://www.brevo.com> |
| Uma conta Gmail | Recebe uma cópia de cada mensagem que chega (a cópia catch-all) e os códigos de acesso do administrador. Crie uma só para isso, por exemplo `seuprojeto@gmail.com`. |

Extensões do PHP: `pdo_mysql`, `mbstring`, `openssl`, `sodium`, `gmp` ou `bcmath`, `dom`, `fileinfo`, `curl`, `intl`.

---

## Passo 1: Gmail para o catch-all

1. Crie uma conta Gmail para o projeto, por exemplo `seuprojeto@gmail.com`.
2. Vai usá-la duas vezes:
   - como **endereço de destino na Cloudflare**, que recebe uma cópia de toda mensagem enviada a qualquer endereço do seu domínio;
   - como **`ADMIN_OTP_EMAIL`**, que recebe o código de 6 dígitos sempre que alguém entra em `/admin`.

Mesmo com o servidor fora do ar, nenhum e-mail se perde: está tudo no Gmail.

## Passo 2: Instalar a aplicação no servidor

Primeiro crie um banco de dados MySQL e um utilizador (CloudPanel: **Databases → Add Database**) e tenha o nome, o utilizador e a palavra-passe à mão.

Depois entre no servidor por SSH **com o utilizador do site** (não como root) e execute:

```bash
curl -fsSL https://openmeru.com/install | bash
```

O instalador:

1. verifica o PHP 8.5, as extensões, o Composer e o git;
2. clona a aplicação em `~/openmeru-app` (`--dir` para mudar) e executa `composer install`;
3. inicia `php artisan openmeru:install`, que pergunta o domínio, o endereço público, o Gmail dos códigos de acesso, o banco de dados e o primeiro administrador. As palavras-passe são digitadas sem aparecer e nunca vão na linha de comandos;
4. gera a `APP_KEY`, o `INBOUND_SECRET` e as chaves de push, cria as tabelas, guarda o relay SMTP da Brevo se tiver a chave à mão, monta os caches e mostra o que falta fazer na Cloudflare.

A mesma coisa à mão (um clone novo ainda não tem as pastas graváveis, então crie-as primeiro):

```bash
git clone https://github.com/WeslleyHarakawa/OpenMeru.git openmeru-app
cd openmeru-app
mkdir -p storage/app/private storage/app/public storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache   # and chown them to the web server user if it is not you
composer install --no-dev --optimize-autoloader
php artisan openmeru:install
```

Sem essas pastas a aplicação responde 500 ("Please provide a valid cache path").

O `openmeru:install` pode ser executado de novo quando quiser: mantém o que já está definido e só pergunta o que falta. Cada resposta também pode ser passada como opção (`--domain`, `--url`, `--otp-email`, `--db-name`, `--db-user`, `--admin-email`, …; veja `php artisan openmeru:install --help`), menos as palavras-passe.

### Aponte o servidor web para `public_root`

Os ficheiros públicos ficam em `public_root/` (não em `public/`). Defina o document root do site como `~/openmeru-app/public_root`.

No CloudPanel a aplicação costuma ficar dentro da pasta do site (`~/htdocs/seudominio.com/openmeru-app`): vá em **Settings → Root Directory** do site e defina `seudominio.com/openmeru-app/public_root`. Não é preciso copiar nada, nem agora nem depois das atualizações.

#### Em uma pasta de um site existente (`https://seudominio.com/mail`)

O OpenMeru também pode ficar ao lado de outro site, em um subcaminho. Todos os links, ficheiros e formulários seguem a pasta; nada fica preso à raiz do domínio.

1. Instale normalmente, com o endereço incluindo a pasta: `--url=https://seudominio.com/mail` (ou responda isso no `openmeru:install`; é o `APP_URL` no `.env`).
2. Coloque o `public_root` nessa pasta do site: um link simbólico basta — `ln -s ~/openmeru-app/public_root ~/htdocs/seudominio.com/mail`.
3. Diga ao servidor web para encaminhar a pasta ao seu próprio `index.php`. CloudPanel/nginx: no site → **Vhost** → dentro do bloco `server` adicione

   ```nginx
   location /mail {
       try_files $uri $uri/ /mail/index.php?$query_string;
   }
   ```

   Apache: o `public_root/.htaccess` incluído já faz isso (precisa de `AllowOverride All`).
4. O `INBOUND_URL` do Worker da Cloudflare passa a ser `https://seudominio.com/mail/hooks/inbound`; o instalador mostra esse endereço.

O nome da pasta é escolhido por si (`/mail`, `/webmail`, `/correio`…). As páginas de apresentação e demonstração nunca aparecem em uma instalação, seja qual for a pasta.

O nginx precisa da regra usual do Laravel, `try_files $uri $uri/ /index.php?$query_string;`, e de HTTPS. O certificado gratuito Let's Encrypt do CloudPanel funciona, e o proxy da Cloudflare também.

Abra `https://seudominio.com/` e deve ver a página de login: em uma instalação o webmail **é** a raiz do site (`/mail`, `/webmail` e `/email` redirecionam para lá). Só o próprio openmeru.com mantém a página do projeto na raiz.

**Faça o Passo 3 (Brevo) antes de abrir `/admin`.** Entrar em `/admin` envia um código de 6 dígitos por e-mail, e o e-mail só funciona depois que o relay da Brevo está guardado. Uma caixa de correio pode entrar na raiz só com e-mail e palavra-passe a qualquer momento.

## Passo 3: Brevo, para enviar

1. Crie uma conta em <https://www.brevo.com>.
2. **Senders, Domains & Dedicated IPs → Domains → Add a domain** e informe `seudominio.com`.
3. A Brevo mostra os registos DNS: um código Brevo (TXT), DKIM (TXT ou CNAME) e DMARC (TXT). Adicione cada um em **Cloudflare → DNS → Records**. Escolha **DNS only** (nuvem cinza) nos CNAMEs. Clique em **Verify** na Brevo.
4. **SPF:** o domínio só pode ter **um** registo SPF. Junte o da Cloudflare e o da Brevo em um só:

   ```
   v=spf1 include:_spf.mx.cloudflare.net include:spf.brevo.com ~all
   ```

5. **Senders → Add a sender:** `hello@seudominio.com`.
6. **SMTP & API → SMTP → Generate a new SMTP key.** Copie o **login** (algo como `xxxx@smtp-brevo.com`) e a **chave**.
7. Guarde no OpenMeru, em **`/admin` → Configurações → SMTP** ou na linha de comandoss:

   ```bash
   php artisan openmeru:smtp smtp-relay.brevo.com 587 'your-login@smtp-brevo.com' 'your-smtp-key' hello@yourdomain.com
   ```

   A palavra-passe SMTP é guardada cifrada no banco de dados. Nunca vai para o `.env` nem para o git.

A Brevo só aceita remetentes de um domínio verificado, por isso cada caixa envia como `utilizador@seudominio.com`.

## Passo 4: Cloudflare, para receber

### 4.1 Ativar o Email Routing

1. Na Cloudflare, abra o domínio e vá em **Email → Email Routing → Get started / Enable**.
2. Deixe a Cloudflare adicionar os registos **MX** (`route1/2/3.mx.cloudflare.net`) e o registo SPF. Junte o SPF como no passo 3.4.
3. **Destination addresses → Add destination address:** o seu Gmail (`seuprojeto@gmail.com`). Abra o e-mail de verificação no Gmail e confirme.

### 4.2 Criar o Email Worker

1. **Workers & Pages → Create → Worker**, dê o nome `openmeru-mail-inbound` e clique em **Deploy**.
2. **Edit code:** substitua tudo pelo conteúdo de [`cloudflare-email-worker.js`](https://github.com/WeslleyHarakawa/OpenMeru/blob/main/cloudflare-email-worker.js) e clique em **Deploy**.
3. **Settings → Variables and Secrets:**

   | Tipo | Nome | Valor |
   |---|---|---|
   | Texto | `GMAIL` | `seuprojeto@gmail.com` |
   | Texto | `INBOUND_URL` | `https://seudominio.com/hooks/inbound` |
   | **Secret** | `INBOUND_SECRET` | o mesmo valor de `INBOUND_SECRET` no `.env` |

### 4.3 Mandar o catch-all para o Worker

Há duas formas de encaminhar o e-mail ao Worker; as duas guardam uma cópia de tudo no Gmail.

- **Catch-all → Worker** (a mais simples): todos os endereços do domínio chegam ao OpenMeru, e caixas novas funcionam assim que são criadas. Use quando nada mais recebe e-mail nesse domínio.
- **Uma regra por caixa** (a mais segura quando o domínio já encaminha e-mail para outro lugar): deixe o catch-all como está e adicione uma regra `nome@seudominio.com → Send to a Worker → openmeru-mail-inbound` para cada caixa criada em `/admin`. Endereços sem regra continuam indo para onde iam.


**Email Routing → Routing rules → Catch-all address → Edit** e defina:

- Action: **Send to a Worker**
- Destination: `openmeru-mail-inbound`
- **Enabled**: ligado

Agora o e-mail enviado a *qualquer* endereço `@seudominio.com` vai para o Worker. O Worker copia para o Gmail e entrega na caixa correspondente. E-mail para um endereço sem caixa fica só no Gmail.

## Passo 5: Testar

1. Abra `https://seudominio.com/admin` e entre com o administrador que criou. Um código chega no seu Gmail.
2. Crie uma caixa, por exemplo `teste@seudominio.com`.
3. Abra `https://seudominio.com/mail`, entre com essa caixa e envie uma mensagem para o seu Gmail e para ela mesma.
4. Responda pelo Gmail. A resposta deve aparecer na caixa de entrada em segundos, com uma cópia no Gmail.

Se o recebimento falhar, verifique:

- **Workers → openmeru-mail-inbound → Logs**: um `403` significa que os segredos não são iguais.
- **Email Routing → Activity log.**
- `storage/logs/laravel.log` no seu servidor.

---

## Assistente de IA

Cada caixa pode ter um assistente que **escreve, redige respostas, melhora, traduz e resume** e-mails, no editor e na leitura. Fica desligado até um administrador ativar em **Admin → Configurações → Assistente de IA**:

- **Sua própria chave**: escolha OpenAI, xAI (Grok) ou OpenRouter e cole uma chave desse provedor. paga direto ao provedor; o modelo padrão pode ser mudado no mesmo formulário.
- **Oryksa**: crie uma conta Oryksa, copie a chave do OpenMeru e cole aqui. As primeiras 90 interações de cada semana são gratuitas; depois, cada interação é cobrada nessa conta. Não é preciso chave de provedor.

A chave é guardada cifrada no banco de dados e nunca é mostrada de novo. Só a mensagem aberta (assunto, remetente e até 6.000 caracteres do texto) e o que o utilizador digitou vão para o provedor, e só quando alguém aperta um dos botões do assistente. Nada é enviado em segundo plano.

No editor, o assistente lê apenas a parte escrita pelo utilizador; o original citado fica intacto abaixo do resultado. O botão **Resumir** da leitura acrescenta um resumo curto acima da mensagem.

Para proxies ou gateways compatíveis, os endereços podem ser trocados no `.env`: `OPENMERU_AI_OPENAI_URL`, `OPENMERU_AI_XAI_URL`, `OPENMERU_AI_OPENROUTER_URL`.

## Tokens de API (conectores como a Oryksa)

O dono de uma caixa pode deixar uma ferramenta externa ler e enviar o seu e-mail sem compartilhar a palavra-passe: **Configurações → Segurança → Tokens de API**. Dê um nome ao token, copie-o uma vez (só aparece nesse momento) e revogue-o na mesma lista quando não precisar mais. A lista mostra quando cada token foi usado pela última vez.

A ferramenta envia o token como `Authorization: Bearer omk_…` na API da caixa, sem cookie nem token CSRF. A URL base é a sua instalação, por exemplo `https://seudominio.com` ou `https://seudominio.com/mail`.

| Chamada | O que faz |
|---|---|
| `GET /api/me` | A caixa: nome, endereço, assinatura e contagem das pastas |
| `GET /api/messages?folder=inbox&q=&page=1` | Mensagens de uma pasta (`inbox`, `sent`, `drafts`, `starred`, `archive`, `spam`, `trash`), 50 por página, com `total`, `page`, `last_page` |
| `GET /api/messages/{id}` | Uma mensagem com `text_body`, `html_body` e `attachments[]` (cada um com uma `url` que aceita o mesmo token) |
| `PATCH /api/messages/{id}` | `{"is_read": true}`, `{"is_starred": true}` ou `{"folder": "archive"}` |
| `DELETE /api/messages/{id}` | Move para a lixo, ou apaga uma mensagem que já está na lixo |
| `POST /api/send` | `to`, `cc`, `bcc` (separados por vírgula), `subject`, `body`, opcionais `body_html`, `reply_to_id` |
| `POST /api/drafts` | Os mesmos campos, guardado como rascunho |
| `POST /api/ai` | O assistente, quando ativado: `{"task": "summarize", "message_id": 12}` ou `{"task": "write", "instruction": "…"}` |

Limites: 120 pedidos por minuto por token. Um token errado ou revogado recebe `401 invalid_token`; as configurações da conta (palavra-passe, duas etapas, tokens, eliminação da caixa) respondem `403 token_scope` e continuam com o dono que fez login. Cada token pertence a uma caixa e pode fazer o que essa caixa faz, por isso trate-o como uma palavra-passe.

## Atualizações

Cada instalação consulta `https://openmeru.com/version` uma vez por dia. Quando há uma versão nova, o `/admin` mostra um aviso com **Atualizar agora** (em instalações com git: cópia do banco, `git pull`, `composer install`, migrações e caches, com o registo no ecrã) e o comando de uma linha para os demais casos.

A mesma linha que instala também atualiza. Execute com o utilizador do site:

```bash
curl -fsSL https://openmeru.com/install | bash
```

Ela descarrega o código mais recente, executa `composer install`, migra o banco de dados e refaz os caches. O `.env` e as suas configurações são mantidos. À mão:

```bash
cd ~/openmeru-app
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## Comandos

| Comando | O que faz |
|---|---|
| `php artisan openmeru:install` | Configuração interativa: `.env`, chaves, banco, domínio, administrador, SMTP, caches. Pode ser executado de novo |
| `php artisan openmeru:domain example.com` | Define o domínio das caixas (`.env` e textos) |
| `php artisan openmeru:admin email "Nome"` | Cria ou redefine uma caixa de administrador; pede a palavra-passe sem mostrá-la (também pode ir como terceiro argumento) |
| `php artisan openmeru:smtp host port login - from` | Guarda o relay SMTP (Brevo); `-` pede a chave sem mostrá-la |

## Notas de segurança

- `/hooks/inbound` recusa qualquer pedido sem o cabeçalho `X-OpenMeru-Secret` correto.
- Entrar como administrador exige a palavra-passe **e** um código de uso único enviado para `ADMIN_OTP_EMAIL`.
- As chaves SMTP e de API são cifradas com a `APP_KEY`. Faça cópia do seu `.env`.
- Nunca envie o `.env` para o git.

## Licença

MIT © Weslley Harakawa

## Sobre o autor

**Weslley Harakawa** é um empreendedor de software que vive em Portugal (W8 Atlantic). Criou o OpenMeru, um webmail de código aberto que envia e recebe e-mail sem manter um servidor de e-mail, e trabalha diretamente no produto e na engenharia.

- LinkedIn: <https://www.linkedin.com/in/weslleyharakawa>
- GitHub: <https://github.com/WeslleyHarakawa>

Se o OpenMeru é útil para si, pode [pagar um café](https://buymeacoffee.com/weslleyharakawa). ☕
