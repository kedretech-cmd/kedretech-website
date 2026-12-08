# Testing

## What was tested before delivery

Environment: PHP 8.3.6, MariaDB 10.11, PHP built-in web server, headless Chromium (desktop 1366/1440 px and phone 390 px).

**Automated end-to-end suite — `tests/e2e.py`: 182 passed, 0 failed** (v2.0)

v2.0 redesign checks: 87 pages crawled, 43 images load, every `<img>` has alt text; visible text identical to v1.5.1 on all 87 pages (only interface labels added: step numbers, “Pause animation”); no horizontal overflow at 390 px; reduced motion: 0 hidden elements, 0 running animations; fallback reveal (no scroll-driven animation support): all 47 sections revealed; counters end on the real values; FAQ accordion and pause button work. on a freshly imported database, with minified assets.
It covers:

- First-admin setup: wrong token refused, admin created, page locks afterwards.
- Guest order with two attachments, validation errors, a PHP file disguised as `.png` rejected.
- Guest tracking link (key removed from the address bar), welcome message, guest sends a message + image,
  message without CSRF token refused, strangers blocked from the page, the API and the files, wrong key refused.
- Admin: order list/search by phone/filters, detail page, attachment download, accept, cancel-without-reason refused,
  “waiting for customer”, internal note, chat reply, read receipts, customer reply auto-returns the order to *In progress*,
  inbox list/thread/message search, orders CSV.
- Customer: weak password refused, registration, order linked to account, portal order list/detail, cannot open other
  orders, blocked from /admin, profile update, password change, sign-out, old password rejected, new one accepted.
- Contact form saved and visible in Admin → Inquiries.
- Inquiry conversations: the sender lands on a private page, the admin replies, the sender sees it and answers back, unread badges, strangers and wrong keys blocked, the shared link works on another device, WhatsApp links fixed for numbers without a leading 0.
- Featured blog posts with thumbnails on the home page; tracking links can be shared from the admin order page and open the order on another device.
- Automatic database upgrades v1 → v2 → v3 on the first request, keeping the owner’s own edits.
- v1.3 checklist: Data Entry everywhere, ERP Solutions naming, @kedres, slogan, Instagram, comma-separated tech lists, no initials tiles, preview images with alt text, new posts, pricing section, service area, staff-only placeholders.
- Site crawl: 88 public pages, all links and 32 images load; no PHP warnings; meta + Open Graph tags on home and all service pages; no horizontal overflow at 390 px on any page.
- Admin reply box fully visible and working at 1366 × 600 (inbox and inquiries).
- CRUD: service (shows on the site with price), portfolio project with two images (gallery + safe Markdown), blog post
  with image (script tags escaped) and a new tag page, testimonial and featured project on the home page, FAQ,
  settings reflected on the contact page, unsafe social link refused, reports page and three CSV exports, activity log.
- Roles: Support user signs in, sees only permitted menu items, gets 403 on settings and staff pages, cannot delete
  orders, can view customers; the last administrator cannot demote themselves.
- Customer reset link changes the password and works only once; suspended customers cannot sign in.
- Login rate limit triggers; order deletion requires the exact order number and password, then removes everything.

**Other checks:** all PHP files lint clean; every public page returns 200 with no PHP warnings; no browser console
errors on any page tested; no horizontal scrolling at 390 px on any public page; `app/`, `storage/`, `install/`,
`tests/` return 403; all notification e-mails generated correctly (mail driver `log`);
`install/migrate_from_old_site.sql` tested against the old schema with sample data, including a second run (no duplicates).

**Not tested here** (needs your live hosting): Apache `.htaccess` behaviour on InfinityFree, real SMTP delivery,
live Telegram delivery, real iOS Safari and Android Chrome devices, Lighthouse scores on your real network.
Please use the checklist below after going live.

To run the suite yourself on a local copy: start `php -S 127.0.0.1:8080 index.php` with a fresh database,
`setup_token` set to `test-setup-token-1234567890` and `mail.driver` set to `log`, then `python3 tests/e2e.py`
(needs Python 3 and `pip install requests`). It creates test data, so never run it against the live site.

## Unicode / Amharic test (v2.0.1)

`php tests/unicode_test.php` — no database needed. Checks that every Ethiopic letter (U+1200–139F, U+2D80–2DDF,
U+AB00–AB2F, U+1E7E0–1E7FF) passes through `md()`, `paragraphs()` and `lines()` unchanged, with no U+FFFD,
in paragraphs, headings, lists, quotes, bold and code. Result (v2.0.2): 16 passed, 0 failed, including ordered-list numbering (the v2.0 code fails 7 of the first 11).

`tests/e2e.py` (v2.0.2): 185 passed, 1 failed. The failure (“home blog section shows thumbnails”) also fails on
v2.0.1: on a fresh install the newest sample posts have no featured image. It is test data, not a site bug.

## Manual checklist after deployment

### Public website
- [ ] Every menu and footer link opens a real page (Home, Services, Portfolio, About, Blog, Contact, Track an order, Privacy).
- [ ] Each service card opens its detail page; “Order this service” preselects it on the order form.
- [ ] The service “nodes” around the logo on the home page open the right service.
- [ ] Portfolio category filters work; project galleries switch images; “Open live preview” opens in a new tab.
- [ ] Blog: categories, tags, search and pagination work; articles show correctly.
- [ ] Contact form submits, opens the private conversation page, and appears in Admin → Inquiries; your reply appears on that page; Telegram / WhatsApp / phone links open the right apps.
- [ ] Google Map shows the right place.
- [ ] Old links (`/about.html`, `/projects.html`) redirect to the new pages.
- [ ] A missing page (e.g. `/does-not-exist`) shows the friendly 404 page.

### Ordering and messaging
- [ ] Place a guest order with an image and a PDF → confirmation page with order number and tracking link.
- [ ] You receive the Telegram and/or e-mail alert; the customer receives the confirmation e-mail.
- [ ] Open the tracking link in another browser → order and conversation visible.
- [ ] Reply from Admin → Inbox; it appears on the customer side within ~5 seconds; “Seen” shows after they open it.
- [ ] Customer sends a file; you can open and download it in the admin.
- [ ] Change status with “E-mail the customer” ticked → customer sees the update in the timeline and by e-mail.
- [ ] Register as a customer, place an order, see it in the portal with unread badges and notifications.

### Admin
- [ ] Dashboard numbers and charts load.
- [ ] Create, edit and delete a service, a portfolio project (with images), a blog post, a testimonial and an FAQ.
- [ ] Settings changes (phone, home text, logo) appear on the website.
- [ ] Create a Support staff account and confirm it cannot open Settings or Staff accounts.
- [ ] Reports and every CSV export open in Excel with correct characters.
- [ ] Activity log shows your actions.

### Security
- [ ] `https://kedre.tech/app/config.php`, `/storage/`, `/install/schema.sql`, `/uploads/` (folder listing) are blocked.
- [ ] HTTP redirects to HTTPS (after enabling it in `.htaccess`).
- [ ] Wrong password 9 times → “Too many sign-in attempts”.
- [ ] Uploading a `.php` or `.exe` file is refused.

### Phones and tablets
- [ ] Android Chrome and iPhone Safari: menu opens and closes, order form is easy to fill, file picker works,
      chat is readable and the keyboard doesn’t hide the send button, admin tables turn into cards.

### Speed
- [ ] PageSpeed Insights (https://pagespeed.web.dev) for the home page on mobile; images you upload should be under ~300 KB.
