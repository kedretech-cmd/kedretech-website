<?php
/* =====================================================================
   KEDRE TECH — configuration TEMPLATE
   1. Copy this file to app/config.php
   2. Fill in your own values.
   app/config.php is never served to browsers (app/ is blocked by .htaccess).
   Never put config.php in a ZIP, Git repository or e-mail.
   ===================================================================== */

return [
    'app' => [
        // Public address of the site, no trailing slash. Used in e-mails, sitemap and canonical URLs.
        'url'         => 'https://kedre.tech',
        // 'production' hides error details from visitors; 'development' shows them.
        'env'         => 'production',
        'timezone'    => 'Africa/Addis_Ababa',
        // 64+ random characters. Used to anonymise visitor IPs for rate limiting.
        // Generate one: php -r "echo bin2hex(random_bytes(32));"
        'key'         => 'CHANGE-ME-to-64-random-characters',
        // One-time first-administrator setup at /setup. Use 24+ random characters.
        // Setup only works while no administrator exists. You may blank it afterwards.
        'setup_token' => '',
        // Serve minified CSS/JS (assets/*.min.*) when true.
        'minified_assets' => true,
    ],

    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'kedretech',
        'user'    => 'kedretech_user',
        'pass'    => 'your-database-password',
        'charset' => 'utf8mb4',
    ],

    'mail' => [
        // 'smtp' (recommended), 'mail' (PHP mail()), 'log' (write to storage/logs/mail.log — for testing) or 'none'
        'driver'    => 'log',
        'from'      => 'no-reply@kedre.tech',
        'from_name' => 'KEDRE TECH',
        'smtp' => [
            'host'   => 'smtp.example.com',
            'port'   => 587,
            'secure' => 'tls',   // 'tls' (STARTTLS, port 587) or 'ssl' (port 465)
            'user'   => '',
            'pass'   => '',
        ],
    ],

    // Optional instant alerts to your phone for new orders, messages and inquiries.
    // 1. In Telegram talk to @BotFather → /newbot → copy the token.
    // 2. Send any message to your bot, open https://api.telegram.org/bot<TOKEN>/getUpdates and copy "chat":{"id": …}.
    'telegram' => [
        'bot_token'    => '',
        'chat_id'      => '',
        // If your host blocks api.telegram.org, an HTTPS relay that accepts {"secret","text"} can be used instead.
        'relay_url'    => '',
        'relay_secret' => '',
    ],

    'uploads' => [
        'max_file_mb'   => 10,  // per file
        'max_files'     => 5,   // per order / message
    ],
];
