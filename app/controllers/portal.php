<?php
/* Customer portal: dashboard, orders, order detail with messaging, notifications, profile. */

function portal_dashboard(): void
{
    $u = require_customer();
    $counts = row("SELECT COUNT(*) total,
        SUM(status IN ('pending','under_review')) review,
        SUM(status IN ('accepted','in_progress','waiting_customer')) active,
        SUM(status = 'completed') completed FROM orders WHERE user_id = ?", [$u['id']]);
    $active = rows("SELECT o.*, (SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id = m.conversation_id WHERE c.order_id = o.id AND m.sender_type = 'staff' AND m.read_at IS NULL) unread
                    FROM orders o WHERE o.user_id = ? AND o.status NOT IN ('completed','cancelled') ORDER BY o.updated_at DESC LIMIT 5", [$u['id']]);
    $notifications = rows('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 6', [$u['id']]);
    $unread = customer_unread_messages((int)$u['id']);
    $questions = rows("SELECT c.id, c.subject, c.status, c.created_at, c.last_reply_at,
                       (SELECT COUNT(*) FROM inquiry_messages m WHERE m.contact_message_id = c.id AND m.sender_type = 'staff' AND m.read_at IS NULL) unread
                       FROM contact_messages c WHERE c.user_id = ? ORDER BY COALESCE(c.last_reply_at, c.created_at) DESC LIMIT 5", [$u['id']]);
    render('portal/dashboard', compact('u', 'counts', 'active', 'notifications', 'unread', 'questions'), 'portal', ['title' => 'Dashboard', 'noindex' => true, 'active' => 'dashboard']);
}

function portal_orders(): void
{
    $u = require_customer();
    $filter = query('show');
    $where = 'o.user_id = ?';
    if ($filter === 'active') $where .= " AND o.status NOT IN ('completed','cancelled')";
    if ($filter === 'completed') $where .= " AND o.status = 'completed'";
    $orders = rows("SELECT o.*, (SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id = m.conversation_id WHERE c.order_id = o.id AND m.sender_type = 'staff' AND m.read_at IS NULL) unread
                    FROM orders o WHERE $where ORDER BY o.created_at DESC", [$u['id']]);
    render('portal/orders', compact('u', 'orders', 'filter'), 'portal', ['title' => 'My orders', 'noindex' => true, 'active' => 'orders']);
}

function portal_order(array $p): void
{
    $u = require_customer();
    $order = find_order_by_number(strtoupper($p['number']));
    if (!$order || (int)$order['user_id'] !== (int)$u['id']) abort(404);
    $history = rows('SELECT * FROM order_status_history WHERE order_id = ? ORDER BY created_at, id', [$order['id']]);
    $attachments = rows('SELECT * FROM order_attachments WHERE order_id = ? ORDER BY created_at', [$order['id']]);
    q("UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL AND link LIKE ?", [$u['id'], '%' . $order['order_number'] . '%']);
    render('portal/order', compact('u', 'order', 'history', 'attachments'), 'portal', ['title' => 'Order ' . $order['order_number'], 'noindex' => true, 'active' => 'orders']);
}

function portal_notifications(): void
{
    $u = require_customer();
    $pg = paginate((int)val('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$u['id']]), 25);
    $items = rows("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", [$u['id']]);
    render('portal/notifications', compact('u', 'items', 'pg'), 'portal', ['title' => 'Notifications', 'noindex' => true, 'active' => 'notifications']);
}

function portal_notifications_read(): void
{
    $u = require_login();
    q('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL', [$u['id']]);
    flash('success', 'All notifications marked as read.');
    back('/account/notifications');
}

function portal_profile(): void
{
    $u = require_customer();
    render('portal/profile', compact('u'), 'portal', ['title' => 'Profile', 'noindex' => true, 'active' => 'profile']);
}

function portal_profile_save(): void
{
    $u = require_customer();
    $d = [
        'name'     => mb_substr((string)input('name'), 0, 120),
        'email'    => mb_strtolower(mb_substr((string)input('email'), 0, 180)),
        'phone'    => mb_substr((string)input('phone'), 0, 40),
        'telegram' => clean_telegram((string)input('telegram')),
        'company'  => mb_substr((string)input('company'), 0, 160),
    ];
    $err = [];
    if (mb_strlen($d['name']) < 2) $err['name'] = 'Enter your full name.';
    if (!valid_email($d['email'])) $err['email'] = 'Enter a valid e-mail address.';
    elseif ($d['email'] !== $u['email'] && val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$d['email'], $u['id']])) $err['email'] = 'Another account already uses this e-mail.';
    if ($d['phone'] !== '' && !valid_phone($d['phone'])) $err['phone'] = 'Enter a phone number using digits.';
    if (!valid_telegram($d['telegram'])) $err['telegram'] = 'Telegram usernames are 4–32 letters, numbers or underscores.';
    if ($d['email'] !== $u['email'] && !password_verify((string)($_POST['current_password'] ?? ''), $u['password_hash'])) $err['current_password'] = 'Enter your current password to change your e-mail.';
    if ($err) { keep_old_input(); set_errors($err); redirect('/account/profile'); }
    foreach (['phone', 'telegram', 'company'] as $k) $d[$k] = $d[$k] ?: null;
    db_update('users', $d, 'id = ?', [$u['id']]);
    flash('success', 'Profile saved.');
    redirect('/account/profile');
}

function portal_password_save(): void
{
    $u = require_login();
    $back = (int)$u['is_staff'] === 1 ? '/admin/profile' : '/account/profile';
    $cur = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['password'] ?? '');
    $err = [];
    if (!password_verify($cur, $u['password_hash'])) $err['pw_current'] = 'Your current password is incorrect.';
    elseif ($m = password_problem($new)) $err['pw_new'] = $m;
    elseif ($new !== (string)($_POST['password_confirm'] ?? '')) $err['pw_confirm'] = 'The two new passwords don’t match.';
    if ($err) { set_errors($err); redirect($back . '#password'); }
    $hash = password_hash($new, PASSWORD_DEFAULT);
    q('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $u['id']]);
    refresh_password_marker($hash);
    session_regenerate_id(true);
    log_activity('auth.password_changed', 'user', (int)$u['id'], 'Password changed');
    flash('success', 'Password changed. Other devices have been signed out.');
    redirect($back);
}

function portal_delete_account(): void
{
    $u = require_customer();
    if (!password_verify((string)($_POST['current_password'] ?? ''), $u['password_hash']) || trim((string)input('confirm')) !== 'DELETE') {
        set_errors(['delete' => 'Enter your password and type DELETE in capitals to confirm.']);
        redirect('/account/profile#delete');
    }
    db_tx(function () use ($u) {
        // Orders stay with the business (for invoices and legal records) but are detached from the deleted login.
        q('UPDATE orders SET user_id = NULL WHERE user_id = ?', [$u['id']]);
        q('DELETE FROM users WHERE id = ?', [$u['id']]);
    });
    unset($_SESSION['uid']);
    $GLOBALS['_kt_user'] = null;
    log_activity('account.deleted', 'user', null, 'Customer deleted own account (' . $u['email'] . ')');
    logout_user();
    session_start();
    flash('success', 'Your account has been deleted.');
    redirect('/');
}
