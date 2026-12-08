# Installation

Time needed: about 15 minutes.

## Requirements

- PHP **8.1 or newer** with the extensions `pdo_mysql`, `mbstring`, `fileinfo` and (recommended) `gd` and `curl`.
  All are enabled by default on InfinityFree, cPanel and Hostinger.
- MySQL 5.7+ or MariaDB 10.3+.
- Apache with `mod_rewrite` (for clean URLs). Nginx instructions are at the end.
- An HTTPS certificate on your domain (free with InfinityFree, Let’s Encrypt or Cloudflare).

## 1. Upload the files

Upload **the contents** of this folder (not the folder itself) to your web root:

- InfinityFree: `htdocs/`
- cPanel / Hostinger: `public_html/`

Make sure the hidden `.htaccess` files are uploaded too (in FileZilla: *Server → Force showing hidden files*).
There is one in the root and one each in `app/`, `storage/`, `install/`, `docs/` and `uploads/`.

## 2. Create the database

1. In your hosting panel create a MySQL database and note the **host, database name, user and password**.
2. Open **phpMyAdmin**, select the new database, choose **Import**, pick `install/schema.sql` and press **Import**.

This creates 26 tables and fills them with your 8 services, 11 portfolio projects, the 10 existing blog articles,
FAQs, roles, permissions and default settings. It creates **no** administrator and contains no passwords.

## 3. Configure

Copy `app/config.example.php` to `app/config.php` (in the File Manager: copy, then rename) and edit:

| Setting | What to enter |
|---|---|
| `app.url` | `https://kedre.tech` (no trailing slash) |
| `app.key` | 64 random characters. Any password generator works, or run `php -r "echo bin2hex(random_bytes(32));"` |
| `app.setup_token` | 24+ random characters — used once to create the first admin |
| `db.*` | The database details from step 2 |
| `mail.driver` | `smtp` if you have an SMTP account (recommended), `mail` if your host supports PHP mail(), otherwise `none` |
| `telegram.*` | Optional instant alerts to your phone (see below) |

`app/config.php` is never served to browsers and must never be shared, zipped or committed to Git.

## 4. Make folders writable

These must be writable by PHP (usually already true on shared hosting; otherwise set 755 or 775):
`storage/attachments`, `storage/sessions`, `storage/logs`, `uploads/services`, `uploads/portfolio`, `uploads/blog`, `uploads/settings`.

## 5. Create the first administrator

Open `https://your-domain/setup`, enter the setup token, your name, e-mail and a password of 12+ characters.
You are signed in and taken to the dashboard. The setup page locks itself as soon as an administrator exists;
you can then blank `setup_token` in `app/config.php`.

With SSH you can instead run: `php install/create-admin.php "Your Name" you@example.com`.

## 6. First things to do in the dashboard

1. **Settings → Contact**: check phone, Telegram, WhatsApp, e-mail, address and map location.
2. **Settings → Contact → Send me a test e-mail** to confirm e-mail delivery.
3. **Settings → Social media**: add your profile links (only filled links are shown).
4. **Settings → Home page**: review the headline, the “why choose us” points and the statistics. Only publish numbers you can stand behind.
5. **Services**: set starting prices if you want them shown (empty = “Request a quote”).
6. **Portfolio**: upload real screenshots for each project (the coloured tiles are placeholders until you do).
7. **Testimonials**: add real client quotes. The section stays hidden until at least one is published.
8. **Staff accounts**: add team members with the least powerful role that fits (Support, Content editor, Manager).

## E-mail

The site sends: order confirmations, status updates (when “E-mail the customer” is ticked), reply alerts
(at most one per 15 minutes per order), password reset links and new-order/inquiry alerts to the address in
Settings → Contact. Use an SMTP account (Gmail with an App Password, Zoho, Brevo, your host’s mailbox):

```php
'mail' => ['driver' => 'smtp', 'from' => 'no-reply@kedre.tech', 'from_name' => 'KEDRE TECH',
  'smtp' => ['host' => 'smtp.gmail.com', 'port' => 587, 'secure' => 'tls', 'user' => 'you@gmail.com', 'pass' => 'app-password']],
```

**Free hosting note:** InfinityFree’s free plan blocks outgoing e-mail. Everything still works without it:
customers see replies on the site, you get Telegram alerts, and you can create a password-reset link for any customer
from **Customers → (customer) → Create password reset link** and send it on Telegram.

## Telegram alerts (recommended)

1. In Telegram, open **@BotFather**, send `/newbot`, follow the steps and copy the token.
2. Send any message to your new bot, then open `https://api.telegram.org/bot<TOKEN>/getUpdates` and copy the number after `"chat":{"id":`.
3. Put both in `app/config.php` → `telegram.bot_token` and `telegram.chat_id`.

You’ll get a message for every new order, customer message and contact inquiry. If your host blocks
`api.telegram.org`, set `relay_url` and `relay_secret` to an HTTPS relay that accepts `{"secret","text"}` (your existing
Vercel relay from the old site works).

## Nginx

```nginx
root /var/www/kedretech;
index index.php;
location ~ ^/(app|storage|install|docs)(/|$) { deny all; }
location ~* \.(sql|md|log|ini|sh|bak|env)$ { deny all; }
location ^~ /uploads/ { location ~ \.php$ { deny all; } }
location / { try_files $uri /index.php?$query_string; }
location ~ \.php$ { include fastcgi_params; fastcgi_pass unix:/run/php/php8.3-fpm.sock; fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name; }
location ~* \.(css|js|woff2|webp|png|jpg|svg)$ { expires 1y; add_header Cache-Control "public, immutable"; }
gzip on; gzip_types text/css application/javascript application/json image/svg+xml;
```

## Installing in a sub-folder

The site works in a sub-folder (e.g. `https://example.com/kedre`). Set `app.url` to the full address and change
`RewriteBase /` to `RewriteBase /kedre/` in `.htaccess`.

## Local development

```bash
cp app/config.example.php app/config.php   # set env => 'development', minified_assets => false
php -S 127.0.0.1:8080 index.php            # index.php doubles as the router for PHP's built-in server
```
After editing `assets/css/*.css` or `assets/js/*.js`, regenerate the `.min` files (see docs/DEPLOYMENT.md) or set
`minified_assets` to `false`.
