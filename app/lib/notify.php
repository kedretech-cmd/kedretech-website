<?php
/* Notifications: in-app (notifications table), e-mail and Telegram.
   Slow work (e-mail, Telegram) runs after the response is sent, so forms stay fast. */

function defer(callable $task): void
{
    if (!isset($GLOBALS['_kt_deferred'])) {
        $GLOBALS['_kt_deferred'] = [];
        register_shutdown_function(function () {
            if (function_exists('fastcgi_finish_request')) {
                session_write_close();
                fastcgi_finish_request();
            }
            @set_time_limit(30);
            foreach ($GLOBALS['_kt_deferred'] as $t) {
                try { $t(); } catch (Throwable $e) { error_log('deferred task: ' . $e->getMessage()); }
            }
        });
    }
    $GLOBALS['_kt_deferred'][] = $task;
}

function notify_user(int $userId, string $type, string $title, string $body = '', string $link = ''): void
{
    db_insert('notifications', [
        'user_id' => $userId,
        'type'    => $type,
        'title'   => mb_substr($title, 0, 160),
        'body'    => mb_substr($body, 0, 500),
        'link'    => mb_substr($link, 0, 255),
    ]);
}

/** In-app notification to every active staff member holding $permission (excluding $exceptUserId). */
function notify_staff(string $permission, string $type, string $title, string $body = '', string $link = '', ?int $exceptUserId = null): void
{
    foreach (staff_with_permission($permission) as $s) {
        if ((int)$s['id'] !== (int)$exceptUserId) notify_user((int)$s['id'], $type, $title, $body, $link);
    }
}

function unread_notifications(int $userId): int
{
    return (int)val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
}

/** Telegram alert to the business owner (optional, configured in app/config.php). */
function telegram_alert(string $html): void
{
    $token = (string)config('telegram.bot_token', '');
    $chat = (string)config('telegram.chat_id', '');
    $relay = (string)config('telegram.relay_url', '');
    $secret = (string)config('telegram.relay_secret', '');
    if (($token === '' || $chat === '') && ($relay === '' || $secret === '')) return;
    if (!function_exists('curl_init')) return;

    defer(function () use ($token, $chat, $relay, $secret, $html) {
        $post = function (string $url, string $body, array $headers) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8]);
            $out = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return [$code, (string)$out];
        };
        if ($token !== '' && $chat !== '') {
            [$code, $out] = $post('https://api.telegram.org/bot' . $token . '/sendMessage',
                http_build_query(['chat_id' => $chat, 'text' => $html, 'parse_mode' => 'HTML', 'disable_web_page_preview' => 'true']),
                ['Content-Type: application/x-www-form-urlencoded']);
            if ($code === 200) return;
            error_log("telegram direct failed: $code");
        }
        if ($relay !== '' && $secret !== '') {
            [$code] = $post($relay, json_encode(['secret' => $secret, 'text' => $html]), ['Content-Type: application/json']);
            if ($code !== 200) error_log("telegram relay failed: $code");
        }
    });
}

/** E-mail sent after the response (never slows the page). */
function mail_later(string $to, string $subject, string $text, ?string $url = null, ?string $label = null): void
{
    if (config('mail.driver', 'none') === 'none' || !valid_email($to)) return;
    defer(fn() => send_mail($to, $subject, $text, $url, $label));
}

/** E-mail alert to the business inbox configured in Settings → Contact. */
function mail_owner(string $subject, string $text, ?string $url = null): void
{
    $to = setting('notify_email');
    if ($to !== '') mail_later($to, $subject, $text, $url, 'Open in dashboard');
}
