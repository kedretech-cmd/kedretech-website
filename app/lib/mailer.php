<?php
/* E-mail delivery. Drivers: smtp, mail (PHP mail()), log (storage/logs/mail.log), none.
   Failures never break the page: they are logged and the function returns false. */

function send_mail(string $to, string $subject, string $text, ?string $actionUrl = null, ?string $actionLabel = null): bool
{
    $driver = (string)config('mail.driver', 'none');
    if ($driver === 'none' || !valid_email($to)) return false;

    $from = (string)config('mail.from', 'no-reply@localhost');
    $fromName = (string)config('mail.from_name', site_name());
    $subject = str_replace(["\r", "\n"], ' ', $subject);
    $html = mail_html($subject, $text, $actionUrl, $actionLabel);
    $plain = $text . ($actionUrl ? "\n\n" . ($actionLabel ?: 'Open') . ": " . $actionUrl : '') . "\n\n— " . site_name();

    $boundary = 'kt' . bin2hex(random_bytes(12));
    $headers = [
        'Date: ' . date('r'),
        'From: ' . mime_header($fromName) . " <{$from}>",
        'Reply-To: ' . (setting('contact_email') ?: $from),
        'MIME-Version: 1.0',
        "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
        'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . (parse_url((string)config('app.url'), PHP_URL_HOST) ?: 'localhost') . '>',
    ];
    $body = "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
          . chunk_split(base64_encode($plain))
          . "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
          . chunk_split(base64_encode($html))
          . "--{$boundary}--\r\n";

    try {
        if ($driver === 'log') {
            $entry = "==== " . date('c') . " ====\nTo: {$to}\nSubject: {$subject}\n\n{$plain}\n\n";
            return (bool)file_put_contents(STORAGE . '/logs/mail.log', $entry, FILE_APPEND | LOCK_EX);
        }
        if ($driver === 'mail') {
            return @mail($to, mime_header($subject), $body, implode("\r\n", $headers), '-f' . $from);
        }
        if ($driver === 'resend') {
            $key = (string)config('mail.resend_key', '');
            if ($key === '' || !function_exists('curl_init')) return false;
            $ch = curl_init('https://api.resend.com/emails');
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
                CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key, 'Content-Type: application/json'],
                CURLOPT_POSTFIELDS => json_encode(['from' => $fromName . ' <' . $from . '>', 'to' => [$to],
                    'subject' => $subject, 'text' => $plain, 'html' => $html])]);
            curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code >= 300) error_log("resend mail failed: $code");
            return $code >= 200 && $code < 300;
        }
        if ($driver === 'smtp') {
            return smtp_send($from, $to, array_merge(['To: ' . $to, 'Subject: ' . mime_header($subject)], $headers), $body);
        }
    } catch (Throwable $e) {
        error_log('mail: ' . $e->getMessage());
    }
    return false;
}

function mime_header(string $s): string
{
    return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
}

function mail_html(string $title, string $text, ?string $url, ?string $label): string
{
    $paras = paragraphs($text);
    $btn = $url ? '<p style="margin:28px 0"><a href="' . e($url) . '" style="background:#16789A;color:#fff;text-decoration:none;padding:12px 22px;border-radius:8px;font-weight:600;display:inline-block">' . e($label ?: 'Open') . '</a></p>' : '';
    return '<!doctype html><html><body style="margin:0;background:#EEF4F7;font-family:Segoe UI,Arial,sans-serif;color:#10283A">'
        . '<div style="max-width:560px;margin:0 auto;padding:32px 20px"><div style="background:#fff;border-radius:14px;padding:32px;border:1px solid #D9E3E9">'
        . '<p style="font-weight:700;letter-spacing:.02em;color:#16789A;margin:0 0 18px">' . e(site_name()) . '</p>'
        . '<h1 style="font-size:20px;margin:0 0 16px">' . e($title) . '</h1>'
        . '<div style="font-size:15px;line-height:1.6">' . $paras . '</div>' . $btn
        . '</div><p style="font-size:12px;color:#5B7080;text-align:center;margin-top:18px">' . e(setting('contact_address', 'Addis Ababa, Ethiopia')) . ' · ' . e(setting('contact_phone')) . '</p></div></body></html>';
}

function smtp_send(string $from, string $to, array $headers, string $body): bool
{
    $c = config('mail.smtp');
    $host = (string)$c['host'];
    $port = (int)$c['port'];
    $secure = (string)($c['secure'] ?? 'tls');
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $fp = @stream_socket_client($remote, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) throw new RuntimeException("SMTP connect failed: $errstr");
    stream_set_timeout($fp, 15);

    $read = function () use ($fp): string {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $data;
    };
    $cmd = function (string $command, array $expect) use ($fp, $read): string {
        if ($command !== '') fwrite($fp, $command . "\r\n");
        $resp = $read();
        if (!in_array((int)substr($resp, 0, 3), $expect, true)) throw new RuntimeException('SMTP error: ' . trim($resp));
        return $resp;
    };

    $ehloHost = parse_url((string)config('app.url'), PHP_URL_HOST) ?: 'localhost';
    $cmd('', [220]);
    $cmd("EHLO {$ehloHost}", [250]);
    if ($secure === 'tls') {
        $cmd('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('STARTTLS failed');
        $cmd("EHLO {$ehloHost}", [250]);
    }
    if (!empty($c['user'])) {
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode((string)$c['user']), [334]);
        $cmd(base64_encode((string)$c['pass']), [235]);
    }
    $cmd("MAIL FROM:<{$from}>", [250]);
    $cmd("RCPT TO:<{$to}>", [250, 251]);
    $cmd('DATA', [354]);
    $data = implode("\r\n", $headers) . "\r\n\r\n" . preg_replace('/^\./m', '..', $body);
    fwrite($fp, $data . "\r\n.\r\n");
    $cmd('', [250]);
    $cmd('QUIT', [221]);
    fclose($fp);
    return true;
}
