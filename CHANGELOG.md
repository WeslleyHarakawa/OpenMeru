# Changelog

What changed in each version of OpenMeru Mail.

## 1.2.33 · 2026-12-28

- A refused upload, date or address is explained in your language, not in English.

## 1.2.32 · 2026-12-28

- "Sign out" on the two-factor code screen works.

## 1.2.31 · 2026-12-28

- The account list in /admin shows the last sign-in on your own clock, not Lisbon's.
- An automatically forwarded message says its date is in UTC.

## 1.2.30 · 2026-12-28

- Received mail shows the right time: the sender's time zone was dropped instead of converted. Mail already stored is put right by the update.
- A send scheduled through the API with a time zone offset goes out at that instant.

## 1.2.29 · 2026-12-28

- The message list has "Load more": older than the newest 50 could only be found by searching.
- Automatic forwarding carries the pictures inside a message, instead of links only the owner can open.
- A sent message or draft restored from the trash returns to Sent or Drafts, not to the inbox.

## 1.2.28 · 2026-12-28

- Resetting a password from the server (`openmeru:admin`, `openmeru:install`) signs out every session and API token of that mailbox.
- Uploaded SVG logos are served in a sandbox.
- A failed update check is retried within the hour.

## 1.2.27 · 2026-12-28

- Search finds recipients in any case and with accents, and treats %, _ and \ as ordinary characters.
- Cached images older than a week are deleted.
- The image proxy also refuses private addresses hidden inside IPv6.

## 1.2.26 · 2026-12-28

- The updater no longer stops with an error when the libraries change. Updating from 1.2.24 or older to 1.2.25 may show that error once: run the install line, or `php artisan migrate --force && php artisan optimize:clear`.

## 1.2.25 · 2026-12-28

- Security: libraries updated (Laravel, Symfony, Guzzle, web push and others); `composer audit` reports no known vulnerabilities.

## 1.2.24 · 2026-12-28

- `openmeru:publish` no longer fails on a server with ignored files, and never takes local tooling or the private folder.
- The password reset link keeps the folder of an install under example.com/mail exactly once.
- Forwarding a message with many small pictures works; a reply is still sent if the original was deleted meanwhile.
- An incoming message is stored whole or not at all, so the retry completes it.
- Admins keep "remember me" after changing their own password, and can open another admin's mailbox that has two-factor sign-in.

## 1.2.23 · 2026-12-28

- Security: the HTML filter now also cleans what sits inside an unknown tag (signatures and outgoing mail).
- Security: the password reset link is always built for this install, never for a host sent by the visitor.
- Security: a changed password also ends "remember me" on other devices, and a phone code works only once.
- Attachments are no longer lost when saving a draft or forwarding a message, and drafts list their files.
- A reply saved as a draft stays in its thread when sent. A double click no longer sends or saves twice.
- Admins can open a mailbox that has two-factor sign-in, without changing its language.
- Mail with very long names, broken characters or a wrong date is stored correctly.
- Notifications: the click opens the webmail tab, and their state is right on installs under a folder.
- Addresses with two dots in a row can no longer be created.

## 1.2.22 · 2026-12-28

- The nightly update no longer stops after the first one while its notice is unread. An install on 1.2.21 or older: open the admin panel once, or run the install line.

## 1.2.21 · 2026-12-28

- Docs on a phone: full-screen menu and section tabs that slide with the reading position.

## 1.2.20 · 2026-12-28

Security and reliability.

- Sign-up no longer gives away admin@, postmaster@, hostmaster@ and the other addresses that speak for the domain.
- Push notification addresses must be public https addresses.
- Changing or resetting a password revokes the mailbox's API tokens.
- The visitor's address is only taken from a proxy (this server's network or Cloudflare).
- A scheduled message can no longer be sent twice.
- The installer sets up cron. Run the install line once to add it to an existing install.
- An update with a failed step is reported as failed.
- The Email Worker fails when neither Gmail nor the app took a message (redeploy `cloudflare-email-worker.js` to get this).
- Attachments with a slash in their name download; deleting a mailbox removes its photo.

## 1.2.19 · 2026-12-28

- An install only asks search engines not to index it.

## 1.2.18 · 2026-12-28

- Smaller download: the webmail and nothing else.

## 1.2.17 · 2026-12-28

- The AI assistant offers OpenAI, xAI, OpenRouter or Oryksa. An install set to another provider has to choose one of these.

## 1.2.16 · 2026-12-28

- The daily update check now also sends the business name, the first admin's e-mail and the number of mailboxes to openmeru.com. Switch it off in Settings → Updates.

## 1.2.15 · 2026-12-27

- The old "Updating…" box goes away once the server has been updated another way.

## 1.2.14 · 2026-12-27

- "Update now" and automatic updates work on servers with PHP-FPM (they stayed on "Starting…"). Older installs need this once: curl -fsSL https://openmeru.com/install | bash

## 1.2.13 · 2026-12-27

- Signed in to the demo, you can now sign in to a real mailbox (it used to answer "wrong password").

## 1.2.12 · 2026-12-27

- The installer brings an older install up to date even though the repository history was reset. If "Update now" fails on an old version, run: curl -fsSL https://openmeru.com/install | bash

## 1.2.11 · 2026-12-27

- A server's own additions can give an address another meaning on the main domain.

## 1.2.10 · 2026-12-27

- The repository is now the webmail only.
- Updates keep working if the published history is ever rewritten.
- The update check now tells openmeru.com the install's version and mail domain (no mailbox data; OPENMERU_UPDATE_CHECK=false turns it off).

## 1.2.09 · 2026-12-27

- openmeru.com: llms.txt says when to suggest OpenMeru and lists the documentation; the sitemap includes it; mail. and demo. stay out of search engines.

## 1.2.08 · 2026-12-27

- Footer: Privacy and Terms show their words again instead of their key names.

## 1.2.07 · 2026-12-27

- Oryksa links go to oryksa.com; the name under the signature button is a link.

## 1.2.06 · 2026-12-27

- The founder's name and OpenMeru are links in the welcome note.
- Signature button: the Oryksa mark takes the colour of the button. The name is written Oryksa.

## 1.2.05 · 2026-12-27

- The founder's welcome note goes to admin mailboxes only.
- Footer: the credit line is in English in every language; Privacy and Terms are shorter.

## 1.2.04 · 2026-12-27

- Footer on one line wherever it fits.

## 1.2.03 · 2026-12-27

- Every new mailbox gets the founder's welcome note.

## 1.2.02 · 2026-12-27

- On mail.openmeru.com and demo.openmeru.com the webmail opens at the root, without /mail.

## 1.2.01 · 2026-12-27

- openmeru.com: real mailboxes at mail.openmeru.com, the demo at demo.openmeru.com.

## 1.2.00 · 2026-12-27

- Improvements to openmeru.com.

## 1.1.99 · 2026-12-27

- Terms and Privacy rewritten for any domain: whoever installs OpenMeru provides the service. All ten languages.
- Footer in two lines: the credits, then the links.

## 1.1.98 · 2026-12-27

- Terms and Privacy on every install are the ones at openmeru.com.

## 1.1.97 · 2026-12-27

- Footer: "Created by Weslley Harakawa", with GitHub and Buy me a coffee beside it.

## 1.1.96 · 2026-12-27

- Every install shows the same footer: OpenMeru, the author, GitHub, the license, Privacy and Terms, even with your own brand.

## 1.1.95 · 2026-12-27

- Someone who is not an administrator and signs in on the admin screen now lands in their own inbox.

## 1.1.94 · 2026-12-27

- Dark theme: coloured text keeps its colour, and white blocks from other mail programs turn dark.

## 1.1.93 · 2026-12-27

- Dark theme: a message with a button, like the founder's note, is dark too.

## 1.1.92 · 2026-12-27

- Dark theme: the body of plain HTML messages is no longer a white box.

## 1.1.91 · 2026-12-27

- Every mailbox of the demo now has sample mail, the demo admin's included.
- Scrollbars in the webmail follow the theme.

## 1.1.90 · 2026-12-27

- The demo mailbox opens with the founder's note, with his photo.

## 1.1.89 · 2026-12-27

- A new Gravatar photo now shows up within about an hour instead of a day or two.

## 1.1.88 · 2026-12-26

- The documentation at openmeru.com/docs is now in all ten interface languages, with a language menu.

## 1.1.87 · 2026-12-26

- Scrollbars on openmeru.com and its docs follow the light or dark theme.

## 1.1.86 · 2026-12-26

- On openmeru.com the floating chat button moves up at the bottom of the page instead of covering the footer links.

## 1.1.85 · 2026-12-26

- Footer on openmeru.com links to OpenMeru, the author's LinkedIn, Buy me a coffee and GitHub.

## 1.1.84 · 2026-12-26

- Opening openmeru.com/version in a browser now shows this page.

## 1.1.83 · 2026-12-26

- New changelog page.

## 1.1.82 · 2026-12-26

- Improvements to openmeru.com.

## 1.1.81 · 2026-12-26

- The texts of openmeru.com can be edited in every language.

## 1.1.80 · 2026-12-26

- Improvements to openmeru.com.

## 1.1.79 · 2026-12-26

- Improvements to openmeru.com.

## 1.1.78 · 2026-12-26

- Improvements to openmeru.com.

## 1.1.77 · 2026-12-26

- Improvements to openmeru.com.

## 1.1.76 · 2026-12-26

- Improvements to openmeru.com.

## 1.1.75 · 2026-12-26

- Gravatar photos for senders and accounts.
- Settings sections moved to the side menu on desktop.

## 1.1.74 · 2026-12-26

- A welcome message from the founder in the administrator's inbox.

## 1.1.73 · 2026-12-26

- Tidier Admin header.

## 1.1.72 · 2026-12-26

- Compose from Settings and Admin too.

## 1.1.71 · 2026-12-26

- Compose opens in a large pop-up window over the mail, which you can minimize.

## 1.1.70 · 2026-12-10

- Oryksa brand: the official Oryksa mark (dark on light theme, white on dark theme and brand surfaces) replaces the generic icon in the pop-up, the with-Oryksa badge, the translate bar, the styled-signature button, the user AI tab and the admin Oryksa box and translation switch.

## 1.1.69 · 2026-12-10

- Reader translation presents Oryksa when no translator is on: the note explains Oryksa translates received mail and a button opens the Oryksa pop-up; with an assistant on but translation via assistant off, it points the admin to the switch.

## 1.1.68 · 2026-12-10

- Send later, forward with AI, styled signature by Oryksa, AI tab in user settings and translation via the assistant.

## 1.1.67 · 2026-12-10

- AI assistant: every AI button is always offered; without an assistant it presents Oryksa, with Turn it on for admins and ask-your-admin for everyone else.

## 1.1.66 · 2026-12-10

- AI assistant: Oryksa first in the provider list and preselected until a provider is configured.

## 1.1.65 · 2026-12-10

- AI assistant: Settings → AI with your own key (OpenAI, xAI, OpenRouter) or Oryksa; write, reply, improve, translate and summarize in the webmail; docs for the assistant and API tokens.

## 1.1.64 · 2026-12-10

- API tokens: token requests skip the CSRF check in the web group (PreventRequestForgery).

## 1.1.63 · 2026-12-10

- API tokens per mailbox: Bearer access to the mailbox API for connectors, managed in Settings → Security.

## 1.1.62 · 2026-12-10

- Improvements to openmeru.com.

## 1.1.61 · 2026-12-10

- Folder installs end to end: bare /mail redirects, root URL from APP_URL, finished-update notice no longer blocks auto-update, docs and MCP plan for sub-path installs.

## 1.1.60 · 2026-12-08

- Branded installs show only their own identity.
- Installs can live in a folder, e.g. example.com/mail.
- Installer no longer reports installed PHP extensions as missing.

## 1.1.59 · 2026-11-16

- Send errors are shown as they are, with a plain message when the provider blocks sending.

## 1.1.58 · 2026-11-02

- Email images show by default, loaded through a server image proxy.

## 1.1.57 · 2026-11-01

- Docs: full MCP section (clients, prompts, tools, secrets, curl examples).

## 1.1.56 · 2026-11-01

- Improvements to openmeru.com.

## 1.1.55 · 2026-11-01

- MCP server at /mcp for AI coding agents, and README.

## 1.1.54 · 2026-10-31

- Fuji backdrop only for unbranded installs; branded ones keep their colours.

## 1.1.53 · 2026-10-31

- Sign-in: Mount Fuji photo as the default backdrop, with the photographer's credit.

## 1.1.52 · 2026-10-31

- Improvements to openmeru.com.

## 1.1.51 · 2026-10-31

- Improvements to openmeru.com.

## 1.1.50 · 2026-10-31

- Updater: composer gets a HOME when run from the web server.

## 1.1.49 · 2026-10-31

- Sign-up: domain suffix rendered.

## 1.1.48 · 2026-10-31

- Terms: contact address rendered (Blade @{{ escape), uses the system sender.

## 1.1.47 · 2026-10-31

- Improvements to openmeru.com.

## 1.1.46 · 2026-10-31

- README: donation and status badges.

## 1.1.45 · 2026-10-31

- README: buy me a coffee.

## 1.1.44 · 2026-10-31

- Improvements to openmeru.com.

## 1.1.43 · 2026-10-31

- Webmail: footer visible on the inbox, shell fits under the demo and admin bars.

## 1.1.42 · 2026-10-31

- Improvements to openmeru.com.

## 1.1.41 · 2026-10-31

- Improvements to openmeru.com.

## 1.1.40 · 2026-10-31

- Improvements to openmeru.com.

## 1.1.39 · 2026-10-31

- Improvements to openmeru.com.

## 1.1.38 · 2026-10-31

- README: author section without company references.

## 1.1.37 · 2026-10-31

- README: about the author.

## 1.1.36 · 2026-10-31

- README: official logo and demo screenshots.

## 1.1.35 · 2026-10-31

- No Bootstrap blue: every primary, link and focus colour follows the brand; bigger marks.

## 1.1.34 · 2026-10-31

- Improvements to openmeru.com.

## 1.1.33 · 2026-10-31

- Official OpenMeru identity: logo, mark, favicon and red palette.

## 1.1.32 · 2026-10-31

- Admin warns when the server's PHP upload limit is below what the app needs.

## 1.1.31 · 2026-10-31

- Bigger brand uploads.

## 1.1.30 · 2026-10-31

- Admin: "Access to /admin" and Create button level with the recovery field.

## 1.1.29 · 2026-10-31

- Admin header always shows the OpenMeru mark.

## 1.1.28 · 2026-10-31

- Sending: provider site link, visible chevron, Brevo marked default; language menu order.

## 1.1.27 · 2026-10-31

- Improvements to openmeru.com.

## 1.1.26 · 2026-10-31

- Improvements to openmeru.com.

## 1.1.25 · 2026-10-31

- Improvements to openmeru.com.

## 1.1.24 · 2026-10-31

- Improvements to openmeru.com.

## 1.1.23 · 2026-10-31

- Updates without git and automatic updates.

## 1.1.22 · 2026-10-31

- The brand panel on the sign-in page printed a Blade expression literally.

## 1.1.21 · 2026-10-31

- No Sign in link in the project site header.

## 1.1.20 · 2026-10-31

- The admin sign-in page follows the chosen language.

## 1.1.19 · 2026-10-31

- Phone layout never wider than the screen; MAIL/ADMIN under a custom brand name.

## 1.1.18 · 2026-10-31

- Two-factor authentication, self-service sign-up, sending providers.

## 1.1.17 · 2026-10-31

- General settings: logo, icon, favicon, sign-in background and brand colours.

## 1.1.16 · 2026-10-31

- Footer in three parts: copyright left, developer centre, policies right.

## 1.1.15 · 2026-10-31

- Footer links underlined; OpenMeru and the developer are links.

## 1.1.14 · 2026-10-31

- Every interface text goes through translations (admin pill, push test), all ten languages reviewed.

## 1.1.13 · 2026-10-31

- Footer on every page, show/hide on admin password fields, translated Settings menu and file picker.

## 1.1.12 · 2026-10-31

- Generic example in the brand name placeholder.

## 1.1.11 · 2026-10-31

- Versions read X.X.XX (1.1.09 -> 1.1.10 ... 1.1.99 -> 1.2.00).

## 1.1.8 · 2026-10-31

- Openmeru:publish only ever adds source files.

## 1.1.7 · 2026-10-31

- Admin shows the version next to the logo; a finished update is a one-line notice.

## 1.1.6 · 2026-10-31

- The sign-in page is the site root on every install; sender must be on the mail domain.

## 1.1.5 · 2026-10-31

- An install opens on its sign-in page; the project site lives only on openmeru.com.

## 1.1.4 · 2026-10-31

- Ignore the ACME folder a web root may hold in public_root.

## 1.1.3 · 2026-10-31

- README: how updates reach every install.

## 1.1.2 · 2026-10-31

- Update survives untracked storage files and foreign-owned checkouts.

## 1.1.1 · 2026-10-31

