<?php
/* Vercel entry point: every request is routed here (see vercel.json). */

/* The app lives at the domain root, not under /api. */
$_SERVER['SCRIPT_NAME'] = '/index.php';

/* Serve real static files directly, but never private folders. */
if (PHP_SAPI === 'cli-server') {
    $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (preg_match('~^/(app|storage|install|docs|tests)(/|$)~', $p)) { http_response_code(403); exit('Forbidden'); }
    if ($p !== '/' && is_file(dirname(__DIR__) . $p) && !str_ends_with($p, '.php')) return false;
}

require dirname(__DIR__) . '/index.php';
