# Deployment — replacing the current kedre.tech

## 0. Before anything else: rotate the leaked secrets

The previous site’s `config.php` (which was inside the ZIP you shared) contains a live **MySQL password**, a
**Claude API key** and a **Gemini API key**. Treat them as exposed:

1. Claude Console → API keys → revoke the key and create a new one only if you still need it.
2. Google AI Studio / Cloud Console → revoke the Gemini key.
3. Hosting panel → MySQL → change the database password (then use the new one in `app/config.php`).

The new site does not use AI keys at all.

## 1. Back up

1. phpMyAdmin → old database → **Export** → Quick → SQL. Keep the file somewhere safe (not on the server).
2. Download the whole current `htdocs` folder.

## 2. Create a new database for the new site

Create a second database (InfinityFree allows several) and import `install/schema.sql` into it.
Keeping the old database untouched means you can switch back at any time.

## 3. Copy your existing data (optional but recommended)

Open `install/migrate_from_old_site.sql` in a text editor, **Replace all** `old_db` with your old database name
(e.g. `if0_12345678_ked`), then in phpMyAdmin select the **new** database → SQL → paste → Go.

It copies customers (they keep their passwords), orders (numbered `KT-OLD-00001` …, with a conversation thread and
internal notes), contact messages, testimonials (same published/hidden state) and any blog posts not already included.
It is safe to run twice. Old administrator accounts are deliberately **not** copied — create a fresh one at `/setup`.

## 4. Replace the files

1. In `htdocs`, delete the old site’s files, **especially** `config.php`, `config.example.php`, `ai_*.txt`, `api_*.php`,
   `admin*.php`, `*.html`, `install/` and `docs/`. Keep `uploads/blog/` only if you added images after this package was built.
2. Upload the new files (see INSTALL.md step 1).
3. Create `app/config.php` (INSTALL.md step 3) pointing at the **new** database.
4. Visit `/setup`, create the administrator, then sign in at `/admin`.

Old addresses keep working: `about.html`, `contact.html`, `blog.html`, `order.html`, `projects.html`, `apps.html`
and `admin.php` redirect permanently to their new pages, so Google rankings and shared links are preserved.

## 5. Go-live checklist

- [ ] HTTPS works. Then uncomment the “Force HTTPS” lines in `.htaccess`.
- [ ] `https://kedre.tech/app/config.php`, `/storage/`, `/install/schema.sql` all show **403 Forbidden**.
- [ ] Place a test order with a small attachment; you receive the Telegram/e-mail alert.
- [ ] Reply from **Admin → Inbox**; the reply appears on the customer’s tracking page within a few seconds.
- [ ] Settings → Contact → **Send me a test e-mail**.
- [ ] Submit `https://kedre.tech/sitemap.xml` in Google Search Console.
- [ ] Remove `setup_token` from `app/config.php`.
- [ ] If the old site used Google AdSense, add the `ads.txt` file back to the web root.

## Updating an existing installation

1. Back up the database (phpMyAdmin → Export).
2. Upload the update ZIP to `htdocs` and extract it, replacing existing files. It never contains `app/config.php`,
   so your settings and password stay as they are.
3. Open any page once. The database upgrades itself automatically (version stored in `website_settings.schema_version`).

## Backups (routine)

- **Database:** export weekly from phpMyAdmin (or use your host’s automatic backups).
- **Files:** back up `uploads/` and `storage/attachments/` — these hold images and customer files.
  Everything else can be re-uploaded from this package.

## Updating CSS or JavaScript

Edit `assets/css/site.css`, `assets/css/admin.css`, `assets/js/site.js` or `assets/js/admin.js`, then regenerate the
minified copies on your computer (Node.js needed only locally):

```bash
npx esbuild assets/css/site.css  --minify --outfile=assets/css/site.min.css
npx esbuild assets/css/admin.css --minify --outfile=assets/css/admin.min.css
npx esbuild assets/js/site.js    --minify --outfile=assets/js/site.min.js
npx esbuild assets/js/admin.js   --minify --outfile=assets/js/admin.min.js
```

Or simply delete the `.min` files — the site then serves the readable versions automatically.
File URLs carry a version stamp, so visitors get the new files immediately despite long caching.

## Moving to paid hosting later

Copy the files and the database as above, update `app/config.php`, and switch `mail.driver` to `smtp` or `mail`.
No code changes are needed.
