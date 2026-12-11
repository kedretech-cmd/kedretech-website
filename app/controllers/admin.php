<?php
/* Admin: dashboard, settings, reports and CSV export, activity log, notifications, own profile. */

function admin_dashboard(): void
{
    $u = require_staff('dashboard.view');
    $k = row("SELECT COUNT(*) total,
        SUM(created_at >= NOW() - INTERVAL 7 DAY) new7,
        SUM(status IN ('pending','under_review')) pending,
        SUM(status IN ('accepted','in_progress','waiting_customer')) active,
        SUM(status = 'completed') completed FROM orders");
    $k['customers'] = (int)val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.is_staff = 0");
    $k['unread'] = staff_unread_messages();
    $k['services'] = (int)val('SELECT COUNT(*) FROM services WHERE is_published = 1');
    $k['inquiries'] = inquiry_unread_for_staff();

    $monthly = monthly_series('orders', 6);
    $byStatus = rows('SELECT status, COUNT(*) n FROM orders GROUP BY status');
    $recentOrders = can('orders.view') ? rows('SELECT * FROM orders ORDER BY created_at DESC LIMIT 6') : [];
    $conversations = can('messages.manage') ? inbox_rows("HAVING unread > 0", [], 5) : [];
    $activity = can('activity.view') ? rows('SELECT a.*, u.name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 8') : [];
    // Things only the owner can supply (shown until done)
    $todo = [];
    if (can('portfolio.manage')) {
        $mock = (int)val("SELECT COUNT(DISTINCT p.id) FROM portfolio p WHERE p.is_published = 1 AND NOT EXISTS (SELECT 1 FROM portfolio_images i WHERE i.portfolio_id = p.id AND i.image_path NOT LIKE 'uploads/portfolio/mockup-%')");
        if ($mock) $todo[] = ["$mock portfolio project(s) still use a preview illustration — upload real screenshots", '/admin/portfolio'];
    }
    if (can('services.manage') && ($np = (int)val('SELECT COUNT(*) FROM services WHERE is_published = 1 AND price_from IS NULL'))) $todo[] = ["$np service(s) have no “Starting from” price", '/admin/services'];
    if (can('settings.manage') && !setting('contact_street')) $todo[] = ['Street address not added yet', '/admin/settings?tab=contact'];
    if (can('content.manage') && !val('SELECT 1 FROM testimonials WHERE is_published = 1')) $todo[] = ['No published testimonials (real client quotes)', '/admin/testimonials'];
    if (can('content.manage') && !val('SELECT 1 FROM client_logos WHERE is_published = 1')) $todo[] = ['No client logos for the “Trusted by” row', '/admin/clients'];
    $chart = [
        'months' => array_column($monthly, 'label'),
        'orders' => array_column($monthly, 'n'),
        'status' => array_map(fn($s) => ['label' => status_label($s['status'], true), 'n' => (int)$s['n'], 'key' => $s['status']], $byStatus),
    ];
    render('admin/dashboard', compact('u', 'k', 'recentOrders', 'conversations', 'activity', 'chart', 'todo'), 'admin', ['title' => 'Dashboard', 'active' => 'dashboard', 'charts' => true]);
}

/** Count rows per month for the last $months months (gaps filled with 0). */
function monthly_series(string $table, int $months, string $extraWhere = '1=1', string $dateCol = 'created_at'): array
{
    $from = date('Y-m-01', strtotime('-' . ($months - 1) . ' months'));
    $found = [];
    foreach (rows("SELECT DATE_FORMAT($dateCol, '%Y-%m') ym, COUNT(*) n FROM `$table` WHERE $dateCol >= ? AND $extraWhere GROUP BY ym", [$from]) as $r) $found[$r['ym']] = (int)$r['n'];
    $out = [];
    for ($i = $months - 1; $i >= 0; $i--) {
        $t = strtotime(date('Y-m-01') . " -$i months");
        $ym = date('Y-m', $t);
        $out[] = ['ym' => $ym, 'label' => date('M Y', $t), 'n' => $found[$ym] ?? 0];
    }
    return $out;
}

/** Conversations for the inbox, newest activity first. */
function inbox_rows(string $having = '', array $params = [], int $limit = 50, string $where = '1=1'): array
{
    return rows("SELECT c.id AS conversation_id, c.last_message_at, o.id AS order_id, o.order_number, o.customer_name, o.project_title, o.status,
                   SUM(m.sender_type = 'customer' AND m.read_at IS NULL) AS unread,
                   (SELECT m2.body FROM messages m2 WHERE m2.conversation_id = c.id ORDER BY m2.id DESC LIMIT 1) AS last_body,
                   (SELECT m3.sender_type FROM messages m3 WHERE m3.conversation_id = c.id ORDER BY m3.id DESC LIMIT 1) AS last_sender
                 FROM conversations c JOIN orders o ON o.id = c.order_id LEFT JOIN messages m ON m.conversation_id = c.id
                 WHERE $where GROUP BY c.id, c.last_message_at, o.id, o.order_number, o.customer_name, o.project_title, o.status $having ORDER BY c.last_message_at DESC LIMIT " . (int)$limit, $params);
}

/* ---------- Settings ---------- */
function settings_schema(): array
{
    return [
        'general' => ['General', [
            ['site_name', 'Website name', 'text'], ['site_tagline', 'Tagline', 'text'], ['logo_path', 'Logo', 'image'], ['currency', 'Currency code', 'text', 'Shown after prices, e.g. ETB'],
        ]],
        'contact' => ['Contact', [
            ['contact_phone', 'Phone', 'text'], ['contact_email', 'Public e-mail', 'email'], ['contact_telegram', 'Telegram username', 'text', 'Without @'],
            ['contact_whatsapp', 'WhatsApp number', 'text', 'International digits, e.g. 251908195656. Leave empty to hide.'],
            ['telegram_bot', 'Telegram ordering bot username', 'text', 'Without @, e.g. KedreTechBot. Shows “Order on Telegram” buttons across the website. Leave empty to hide them.'],
            ['contact_street', 'Street address', 'text', 'Building, street and area, e.g. “2nd floor, … Building, Bole”. Leave empty until you have it — the site then shows the city only.'],
            ['contact_address', 'City and country', 'text'], ['service_area', 'Service area note', 'text', 'Shown with the address, e.g. “We serve clients in Addis Ababa, across Ethiopia and abroad.”'],
            ['contact_hours', 'Working hours', 'text'],
            ['map_query', 'Google Maps location', 'text', 'Address or place name shown on the contact page map. Leave empty to hide the map.'],
            ['notify_email', 'Send order alerts to', 'email', 'New orders and inquiries are e-mailed here (needs e-mail set up in app/config.php).'],
        ]],
        'social' => ['Social media', [
            ['social_facebook', 'Facebook URL', 'url', 'Paste your full profile link, e.g. https://www.facebook.com/yourpage'], ['social_instagram', 'Instagram URL (business)', 'url'], ['social_instagram_label', 'Business Instagram label', 'text', 'Shown as “Instagram — …”, e.g. KEDRE TECH'],
            ['social_instagram_personal', 'Instagram URL (second / personal)', 'url'], ['social_instagram_personal_label', 'Second Instagram label', 'text', 'e.g. Kedre Seman'], ['social_linkedin', 'LinkedIn URL', 'url'],
            ['social_x', 'X (Twitter) URL', 'url'], ['social_tiktok', 'TikTok URL', 'url', 'e.g. https://www.tiktok.com/@yourname'], ['social_youtube', 'YouTube URL', 'url'], ['social_github', 'GitHub URL', 'url'],
        ]],
        'seo' => ['SEO', [
            ['seo_title', 'Home page title', 'text', 'About 50–60 characters.'], ['seo_description', 'Default meta description', 'textarea', 'About 150–160 characters.'],
            ['og_image', 'Social sharing image', 'image', '1200 × 630 px works best.'], ['google_verification', 'Google Search Console verification code', 'text', 'Only the content="…" value.'],
        ]],
        'home' => ['Home page', [
            ['hero_title', 'Hero headline', 'text'], ['hero_text', 'Hero text', 'textarea'],
            ['why_title', '“Why choose us” heading', 'text'], ['why_items', '“Why choose us” points', 'pairs', 'One per line: Title|Description'],
            ['process_items', 'Working process steps', 'pairs', 'One per line, in order: Step|Description'],
            ['stats', 'Statistics', 'pairs', 'One per line: Value|Label, e.g. 24h|Typical reply time. Leave empty to hide.'],
            ['cta_title', 'Closing call-to-action heading', 'text'], ['cta_text', 'Closing call-to-action text', 'textarea'],
        ]],
        'about' => ['About page', [
            ['about_intro', 'Introduction', 'textarea'], ['about_mission', 'Mission', 'textarea'], ['about_vision', 'Vision', 'textarea'],
            ['about_values', 'Values', 'pairs', 'One per line: Value|Description'], ['about_skills', 'Skills and expertise', 'lines', 'One per line'],
            ['about_approach', 'Working approach', 'textarea'],
        ]],
        'footer' => ['Footer & orders', [
            ['footer_text', 'Footer text', 'textarea'],
            ['budget_options', 'Budget options on the order form', 'lines', 'One per line'],
        ]],
    ];
}

function admin_settings(): void
{
    $u = require_staff('settings.manage');
    $tab = query('tab', 'general');
    $schema = settings_schema();
    if (!isset($schema[$tab])) $tab = 'general';
    $mailDriver = (string)config('mail.driver', 'none');
    render('admin/settings', compact('u', 'tab', 'schema', 'mailDriver'), 'admin', ['title' => 'Settings', 'active' => 'settings']);
}

function admin_settings_save(): void
{
    require_staff('settings.manage');
    $tab = (string)input('tab');
    $schema = settings_schema();
    if (!isset($schema[$tab])) abort(404);
    $errors = [];
    foreach ($schema[$tab][1] as $f) {
        [$key, $label, $type] = $f;
        if ($type === 'image') {
            [$path, $err] = save_public_image($key . '_file', 'settings', $key === 'og_image' ? 1200 : 600);
            if ($err) $errors[$key] = $err;
            elseif ($path) {
                $old = setting($key);
                save_setting($key, $path, $tab);
                if (str_starts_with($old, 'uploads/')) delete_public_file($old);
            }
            if (input($key . '_reset')) save_setting($key, $key === 'logo_path' ? 'assets/img/logo-mark.webp' : 'assets/img/og-image.jpg', $tab);
            continue;
        }
        if (!array_key_exists($key, $_POST) || !is_string($_POST[$key])) continue; // never blank a setting that wasn't part of the submitted form
        $v = trim((string)$_POST[$key]);
        $v = mb_substr($v, 0, $type === 'text' || $type === 'url' || $type === 'email' ? 300 : 5000);
        if ($type === 'url' && !valid_url($v)) { $errors[$key] = "$label must start with https://"; continue; }
        if ($type === 'email' && $v !== '' && !valid_email($v)) { $errors[$key] = "$label is not a valid e-mail."; continue; }
        if ($key === 'contact_telegram' || $key === 'telegram_bot') $v = clean_telegram($v);
        if ($key === 'telegram_bot' && $v !== '' && !preg_match('/^[A-Za-z0-9_]{5,32}$/', $v)) { $errors[$key] = 'Enter the bot username, e.g. KedreTechBot.'; continue; }
        if ($key === 'contact_whatsapp') $v = preg_replace('/\D/', '', $v);
        save_setting($key, $v, $tab);
    }
    log_activity('settings.updated', 'settings', null, 'Updated ' . $schema[$tab][0] . ' settings');
    if ($errors) { set_errors($errors); flash('warning', 'Some fields were not saved — see the messages below.'); }
    else flash('success', $schema[$tab][0] . ' settings saved.');
    redirect('/admin/settings?tab=' . $tab);
}

function admin_test_email(): void
{
    $u = require_staff('settings.manage');
    $ok = send_mail($u['email'], 'Test e-mail from ' . site_name(), "This is a test. If you can read it, e-mail delivery from your website works.");
    flash($ok ? 'success' : 'danger', $ok ? 'Test e-mail sent to ' . $u['email'] . ' (driver: ' . config('mail.driver') . ').' : 'The test e-mail could not be sent. Check the mail settings in app/config.php and storage/logs/php-errors.log.');
    redirect('/admin/settings?tab=contact');
}

/* ---------- Reports ---------- */
function admin_reports(): void
{
    $u = require_staff('reports.view');
    $months = in_array((int)query('months', '12'), [6, 12, 24], true) ? (int)query('months', '12') : 12;
    $orders = monthly_series('orders', $months);
    $completed = monthly_series('orders', $months, "status = 'completed'", 'completed_at');
    $customers = monthly_series('users', $months, 'role_id = ' . role_id('customer'));
    $services = rows('SELECT service_name, COUNT(*) n, SUM(status = "completed") done FROM orders GROUP BY service_name ORDER BY n DESC');
    $byStatus = rows('SELECT status, COUNT(*) n FROM orders GROUP BY status ORDER BY n DESC');
    $totals = row("SELECT COUNT(*) total, SUM(status NOT IN ('pending','under_review','cancelled')) accepted, SUM(status = 'completed') completed, SUM(status = 'cancelled') cancelled FROM orders");
    $avgReply = val("SELECT AVG(TIMESTAMPDIFF(MINUTE, o.created_at, (SELECT MIN(m.created_at) FROM messages m JOIN conversations c ON c.id = m.conversation_id WHERE c.order_id = o.id AND m.sender_type = 'staff')))
                     FROM orders o WHERE o.created_at >= NOW() - INTERVAL 90 DAY");
    $chart = [
        'labels' => array_column($orders, 'label'),
        'orders' => array_column($orders, 'n'),
        'completed' => array_column($completed, 'n'),
        'customers' => array_column($customers, 'n'),
        'services' => ['labels' => array_column($services, 'service_name'), 'n' => array_map('intval', array_column($services, 'n'))],
        'status' => array_map(fn($s) => ['label' => status_label($s['status'], true), 'n' => (int)$s['n'], 'key' => $s['status']], $byStatus),
    ];
    render('admin/reports', compact('u', 'months', 'services', 'byStatus', 'totals', 'avgReply', 'chart'), 'admin', ['title' => 'Reports', 'active' => 'reports', 'charts' => true]);
}

function csv_download(string $filename, array $header, iterable $rows): never
{
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Amharic and symbols correctly
    fputcsv($out, $header);
    foreach ($rows as $r) {
        // Neutralise spreadsheet formulas in user-supplied text (CSV injection)
        fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^\s*[=+\-@\t\r]/', $v) ? "'" . $v : $v, array_values($r)));
    }
    fclose($out);
    exit;
}

function admin_reports_export(): void
{
    require_staff('reports.view');
    $type = query('type');
    log_activity('report.export', 'report', null, 'CSV export: ' . $type);
    switch ($type) {
        case 'monthly':
            $o = monthly_series('orders', 24);
            $c = monthly_series('orders', 24, "status = 'completed'", 'completed_at');
            $cu = monthly_series('users', 24, 'role_id = ' . role_id('customer'));
            $rows = [];
            foreach ($o as $i => $m) $rows[] = [$m['ym'], $m['n'], $c[$i]['n'], $cu[$i]['n']];
            csv_download('monthly-report-' . date('Y-m-d') . '.csv', ['Month', 'Orders', 'Completed', 'New customers'], $rows);
        case 'services':
            csv_download('services-report-' . date('Y-m-d') . '.csv', ['Service', 'Orders', 'Completed'], rows('SELECT service_name, COUNT(*), SUM(status = "completed") FROM orders GROUP BY service_name ORDER BY 2 DESC'));
        case 'customers':
            csv_download('customers-' . date('Y-m-d') . '.csv', ['ID', 'Name', 'E-mail', 'Phone', 'Company', 'Status', 'Orders', 'Registered'],
                rows('SELECT u.id, u.name, u.email, u.phone, u.company, u.status, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id), u.created_at FROM users u WHERE u.role_id = ? ORDER BY u.created_at DESC', [role_id('customer')]));
        default:
            redirect('/admin/orders/export');
    }
}

/* ---------- Activity log ---------- */
function admin_activity(): void
{
    $u = require_staff('activity.view');
    $where = '1=1';
    $params = [];
    if (($s = query('q')) !== '') { $where .= ' AND (a.action LIKE ? OR a.description LIKE ? OR u.name LIKE ?)'; array_push($params, "%$s%", "%$s%", "%$s%"); }
    $pg = paginate((int)val("SELECT COUNT(*) FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id WHERE $where", $params), 40);
    $items = rows("SELECT a.*, u.name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id WHERE $where ORDER BY a.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
    render('admin/activity', compact('u', 'items', 'pg'), 'admin', ['title' => 'Activity log', 'active' => 'activity']);
}

/* ---------- Notifications and profile ---------- */
function admin_notifications(): void
{
    $u = require_staff();
    $pg = paginate((int)val('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$u['id']]), 30);
    $items = rows("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", [$u['id']]);
    render('admin/notifications', compact('u', 'items', 'pg'), 'admin', ['title' => 'Notifications', 'active' => 'notifications']);
}

function admin_notifications_read(): void
{
    $u = require_staff();
    q('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL', [$u['id']]);
    flash('success', 'All notifications marked as read.');
    redirect('/admin/notifications');
}

function admin_profile(): void
{
    $u = require_staff();
    render('admin/profile', compact('u'), 'admin', ['title' => 'My profile', 'active' => 'profile']);
}

function admin_profile_save(): void
{
    $u = require_staff();
    $name = mb_substr((string)input('name'), 0, 120);
    $phone = mb_substr((string)input('phone'), 0, 40);
    if (mb_strlen($name) < 2) { set_errors(['name' => 'Enter your name.']); redirect('/admin/profile'); }
    if ($phone !== '' && !valid_phone($phone)) { set_errors(['phone' => 'Enter a valid phone number.']); redirect('/admin/profile'); }
    db_update('users', ['name' => $name, 'phone' => $phone ?: null], 'id = ?', [$u['id']]);
    flash('success', 'Profile saved.');
    redirect('/admin/profile');
}
