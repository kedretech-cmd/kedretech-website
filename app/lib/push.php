<?php
/* Web Push (PWA notifications) — new blog posts notify subscribers as KEDRE TECH.
   VAPID keys: VAPID_PUBLIC_KEY / VAPID_PRIVATE_KEY env when set; otherwise a
   keypair is generated once and stored in website_settings (private key
   AES-256-GCM encrypted with the app key), so no manual setup is needed. */

function push_b64u(string $bin): string { return rtrim(strtr(base64_encode($bin), '+/', '-_'), '='); }
function push_b64ud(string $s): string { return (string)base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true); }

function push_ensure_table(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    q("CREATE TABLE IF NOT EXISTS push_subscriptions (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        endpoint_hash CHAR(64) NOT NULL UNIQUE,
        endpoint TEXT NOT NULL,
        p256dh VARCHAR(255) NOT NULL,
        auth VARCHAR(255) NOT NULL,
        user_agent VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    q("CREATE TABLE IF NOT EXISTS push_sent (
        slug VARCHAR(191) PRIMARY KEY,
        sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/* ---- Pure-PHP P-256 (bcmath): openssl_pkey_new fails on this host ---- */
function ec_p(): string { return bc_hexdec('ffffffff00000001000000000000000000000000ffffffffffffffffffffffff'); }
function ec_n(): string { return bc_hexdec('ffffffff00000000ffffffffffffffffbce6faada7179e84f3b9cac2fc632551'); }
function bc_hexdec(string $h): string { $d='0'; foreach (str_split($h) as $c) $d = bcadd(bcmul($d,'16'), (string)hexdec($c)); return $d; }
function bc_dechex32(string $d): string { $h=''; while (bccomp($d,'0')>0) { $h = dechex((int)bcmod($d,'16')) . $h; $d = bcdiv($d,'16',0); } return str_pad($h, 64, '0', STR_PAD_LEFT); }
function ec_mod(string $a, string $m): string { $r = bcmod($a, $m); return bccomp($r,'0')<0 ? bcadd($r,$m) : $r; }
function ec_addm(string $a,string $b,string $m): string { return ec_mod(bcadd($a,$b),$m); }
function ec_subm(string $a,string $b,string $m): string { return ec_mod(bcsub($a,$b),$m); }
function ec_mulm(string $a,string $b,string $m): string { return ec_mod(bcmul($a,$b),$m); }
function ec_modpow(string $base, string $exp, string $m): string {
    $result = '1'; $base = ec_mod($base, $m);
    $bits = ''; foreach (str_split(bc_dechex32($exp)) as $c) $bits .= str_pad(decbin(hexdec($c)), 4, '0', STR_PAD_LEFT);
    foreach (str_split(ltrim($bits, '0') ?: '0') as $bit) {
        $result = ec_mulm($result, $result, $m);
        if ($bit === '1') $result = ec_mulm($result, $base, $m);
    }
    return $result;
}
function ec_invm(string $a,string $m): string { return ec_modpow($a, bcsub($m,'2'), $m); }

/* Jacobian point [X,Y,Z] or null for infinity. */
function ec_double(?array $P): ?array {
    if ($P === null) return null;
    [$x,$y,$z] = $P; $p = ec_p();
    if (bccomp($y,'0')===0) return null;
    $y2 = ec_mulm($y,$y,$p); $z2 = ec_mulm($z,$z,$p);
    $S = ec_mulm('4', ec_mulm($x,$y2,$p), $p);
    $M = ec_mulm('3', ec_mulm(ec_subm($x,$z2,$p), ec_addm($x,$z2,$p), $p), $p);
    $T = ec_subm(ec_mulm($M,$M,$p), ec_mulm('2',$S,$p), $p);
    $y4 = ec_mulm($y2,$y2,$p);
    return [$T, ec_subm(ec_mulm($M, ec_subm($S,$T,$p), $p), ec_mulm('8',$y4,$p), $p), ec_mulm('2', ec_mulm($y,$z,$p), $p)];
}
function ec_add(?array $P, ?array $Q): ?array {
    if ($P === null) return $Q;
    if ($Q === null) return $P;
    [$x1,$y1,$z1] = $P; [$x2,$y2,$z2] = $Q; $p = ec_p();
    $z1z1 = ec_mulm($z1,$z1,$p); $z2z2 = ec_mulm($z2,$z2,$p);
    $u1 = ec_mulm($x1,$z2z2,$p); $u2 = ec_mulm($x2,$z1z1,$p);
    $s1 = ec_mulm($y1, ec_mulm($z2,$z2z2,$p), $p);
    $s2 = ec_mulm($y2, ec_mulm($z1,$z1z1,$p), $p);
    $H = ec_subm($u2,$u1,$p); $R = ec_subm($s2,$s1,$p);
    if (bccomp($H,'0')===0) return bccomp($R,'0')===0 ? ec_double($P) : null;
    $h2 = ec_mulm($H,$H,$p); $h3 = ec_mulm($H,$h2,$p); $u1h2 = ec_mulm($u1,$h2,$p);
    $x3 = ec_subm(ec_subm(ec_mulm($R,$R,$p), $h3, $p), ec_mulm('2',$u1h2,$p), $p);
    return [$x3, ec_subm(ec_mulm($R, ec_subm($u1h2,$x3,$p), $p), ec_mulm($s1,$h3,$p), $p),
            ec_mulm($H, ec_mulm($z1,$z2,$p), $p)];
}
function ec_mul(string $d, array $P): ?array {
    $bits = ''; $hex = bc_dechex32($d);
    foreach (str_split($hex) as $c) $bits .= str_pad(decbin(hexdec($c)), 4, '0', STR_PAD_LEFT);
    $R = null;
    foreach (str_split(ltrim($bits,'0') ?: '0') as $bit) {
        $R = ec_double($R);
        if ($bit === '1') $R = ec_add($R, $P);
    }
    return $R;
}
function ec_affine(?array $P): ?array {
    if ($P === null) return null;
    [$x,$y,$z] = $P; $p = ec_p();
    $zi = ec_invm($z,$p); $zi2 = ec_mulm($zi,$zi,$p);
    return [ec_mulm($x,$zi2,$p), ec_mulm($y, ec_mulm($zi2,$zi,$p), $p)];
}
function ec_generator(): array {
    return [bc_hexdec('6b17d1f2e12c4247f8bce6e563a440f277037d812deb33a0f4a13945d898c296'),
            bc_hexdec('4fe342e2fe1a7f9b8ee7eb4a7c0f9e162bce33576b315ececbb6406837bf51f5'), '1'];
}
function ec_random_scalar(): string {
    do { $d = bc_hexdec(bin2hex(random_bytes(32))); } while (bccomp($d,'0')===0 || bccomp($d, ec_n())>=0);
    return $d;
}
function ec_public_raw(string $d): string {
    [$x,$y] = ec_affine(ec_mul($d, ec_generator()));
    return "\x04" . hex2bin(bc_dechex32($x)) . hex2bin(bc_dechex32($y));
}
function ec_sign(string $d, string $msg): string {
    $n = ec_n(); $z = ec_mod(bc_hexdec(hash('sha256',$msg)), $n);
    while (true) {
        $k = ec_random_scalar();
        [$x] = ec_affine(ec_mul($k, ec_generator()));
        $r = ec_mod($x, $n);
        if (bccomp($r,'0')===0) continue;
        $s = ec_mulm(ec_invm($k,$n), ec_addm($z, ec_mulm($r,$d,$n), $n), $n);
        if (bccomp($s,'0')===0) continue;
        if (bccomp($s, bcdiv($n,'2',0)) > 0) $s = bcsub($n,$s);
        return hex2bin(bc_dechex32($r)) . hex2bin(bc_dechex32($s));
    }
}

/** [publicKeyB64u, privateScalarDec] */
function push_vapid_keys(): array
{
    $pub = (string)config('push.vapid_public', '');
    $priv = (string)config('push.vapid_private', '');
    if ($pub !== '' && $priv !== '') return [$pub, bc_hexdec(bin2hex(push_b64ud($priv)))];
    $pub = setting('vapid_public_key');
    $enc = setting('vapid_private_key_enc');
    if ($pub !== '' && $enc !== '') {
        $scalar = push_decrypt($enc);
        if ($scalar !== '') return [$pub, $scalar];
    }
    $d = ec_random_scalar();
    $pub = push_b64u(ec_public_raw($d));
    save_setting('vapid_public_key', $pub, 'push');
    save_setting('vapid_private_key_enc', push_encrypt($d), 'push');
    return [$pub, $d];
}

function push_cipher_key(): string { return hash('sha256', (string)config('app.key', 'kedre'), true); }
function push_encrypt(string $plain): string
{
    $iv = random_bytes(12); $tag = '';
    $ct = openssl_encrypt($plain, 'aes-256-gcm', push_cipher_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return push_b64u($iv . $tag . $ct);
}
function push_decrypt(string $enc): string
{
    $bin = push_b64ud($enc);
    if (strlen($bin) < 29) return '';
    $pt = openssl_decrypt(substr($bin, 28), 'aes-256-gcm', push_cipher_key(), OPENSSL_RAW_DATA, substr($bin, 0, 12), substr($bin, 12, 16));
    return $pt === false ? '' : $pt;
}

function push_public_key(): string { [$pub] = push_vapid_keys(); return $pub; }

/** Store/refresh one browser subscription. Returns true when stored. */
function push_subscribe(array $sub, string $ua = ''): bool
{
    $endpoint = (string)($sub['endpoint'] ?? '');
    $p256dh = (string)($sub['keys']['p256dh'] ?? '');
    $auth = (string)($sub['keys']['auth'] ?? '');
    if (!preg_match('~^https://[^\s]{10,2000}$~', $endpoint)) return false;
    if (strlen(push_b64ud($p256dh)) !== 65 || strlen(push_b64ud($auth)) < 16) return false;
    push_ensure_table();
    q('INSERT INTO push_subscriptions (endpoint_hash, endpoint, p256dh, auth, user_agent) VALUES (?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE endpoint = VALUES(endpoint), p256dh = VALUES(p256dh), auth = VALUES(auth), user_agent = VALUES(user_agent)',
      [hash('sha256', $endpoint), $endpoint, $p256dh, $auth, mb_substr($ua, 0, 255)]);
    return true;
}

function push_unsubscribe(string $endpoint): void
{
    push_ensure_table();
    q('DELETE FROM push_subscriptions WHERE endpoint_hash = ?', [hash('sha256', $endpoint)]);
}

function push_vapid_jwt(string $endpoint, string $privScalar): string
{
    $parts = parse_url($endpoint);
    $aud = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    $head = push_b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $body = push_b64u(json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => 'mailto:kedre@kedre.tech']));
    $input = "$head.$body";
    return $input . '.' . push_b64u(ec_sign($privScalar, $input));
}

/** RFC 8291 aes128gcm payload encryption. */
function push_encrypt_payload(string $payload, string $uaPublicB64u, string $authB64u): string
{
    $uaPublic = push_b64ud($uaPublicB64u);
    $auth = push_b64ud($authB64u);
    if (strlen($uaPublic) !== 65) return '';
    $d = ec_random_scalar();
    $asPublic = ec_public_raw($d);
    $qx = bc_hexdec(bin2hex(substr($uaPublic, 1, 32)));
    $qy = bc_hexdec(bin2hex(substr($uaPublic, 33, 32)));
    $sharedPt = ec_affine(ec_mul($d, [$qx, $qy, '1']));
    if ($sharedPt === null) return '';
    $shared = hex2bin(bc_dechex32($sharedPt[0]));
    $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPublic . $asPublic, $auth);
    $salt = random_bytes(16);
    $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
    $tag = '';
    $ct = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
    if ($ct === false) return '';
    return $salt . pack('N', 4096) . chr(strlen($asPublic)) . $asPublic . $ct . $tag;
}

/** Send one notification to every subscriber. Returns [sent, failed, removed]. */
function push_broadcast(string $title, string $body, string $url): array
{
    push_ensure_table();
    [$pub, $priv] = push_vapid_keys();
    if ($pub === '' || $priv === '') return [0, 0, 0];
    $payload = json_encode(['title' => $title, 'body' => $body, 'url' => $url,
                            'icon' => '/uploads/icons/icon-192.png?v=2', 'badge' => '/uploads/icons/icon-192.png?v=2'],
                           JSON_UNESCAPED_UNICODE);
    $sent = $failed = $removed = 0;
    foreach (rows('SELECT id, endpoint, p256dh, auth FROM push_subscriptions ORDER BY id LIMIT 2000') as $sub) {
        $jwt = push_vapid_jwt($sub['endpoint'], $priv);
        $enc = push_encrypt_payload($payload, $sub['p256dh'], $sub['auth']);
        if ($jwt === '' || $enc === '') { $failed++; continue; }
        $ch = curl_init($sub['endpoint']);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $enc, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'Authorization: vapid t=' . $jwt . ', k=' . $pub,
                'Content-Encoding: aes128gcm',
                'Content-Type: application/octet-stream',
                'TTL: 86400', 'Urgency: normal',
            ],
        ]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($code >= 200 && $code < 300) $sent++;
        elseif ($code === 404 || $code === 410) { q('DELETE FROM push_subscriptions WHERE id = ?', [$sub['id']]); $removed++; }
        else { $failed++; error_log("push: endpoint returned $code"); }
    }
    return [$sent, $failed, $removed];
}

/** Notify subscribers about a newly published blog post (once per slug). */
function push_notify_new_blog(string $slug, string $title): void
{
    try {
        push_ensure_table();
        $stmt = q('INSERT IGNORE INTO push_sent (slug) VALUES (?)', [$slug]);
        if ($stmt->rowCount() === 0) return; // already notified
        [$sent, $failed] = push_broadcast('KEDRE TECH', 'አዲስ ጽሑፍ: ' . $title, '/blog/' . $slug);
        error_log("push: blog $slug sent=$sent failed=$failed");
    } catch (Throwable $e) {
        error_log('push: ' . $e->getMessage());
    }
}
