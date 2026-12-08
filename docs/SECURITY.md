# Security

| Threat | Protection | Where |
|---|---|---|
| Stolen passwords | `password_hash()` (bcrypt, auto-upgraded), `password_verify()`, minimum strength rules, no default accounts | `app/lib/auth.php` |
| SQL injection | PDO with real prepared statements (`EMULATE_PREPARES = false`) for every query; table/column names never come from input | `app/lib/db.php` |
| Cross-site scripting | Every value escaped with `e()`; Markdown renderer escapes first; chat renders with `textContent`; CSP `script-src 'self'` with no inline scripts | `helpers.php`, `markdown.php`, `site.js`, `security.php` |
| CSRF | Per-session token on every POST form and the `X-CSRF-Token` header on AJAX; checked centrally in the router | `index.php`, `security.php` |
| Session hijacking | HttpOnly + SameSite=Lax (+ Secure on HTTPS) cookies, strict mode, ID regenerated at sign-in and every 30 min, 2-hour idle timeout, sessions invalidated when the password changes | `security.php`, `auth.php` |
| Brute force / spam | Rate limits: sign-in 8 / 15 min, orders 6 / h, contact 5 / h, register 5 / h, password reset 5 / h, tracking-key guesses 10 / 15 min, messages 40 / 10 min; honeypot fields | `security.php` |
| Account enumeration | Same message and timing for unknown e-mail and wrong password; reset requests always give the same answer | `auth.php`, `account.php` |
| Password reset abuse | 256-bit random token, only its SHA-256 stored, single use, 60-minute expiry (24 h for staff-generated links), older tokens invalidated | `account.php` |
| Malicious uploads | Extension allow-list **and** real MIME type (finfo) must match; size and count limits; random file names; attachments stored in `storage/` (denied by `.htaccess`) and served only after a permission check with `nosniff` and a sandbox CSP; public images re-encoded by GD (strips hidden payloads/metadata); `uploads/` cannot execute scripts | `uploads.php`, `.htaccess` files |
| Privacy between customers | Every order, message and file request checks ownership (account) or a session-bound private key (guest); keys are 144-bit random and only their hashes are stored; the key is removed from the address bar after use | `orders.php`, `api.php`, `ordering.php` |
| Excess staff access | Role-based permissions checked on every admin route and hidden from menus; last admin protected | `auth.php`, controllers |
| Accountability | Audit log of sign-ins, status changes, notes, deletions, exports, settings, staff and role changes, file downloads | `activity_logs` table |
| Config leaks | Secrets only in `app/config.php`, which is outside any served path; `.sql`, `.md`, `.log` files blocked; errors hidden in production and logged to `storage/logs/` | `.htaccess`, `bootstrap.php` |
| Clickjacking / sniffing | `X-Frame-Options: SAMEORIGIN`, `frame-ancestors 'self'`, `nosniff`, strict Referrer-Policy, Permissions-Policy, HSTS on HTTPS | `security.php` |
| CSV injection | Cells starting with `= + - @` are neutralised in exports | `admin.php` |

## Your responsibilities

- Use HTTPS and then enable the HTTPS redirect in `.htaccess`.
- Keep `app/config.php` private; use a long random `app.key`; remove `setup_token` after setup.
- Give staff the least powerful role that works, and suspend accounts when people leave.
- Keep PHP up to date in your hosting panel and back up the database and `storage/attachments/` regularly.
- Rotate the keys that were exposed in the old site’s ZIP (see DEPLOYMENT.md step 0).
