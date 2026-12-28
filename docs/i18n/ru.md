<p align="center">
  <a href="../../README.md">English</a> ·
  <a href="pt_BR.md">Português (BR)</a> ·
  <a href="pt.md">Português (PT)</a> ·
  <a href="es.md">Español</a> ·
  <a href="fr.md">Français</a> ·
  <a href="de.md">Deutsch</a> ·
  <a href="it.md">Italiano</a> ·
  <a href="nl.md">Nederlands</a> ·
  <b>Русский</b> ·
  <a href="zh.md">中文</a>
</p>

# OpenMeru Mail

Веб-почта с открытым кодом для вашего домена. Создавайте ящики `вы@вашдомен.com` в панели администратора, отправляйте через **Brevo**, получайте через **Cloudflare Email Routing** и храните копию каждого письма в **Gmail**.

- Панель администратора по адресу `/admin` (создание, поиск, открытие и удаление ящиков, вход с 6-значным кодом из письма)
- Веб-почта в корне домена, где каждый ящик видит только свою почту
- Редактор с форматированием, вложения, копия и скрытая копия, черновики, отметки, спам, корзина и поиск
- Двухфакторная защита (TOTP), push-уведомления, фото профиля, подпись и автопересылка
- Ваши название, логотип, значок и цвета на всех экранах; самообновление с openmeru.com
- 10 языков: English, Português (BR и PT), Español, Français, Deutsch, Italiano, Nederlands, Русский и 中文
- Светлая и тёмная темы, удобно с телефона

Сайт: <https://openmeru.com>. Демонстрация (только чтение): [почтовый ящик](https://demo.openmeru.com) и [администрирование](https://demo.openmeru.com/admin).

---

## Установка с помощью ИИ-агента (MCP)

openmeru.com также является сервером **Model Context Protocol**. Подключите к нему ИИ-агента для программирования и попросите установить, настроить или починить OpenMeru на вашем сервере. Агент выполняет команды; MCP-сервер знает продукт: точные параметры установщика, шаги в Cloudflare и Brevo, DNS-записи и решения частых сбоев.

- Адрес: `https://openmeru.com/mcp`
- Транспорт: Streamable HTTP (без состояния, JSON-RPC 2.0 через POST). Без ключа API, без учётной записи, ничего устанавливать не нужно.
- Версия протокола: `2025-03-26`. Возможности: только инструменты (без resources и prompts).

### Подключение агента

| Клиент | Как |
|---|---|
| Codex | `codex mcp add openmeru --url https://openmeru.com/mcp` |
| Cursor | добавьте в `~/.cursor/mcp.json`: `{"mcpServers":{"openmeru":{"url":"https://openmeru.com/mcp"}}}` |
| Windsurf, Zed и другие | любой клиент с поддержкой MCP по HTTP: URL `https://openmeru.com/mcp`, без авторизации |

Запускайте агента **на сервере, где будет работать OpenMeru** (войдите по SSH под пользователем сайта и запустите там), чтобы он сам выполнял команды установки. С вашего компьютера тоже можно, если агент достаёт до сервера по SSH.

### Что сказать

> Установи OpenMeru на этот сервер для домена **вашдомен.com**. Администратор — **admin@вашдомен.com**, а Gmail для копии всей почты — **вашпроект@gmail.com**. На сервере стоит CloudPanel.

Также подойдёт: *«Обнови OpenMeru»*, *«Почта не приходит, выясни почему»*, *«Переключи отправку на SMTP2GO»*, *«Дай DNS-записи для вашдомен.com»*, *«Настрой Cloudflare Worker»*.

### Инструменты

| Инструмент | Что возвращает | Аргументы |
|---|---|---|
| `openmeru_overview` | Что такое OpenMeru, что нужно, как связаны части и как идёт установка. Агент читает это первым. | – |
| `openmeru_version` | Последняя версия, репозиторий, пакет (tar.gz), установщик и адрес версий. | – |
| `openmeru_install_plan` | Шаги по порядку и точные команды для домена: база данных, установщик одной строкой со всеми параметрами, document root, HTTPS, отправка, приём, проверка, обновления. | `domain`*, `otp_email`*, `admin_email`*, `url`, `admin_name`, `db_name`, `db_user`, `panel` (`cloudpanel` или `plain`), `install_dir` |
| `openmeru_cloudflare_worker` | Код Email Worker и шаги в Cloudflare: Email Routing, адрес назначения, переменные Worker (`GMAIL`, `INBOUND_URL`, `INBOUND_SECRET`), правило маршрутизации. | `domain`*, `url`, `gmail` |
| `openmeru_dns_records` | MX, единый объединённый SPF (Cloudflare + сервис отправки), DKIM, DMARC, запись сайта, отправитель и SMTP-ключ в Brevo. | `domain`*, `provider` (`brevo`, `smtp2go`, `mailgun`, `postmark`, `sendgrid`, `ses`, `resend`, `custom`) |
| `openmeru_commands` | Команды artisan установки (`openmeru:install`, `openmeru:admin`, `openmeru:smtp`, `openmeru:domain`, `openmeru:update`, команды кэша) и их параметры. | – |
| `openmeru_troubleshoot` | Известные сбои и решения: почта не приходит, 403 от Worker, не приходит код администратора, ошибка обновления (git / HOME у composer / локальные изменения), отклонённые загрузки, блокировка 2FA, права, старый PHP, SPF, страницы проекта на установке. | `symptom` (свободный текст; пусто — вернёт всё) |

\* обязательно

### Секреты

MCP-сервер не видит ни вашего сервера, ни базы, ни паролей: он только отвечает текстом. Секреты (пароль базы, пароль администратора, SMTP-ключ, `INBOUND_SECRET`) вводятся в вопросы установщика без отображения, на вашем сервере, а инструкции сервера требуют от агента нигде их не выводить и не хранить, кроме файла `.env`, который пишет установщик. Проверяйте, что выполняет ваш агент, как и с любым агентом.

### Проверить вручную

```bash
curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'

curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"openmeru_dns_records","arguments":{"domain":"yourdomain.com"}}}'
```

Запрос `GET https://openmeru.com/mcp` отвечает 405 с JSON-описанием сервера и командами подключения. MCP-адрес есть только у openmeru.com; ваша установка его не открывает.

## Собственные дополнения сайта

Всё, что вы хотите видеть на главной странице (как у openmeru.com) и что не входит в продукт (чат, аналитика), кладётся в `resources/views/partials/landing-extra.blade.php`. Файл игнорируется git и подключается в конце страницы, поэтому обновления его не перезаписывают и не считают локальным изменением.

## Как это работает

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

Свой почтовый сервер не нужен (ни Postfix, ни IMAP, ни порта 25). Brevo доставляет исходящую почту. Cloudflare принимает входящую и передаёт небольшому Worker. Worker отправляет копию в ваш Gmail и передаёт исходное письмо на ваш сервер.

## Что понадобится

| | |
|---|---|
| Сервер | Любой Linux VPS с **PHP 8.5**, **MySQL 8 / MariaDB 10.6+**, **Composer** и nginx или Apache. С [CloudPanel](https://www.cloudpanel.io) это просто. |
| Домен | Его DNS должен управляться в **Cloudflare** (бесплатного тарифа достаточно). |
| Аккаунт Brevo | Бесплатно: 300 писем в день. <https://www.brevo.com> |
| Аккаунт Gmail | Получает копию каждого входящего письма и коды входа администратора. Создайте отдельный, например `вашпроект@gmail.com`. |

Расширения PHP: `pdo_mysql`, `mbstring`, `openssl`, `sodium`, `gmp` или `bcmath`, `dom`, `fileinfo`, `curl`, `intl`.

---

## Шаг 1: Gmail для всей почты

1. Создайте аккаунт Gmail для проекта, например `вашпроект@gmail.com`.
2. Он пригодится дважды:
   - как **адрес назначения в Cloudflare**, получающий копию каждого письма на любой адрес вашего домена;
   - как **`ADMIN_OTP_EMAIL`**, получающий 6-значный код при каждом входе в `/admin`.

Даже если сервер недоступен, почта не теряется: всё есть в Gmail.

## Шаг 2: Установка приложения на сервер

Сначала создайте базу MySQL и пользователя (CloudPanel: **Databases → Add Database**) и держите под рукой имя, пользователя и пароль.

Затем войдите по SSH **под пользователем сайта** (не root) и выполните:

```bash
curl -fsSL https://openmeru.com/install | bash
```

Установщик:

1. проверяет PHP 8.5, расширения, Composer и git;
2. клонирует приложение в `~/openmeru-app` (меняется через `--dir`) и выполняет `composer install`;
3. запускает `php artisan openmeru:install`, который спрашивает домен, публичный URL, Gmail для кодов входа, базу данных и первого администратора. Пароли вводятся без отображения и не передаются в командной строке;
4. создаёт `APP_KEY`, `INBOUND_SECRET` и ключи push, создаёт таблицы, сохраняет SMTP-реле Brevo, если ключ под рукой, собирает кэши и показывает, что осталось сделать в Cloudflare.

То же вручную (в свежем клоне ещё нет папок с правом записи, создайте их сначала):

```bash
git clone https://github.com/WeslleyHarakawa/OpenMeru.git openmeru-app
cd openmeru-app
mkdir -p storage/app/private storage/app/public storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache   # and chown them to the web server user if it is not you
composer install --no-dev --optimize-autoloader
php artisan openmeru:install
```

Без этих папок приложение отвечает 500 («Please provide a valid cache path»).

`openmeru:install` можно запускать повторно: заданное сохраняется, спрашивается только недостающее. Любой ответ, кроме паролей, можно передать параметром (`--domain`, `--url`, `--otp-email`, `--db-name`, `--db-user`, `--admin-email`, …; см. `php artisan openmeru:install --help`).

### Направьте веб-сервер на `public_root`

Публичные файлы лежат в `public_root/` (не в `public/`). Укажите document root сайта: `~/openmeru-app/public_root`.

В CloudPanel приложение обычно лежит в папке сайта (`~/htdocs/вашдомен.com/openmeru-app`): откройте **Settings → Root Directory** сайта и укажите `вашдомен.com/openmeru-app/public_root`. Копировать ничего не нужно ни сейчас, ни после обновлений.

#### В папке существующего сайта (`https://вашдомен.com/mail`)

OpenMeru может работать рядом с другим сайтом, в подпапке. Все ссылки, файлы и формы следуют за папкой; к корню домена ничего не привязано.

1. Установите как обычно, указав URL с папкой: `--url=https://вашдомен.com/mail` (или ответьте в `openmeru:install`; это `APP_URL` в `.env`).
2. Поместите `public_root` в эту папку сайта: достаточно символической ссылки — `ln -s ~/openmeru-app/public_root ~/htdocs/вашдомен.com/mail`.
3. Настройте веб-сервер, чтобы папка шла в свой `index.php`. CloudPanel/nginx: сайт → **Vhost** → внутри блока `server` добавьте

   ```nginx
   location /mail {
       try_files $uri $uri/ /mail/index.php?$query_string;
   }
   ```

   Apache: прилагаемый `public_root/.htaccess` уже это делает (нужен `AllowOverride All`).
4. Тогда `INBOUND_URL` для Cloudflare Worker — `https://вашдомен.com/mail/hooks/inbound`; установщик его покажет.

Имя папки выбираете вы (`/mail`, `/webmail`, `/pochta`…). Главная и демонстрационные страницы проекта на установке не показываются ни в какой папке.

Для nginx нужно обычное правило Laravel `try_files $uri $uri/ /index.php?$query_string;` и HTTPS. Подойдёт бесплатный сертификат Let's Encrypt в CloudPanel и прокси Cloudflare.

Откройте `https://вашдомен.com/` — должна появиться страница входа: на установке веб-почта **и есть** корень сайта (`/mail`, `/webmail` и `/email` ведут туда). Только openmeru.com держит в корне страницу проекта.

**Выполните шаг 3 (Brevo) до открытия `/admin`.** Вход в `/admin` отправляет 6-значный код по почте, а почта работает только после сохранения реле Brevo. Ящик может в любой момент войти в корне по адресу и паролю.

## Шаг 3: Brevo для отправки

1. Создайте аккаунт на <https://www.brevo.com>.
2. **Senders, Domains & Dedicated IPs → Domains → Add a domain** и введите `вашдомен.com`.
3. Brevo покажет DNS-записи: код Brevo (TXT), DKIM (TXT или CNAME) и DMARC (TXT). Добавьте каждую в **Cloudflare → DNS → Records**. Для CNAME выберите **DNS only** (серое облако). Нажмите **Verify** в Brevo.
4. **SPF:** у домена может быть только **одна** SPF-запись. Объедините записи Cloudflare и Brevo:

   ```
   v=spf1 include:_spf.mx.cloudflare.net include:spf.brevo.com ~all
   ```

5. **Senders → Add a sender:** `hello@вашдомен.com`.
6. **SMTP & API → SMTP → Generate a new SMTP key.** Скопируйте **логин** (вида `xxxx@smtp-brevo.com`) и **ключ**.
7. Сохраните их в OpenMeru: **`/admin` → Настройки → SMTP** или из командной строки:

   ```bash
   php artisan openmeru:smtp smtp-relay.brevo.com 587 'your-login@smtp-brevo.com' 'your-smtp-key' hello@yourdomain.com
   ```

   SMTP-пароль хранится в базе в зашифрованном виде. Он не попадает ни в `.env`, ни в git.

Brevo принимает отправителей только с подтверждённого домена, поэтому каждый ящик отправляет как `пользователь@вашдомен.com`.

## Шаг 4: Cloudflare для приёма

### 4.1 Включите Email Routing

1. В Cloudflare откройте домен: **Email → Email Routing → Get started / Enable**.
2. Позвольте Cloudflare добавить записи **MX** (`route1/2/3.mx.cloudflare.net`) и SPF. Объедините SPF, как в шаге 3.4.
3. **Destination addresses → Add destination address:** ваш Gmail (`вашпроект@gmail.com`). Откройте письмо подтверждения в Gmail и подтвердите.

### 4.2 Создайте Email Worker

1. **Workers & Pages → Create → Worker**, назовите `openmeru-mail-inbound`, затем **Deploy**.
2. **Edit code:** замените всё содержимым [`cloudflare-email-worker.js`](https://github.com/WeslleyHarakawa/OpenMeru/blob/main/cloudflare-email-worker.js), затем **Deploy**.
3. **Settings → Variables and Secrets:**

   | Тип | Имя | Значение |
   |---|---|---|
   | Текст | `GMAIL` | `вашпроект@gmail.com` |
   | Текст | `INBOUND_URL` | `https://вашдомен.com/hooks/inbound` |
   | **Secret** | `INBOUND_SECRET` | то же значение, что `INBOUND_SECRET` в `.env` |

### 4.3 Направьте всю почту в Worker

Есть два способа направить почту в Worker; оба сохраняют копию всего в Gmail.

- **Catch-all → Worker** (самый простой): все адреса домена попадают в OpenMeru, новые ящики работают сразу после создания. Подходит, если почту этого домена больше ничто не принимает.
- **Правило на каждый ящик** (самый безопасный, если домен уже пересылает почту в другое место): не меняйте catch-all и добавьте правило `имя@вашдомен.com → Send to a Worker → openmeru-mail-inbound` для каждого ящика из `/admin`. Адреса без правила идут туда же, куда и раньше.


**Email Routing → Routing rules → Catch-all address → Edit**, затем задайте:

- Action: **Send to a Worker**
- Destination: `openmeru-mail-inbound`
- **Enabled**: включено

Теперь письма на *любой* адрес `@вашдомен.com` идут в Worker. Он копирует их в Gmail и доставляет в нужный ящик. Письма на адрес без ящика остаются только в Gmail.

## Шаг 5: Проверка

1. Откройте `https://вашдомен.com/admin` и войдите созданным администратором. Код придёт в ваш Gmail.
2. Создайте ящик, например `test@вашдомен.com`.
3. Откройте `https://вашдомен.com/mail`, войдите в этот ящик и отправьте письмо на свой Gmail и самому себе.
4. Ответьте из Gmail. Ответ должен появиться во входящих за несколько секунд, с копией в Gmail.

Если приём не работает, проверьте:

- **Workers → openmeru-mail-inbound → Logs**: `403` означает, что секреты не совпадают.
- **Email Routing → Activity log.**
- `storage/logs/laravel.log` на вашем сервере.

---

## ИИ-помощник

Каждый ящик может получить помощника, который **пишет письма, готовит ответы, улучшает, переводит и кратко пересказывает** почту — в редакторе и при чтении. Он выключен, пока администратор не включит его в **Admin → Настройки → ИИ-помощник**:

- **Свой ключ**: выберите OpenAI, xAI (Grok) или OpenRouter и вставьте ключ этого поставщика. Вы платите поставщику напрямую; модель по умолчанию меняется в той же форме.
- **Oryksa**: создайте аккаунт Oryksa, скопируйте ключ OpenMeru и вставьте сюда. Первые 90 обращений в неделю бесплатны, дальше каждое списывается с этого аккаунта. Ключ поставщика не нужен.

Ключ хранится в базе зашифрованным и больше не показывается. Поставщику отправляются только открытое письмо (тема, отправитель и до 6000 знаков текста) и то, что набрал пользователь, и только по нажатию кнопки помощника. В фоне ничего не отправляется.

В редакторе помощник читает только написанное пользователем; цитируемый оригинал остаётся под результатом без изменений. Кнопка **Кратко** добавляет краткий пересказ над письмом.

Для прокси и совместимых шлюзов адреса меняются в `.env`: `OPENMERU_AI_OPENAI_URL`, `OPENMERU_AI_XAI_URL`, `OPENMERU_AI_OPENROUTER_URL`.

## Токены API (коннекторы, например Oryksa)

Владелец ящика может разрешить внешнему инструменту читать и отправлять почту, не сообщая пароль: **Настройки → Безопасность → Токены API**. Дайте токену имя, скопируйте его один раз (он показывается только тогда) и отзовите в том же списке, когда он не нужен. В списке видно, когда токен использовался в последний раз.

Инструмент передаёт токен как `Authorization: Bearer omk_…` в API ящика, без cookie и CSRF-токена. Базовый URL — ваша установка, например `https://вашдомен.com` или `https://вашдомен.com/mail`.

| Вызов | Что делает |
|---|---|
| `GET /api/me` | Ящик: имя, адрес, подпись, счётчики папок |
| `GET /api/messages?folder=inbox&q=&page=1` | Письма папки (`inbox`, `sent`, `drafts`, `starred`, `archive`, `spam`, `trash`), по 50 на странице, с `total`, `page`, `last_page` |
| `GET /api/messages/{id}` | Одно письмо с `text_body`, `html_body` и `attachments[]` (у каждого `url`, принимающий тот же токен) |
| `PATCH /api/messages/{id}` | `{"is_read": true}`, `{"is_starred": true}` или `{"folder": "archive"}` |
| `DELETE /api/messages/{id}` | Перемещает в корзину или удаляет письмо, уже лежащее в ней |
| `POST /api/send` | `to`, `cc`, `bcc` (через запятую), `subject`, `body`, необязательно `body_html`, `reply_to_id` |
| `POST /api/drafts` | Те же поля, сохраняется как черновик |
| `POST /api/ai` | Помощник, если включён: `{"task": "summarize", "message_id": 12}` или `{"task": "write", "instruction": "…"}` |

Ограничения: 120 запросов в минуту на токен. Неверный или отозванный токен получает `401 invalid_token`; настройки учётной записи (пароль, двухфакторная защита, токены, удаление ящика) отвечают `403 token_scope` и остаются только владельцу после входа. Токен принадлежит одному ящику и может всё, что может ящик, поэтому берегите его как пароль.

## Обновления

Каждая установка раз в день запрашивает `https://openmeru.com/version`. Когда выходит новая версия, в `/admin` появляется уведомление с кнопкой **Обновить** (для установок из git: копия базы, `git pull`, `composer install`, миграции, кэши, с журналом на экране) и команда одной строкой для остальных случаев.

Та же строка, что устанавливает, и обновляет. Выполните под пользователем сайта:

```bash
curl -fsSL https://openmeru.com/install | bash
```

Она берёт свежий код, выполняет `composer install`, мигрирует базу и пересобирает кэши. `.env` и настройки сохраняются. Вручную:

```bash
cd ~/openmeru-app
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## Команды

| Команда | Что делает |
|---|---|
| `php artisan openmeru:install` | Интерактивная настройка: `.env`, ключи, база, домен, администратор, SMTP, кэши. Можно запускать повторно |
| `php artisan openmeru:domain example.com` | Задаёт домен ящиков (`.env` и тексты) |
| `php artisan openmeru:admin email "Имя"` | Создаёт или сбрасывает ящик администратора; спрашивает пароль без отображения (можно передать третьим аргументом) |
| `php artisan openmeru:smtp host port login - from` | Сохраняет SMTP-реле (Brevo); `-` запрашивает ключ без отображения |

## Безопасность

- `/hooks/inbound` отклоняет любой запрос без верного заголовка `X-OpenMeru-Secret`.
- Вход администратора требует пароль **и** одноразовый код, отправленный на `ADMIN_OTP_EMAIL`.
- SMTP- и API-ключи зашифрованы с помощью `APP_KEY`. Делайте копию `.env`.
- Никогда не добавляйте `.env` в git.

## Лицензия

MIT © Weslley Harakawa

## Об авторе

**Weslley Harakawa** — предприниматель в сфере ПО из Португалии (W8 Atlantic). Он создал OpenMeru, веб-почту с открытым кодом, которая отправляет и получает письма без собственного почтового сервера, и сам участвует в разработке продукта.

- LinkedIn: <https://www.linkedin.com/in/weslleyharakawa>
- GitHub: <https://github.com/WeslleyHarakawa>

Если OpenMeru вам полезен, можете [угостить кофе](https://buymeacoffee.com/weslleyharakawa). ☕
