<?php
/* KEDRE TECH — application bootstrap: config, errors, session, helpers. */
declare(strict_types=1);

define('KT', true);
define('ROOT', dirname(__DIR__));
define('APP', __DIR__);
/* Serverless hosts (Vercel) have a read-only project filesystem; fall back to /tmp. */
$storageDir = ROOT . '/storage';
if (!is_writable($storageDir)) {
    $storageDir = sys_get_temp_dir() . '/kedretech-storage';
    foreach (['', '/logs', '/sessions', '/cache', '/attachments'] as $sub) {
        if (!is_dir($storageDir . $sub)) @mkdir($storageDir . $sub, 0775, true);
    }
}
define('STORAGE', $storageDir);

$configFile = APP . '/config.php';
if (!is_file($configFile) && getenv('DB_HOST')) {
    /* Vercel / serverless: configuration comes from environment variables. */
    $GLOBALS['CONFIG'] = [
        'app' => [
            'url' => getenv('APP_URL') ?: 'https://kedreweb.vercel.app',
            'canonical_url' => getenv('CANONICAL_URL') ?: '',
            'env' => getenv('APP_ENV') ?: 'production',
            'timezone' => 'Africa/Addis_Ababa',
            'key' => getenv('APP_KEY') ?: hash('sha256', (string)getenv('DB_PASS')),
            'setup_token' => getenv('SETUP_TOKEN') ?: '',
            'minified_assets' => true,
        ],
        'db' => [
            'host' => getenv('DB_HOST'),
            'port' => (int)(getenv('DB_PORT') ?: 3306),
            'name' => getenv('DB_NAME'),
            'user' => getenv('DB_USER'),
            'pass' => getenv('DB_PASS'),
            'charset' => 'utf8mb4',
        ],
        'mail' => ['driver' => getenv('RESEND_API_KEY') ? 'resend' : 'none', 'resend_key' => getenv('RESEND_API_KEY') ?: '', 'from' => getenv('MAIL_FROM') ?: 'no-reply@kedre.tech', 'from_name' => 'KEDRE TECH',
                   'smtp' => ['host' => '', 'port' => 587, 'secure' => 'tls', 'user' => '', 'pass' => '']],
        'telegram' => ['bot_token' => getenv('TELEGRAM_BOT_TOKEN') ?: '', 'chat_id' => getenv('TELEGRAM_CHAT_ID') ?: '',
                       'relay_url' => '', 'relay_secret' => ''],
        'uploads' => ['max_file_mb' => 10, 'max_files' => 5],
        'google' => ['client_id' => getenv('GOOGLE_CLIENT_ID') ?: ''],
        'push' => ['vapid_public' => getenv('VAPID_PUBLIC_KEY') ?: '', 'vapid_private' => getenv('VAPID_PRIVATE_KEY') ?: ''],
    ];
} elseif (!is_file($configFile)) {
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>Setup required</title><body style="font-family:system-ui;max-width:640px;margin:4rem auto;padding:0 1rem;line-height:1.6">'
       . '<h1>Almost there</h1><p>Copy <code>app/config.example.php</code> to <code>app/config.php</code>, fill in your database details, '
       . 'import <code>install/schema.sql</code>, then reload this page. Full steps are in <code>docs/INSTALL.md</code>.</p></body>';
    exit;
} else {
    $GLOBALS['CONFIG'] = require $configFile;
}

function config(string $key, $default = null)
{
    $value = $GLOBALS['CONFIG'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) return $default;
        $value = $value[$part];
    }
    return $value;
}

date_default_timezone_set((string)config('app.timezone', 'Africa/Addis_Ababa'));
mb_internal_encoding('UTF-8');

define('IS_DEV', config('app.env') === 'development');
error_reporting(E_ALL);
ini_set('display_errors', IS_DEV ? '1' : '0');
ini_set('log_errors', '1');
/* Serverless (env config): log to stderr so the host's log viewer shows errors. */
ini_set('error_log', getenv('DB_HOST') ? 'php://stderr' : STORAGE . '/logs/php-errors.log');

foreach (['helpers', 'db', 'security', 'auth', 'settings', 'uploads', 'markdown', 'mailer', 'notify', 'orders', 'inquiries', 'migrate', 'view', 'push'] as $lib) {
    require APP . '/lib/' . $lib . '.php';
}

set_exception_handler(function (Throwable $e) {
    error_log('[' . date('c') . '] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) http_response_code(500);
    if (is_api_request()) {
        json_response(['ok' => false, 'error' => 'Something went wrong on our side. Please try again.'], 500);
    }
    if (IS_DEV) {
        echo '<pre style="white-space:pre-wrap;padding:1rem">' . e((string)$e) . '</pre>';
        exit;
    }
    try {
        render('public/error', ['code' => 500, 'title' => 'Something went wrong', 'message' => 'The page could not be loaded. Please try again in a moment.'], 'public', ['title' => 'Error', 'noindex' => true]);
    } catch (Throwable $inner) {
        echo 'Something went wrong. Please try again later.';
    }
    exit;
});

run_migrations();
/*
 * Lazy sessions: anonymous GETs of public pages don't need a session, and starting
 * one forces Cache-Control: no-store, which made every page view hit PHP + the DB.
 * A session is started for POSTs, when the visitor already has a session cookie,
 * and for every non-cacheable path (forms, auth, admin, portal, API, articles).
 */
$ktPath = request_path();
$ktCacheable = in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)
    && !isset($_COOKIE['kt_session'])
    && !isset($_GET['q'])
    && (bool)preg_match('~^(/|/services(/[^/]+)?|/portfolio(/[^/]+)?|/about|/contact|/blog|/blog/[^/]+|/blog/(category|tag)/[^/]+|/privacy|/order)$~', $ktPath);
if (!$ktCacheable) start_secure_session();
send_security_headers();
if ($ktCacheable && !headers_sent()) {
    header('Cache-Control: public, max-age=0, s-maxage=1800, stale-while-revalidate=86400');
}
