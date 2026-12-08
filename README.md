# KEDRE TECH — website, customer portal and admin dashboard

A complete rebuild of [kedre.tech](https://kedre.tech): a fast public website, a customer ordering system with
direct customer ↔ team messaging, a customer portal and a full admin dashboard.

**Stack:** PHP 8.1+ (no framework, no Composer), MySQL 5.7+ / MariaDB 10.3+, Bootstrap 5.3.8, Bootstrap Icons 1.13,
Chart.js 4.6 (admin only). Everything is bundled locally — no CDNs, no Node.js on the server, no Firebase/Supabase.
Runs on ordinary shared hosting (InfinityFree, cPanel, Hostinger…) as well as a VPS.

## Quick start

1. Upload everything in this folder to your web root (`htdocs` / `public_html`).
2. Create a MySQL database and import `install/schema.sql`.
3. Copy `app/config.example.php` → `app/config.php` and fill in the database details, a random `key` and a `setup_token`.
4. Open `https://your-site/setup` and create the first administrator.
5. Sign in at `https://your-site/admin`.

Step-by-step instructions: **[docs/INSTALL.md](docs/INSTALL.md)**. Moving from the old site: **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)**.

## What’s included

| Area | Features |
|---|---|
| Public site | Home (hero, services, why us, portfolio, process, stats, testimonials, FAQ, featured blog posts with thumbnails, CTA), Services + service detail pages, Portfolio + project pages with galleries, About, Contact (form, map, Telegram/WhatsApp/phone), Blog with categories, tags and search, Privacy |
| Ordering | Service picker, project details, budget range, deadline, up to 5 reference files, guest **or** account orders, unique order number (`KT-YYMMDD-XXXX`), private tracking link, confirmation e-mail |
| Messaging | One conversation per order, near-real-time (AJAX polling every 4 s, 20 s in background tabs), file/image attachments, “Seen” receipts, unread badges, automatic status messages, Call / WhatsApp / Telegram / e-mail shortcuts |
| Inquiry replies | Contact-form messages become private two-way conversations: reply from Admin → Inquiries, the sender reads and answers on their private page or in their dashboard; send the link by WhatsApp, Telegram or SMS (useful where e-mail is blocked) |
| Customer portal | Dashboard, orders with progress tracker and history, order chat, notifications, profile, password change, account deletion |
| Admin dashboard | KPIs + charts, orders (search, status/date/service filters, accept/reject, status + progress, customer-visible notes, internal notes, files, safe delete, CSV), inbox with search and unread filter, customers (edit, suspend, reset link), inquiries, services/portfolio/blog/testimonials/FAQ CRUD, website settings, reports with CSV export, staff accounts, roles & permissions, activity log |
| Security | `password_hash`/`password_verify`, PDO prepared statements only, CSRF on every form and AJAX call, output escaping, strict Content-Security-Policy (no inline scripts), secure sessions with ID regeneration, login/order/contact rate limits, honeypots, upload checks by extension **and** real file type, private files outside the web root path, re-encoded public images, role-based access, audit log |
| SEO & speed | Clean URLs, per-page titles/descriptions/canonical/Open Graph, JSON-LD (Organization, Service, BlogPosting, FAQ, Breadcrumbs), dynamic `sitemap.xml` and `robots.txt`, minified CSS/JS, self-hosted variable fonts, lazy images, long-term caching, Brotli/GZIP |

## Folder structure

```
index.php              Single entry point and route list
.htaccess              Clean URLs, private folders, caching, compression, old .html redirects
app/                   PHP application (blocked from the web)
  config.example.php   Configuration template → copy to config.php
  bootstrap.php        Loads config, errors, session, libraries
  lib/                 db, security, auth, uploads, mailer, notify, orders, markdown, view, settings, helpers
  controllers/         site, ordering, account, portal, api, admin, admin_orders, admin_people, admin_content
  views/               layouts, partials, public, auth, portal, admin templates
assets/                CSS, JS, fonts, images, vendor libraries (Bootstrap, icons, Chart.js)
uploads/               Public images uploaded in the admin (scripts can never run here)
storage/               Private: order/message attachments, sessions, logs (blocked from the web)
install/               schema.sql, migrate_from_old_site.sql, create-admin.php (blocked from the web)
docs/                  Installation, deployment, security and testing documents
```

## Documentation

- [docs/INSTALL.md](docs/INSTALL.md) — installation and configuration
- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) — going live, replacing the old site, importing old data, backups
- [docs/ADMIN-GUIDE.md](docs/ADMIN-GUIDE.md) — day-to-day use of the dashboard
- [docs/SECURITY.md](docs/SECURITY.md) — what is protected and how
- [docs/TESTING.md](docs/TESTING.md) — test results and the manual checklist

## Licences

Bootstrap and Chart.js (MIT), Bootstrap Icons (MIT), Bricolage Grotesque and Onest fonts (SIL Open Font License).
Licence files are in `assets/vendor/`.

## Changelog

**v2.0.2 (8 Dec 2026) — blog lists, structured data**
- Fixed: ordered lists in blog articles restarted numbering (1, 2, 3, 4, 1). Same root cause as v2.0.1 — a ህ/ቅ
  inside an item cut the line, the leftover became a paragraph and closed the list. `md()` now also keeps one list
  across blank lines between items and wrapped item lines, and honours a list that starts at a number other than 1.
- JSON-LD: every page's `<head>` prints one `@graph` with Organization, WebSite and ProfessionalService (open 24/7,
  Addis Ababa, ET, no street address). Blog articles add BlogPosting (headline, SEO description, featured image,
  dates, author/publisher = KEDRE TECH, canonical, `inLanguage` "am" for Amharic articles) and BreadcrumbList;
  service pages add Service and BreadcrumbList. Page schema that repeats a site-wide type is never printed twice.
- Repo: empty `storage/` folders are kept with `.gitkeep`, so a fresh clone runs without setup.
- Tests: `tests/unicode_test.php` 16 checks (lists added); `tests/e2e.py` +4 JSON-LD checks.

**v2.0.1 (8 Dec 2026) — Amharic letters in blog posts**
- Fixed: blog article bodies showed black diamonds (U+FFFD) instead of ህ and ቅ (also ኅ ዅ ጅ ፅ ᎅ ⶅ ⷅ ꬅ).
  Line splitting used PCRE `\R` without the `u` flag, which treats byte 0x85 inside those letters as a line break.
  `md()`, `paragraphs()` (app/lib/markdown.php) and `lines()` (app/lib/helpers.php) now split only on `\r\n`, `\r`, `\n`.
  Stored text was always correct; no database change.
- New test `tests/unicode_test.php` (no database needed): all 592 Ethiopic letters pass through unchanged.

**v2.0 (26 Nov 2026) — premium redesign, same content**
- Design system v2: one font family (Onest, strong display weights), pale mint sections, tokens for spacing, radii,
  shadows, type sizes and motion timing.
- Bootstrap card components with a picture on every service, project and blog card; new light service illustrations
  (assets/img/services/*.webp, used until an image is uploaded in Admin → Services).
- Homepage order: hero → skills/“Trusted by” strip → services → Why us (icon cards) → How we work (numbered step cards)
  → selected work → animated facts → testimonials → FAQ accordion cards → blog → call to action.
- Motion: hero entrance sequence, living hero visual with a Pause/Play button, scroll reveals (native scroll-driven
  animations with an IntersectionObserver fallback), hover lifts, animated counters, smooth page-to-page transitions
  (cross-document view transitions). Everything is off for visitors who prefer reduced motion.
- Contact: 350px map, Follow us cards without mid-word wrapping. Sticky header never covers jumped-to headings.

**v1.5.1 (24 Nov 2026)**
- Opening /admin while signed in with a customer account now explains it and offers “Sign out and use a staff account”
  (instead of a bare 403). /admin/login shows the same choice.
- Staff whose role has no dashboard access are taken to the first admin page their role can open.

**v1.5 (24 Nov 2026)**
- Owner’s confirmed contacts everywhere (Contact page + footer on every page): kedretech@gmail.com, Telegram @kedres,
  call/text +251 982923434, WhatsApp 0908195656, YouTube, Facebook, Instagram (business @kedretech and personal
  @kedre_seman, labelled apart), LinkedIn. Web links open in a new tab.
- ERP page moved to /services/erp-solutions; /services/erp-systems redirects (301); internal links updated.
- Portfolio pagination (9 per page): page 2 shows the next projects, ?page=1 redirects, pages past the end return 404
  (same rules for the blog).
- No “coming soon” wording in image descriptions.
- Blog posts: “More info” links (Label | link) shown at the end of an article.
- Client logos (“Trusted by” row) managed in Admin → Client logos.
- Admin dashboard “Owner checklist” and staff-only placeholders for prices, address, testimonials and client logos.

**v1.4 (24 Nov 2026)**
- Images that fail to load directly (e.g. a host blocking the `uploads/` folder) now load automatically through `/media?f=…`.
- `uploads/.htaccess` simplified: no `Options` line, which some hosts (InfinityFree) reject with a server error for every image.
- More image types: JPG, JPEG, JFIF, PNG, WebP, GIF (animations kept), AVIF, BMP for site images; HEIC/HEIF, AVIF, BMP, TIFF also accepted as order/message attachments. SVG stays blocked (it can contain scripts).
- If the server can’t make WebP files, uploads are saved as JPEG/PNG instead.
- Live previews: Silte Calendar → https://yesilte.vercel.app, Akiya → https://akmel.my.id; “Live preview” link under every project card that has one.

**v1.3 (24 Nov 2026)**
- Data Entry service added everywhere services appear (homepage, services page, order form, footer, sitemap); 9 services in total.
- “ERP Solutions” used everywhere (old `/services/erp-solutions` address redirects to the existing page).
- Telegram handle changed to @kedres; slogan “Turning Ideas Into Digital Solutions”; Instagram @kedretech in footer and Contact.
- Technology lists render as “React Native, TypeScript, Node.js”; chip lists are separated for screen readers and search engines.
- No more initials tiles: every portfolio project has a preview illustration (replace with real screenshots in Admin → Portfolio);
  branded fallback images for projects and blog posts.
- Three new articles (pricing, data entry, ERP), dated the day the update is installed.
- Pricing: “How pricing works” section and pricing FAQs; “Starting from” shown automatically once a price is set.
- Address: optional street address and a service-area note (Admin → Settings → Contact).
- Staff-only placeholders for testimonials, street address and service prices (visitors never see them).
- Saving a Settings tab no longer blanks fields that were not part of the submitted form.
- Twitter/X card and `og:image:alt` tags added.

**v1.2 (18 Nov 2026)**
- “Order on Telegram” buttons (home, service pages, order form, contact page, footer) that open the KEDRE TECH Telegram bot
  straight on the order form — set the bot username in Admin → Settings → Contact. Hidden while empty.
- Richer sitemap (last-updated dates, images, blog categories) with a readable view, and stricter robots.txt.

**v1.1 (11 Nov 2026)**
- Reply to contact inquiries directly from the dashboard (two-way conversation with the sender).
- Re-shareable private links for orders and inquiries, with WhatsApp / Telegram / SMS buttons.
- Featured blog posts with thumbnail images on the home page (“Featured on the home page” switch in the article editor).
- Admin chat now fits the screen, so the reply box is always visible on short laptop screens; larger reply box and Send button.
- WhatsApp/Call links work for numbers typed without the leading 0 (e.g. 982923434).
- Database upgrades itself automatically on the first visit after uploading (no phpMyAdmin step).
