<?php
/* Sessions, security headers, CSRF protection, rate limiting and audit logging. */

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', '7200');
    // DB-backed sessions: Vercel instances don't share /tmp, so file sessions
    // vanish between requests (admin chat "Reconnecting", logouts).
    try {
        q('CREATE TABLE IF NOT EXISTS kt_sessions (id VARCHAR(128) PRIMARY KEY, data MEDIUMTEXT NOT NULL, updated_at INT NOT NULL)');
        session_set_save_handler(
            fn() => true,
            fn() => true,
            fn($id) => (string)(val('SELECT data FROM kt_sessions WHERE id = ?', [$id]) ?? ''),
            function ($id, $data) { q('INSERT INTO kt_sessions (id, data, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)', [$id, $data, time()]); return true; },
            function ($id) { q('DELETE FROM kt_sessions WHERE id = ?', [$id]); return true; },
            function ($max) { q('DELETE FROM kt_sessions WHERE updated_at < ?', [time() - $max]); return true; }
        );
    } catch (Throwable $e) {
        $sessDir = STORAGE . '/sessions';
        if (is_dir($sessDir) && is_writable($sessDir)) session_save_path($sessDir);
    }
    session_name('kt_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_path() . '/',
        'secure'   => !IS_DEV || is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // Idle timeout (2 hours) and periodic ID rotation (every 30 minutes)
    $now = time();
    if (isset($_SESSION['_last']) && $now - $_SESSION['_last'] > 7200) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['_last'] = $now;
    if (!isset($_SESSION['_rotated']) || $now - $_SESSION['_rotated'] > 1800) {
        // false keeps the old file briefly so parallel AJAX requests don't lose the session
        session_regenerate_id(true);
        $_SESSION['_rotated'] = $now;
    }
}

function send_security_headers(): void
{
    if (!headers_sent()) header_remove('X-Powered-By');
    if (headers_sent()) return;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
    // Scripts only from this site (no inline scripts anywhere). Maps embed allowed in frames.
    header("Content-Security-Policy: default-src 'self'; script-src 'self' https://accounts.google.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; img-src 'self' data: https:; font-src 'self' https://fonts.gstatic.com; connect-src 'self' https://accounts.google.com; frame-src https://accounts.google.com https://www.google.com https://maps.google.com; form-action 'self' https://accounts.google.com; base-uri 'self'; frame-ancestors 'self'; object-src 'none'");
    if (is_https()) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    // Private/account pages must not linger in shared-browser caches after logout.
    if (preg_match('~^/(admin|account|track|inquiry|login|register|setup|forgot-password|reset-password|files)(/|$)~', request_path())) {
        header('Cache-Control: no-store');
    }
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    // Stateless signed token (sessions live in /tmp per Vercel instance, so a
    // session-bound token breaks when the POST lands on another instance).
    $bucket = intdiv(time(), 7200);
    return $bucket . '.' . hash_hmac('sha256', 'kt-csrf|' . $bucket, (string)config('app.key', 'kedre'));
}

function csrf_valid(string $sent): bool
{
    if (!preg_match('/^(\d+)\.([a-f0-9]{64})$/', $sent, $m)) return false;
    $bucket = (int)$m[1];
    if (abs(intdiv(time(), 7200) - $bucket) > 1) return false;
    return hash_equals(hash_hmac('sha256', 'kt-csrf|' . $bucket, (string)config('app.key', 'kedre')), $m[2]);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !csrf_valid($sent)) {
        if (is_api_request()) json_response(['ok' => false, 'error' => 'Your session expired. Reload the page and try again.'], 419);
        http_response_code(419);
        flash('danger', 'Your session expired. Please try again.');
        back('/');
    }
}

/* ---------- Honeypot (spam bots fill hidden fields) ---------- */
function honeypot_field(): string
{
    return '<div class="kt-hp" aria-hidden="true"><label>Leave this empty<input type="text" name="website_url" tabindex="-1" autocomplete="off"></label></div>';
}

function honeypot_tripped(): bool
{
    return !empty($_POST['website_url']);
}

/* ---------- Rate limiting ---------- */
/** Returns true when the action is allowed, false when the limit is reached. Records the attempt. */
function rate_limit(string $action, int $max, int $windowSeconds, bool $record = true): bool
{
    $bucket = hash('sha256', $action . '|' . ip_hash());
    $since = date('Y-m-d H:i:s', time() - $windowSeconds);
    $count = (int)val('SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND created_at > ?', [$bucket, $since]);
    if ($count >= $max) return false;
    if ($record) q('INSERT INTO rate_limits (bucket) VALUES (?)', [$bucket]);
    if (random_int(1, 50) === 1) q('DELETE FROM rate_limits WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    return true;
}

function rate_limit_clear(string $action): void
{
    q('DELETE FROM rate_limits WHERE bucket = ?', [hash('sha256', $action . '|' . ip_hash())]);
}

/* ---------- Audit log ---------- */
function log_activity(string $action, ?string $entityType = null, ?int $entityId = null, string $description = ''): void
{
    try {
        db_insert('activity_logs', [
            'user_id'     => current_user()['id'] ?? null,
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'description' => mb_substr($description, 0, 500),
            'ip_address'  => client_ip(),
        ]);
    } catch (Throwable $e) {
        error_log('activity log failed: ' . $e->getMessage());
    }
}
