<?php
/* Website settings stored in the database and editable in Admin → Settings. */

function settings_all(): array
{
    if (!isset($GLOBALS['_kt_settings'])) {
        $GLOBALS['_kt_settings'] = [];
        try {
            foreach (rows('SELECT setting_key, setting_value FROM website_settings') as $r) {
                $GLOBALS['_kt_settings'][$r['setting_key']] = (string)$r['setting_value'];
            }
        } catch (Throwable $e) {
            error_log('settings: ' . $e->getMessage());
        }
    }
    return $GLOBALS['_kt_settings'];
}

function setting(string $key, string $default = ''): string
{
    $all = settings_all();
    return isset($all[$key]) && $all[$key] !== '' ? $all[$key] : $default;
}

function save_setting(string $key, string $value, string $group = 'general'): void
{
    q('INSERT INTO website_settings (setting_key, setting_value, setting_group) VALUES (?, ?, ?)
       ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)', [$key, $value, $group]);
    $GLOBALS['_kt_settings'][$key] = $value;
}

function site_name(): string { return setting('site_name', 'KEDRE TECH'); }

/** "+251 982923434" from 0982923434 / 251982923434. */
function phone_display(string $phone): string
{
    $d = intl_phone($phone);
    return str_starts_with($d, '251') && strlen($d) === 12 ? '+251 ' . substr($d, 3) : $phone;
}

/** Ways to reach the business: [key, label, display text, icon, url, opens a web page?]. Only filled settings are listed. */
function contact_methods(): array
{
    $out = [];
    if ($em = setting('contact_email')) $out[] = ['email', 'Email', $em, 'bi-envelope', 'mailto:' . $em, false];
    if ($tg = setting('contact_telegram')) $out[] = ['telegram', 'Telegram', '@' . $tg, 'bi-telegram', 'https://t.me/' . rawurlencode($tg), true];
    if ($ph = setting('contact_phone')) {
        $out[] = ['call', 'Call', phone_display($ph), 'bi-telephone', 'tel:+' . intl_phone($ph), false];
        $out[] = ['sms', 'Text (SMS)', phone_display($ph), 'bi-chat-text', 'sms:+' . intl_phone($ph), false];
    }
    if ($wa = preg_replace('/\D/', '', setting('contact_whatsapp'))) {
        $show = str_starts_with($wa, '251') && strlen($wa) === 12 ? '0' . substr($wa, 3) : '+' . $wa;
        $out[] = ['whatsapp', 'WhatsApp', $show, 'bi-whatsapp', 'https://wa.me/' . $wa, true];
    }
    return $out;
}

/** Social profiles: [label, icon, url, display]. Two Instagram accounts are labelled so visitors can tell them apart. */
function social_links(): array
{
    $short = fn(string $u) => preg_replace('~^https?://(www\.)?~i', '', rtrim($u, '/'));
    $map = [
        'social_youtube'            => ['YouTube', 'bi-youtube'],
        'social_facebook'           => ['Facebook', 'bi-facebook'],
        'social_instagram'          => ['Instagram — ' . setting('social_instagram_label', 'KEDRE TECH'), 'bi-instagram'],
        'social_instagram_personal' => ['Instagram — ' . setting('social_instagram_personal_label', 'Kedre Seman'), 'bi-instagram'],
        'social_linkedin'           => ['LinkedIn', 'bi-linkedin'],
        'social_tiktok'             => ['TikTok', 'bi-tiktok'],
        'social_x'                  => ['X', 'bi-twitter-x'],
        'social_github'             => ['GitHub', 'bi-github'],
    ];
    $out = [];
    foreach ($map as $k => [$label, $icon]) {
        $v = setting($k);
        if ($v !== '' && valid_url($v)) $out[] = ['label' => $label, 'icon' => $icon, 'url' => $v, 'display' => $short($v)];
    }
    return $out;
}

function budget_options(): array
{
    $o = lines(setting('budget_options'));
    return $o ?: ['Under 10,000 ETB', '10,000 – 30,000 ETB', '30,000 – 75,000 ETB', '75,000 – 150,000 ETB', 'Above 150,000 ETB', 'Not sure yet'];
}

/** Deep link into the Telegram ordering bot, or '' when no bot is configured.
    $payload: 'order' or 'svc_<service-slug>' (opens the bot straight on the order form). */
function telegram_bot_link(string $payload = 'order'): string
{
    $bot = setting('telegram_bot');
    if ($bot === '' || !preg_match('/^[A-Za-z0-9_]{5,32}$/', $bot)) return '';
    $payload = substr(preg_replace('/[^A-Za-z0-9_-]/', '', $payload), 0, 64);
    return 'https://t.me/' . $bot . ($payload !== '' ? '?start=' . $payload : '');
}
