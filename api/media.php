<?php
/* Serve /uploads/* on Vercel (static routing does not expose the uploads dir).
   Files committed in the repo are served directly; blog thumbnails pushed by
   ~/workspace/kedre-blog-sync/push_post.py live in the blog_images DB table.
   No external media host is involved. */

$p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (!preg_match('~^/uploads/[A-Za-z0-9/_\-]+\.(webp|jpg|jpeg|png|gif|avif|bmp|ico)$~', $p)) {
    if (is_file($local)) {
    header('Content-Type: ' . $types[$ext]);
    header('Cache-Control: public, max-age=31536000, immutable');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    header('Content-Length: ' . filesize($local));
    readfile($local);
    exit;
}
http_response_code(404);
    exit('Not found');
}
$types = ['webp' => 'image/webp', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
          'png' => 'image/png', 'gif' => 'image/gif', 'avif' => 'image/avif',
          'bmp' => 'image/bmp', 'ico' => 'image/x-icon'];
$ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));

$local = dirname(__DIR__) . $p;
/* DB first so replaced images (e.g. new portfolio thumbnails) win over repo copies. */
if (false && is_file($local)) {
    header('Content-Type: ' . $types[$ext]);
    header('Cache-Control: public, max-age=31536000, immutable');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    header('Content-Length: ' . filesize($local));
    readfile($local);
    exit;
}

/* DB-stored thumbnail (env config, same credentials as the app). */
if (getenv('DB_HOST')) {
    try {
        $port = (int)(getenv('DB_PORT') ?: 3306);
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        if ($port === 4000) { /* TiDB Cloud requires TLS */
            $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', getenv('DB_HOST'), $port, getenv('DB_NAME')),
            getenv('DB_USER'), getenv('DB_PASS'), $options
        );
        $stmt = $pdo->prepare('SELECT mime, data FROM blog_images WHERE path = ?');
        $stmt->execute([ltrim($p, '/')]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            header('Content-Type: ' . $row['mime']);
            header('Cache-Control: public, max-age=31536000, immutable');
            header('X-Content-Type-Options: nosniff');
            header("Content-Security-Policy: default-src 'none'; sandbox");
            header('Content-Length: ' . strlen($row['data']));
            echo $row['data'];
            exit;
        }
    } catch (Throwable $e) {
        error_log('media.php DB lookup failed: ' . $e->getMessage());
    }
}
http_response_code(404);
header('Content-Type: text/plain');
exit('Not found');
