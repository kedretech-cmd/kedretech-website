<?php
/* General helpers: escaping, URLs, requests, flash messages, formatting. */

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Base path when the site lives in a sub-folder (e.g. /kedre). Empty at the domain root. */
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $base = rtrim($dir === '.' ? '' : $dir, '/');
    }
    return $base;
}

function url(string $path = '/', array $query = []): string
{
    $u = base_path() . '/' . ltrim($path, '/');
    if ($query) $u .= '?' . http_build_query($query);
    return $u === '' ? '/' : $u;
}

/** Absolute URL using app.url from config (for e-mails, sitemap, canonical, Open Graph). */
function abs_url(string $path = '/'): string
{
    if (preg_match('~^https?://~i', $path)) return $path;
    $root = rtrim((string)config('app.url', ''), '/');
    if ($root === '') {
        $scheme = is_https() ? 'https' : 'http';
        $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $root = $scheme . '://' . $host . base_path();
    }
    return $root . '/' . ltrim($path, '/');
}

/** Static file URL with a cache-busting version, using .min files in production when present. */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    if (config('app.minified_assets', true) && preg_match('~^assets/(css|js)/([\w-]+)\.(css|js)$~', $path, $m)) {
        $min = "assets/{$m[1]}/{$m[2]}.min.{$m[3]}";
        if (is_file(ROOT . '/' . $min)) $path = $min;
    }
    $file = ROOT . '/' . $path;
    // Content hash, not mtime: some hosts normalize file times, which would freeze the version.
    static $hashes = [];
    if (!isset($hashes[$path])) $hashes[$path] = is_file($file) ? substr((string)md5_file($file), 0, 10) : '1';
    return url($path) . '?v=' . $hashes[$path];
}

/** URL for a stored public upload or bundled image path (relative to the site root). */
function media(?string $path): string
{
    if (!$path) return '';
    if (preg_match('~^https?://~i', $path)) return $path;
    return url($path);
}

/**
 * Base URL for canonical/OG/schema/sitemap links. The Vercel copy is a mirror of
 * kedre.tech, so its SEO links consolidate to the main domain instead of competing
 * with it. Override with config app.canonical_url / env CANONICAL_URL.
 */
function canonical_base(): string
{
    $base = rtrim((string)config('app.canonical_url', ''), '/');
    if ($base !== '') return $base;
    $root = rtrim((string)config('app.url', ''), '/');
    $host = (string)parse_url($root, PHP_URL_HOST);
    if ($host !== '' && str_ends_with($host, '.vercel.app')) return 'https://kedre.tech';
    return $root;
}

function canonical_url(string $path = '/'): string
{
    if (preg_match('~^https?://~i', $path)) {
        // Rewrite mirror-host absolute URLs onto the canonical host, keep the path.
        $base = canonical_base();
        $host = (string)parse_url($path, PHP_URL_HOST);
        if ($base !== '' && $host !== '' && $host !== parse_url($base, PHP_URL_HOST)) {
            $p = parse_url($path, PHP_URL_PATH) ?: '/';
            $q = parse_url($path, PHP_URL_QUERY);
            return $base . $p . ($q ? '?' . $q : '');
        }
        return $path;
    }
    $base = canonical_base();
    return $base !== '' ? $base . '/' . ltrim($path, '/') : abs_url($path);
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443')
        || (getenv('VERCEL') && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function request_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = base_path();
    if ($base !== '' && str_starts_with($path, $base)) $path = substr($path, strlen($base));
    $path = '/' . trim(rawurldecode($path), '/');
    return $path;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, $default = '')
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function query(string $key, $default = '')
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function int_input(string $key, int $default = 0): int
{
    $v = $_POST[$key] ?? $_GET[$key] ?? null;
    return is_numeric($v) ? (int)$v : $default;
}

function is_api_request(): bool
{
    $p = request_path();
    return str_starts_with($p, '/api/');
}

function redirect(string $to, int $code = 303): never
{
    if (!preg_match('~^https?://~', $to)) $to = url($to);
    header('Location: ' . $to, true, $code);
    exit;
}

/** Redirect to the previous page when it is on this site, else to $fallback. */
function back(string $fallback = '/'): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref && parse_url($ref, PHP_URL_HOST) === $host) {
        header('Location: ' . $ref, true, 303);
        exit;
    }
    redirect($fallback);
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function abort(int $code = 404, string $message = ''): never
{
    http_response_code($code);
    if (is_api_request()) json_response(['ok' => false, 'error' => $message ?: 'Not found'], $code);
    $titles = [403 => 'You don’t have access to this page', 404 => 'Page not found', 429 => 'Too many attempts'];
    $msgs = [
        403 => 'Your account doesn’t have permission to open this page.',
        404 => 'The page you’re looking for doesn’t exist or has moved.',
        429 => 'Please wait a few minutes and try again.',
    ];
    render('public/error', ['code' => $code, 'title' => $titles[$code] ?? 'Error', 'message' => $message ?: ($msgs[$code] ?? '')], 'public', ['title' => $titles[$code] ?? 'Error', 'noindex' => true]);
    exit;
}

/* ---------- Flash messages and old input ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function keep_old_input(): void
{
    $data = $_POST;
    unset($data['password'], $data['password_confirm'], $data['current_password'], $data['_csrf']);
    $_SESSION['_old'] = $data;
}

function old(string $key, $default = '')
{
    static $old = null;
    if ($old === null) {
        $old = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
    }
    return $old[$key] ?? $default;
}

function set_errors(array $errors): void { $_SESSION['_errors'] = $errors; }

function errors(): array
{
    static $err = null;
    if ($err === null) {
        $err = $_SESSION['_errors'] ?? [];
        unset($_SESSION['_errors']);
    }
    return $err;
}

function field_error(string $key): string
{
    $err = errors();
    return isset($err[$key]) ? '<div class="invalid-feedback d-block">' . e($err[$key]) . '</div>' : '';
}

function invalid(string $key): string
{
    return isset(errors()[$key]) ? ' is-invalid' : '';
}

/* ---------- Validation ---------- */
/** Escape a user search term for LIKE … ESCAPE '\\' so % and _ match literally. */
function like_escape(string $term): string
{
    return addcslashes($term, '%_\\');
}

function valid_email(string $email): bool
{
    return (bool)filter_var($email, FILTER_VALIDATE_EMAIL) && mb_strlen($email) <= 180;
}

function valid_phone(string $phone): bool
{
    return (bool)preg_match('/^\+?[0-9 ()\-]{7,20}$/', $phone);
}

function clean_telegram(string $v): string
{
    $v = trim($v);
    $v = preg_replace('~^(https?://)?(t\.me|telegram\.me)/~i', '', $v);
    return ltrim($v, '@');
}

function valid_telegram(string $v): bool
{
    return $v === '' || (bool)preg_match('/^[A-Za-z0-9_]{4,32}$/', $v);
}

function valid_url(string $v): bool
{
    return $v === '' || (filter_var($v, FILTER_VALIDATE_URL) && preg_match('~^https?://~i', $v));
}

/* ---------- Text and formatting ---------- */
function slugify(string $text): string
{
    $text = mb_strtolower(trim($text));
    $text = preg_replace('/[^\p{L}\p{N}]+/u', '-', $text);
    $text = trim((string)$text, '-');
    if (function_exists('iconv')) {
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($ascii !== false && trim($ascii, '-') !== '') $text = preg_replace('/[^a-z0-9-]+/', '', strtolower($ascii));
    }
    $text = trim(preg_replace('/-+/', '-', (string)$text), '-');
    return $text !== '' ? mb_substr($text, 0, 120) : 'item-' . bin2hex(random_bytes(3));
}

function excerpt(?string $text, int $len = 140): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$text)));
    $text = preg_replace('/[#*_`>\[\]]/', '', $text);
    return mb_strlen($text) > $len ? rtrim(mb_substr($text, 0, $len - 1)) . '…' : $text;
}

function lines(?string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$text)), fn($l) => $l !== ''));
}

/** "Title|Text" lines → [[title, text], …] */
function pairs(?string $text): array
{
    $out = [];
    foreach (lines($text) as $l) {
        $p = explode('|', $l, 2);
        $out[] = [trim($p[0]), trim($p[1] ?? '')];
    }
    return $out;
}

/** Word count that also counts Amharic (str_word_count only sees ASCII letters). */
function count_words_unicode(string $text): int
{
    $text = strip_tags($text);
    return preg_match_all('/[\p{L}\p{N}]+/u', $text) ?: 0;
}

/** Reading time in minutes, recomputed from the article so older Amharic
    posts stored as "1 min" (ASCII-only word count) show a true figure. */
function read_minutes_for(array $p): int
{
    if (!empty($p['content'])) {
        return max(1, min(60, (int)ceil(count_words_unicode((string)$p['content']) / 200)));
    }
    if (!empty($p['content_chars'])) {
        return max(1, min(60, (int)ceil((int)$p['content_chars'] / 1150)));
    }
    return max(1, (int)($p['read_minutes'] ?? 1));
}

function fmt_date(?string $dt, string $format = 'j M Y'): string
{
    if (!$dt) return '—';
    $t = strtotime($dt);
    return $t ? date($format, $t) : '—';
}

function fmt_datetime(?string $dt): string { return fmt_date($dt, 'j M Y, H:i'); }

function time_ago(?string $dt): string
{
    if (!$dt) return '';
    $diff = time() - strtotime($dt);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' h ago';
    if ($diff < 86400 * 7) return floor($diff / 86400) . ' d ago';
    return fmt_date($dt);
}

function money(?float $amount): string
{
    if ($amount === null) return '';
    return number_format($amount, 0) . ' ' . setting('currency', 'ETB');
}

function file_size(int $bytes): string
{
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes / 1024) . ' KB';
    return round($bytes / 1048576, 1) . ' MB';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name));
    $i = mb_substr($parts[0] ?? '', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '');
    return mb_strtoupper($i ?: '?');
}

/** Ethiopian local numbers (09…/07…) → international digits for wa.me / tel links. */
function intl_phone(string $phone): string
{
    $d = preg_replace('/\D/', '', $phone);
    if (preg_match('/^0([79]\d{8})$/', $d, $m)) return '251' . $m[1];   // 0912… → 251912…
    if (preg_match('/^[79]\d{8}$/', $d)) return '251' . $d;              // 912… (leading 0 left out)
    return $d;
}

function client_ip(): string
{
    // Behind Vercel's proxy REMOTE_ADDR is the platform, not the visitor; the first
    // X-Forwarded-For hop is the client there. Never trust that header elsewhere
    // (on shared hosting it is client-spoofable and would break rate limiting).
    if (getenv('VERCEL')) {
        $xff = trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0]);
        if (filter_var($xff, FILTER_VALIDATE_IP)) return $xff;
    }
    return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function ip_hash(): string
{
    return hash('sha256', client_ip() . '|' . config('app.key', ''));
}

/* ---------- Pagination ---------- */
function paginate(int $total, int $perPage = 20): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
    return ['page' => $page, 'pages' => $pages, 'per' => $perPage, 'offset' => ($page - 1) * $perPage, 'total' => $total];
}

function page_url(int $page): string
{
    $q = $_GET;
    if ($page <= 1) unset($q['page']); else $q['page'] = $page;
    return url(request_path(), $q);
}

function active_nav(string $prefix, bool $exact = false): string
{
    $p = request_path();
    $hit = $exact ? $p === $prefix : ($p === $prefix || str_starts_with($p, rtrim($prefix, '/') . '/'));
    return $hit ? ' active" aria-current="page' : '';
}

/* ---------- Encrypting re-shareable private links (AES-256-GCM with app.key) ---------- */
function encrypt_secret(string $plain): ?string
{
    if (!function_exists('openssl_encrypt')) return null;
    $key = hash('sha256', 'kt-links|' . config('app.key', ''), true);
    $iv = random_bytes(12);
    $ct = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return $ct === false ? null : base64_encode($iv . $tag . $ct);
}

function decrypt_secret(?string $enc): ?string
{
    if (!$enc || !function_exists('openssl_decrypt')) return null;
    $raw = base64_decode($enc, true);
    if ($raw === false || strlen($raw) < 29) return null;
    $key = hash('sha256', 'kt-links|' . config('app.key', ''), true);
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $plain === false ? null : $plain;
}

/** Ready-made "send this link" URLs for chat apps (e-mail is often blocked on free hosting). */
function share_links(string $message, string $link, ?string $phone = null): array
{
    $full = $message . "\n" . $link;
    $l = [];
    if ($phone) $l[] = ['WhatsApp', 'bi-whatsapp', 'https://wa.me/' . intl_phone($phone) . '?text=' . rawurlencode($full)];
    $l[] = ['Telegram', 'bi-telegram', 'https://t.me/share/url?url=' . rawurlencode($link) . '&text=' . rawurlencode($message)];
    if ($phone) $l[] = ['SMS', 'bi-chat-text', 'sms:+' . intl_phone($phone) . '?body=' . rawurlencode($full)];
    return $l;
}

/**
 * Pagination for public lists: page 1 has no ?page= in its address, pages past the end return 404,
 * so search engines never see a "page 2" that repeats page 1.
 */
function public_page(int $total, int $per, string $path, array $query = []): array
{
    $raw = $_GET['page'] ?? null;
    $pages = max(1, (int)ceil($total / $per));
    if ($raw !== null) {
        if (!ctype_digit((string)$raw) || (int)$raw < 1 || (int)$raw > $pages) abort(404);
        if ((int)$raw === 1) redirect($path . ($query ? '?' . http_build_query($query) : ''), 301);
    }
    $page = $raw === null ? 1 : (int)$raw;
    return ['page' => $page, 'pages' => $pages, 'per' => $per, 'offset' => ($page - 1) * $per, 'total' => $total];
}

/** "Label | https://…" lines → [[label, url, external]]. Accepts web links and site-relative links (/services/…). */
function post_links(?string $text): array
{
    $out = [];
    foreach (lines($text) as $line) {
        $parts = array_map('trim', explode('|', $line, 2));
        $url = $parts[1] ?? $parts[0];
        $label = isset($parts[1]) ? $parts[0] : preg_replace('~^https?://(www\.)?~', '', $url);
        if (preg_match('~^https?://[^\s]+$~i', $url) && filter_var($url, FILTER_VALIDATE_URL)) $out[] = [$label ?: $url, $url, true];
        elseif (preg_match('~^/[A-Za-z0-9/_\-.?=&%#]*$~', $url)) $out[] = [$label ?: $url, $url, false];
    }
    return array_slice($out, 0, 12);
}
