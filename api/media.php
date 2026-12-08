<?php
/* Serve /uploads/* on Vercel (static routing does not expose the uploads dir).
   Files present in the repo are served directly; newer blog thumbnails that
   only exist on kedre.tech are proxied from kedre.ct.ws (same site/database),
   solving its InfinityFree AES cookie challenge server-side. */

$p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (!preg_match('~^/uploads/[A-Za-z0-9/_\-]+\.(webp|jpg|jpeg|png|gif|svg)$~', $p)) {
    http_response_code(404);
    exit('Not found');
}
$types = ['webp' => 'image/webp', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
          'png' => 'image/png', 'gif' => 'image/gif', 'svg' => 'image/svg+xml'];
$ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
header('Content-Type: ' . $types[$ext]);
header('Cache-Control: public, max-age=86400');

$local = dirname(__DIR__) . $p;
if (is_file($local)) {
    header('Content-Length: ' . filesize($local));
    readfile($local);
    exit;
}

/* Proxy from kedre.ct.ws with the AES challenge cookie (cached in /tmp). */
function ctws_cookie(): ?string
{
    $cache = sys_get_temp_dir() . '/ctws-cookie.txt';
    if (is_file($cache) && time() - filemtime($cache) < 3600) return trim(file_get_contents($cache));
    $ctx = stream_context_create(['http' => ['header' => "User-Agent: Mozilla/5.0\r\n", 'timeout' => 15]]);
    $html = @file_get_contents('https://kedre.ct.ws/blog', false, $ctx);
    if (!$html || !preg_match_all('/toNumbers\("([0-9a-f]+)"\)/', $html, $m) || count($m[1]) < 3) return null;
    if (!preg_match('/document\.cookie="([^"=]+)=/', $html, $n)) return null;
    [$key, $iv, $cipher] = $m[1];
    $plain = openssl_decrypt(hex2bin($cipher), 'aes-128-cbc', hex2bin($key), OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, hex2bin($iv));
    if ($plain === false) return null;
    $cookie = $n[1] . '=' . bin2hex($plain);
    @file_put_contents($cache, $cookie);
    return $cookie;
}

$cookie = ctws_cookie();
if ($cookie) {
    $ctx = stream_context_create(['http' => [
        'header' => "User-Agent: Mozilla/5.0\r\nCookie: $cookie\r\n", 'timeout' => 20,
    ]]);
    $data = @file_get_contents('https://kedre.ct.ws' . $p . '?i=1', false, $ctx);
    if ($data !== false && strlen($data) > 1000) {
        header('Content-Length: ' . strlen($data));
        echo $data;
        exit;
    }
    @unlink(sys_get_temp_dir() . '/ctws-cookie.txt');
}
http_response_code(404);
header('Content-Type: text/plain');
exit('Not found');
