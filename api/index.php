<?php
/* Vercel entry point: every page request is routed here (see vercel.json). */

/* The app lives at the domain root, not under /api. */
$_SERVER['SCRIPT_NAME'] = '/index.php';

$p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
/* Never serve source or private files; vercel.json routes them here for a 403. */
if (preg_match('~^/(app|storage|install|docs|tests)(/|$)~', $p)
    || (str_ends_with($p, '.php') && $p !== '/api/index.php')
    || preg_match('~^/(README.*|UPLOAD.*|\.htaccess|\.gitignore|\.vercelignore|vercel\.json)$~', $p)) {
    http_response_code(403);
    exit('Forbidden');
}

require dirname(__DIR__) . '/index.php';
