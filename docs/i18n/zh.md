<p align="center">
  <a href="../../README.md">English</a> ·
  <a href="pt_BR.md">Português (BR)</a> ·
  <a href="pt.md">Português (PT)</a> ·
  <a href="es.md">Español</a> ·
  <a href="fr.md">Français</a> ·
  <a href="de.md">Deutsch</a> ·
  <a href="it.md">Italiano</a> ·
  <a href="nl.md">Nederlands</a> ·
  <a href="ru.md">Русский</a> ·
  <b>中文</b>
</p>

# OpenMeru Mail

用于您自有域名的开源网页邮箱。在管理面板中创建 `you@yourdomain.com` 邮箱，通过 **Brevo** 发信，通过 **Cloudflare Email Routing** 收信，并在 **Gmail** 中为每封邮件保留一份备份。

- 管理面板位于 `/admin`（创建、搜索、打开和删除邮箱，登录时通过邮件发送 6 位验证码）
- 网页邮箱位于域名根目录，每个邮箱只能看到自己的邮件
- 富文本编辑器、附件、抄送/密送、草稿、星标、垃圾邮件、回收站和搜索
- 两步验证（TOTP）、推送通知、头像、签名和自动转发
- 所有页面使用您的名称、标志、图标和颜色；从 openmeru.com 自动更新
- 10 种语言：English、Português（BR 和 PT）、Español、Français、Deutsch、Italiano、Nederlands、Русский 和中文
- 浅色和深色主题，适配手机

网站：<https://openmeru.com>。在线演示（只读）：[邮箱](https://demo.openmeru.com) 和 [管理后台](https://demo.openmeru.com/admin)。

---

## 使用 AI 代理安装（MCP）

openmeru.com 同时也是一个 **Model Context Protocol** 服务器。连接 AI 编程代理，让它在您的服务器上安装、配置或修复 OpenMeru。代理负责执行命令；MCP 服务器了解本产品：安装程序的准确参数、Cloudflare 和 Brevo 的操作步骤、DNS 记录以及常见故障的解决办法。

- 地址：`https://openmeru.com/mcp`
- 传输方式：Streamable HTTP（无状态，通过 POST 发送 JSON-RPC 2.0）。无需 API 密钥、无需账户，您这边无需安装任何东西。
- 协议版本：`2025-03-26`。功能：仅工具（不含 resources 和 prompts）。

### 连接您的代理

| 客户端 | 方法 |
|---|---|
| Codex | `codex mcp add openmeru --url https://openmeru.com/mcp` |
| Cursor | 添加到 `~/.cursor/mcp.json`：`{"mcpServers":{"openmeru":{"url":"https://openmeru.com/mcp"}}}` |
| Windsurf、Zed 等 | 任何支持 HTTP MCP 服务器的客户端：URL `https://openmeru.com/mcp`，无需认证 |

请**在将要运行 OpenMeru 的服务器上**运行代理（用站点用户通过 SSH 登录后启动），这样它可以自己执行安装命令。如果代理能通过 SSH 访问服务器，在您的电脑上运行也可以。

### 可以这样说

> 在这台服务器上为域名 **yourdomain.com** 安装 OpenMeru。管理员是 **admin@yourdomain.com**，接收全部邮件副本的 Gmail 是 **yourproject@gmail.com**。服务器使用 CloudPanel。

也可以说：*“更新 OpenMeru”*、*“收不到邮件，查一下原因”*、*“把发信换成 SMTP2GO”*、*“给我 yourdomain.com 的 DNS 记录”*、*“配置 Cloudflare Worker”*。

### 工具

| 工具 | 返回内容 | 参数 |
|---|---|---|
| `openmeru_overview` | OpenMeru 是什么、需要什么、各部分如何配合以及安装流程。代理会先读取它。 | – |
| `openmeru_version` | 最新版本、代码仓库、安装包（tar.gz）、安装程序和版本地址。 | – |
| `openmeru_install_plan` | 针对某个域名的分步骤操作和准确命令：数据库、带全部参数的一行安装命令、网站根目录、HTTPS、发信、收信、测试、更新。 | `domain`*、`otp_email`*、`admin_email`*、`url`、`admin_name`、`db_name`、`db_user`、`panel`（`cloudpanel` 或 `plain`）、`install_dir` |
| `openmeru_cloudflare_worker` | Email Worker 源代码及 Cloudflare 步骤：Email Routing、目标地址、Worker 变量（`GMAIL`、`INBOUND_URL`、`INBOUND_SECRET`）、路由规则。 | `domain`*、`url`、`gmail` |
| `openmeru_dns_records` | MX、合并后的唯一 SPF（Cloudflare + 发信服务）、DKIM、DMARC、站点记录，以及 Brevo 发件人和 SMTP 密钥设置。 | `domain`*、`provider`（`brevo`、`smtp2go`、`mailgun`、`postmark`、`sendgrid`、`ses`、`resend`、`custom`） |
| `openmeru_commands` | 安装实例的 artisan 命令（`openmeru:install`、`openmeru:admin`、`openmeru:smtp`、`openmeru:domain`、`openmeru:update`、缓存命令）及其参数。 | – |
| `openmeru_troubleshoot` | 已知故障及解决办法：收不到邮件、Worker 返回 403、收不到管理员验证码、更新失败（git / composer HOME / 本地改动）、上传被拒、两步验证锁定、权限、PHP 版本过旧、SPF、安装实例上出现项目页面。 | `symptom`（自由文本；留空返回全部） |

\* 必填

### 密钥

MCP 服务器看不到您的服务器、数据库或密码：它只返回文字。各类密钥（数据库密码、管理员密码、SMTP 密钥、`INBOUND_SECRET`）在您的服务器上以不回显方式输入到安装程序中，服务器的指令要求代理除安装程序写入的 `.env` 外，不得在任何地方输出或保存它们。和使用任何代理一样，请检查它执行的内容。

### 手动试用

```bash
curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'

curl -s -X POST https://openmeru.com/mcp -H 'Content-Type: application/json'   -d '{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"openmeru_dns_records","arguments":{"domain":"yourdomain.com"}}}'
```

`GET https://openmeru.com/mcp` 会返回 405，并附带服务器的 JSON 说明和连接命令。只有 openmeru.com 提供 MCP 地址；您自己的安装不会开放它。

## 站点自定义内容

您想放在首页（openmeru.com 那种页面）但不属于产品本身的内容（聊天组件、统计代码），请写在 `resources/views/partials/landing-extra.blade.php`。该文件被 git 忽略并在首页末尾引入，因此更新永远不会覆盖它，也不会把它视为本地改动。

## 工作原理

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

您无需运行邮件服务器（没有 Postfix、没有 IMAP、不用 25 端口）。Brevo 投递发出的邮件。Cloudflare 接收来信并交给一个小型 Worker。Worker 把副本发到您的 Gmail，并把原始邮件提交到您的服务器。

## 需要准备什么

| | |
|---|---|
| 一台服务器 | 任意 Linux VPS，装有 **PHP 8.5**、**MySQL 8 / MariaDB 10.6+**、**Composer** 以及 nginx 或 Apache。使用 [CloudPanel](https://www.cloudpanel.io) 会很方便。 |
| 一个域名 | DNS 须由 **Cloudflare** 管理（免费套餐即可）。 |
| 一个 Brevo 账户 | 免费套餐：每天 300 封。<https://www.brevo.com> |
| 一个 Gmail 账户 | 接收每封来信的副本以及管理员登录验证码。请专门新建一个，例如 `yourproject@gmail.com`。 |

PHP 扩展：`pdo_mysql`、`mbstring`、`openssl`、`sodium`、`gmp` 或 `bcmath`、`dom`、`fileinfo`、`curl`、`intl`。

---

## 第 1 步：用于接收全部邮件的 Gmail

1. 为项目创建一个 Gmail 账户，例如 `yourproject@gmail.com`。
2. 它有两个用途：
   - 作为 **Cloudflare 目标地址**，接收发往您域名任意地址的每封邮件的副本；
   - 作为 **`ADMIN_OTP_EMAIL`**，每次有人登录 `/admin` 时接收 6 位验证码。

即使服务器宕机，邮件也不会丢失：全部都在 Gmail 里。

## 第 2 步：在服务器上安装应用

先创建 MySQL 数据库和用户（CloudPanel：**Databases → Add Database**），备好库名、用户名和密码。

然后**用站点用户**（不要用 root）通过 SSH 登录服务器并运行：

```bash
curl -fsSL https://openmeru.com/install | bash
```

安装程序会：

1. 检查 PHP 8.5、扩展、Composer 和 git；
2. 把应用克隆到 `~/openmeru-app`（可用 `--dir` 更改）并运行 `composer install`；
3. 启动 `php artisan openmeru:install`，询问域名、公开网址、接收验证码的 Gmail、数据库和第一个管理员。密码输入时不回显，也不会出现在命令行中；
4. 生成 `APP_KEY`、`INBOUND_SECRET` 和推送密钥，建表，如果您手头有密钥则保存 Brevo SMTP 中继，构建缓存，并列出 Cloudflare 中还需要做的事。

手动完成同样的步骤（新克隆的代码还没有可写目录，请先创建）：

```bash
git clone https://github.com/WeslleyHarakawa/OpenMeru.git openmeru-app
cd openmeru-app
mkdir -p storage/app/private storage/app/public storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache   # and chown them to the web server user if it is not you
composer install --no-dev --optimize-autoloader
php artisan openmeru:install
```

没有这些目录，应用会返回 500（“Please provide a valid cache path”）。

`openmeru:install` 可以随时重新运行：已设置的内容保持不变，只询问缺少的部分。除密码外，每个回答也可以作为参数传入（`--domain`、`--url`、`--otp-email`、`--db-name`、`--db-user`、`--admin-email` 等；见 `php artisan openmeru:install --help`）。

### 将 Web 服务器指向 `public_root`

公开文件位于 `public_root/`（不是 `public/`）。请把网站根目录设为 `~/openmeru-app/public_root`。

在 CloudPanel 上，应用通常放在站点文件夹内（`~/htdocs/yourdomain.com/openmeru-app`）：进入站点的 **Settings → Root Directory**，设为 `yourdomain.com/openmeru-app/public_root`。现在和更新之后都无需复制任何文件。

#### 安装在现有网站的子目录中（`https://yourdomain.com/mail`）

OpenMeru 也可以与另一个网站共存，放在子路径下。所有链接、资源和表单都跟随该目录，没有任何内容写死在域名根目录。

1. 照常安装，网址中带上目录：`--url=https://yourdomain.com/mail`（或在 `openmeru:install` 中回答；即 `.env` 中的 `APP_URL`）。
2. 把 `public_root` 放到站点的该目录：一个软链接即可 — `ln -s ~/openmeru-app/public_root ~/htdocs/yourdomain.com/mail`。
3. 让 Web 服务器把该目录交给它自己的 `index.php`。CloudPanel/nginx：站点 → **Vhost** → 在 `server` 块中添加

   ```nginx
   location /mail {
       try_files $uri $uri/ /mail/index.php?$query_string;
   }
   ```

   Apache：随附的 `public_root/.htaccess` 已经处理（需要 `AllowOverride All`）。
4. 此时 Cloudflare Worker 的 `INBOUND_URL` 为 `https://yourdomain.com/mail/hooks/inbound`；安装程序会显示它。

目录名由您决定（`/mail`、`/webmail` 等）。无论装在哪个目录，安装实例都不会出现项目首页和演示页面。

nginx 需要常规的 Laravel 规则 `try_files $uri $uri/ /index.php?$query_string;` 以及 HTTPS。CloudPanel 的免费 Let's Encrypt 证书可用，Cloudflare 代理也可以。

打开 `https://yourdomain.com/`，应看到登录页面：在安装实例上，网页邮箱**就是**网站根目录（`/mail`、`/webmail` 和 `/email` 都会跳转到那里）。只有 openmeru.com 本身在根目录保留项目页面。

**打开 `/admin` 之前请先完成第 3 步（Brevo）。** 登录 `/admin` 会通过邮件发送 6 位验证码，而只有保存了 Brevo 中继后邮件才能发出。普通邮箱随时可以在根目录用邮箱地址和密码登录。

## 第 3 步：用 Brevo 发信

1. 在 <https://www.brevo.com> 注册账户。
2. 进入 **Senders, Domains & Dedicated IPs → Domains → Add a domain**，输入 `yourdomain.com`。
3. Brevo 会显示 DNS 记录：Brevo 验证码（TXT）、DKIM（TXT 或 CNAME）和 DMARC（TXT）。在 **Cloudflare → DNS → Records** 中逐条添加。CNAME 请选 **DNS only**（灰色云朵）。在 Brevo 中点击 **Verify**。
4. **SPF：** 一个域名只能有**一条** SPF 记录。请把 Cloudflare 和 Brevo 的合并为一条：

   ```
   v=spf1 include:_spf.mx.cloudflare.net include:spf.brevo.com ~all
   ```

5. **Senders → Add a sender：** `hello@yourdomain.com`。
6. **SMTP & API → SMTP → Generate a new SMTP key。** 复制**登录名**（类似 `xxxx@smtp-brevo.com`）和**密钥**。
7. 保存到 OpenMeru：**`/admin` → 设置 → SMTP**，或使用命令行：

   ```bash
   php artisan openmeru:smtp smtp-relay.brevo.com 587 'your-login@smtp-brevo.com' 'your-smtp-key' hello@yourdomain.com
   ```

   SMTP 密码在数据库中加密保存，绝不会写入 `.env` 或 git。

Brevo 只接受已验证域名的发件人，因此每个邮箱都以 `user@yourdomain.com` 发信。

## 第 4 步：用 Cloudflare 收信

### 4.1 开启 Email Routing

1. 在 Cloudflare 中打开域名，进入 **Email → Email Routing → Get started / Enable**。
2. 让 Cloudflare 添加它的 **MX** 记录（`route1/2/3.mx.cloudflare.net`）和 SPF 记录。按第 3.4 步合并 SPF。
3. **Destination addresses → Add destination address：** 填您的 Gmail（`yourproject@gmail.com`）。在 Gmail 中打开验证邮件并确认。

### 4.2 创建 Email Worker

1. **Workers & Pages → Create → Worker**，命名为 `openmeru-mail-inbound`，然后 **Deploy**。
2. **Edit code：** 用 [`cloudflare-email-worker.js`](https://github.com/WeslleyHarakawa/OpenMeru/blob/main/cloudflare-email-worker.js) 的内容替换全部代码，然后 **Deploy**。
3. **Settings → Variables and Secrets：**

   | 类型 | 名称 | 值 |
   |---|---|---|
   | Text | `GMAIL` | `yourproject@gmail.com` |
   | Text | `INBOUND_URL` | `https://yourdomain.com/hooks/inbound` |
   | **Secret** | `INBOUND_SECRET` | 与 `.env` 中 `INBOUND_SECRET` 相同的值 |

### 4.3 把全部邮件交给 Worker

有两种方式把邮件路由到 Worker；两种都会在 Gmail 中保留全部副本。

- **Catch-all → Worker**（最简单）：域名下所有地址都进入 OpenMeru，新建的邮箱立即可用。适用于该域名没有其他收信服务的情况。
- **每个邮箱一条规则**（域名已经在别处转发邮件时最稳妥）：保留原有 catch-all，为在 `/admin` 中创建的每个邮箱添加规则 `name@yourdomain.com → Send to a Worker → openmeru-mail-inbound`。没有规则的地址照旧投递。


**Email Routing → Routing rules → Catch-all address → Edit**，设置：

- Action：**Send to a Worker**
- Destination：`openmeru-mail-inbound`
- **Enabled**：开启

现在发往*任意* `@yourdomain.com` 地址的邮件都会进入 Worker。Worker 复制一份到 Gmail，并投递到对应邮箱。发往没有邮箱的地址的邮件只留在 Gmail 中。

## 第 5 步：测试

1. 打开 `https://yourdomain.com/admin`，用创建的管理员登录。验证码会发到您的 Gmail。
2. 创建一个邮箱，例如 `test@yourdomain.com`。
3. 打开 `https://yourdomain.com/mail`，用该邮箱登录，给您的 Gmail 和它自己各发一封邮件。
4. 从 Gmail 回复。回复应在几秒内出现在收件箱中，同时 Gmail 里有副本。

如果收不到邮件，请检查：

- **Workers → openmeru-mail-inbound → Logs**：`403` 表示两边密钥不一致。
- **Email Routing → Activity log。**
- 服务器上的 `storage/logs/laravel.log`。

---

## AI 助手

每个邮箱都可以使用助手在写信和读信界面**撰写、起草回复、润色、翻译和总结**邮件。需要管理员在 **Admin → 设置 → AI 助手** 中开启：

- **使用自己的密钥**：选择 OpenAI、xAI（Grok）或 OpenRouter，粘贴该服务商的密钥。费用直接付给服务商；默认模型可在同一表单中修改。
- **Oryksa**：注册 Oryksa 账户，复制其中的 OpenMeru 密钥并粘贴到此处。每周前 90 次交互免费，之后按次计入该账户。无需服务商密钥。

密钥在数据库中加密保存，之后不再显示。只有打开的邮件（主题、发件人和最多 6,000 个字符的正文）以及用户输入的内容会发送给服务商，并且仅在有人点击助手按钮时发送。后台不会发送任何内容。

在写信界面，助手只读取用户自己写的部分，引用的原文原样保留在结果下方。读信界面的**总结**按钮会在邮件上方添加简短摘要。

如使用代理或兼容网关，可在 `.env` 中修改地址：`OPENMERU_AI_OPENAI_URL`、`OPENMERU_AI_XAI_URL`、`OPENMERU_AI_OPENROUTER_URL`。

## API 令牌（Oryksa 等连接器）

邮箱所有者可以让外部工具读取和发送邮件而不必告知密码：**设置 → 安全 → API 令牌**。给令牌命名，复制一次（只在创建时显示），不再需要时在同一列表中撤销。列表会显示每个令牌最后一次使用的时间。

工具以 `Authorization: Bearer omk_…` 的方式调用邮箱 API，不需要 cookie 和 CSRF 令牌。基础网址是您的安装地址，例如 `https://yourdomain.com` 或 `https://yourdomain.com/mail`。

| 调用 | 作用 |
|---|---|
| `GET /api/me` | 邮箱信息：名称、地址、签名、各文件夹数量 |
| `GET /api/messages?folder=inbox&q=&page=1` | 某文件夹的邮件（`inbox`、`sent`、`drafts`、`starred`、`archive`、`spam`、`trash`），每页 50 封，含 `total`、`page`、`last_page` |
| `GET /api/messages/{id}` | 单封邮件，含 `text_body`、`html_body` 和 `attachments[]`（每个附件的 `url` 接受同一令牌） |
| `PATCH /api/messages/{id}` | `{"is_read": true}`、`{"is_starred": true}` 或 `{"folder": "archive"}` |
| `DELETE /api/messages/{id}` | 移入回收站；若已在回收站则彻底删除 |
| `POST /api/send` | `to`、`cc`、`bcc`（逗号分隔）、`subject`、`body`，可选 `body_html`、`reply_to_id` |
| `POST /api/drafts` | 字段相同，保存为草稿 |
| `POST /api/ai` | 助手（开启时）：`{"task": "summarize", "message_id": 12}` 或 `{"task": "write", "instruction": "…"}` |

限制：每个令牌每分钟 120 次请求。错误或已撤销的令牌返回 `401 invalid_token`；账户设置（密码、两步验证、令牌、删除邮箱）返回 `403 token_scope`，只能由登录的所有者操作。每个令牌属于一个邮箱，权限与该邮箱相同，请像密码一样保管。

## 更新

每个安装实例每天查询一次 `https://openmeru.com/version`。有新版本时，`/admin` 会显示带**立即更新**按钮的提示（git 安装：备份数据库、`git pull`、`composer install`、迁移、缓存，日志显示在屏幕上），其他情况给出一行命令。

安装命令同时也是更新命令。请用站点用户运行：

```bash
curl -fsSL https://openmeru.com/install | bash
```

它会拉取最新代码、运行 `composer install`、迁移数据库并重建缓存。`.env` 和您的设置会保留。手动方式：

```bash
cd ~/openmeru-app
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## 命令

| 命令 | 作用 |
|---|---|
| `php artisan openmeru:install` | 交互式安装：`.env`、密钥、数据库、域名、管理员、SMTP、缓存。可重复运行 |
| `php artisan openmeru:domain example.com` | 设置邮箱域名（`.env` 和文字） |
| `php artisan openmeru:admin email "名称"` | 创建或重置管理员邮箱；密码输入不回显（也可作为第三个参数传入） |
| `php artisan openmeru:smtp host port login - from` | 保存 SMTP 中继（Brevo）；`-` 表示不回显地询问密钥 |

## 安全说明

- `/hooks/inbound` 拒绝任何不带正确 `X-OpenMeru-Secret` 请求头的请求。
- 管理员登录需要密码**和**发到 `ADMIN_OTP_EMAIL` 的一次性验证码。
- SMTP 和 API 密钥用 `APP_KEY` 加密。请备份您的 `.env`。
- 切勿把 `.env` 提交到 git。

## 许可证

MIT © Weslley Harakawa

## 关于作者

**Weslley Harakawa** 是一位常驻葡萄牙的软件创业者（W8 Atlantic）。他创建了 OpenMeru——一款无需运行邮件服务器即可收发邮件的开源网页邮箱，并亲自参与产品和工程工作。

- LinkedIn：<https://www.linkedin.com/in/weslleyharakawa>
- GitHub：<https://github.com/WeslleyHarakawa>

如果 OpenMeru 对您有帮助，可以[请作者喝杯咖啡](https://buymeacoffee.com/weslleyharakawa)。☕
