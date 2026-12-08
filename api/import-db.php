<?php
/* TEMPORARY one-time database import for Vercel/TiDB. Remove after use.
   Refuses to run once any table exists in the target database. */
header('Content-Type: text/plain; charset=utf-8');

$host = getenv('DB_HOST'); $port = (int)(getenv('DB_PORT') ?: 3306);
$user = getenv('DB_USER'); $pass = getenv('DB_PASS'); $name = getenv('DB_NAME');
if (!$host || !$user || !$name) { http_response_code(503); exit("DB env vars missing\n"); }

mysqli_report(MYSQLI_REPORT_OFF);
$m = mysqli_init();
$m->ssl_set(null, null, '/etc/ssl/certs/ca-certificates.crt', null, null);
if (!$m->real_connect($host, $user, $pass, null, $port, null, MYSQLI_CLIENT_SSL)) {
    http_response_code(500); exit('connect failed: ' . $m->connect_error . "\n");
}
$m->query("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
if (!$m->select_db($name)) { http_response_code(500); exit('select_db failed: ' . $m->error . "\n"); }

$r = $m->query("SELECT COUNT(*) c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()");
$existing = (int)$r->fetch_assoc()['c'];
if ($existing > 0) { http_response_code(409); exit("already imported: $existing tables exist\n"); }

$sql = file_get_contents('https://raw.githubusercontent.com/kedretech-cmd/kedretech-website/main/install/schema.sql');
if ($sql === false || strlen($sql) < 10000) { http_response_code(500); exit("schema download failed\n"); }
/* TiDB does not need session SET statements from the dump header. */
$sql = preg_replace('/^SET [^;]+;\s*$/m', '', $sql);

$ok = 0; $errors = [];
if ($m->multi_query($sql)) {
    do {
        if ($res = $m->store_result()) $res->free();
        if ($m->errno) $errors[] = $m->error;
        else $ok++;
    } while ($m->more_results() && $m->next_result());
    if ($m->errno) $errors[] = $m->error;
} else {
    $errors[] = $m->error;
}

$r = $m->query("SELECT COUNT(*) c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()");
$tables = (int)$r->fetch_assoc()['c'];
$r = $m->query("SELECT COUNT(*) c FROM blog_posts");
$posts = $r ? (int)$r->fetch_assoc()['c'] : -1;
echo "statements_ok=$ok tables=$tables blog_posts=$posts errors=" . count($errors) . "\n";
foreach (array_slice($errors, 0, 10) as $e) echo "ERROR: $e\n";
