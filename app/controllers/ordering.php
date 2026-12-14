<?php
/* Order form, submission, confirmation and guest order tracking. */

function ordering_form(): void
{
    $services = rows('SELECT id, slug, title, icon, short_description, price_from, price_note FROM services WHERE is_published = 1 ORDER BY sort_order, title');
    $selected = query('service');
    $u = current_user();
    if ($u && (int)$u['is_staff'] === 1) flash('info', 'You are signed in as staff. Orders you place here are saved as guest orders.');
    render('public/order', compact('services', 'selected', 'u'), 'public', [
        'title' => 'Start a project',
        'description' => 'Order a website, web application, online store, ERP system, design or video project from KEDRE TECH. You get an order number and a private tracking link straight away.',
        'canonical' => abs_url('/order'),
    ]);
}

function ordering_submit(): void
{
    if (honeypot_tripped()) redirect('/');
    $u = current_user();
    $isCustomer = $u && (int)$u['is_staff'] !== 1;

    $d = [
        'service_id'              => int_input('service_id'),
        'customer_name'           => mb_substr((string)input('customer_name'), 0, 120),
        'customer_email'          => mb_strtolower(mb_substr((string)input('customer_email'), 0, 180)),
        'customer_phone'          => mb_substr((string)input('customer_phone'), 0, 40),
        'customer_telegram'       => clean_telegram((string)input('customer_telegram')),
        'project_title'           => mb_substr((string)input('project_title'), 0, 160),
        'description'             => mb_substr((string)input('description'), 0, 10000),
        'budget_range'            => (string)input('budget_range'),
        'deadline'                => (string)input('deadline'),
        'additional_requirements' => mb_substr((string)input('additional_requirements'), 0, 5000),
    ];
    $err = [];
    $service = $d['service_id'] ? row('SELECT id, title FROM services WHERE id = ? AND is_published = 1', [$d['service_id']]) : null;
    if (!$service) $err['service_id'] = 'Choose the service you need.';
    if (mb_strlen($d['customer_name']) < 2) $err['customer_name'] = 'Enter your full name.';
    if ($d['customer_email'] !== '' && !valid_email($d['customer_email'])) $err['customer_email'] = 'Enter an e-mail address in the format you@example.com.';
    if (!valid_phone($d['customer_phone'])) $err['customer_phone'] = 'Enter a phone number using digits, for example 0912345678.';
    if (!valid_telegram($d['customer_telegram'])) $err['customer_telegram'] = 'Telegram usernames are 4–32 letters, numbers or underscores.';
    if (mb_strlen($d['project_title']) < 3) $d['project_title'] = $service ? $service['title'] . ' project' : 'New project';
    if (mb_strlen($d['description']) < 10) $err['description'] = 'Tell us in at least one short sentence.';
    if (!in_array($d['budget_range'], budget_options(), true)) $d['budget_range'] = 'Not sure yet';
    if ($d['deadline'] !== '') {
        $dt = DateTime::createFromFormat('Y-m-d', $d['deadline']);
        if (!$dt || $dt->format('Y-m-d') !== $d['deadline']) $err['deadline'] = 'Enter a valid date.';
        elseif ($d['deadline'] < date('Y-m-d')) $err['deadline'] = 'Choose a date in the future.';
    }
    if (!input('agree')) $err['agree'] = 'Please confirm so we can contact you about this order.';
    [$files, $fileErr] = validate_attachments(uploaded_files('attachments'));
    if ($fileErr) $err['attachments'] = $fileErr;

    if ($err) {
        keep_old_input();
        set_errors($err);
        flash('danger', 'Please check the highlighted fields.');
        redirect('/order' . ($service ? '' : ''));
    }
    if (!rate_limit('order', 6, 3600)) {
        keep_old_input();
        flash('danger', 'You have placed several orders in the last hour. Please wait a little, or contact us on Telegram.');
        redirect('/order');
    }

    $number = new_order_number();
    $key = new_access_key();
    $stored = [];
    try {
        $orderId = db_tx(function () use ($d, $service, $number, $key, $files, $isCustomer, $u, &$stored) {
            $id = db_insert('orders', [
                'order_number'            => $number,
                'user_id'                 => $isCustomer ? $u['id'] : null,
                'service_id'              => $service['id'],
                'service_name'            => $service['title'],
                'customer_name'           => $d['customer_name'],
                'customer_email'          => $d['customer_email'],
                'customer_phone'          => $d['customer_phone'],
                'customer_telegram'       => $d['customer_telegram'] ?: null,
                'project_title'           => $d['project_title'],
                'description'             => $d['description'],
                'budget_range'            => $d['budget_range'],
                'deadline'                => $d['deadline'] ?: null,
                'additional_requirements' => $d['additional_requirements'] ?: null,
                'status'                  => 'pending',
                'progress'                => 5,
                'access_token_hash'       => hash('sha256', $key),
                'access_token_enc'        => encrypt_secret($key),
                'ip_hash'                 => ip_hash(),
            ]);
            foreach ($files as $f) {
                $path = store_attachment($f);
                $stored[] = $path;
                db_insert('order_attachments', ['order_id' => $id, 'uploaded_by' => $isCustomer ? $u['id'] : null, 'original_name' => $f['name'], 'stored_path' => $path, 'mime_type' => $f['mime'], 'size_bytes' => $f['size']]);
            }
            record_status_change($id, null, 'pending', 'Order received', null);
            $conv = db_insert('conversations', ['order_id' => $id, 'last_message_at' => date('Y-m-d H:i:s')]);
            db_insert('messages', ['conversation_id' => $conv, 'sender_type' => 'customer', 'sender_id' => $isCustomer ? $u['id'] : null, 'body' => $d['description']]);
            db_insert('messages', ['conversation_id' => $conv, 'sender_type' => 'system',
                'body' => "Thanks for your order! We'll review “{$d['project_title']}” and reply here, usually within one working day. You can send messages and files here at any time."]);
            return $id;
        });
    } catch (Throwable $e) {
        foreach ($stored as $p) delete_attachment_file($p);
        throw $e;
    }

    grant_guest_access($orderId);
    $_SESSION['last_order'] = ['number' => $number, 'key' => $key];
    $trackUrl = order_tracking_url($number, $key);

    notify_staff('orders.view', 'order_new', 'New order ' . $number, $d['customer_name'] . ' — ' . $service['title'] . ': ' . $d['project_title'], '/admin/orders/' . $orderId);
    telegram_alert("🆕 <b>New order {$number}</b>\n" . e($service['title']) . ' — ' . e($d['project_title']) . "\n" . e($d['customer_name']) . ' · ' . e($d['customer_phone'])
        . "\nBudget: " . e($d['budget_range']) . "\n" . abs_url('/admin/orders/' . $orderId));
    mail_owner('New order ' . $number . ': ' . $d['project_title'], "{$d['customer_name']} ({$d['customer_email']}, {$d['customer_phone']}) ordered {$service['title']}.\n\nBudget: {$d['budget_range']}\n\n{$d['description']}", abs_url('/admin/orders/' . $orderId));
    if ($d['customer_email'] !== '') mail_later($d['customer_email'], "We received your order {$number}",
        "Hello {$d['customer_name']},\n\nThank you for choosing " . site_name() . ". Your order “{$d['project_title']}” ({$service['title']}) has been received.\n\nOrder number: {$number}\n\nUse the private link below to follow the progress and message us. Keep it safe — anyone with the link can view this order.",
        $isCustomer ? abs_url('/account/orders/' . $number) : $trackUrl, 'Track your order');

    redirect('/order/confirmation');
}

function ordering_confirmation(): void
{
    $last = $_SESSION['last_order'] ?? null;
    if (!$last) redirect('/order');
    $order = find_order_by_number($last['number']);
    if (!$order) redirect('/order');
    render('public/order_confirmation', ['order' => $order, 'trackUrl' => order_tracking_url($last['number'], $last['key'])], 'public', ['title' => 'Order received', 'noindex' => true]);
}

function ordering_track_form(): void
{
    render('public/track_form', [], 'public', ['title' => 'Track an order', 'description' => 'Follow your KEDRE TECH order with your order number and private key.', 'noindex' => true]);
}

function ordering_track_lookup(): void
{
    $number = strtoupper(trim((string)input('order_number')));
    $key = trim((string)input('access_key'));
    // Accept a pasted tracking link as well as a bare key
    if (preg_match('~/track/([A-Z0-9\-]+)\?key=([A-Za-z0-9_\-]+)~i', $key, $m)) { $number = strtoupper($m[1]); $key = $m[2]; }
    if (!rate_limit('track', 10, 900)) { flash('danger', 'Too many attempts. Please wait 15 minutes.'); redirect('/track'); }
    $order = $number !== '' ? find_order_by_number($number) : null;
    if (!$order || $key === '' || !hash_equals($order['access_token_hash'], hash('sha256', $key))) {
        keep_old_input();
        flash('danger', 'We couldn’t find an order with that number and key. Check both and try again.');
        redirect('/track');
    }
    grant_guest_access((int)$order['id']);
    redirect('/track/' . rawurlencode($order['order_number']));
}

function ordering_track(array $p): void
{
    $order = find_order_by_number(strtoupper($p['number']));
    if (!$order) abort(404);
    $key = query('key');
    if ($key !== '') {
        if (!hash_equals($order['access_token_hash'], hash('sha256', $key))) {
            if (!rate_limit('track', 10, 900)) abort(429);
            flash('danger', 'That tracking link is not valid.');
            redirect('/track');
        }
        grant_guest_access((int)$order['id']);
        redirect('/track/' . rawurlencode($order['order_number'])); // removes the key from the address bar and history
    }
    $u = current_user();
    if ($u && $order['user_id'] && (int)$order['user_id'] === (int)$u['id']) redirect('/account/orders/' . rawurlencode($order['order_number']));
    if (!guest_has_access((int)$order['id'])) {
        flash('info', 'Enter your order number and private key to open this order.');
        redirect('/track');
    }
    $history = rows('SELECT * FROM order_status_history WHERE order_id = ? ORDER BY created_at, id', [$order['id']]);
    $attachments = rows('SELECT * FROM order_attachments WHERE order_id = ? ORDER BY created_at', [$order['id']]);
    render('public/track', compact('order', 'history', 'attachments', 'u'), 'public', ['title' => 'Order ' . $order['order_number'], 'noindex' => true]);
}

/** A signed-in customer adds a guest order (opened with its private key) to their account. */
function ordering_claim(array $p): void
{
    $u = require_customer();
    $order = find_order_by_number(strtoupper($p['number']));
    if (!$order || !guest_has_access((int)$order['id']) || $order['user_id']) abort(404);
    q('UPDATE orders SET user_id = ? WHERE id = ? AND user_id IS NULL', [$u['id'], $order['id']]);
    log_activity('order.claimed', 'order', (int)$order['id'], $order['order_number'] . ' added to account ' . $u['email']);
    flash('success', 'Order ' . $order['order_number'] . ' is now in your account.');
    redirect('/account/orders/' . rawurlencode($order['order_number']));
}
