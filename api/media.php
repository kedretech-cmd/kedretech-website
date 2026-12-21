<?php
/* Serve /uploads/* on Vercel. DB images win over repo copies; repo files are
   the fallback. ?w=800 returns a resized WebP (when GD is available) so blog
   cards do not download the full 1600px thumbnail. */
$p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$types = ['webp'=>'image/webp','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','avif'=>'image/avif','bmp'=>'image/bmp','ico'=>'image/x-icon'];
if (!preg_match('~^/uploads/[A-Za-z0-9/_\-]+\.(webp|jpg|jpeg|png|gif|avif|bmp|ico)$~', $p)) {
    http_response_code(404); header('Content-Type: text/plain'); exit('Not found');
}
$ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
$w = (int)($_GET['w'] ?? 0);
$w = in_array($w, [400, 800, 1200], true) ? $w : 0;

function kt_send_image(string $data, string $mime, int $w): void {
    if ($w > 0 && function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
        $src = @imagecreatefromstring($data);
        if ($src && imagesx($src) > $w) {
            $h = (int)round(imagesy($src) * $w / imagesx($src));
            $dst = imagecreatetruecolor($w, $h);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));
            ob_start(); imagewebp($dst, null, 78); $out = ob_get_clean();
            if ($out) { $data = $out; $mime = 'image/webp'; }
        }
    }
    header('Content-Type: ' . $mime);
    header('Cache-Control: public, max-age=31536000, immutable');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    header('Content-Length: ' . strlen($data));
    echo $data; exit;
}

if (getenv('DB_HOST')) {
    try {
        $port = (int)(getenv('DB_PORT') ?: 3306);
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        if ($port === 4000) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', getenv('DB_HOST'), $port, getenv('DB_NAME')), getenv('DB_USER'), getenv('DB_PASS'), $options);
        $stmt = $pdo->prepare('SELECT mime, data FROM blog_images WHERE path = ?');
        $stmt->execute([ltrim($p, '/')]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) kt_send_image($row['data'], $row['mime'], $w);
    } catch (Throwable $e) { error_log('media.php DB lookup failed: ' . $e->getMessage()); }
}
$local = dirname(__DIR__) . $p;
if (is_file($local)) kt_send_image(file_get_contents($local), $types[$ext], $w);
http_response_code(404); header('Content-Type: text/plain'); exit('Not found');
