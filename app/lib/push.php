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

/** [publicKeyB64u, privatePem] */
function push_vapid_keys(): array
{
    $pub = (string)config('push.vapid_public', '');
    $priv = (string)config('push.vapid_private', '');
    if ($pub !== '' && $priv !== '') {
        // Env private key may be raw base64url scalar or PEM.
        if (!str_contains($priv, 'BEGIN')) $priv = push_pem_from_scalar(push_b64ud($priv));
        return [$pub, $priv];
    }
    $pub = setting('vapid_public_key');
    $enc = setting('vapid_private_key_enc');
    if ($pub !== '' && $enc !== '') {
        $pem = push_decrypt($enc);
        if ($pem !== '') return [$pub, $pem];
    }
    $res = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if (!$res) return ['', ''];
    openssl_pkey_export($res, $pem);
    $det = openssl_pkey_get_details($res);
    $raw = "\x04" . str_pad($det['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($det['ec']['y'], 32, "\0", STR_PAD_LEFT);
    $pub = push_b64u($raw);
    save_setting('vapid_public_key', $pub, 'push');
    save_setting('vapid_private_key_enc', push_encrypt($pem), 'push');
    return [$pub, $pem];
}

function push_pem_from_scalar(string $d): string
{
    // PKCS8 EC private key DER for prime256v1 with 32-byte scalar.
    $der = hex2bin('30770201010420') . str_pad($d, 32, "\0", STR_PAD_LEFT)
         . hex2bin('a00a06082a8648ce3d030107a144034200');
    // Public point unknown here; openssl can still sign with scalar-only key via SEC1 form.
    $sec1 = hex2bin('30740201010420') . str_pad($d, 32, "\0", STR_PAD_LEFT)
          . hex2bin('a00706052b8104000a');
    return "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($sec1), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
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

function push_vapid_jwt(string $endpoint, string $privPem): string
{
    $parts = parse_url($endpoint);
    $aud = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    $head = push_b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $body = push_b64u(json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => 'mailto:kedre@kedre.tech']));
    $input = "$head.$body";
    $sig = '';
    if (!openssl_sign($input, $sig, $privPem, OPENSSL_ALGO_SHA256)) return '';
    // DER ECDSA signature -> raw r||s
    $pos = 2;
    if (ord($sig[1]) & 0x80) $pos += ord($sig[1]) & 0x7f;
    $read = function () use ($sig, &$pos) {
        $len = ord($sig[$pos + 1]); $val = substr($sig, $pos + 2, $len); $pos += 2 + $len;
        return str_pad(ltrim($val, "\0"), 32, "\0", STR_PAD_LEFT);
    };
    if (ord($sig[$pos]) !== 0x02) return '';
    $r = $read();
    if (ord($sig[$pos]) !== 0x02) return '';
    $s = $read();
    return $input . '.' . push_b64u($r . $s);
}

/** RFC 8291 aes128gcm payload encryption. */
function push_encrypt_payload(string $payload, string $uaPublicB64u, string $authB64u): string
{
    $uaPublic = push_b64ud($uaPublicB64u);
    $auth = push_b64ud($authB64u);
    $res = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if (!$res) return '';
    $det = openssl_pkey_get_details($res);
    $asPublic = "\x04" . str_pad($det['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($det['ec']['y'], 32, "\0", STR_PAD_LEFT);
    // Subscriber public key as PEM (SubjectPublicKeyInfo, prime256v1)
    $spki = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $uaPublic;
    $uaPem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
    $shared = openssl_pkey_derive($uaPem, $res, 32);
    if ($shared === false) return '';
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
                            'icon' => '/assets/img/kedre-icon.png', 'badge' => '/assets/img/kedre-icon.png'],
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
