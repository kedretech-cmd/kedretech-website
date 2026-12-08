<?php
/* Admin: orders list, filters, details, status changes, internal notes, deletion, CSV export and the inbox. */

function orders_filter(): array
{
    $where = ['1=1'];
    $params = [];
    $f = ['q' => mb_substr(query('q'), 0, 80), 'status' => query('status'), 'service' => int_input('service'), 'from' => query('from'), 'to' => query('to')];
    if ($f['q'] !== '') {
        $where[] = '(o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ? OR o.customer_phone LIKE ? OR o.project_title LIKE ?)';
        $params = array_merge($params, array_fill(0, 5, '%' . $f['q'] . '%'));
    }
    if ($f['status'] === 'active') $where[] = "o.status IN ('accepted','in_progress','waiting_customer')";
    elseif (isset(ORDER_STATUSES[$f['status']])) { $where[] = 'o.status = ?'; $params[] = $f['status']; }
    else $f['status'] = '';
    if ($f['service']) { $where[] = 'o.service_id = ?'; $params[] = $f['service']; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['from'])) { $where[] = 'o.created_at >= ?'; $params[] = $f['from'] . ' 00:00:00'; } else $f['from'] = '';
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['to'])) { $where[] = 'o.created_at <= ?'; $params[] = $f['to'] . ' 23:59:59'; } else $f['to'] = '';
    return [implode(' AND ', $where), $params, $f];
}

function admin_orders_index(): void
{
    $u = require_staff('orders.view');
    [$where, $params, $f] = orders_filter();
    $pg = paginate((int)val("SELECT COUNT(*) FROM orders o WHERE $where", $params), 20);
    $orders = rows("SELECT o.*, (SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id = m.conversation_id WHERE c.order_id = o.id AND m.sender_type = 'customer' AND m.read_at IS NULL) unread
                    FROM orders o WHERE $where ORDER BY o.created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
    $counts = [];
    foreach (rows('SELECT status, COUNT(*) n FROM orders GROUP BY status') as $r) $counts[$r['status']] = (int)$r['n'];
    $services = rows('SELECT id, title FROM services ORDER BY sort_order, title');
    render('admin/orders', compact('u', 'orders', 'pg', 'f', 'counts', 'services'), 'admin', ['title' => 'Orders', 'active' => 'orders']);
}

function admin_orders_export(): void
{
    require_staff('orders.view');
    if (!can('reports.view') && !can('orders.manage')) abort(403);
    [$where, $params] = orders_filter();
    log_activity('orders.export', 'order', null, 'Exported orders CSV');
    require_once APP . '/controllers/admin.php';
    csv_download('orders-' . date('Y-m-d') . '.csv',
        ['Order', 'Created', 'Status', 'Service', 'Project', 'Customer', 'E-mail', 'Phone', 'Telegram', 'Budget', 'Deadline', 'Progress %'],
        rows("SELECT o.order_number, o.created_at, o.status, o.service_name, o.project_title, o.customer_name, o.customer_email, o.customer_phone, o.customer_telegram, o.budget_range, o.deadline, o.progress
              FROM orders o WHERE $where ORDER BY o.created_at DESC", $params));
}

function admin_orders_show(array $p): void
{
    $u = require_staff('orders.view');
    $order = row('SELECT o.*, c.id AS conversation_id, us.name AS account_name, us.status AS account_status
                  FROM orders o LEFT JOIN conversations c ON c.order_id = o.id LEFT JOIN users us ON us.id = o.user_id WHERE o.id = ?', [(int)$p['id']]);
    if (!$order) abort(404);
    if (!$order['conversation_id']) $order['conversation_id'] = ensure_conversation((int)$order['id']);
    $history = rows('SELECT h.*, u.name FROM order_status_history h LEFT JOIN users u ON u.id = h.changed_by WHERE h.order_id = ? ORDER BY h.created_at DESC, h.id DESC', [$order['id']]);
    $notes = rows('SELECT n.*, u.name FROM order_notes n LEFT JOIN users u ON u.id = n.user_id WHERE n.order_id = ? ORDER BY n.created_at DESC', [$order['id']]);
    $attachments = rows('SELECT a.*, u.name AS uploader FROM order_attachments a LEFT JOIN users u ON u.id = a.uploaded_by WHERE a.order_id = ? ORDER BY a.created_at', [$order['id']]);
    $otherOrders = rows('SELECT id, order_number, project_title, status, created_at FROM orders WHERE customer_email = ? AND id <> ? ORDER BY created_at DESC LIMIT 5', [$order['customer_email'], $order['id']]);
    q("UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL AND link LIKE ?", [$u['id'], '/admin/orders/' . $order['id'] . '%']);
    render('admin/order', compact('u', 'order', 'history', 'notes', 'attachments', 'otherOrders'), 'admin', ['title' => 'Order ' . $order['order_number'], 'active' => 'orders']);
}

function admin_orders_status(array $p): void
{
    $u = require_staff('orders.manage');
    $order = find_order((int)$p['id']);
    if (!$order) abort(404);
    $new = (string)input('status');
    $note = trim(mb_substr((string)input('note'), 0, 500));
    $progress = max(0, min(100, int_input('progress', (int)$order['progress'])));
    if (!isset(ORDER_STATUSES[$new])) { flash('danger', 'Choose a valid status.'); redirect('/admin/orders/' . $order['id']); }
    if ($new === 'completed') $progress = 100;
    if ($new === 'cancelled' && $note === '') { flash('danger', 'Add a short reason the customer will see when you reject or cancel an order.'); redirect('/admin/orders/' . $order['id']); }

    $changed = $new !== $order['status'];
    $set = ['status' => $new, 'progress' => $progress];
    if ($new === 'accepted' && !$order['accepted_at']) $set['accepted_at'] = date('Y-m-d H:i:s');
    if ($new === 'completed') $set['completed_at'] = date('Y-m-d H:i:s');
    if ($new !== 'completed' && $order['completed_at']) $set['completed_at'] = null;
    db_update('orders', $set, 'id = ?', [$order['id']]);

    if ($changed || $note !== '') {
        record_status_change((int)$order['id'], $order['status'], $new, $note, (int)$u['id']);
        $label = status_label($new);
        $text = $changed ? "Status changed to “{$label}”." : 'Update on your order.';
        if ($note !== '') $text .= "\n\n" . $note;
        $order['conversation_id'] = $order['conversation_id'] ?: ensure_conversation((int)$order['id']);
        db_insert('messages', ['conversation_id' => $order['conversation_id'], 'sender_type' => 'system', 'sender_id' => null, 'body' => $text]);
        q('UPDATE conversations SET last_message_at = NOW() WHERE id = ?', [$order['conversation_id']]);
        if ($order['user_id']) notify_user((int)$order['user_id'], 'order_status', $order['order_number'] . ': ' . $label, $note, '/account/orders/' . $order['order_number']);
        if (input('email_customer')) {
            mail_later($order['customer_email'], "Your order {$order['order_number']} is now: {$label}",
                "Hello {$order['customer_name']},\n\nYour order “{$order['project_title']}” has been updated.\n\nStatus: {$label}" . ($note !== '' ? "\n\n{$note}" : '') . "\n\nOpen your order to see the details or reply.",
                $order['user_id'] ? abs_url('/account/orders/' . $order['order_number']) : abs_url('/track'), 'Open your order');
        }
    }
    log_activity('order.status', 'order', (int)$order['id'], $order['order_number'] . ': ' . $order['status'] . ' → ' . $new . " ($progress%)");
    flash('success', $changed ? 'Order ' . $order['order_number'] . ' is now “' . status_label($new, true) . '”.' : 'Order updated.');
    redirect('/admin/orders/' . $order['id']);
}

function admin_orders_note(array $p): void
{
    $u = require_staff('orders.manage');
    $order = find_order((int)$p['id']);
    if (!$order) abort(404);
    $note = trim(mb_substr((string)input('note'), 0, 5000));
    if ($note === '') { flash('danger', 'Write a note first.'); redirect('/admin/orders/' . $order['id'] . '#notes'); }
    db_insert('order_notes', ['order_id' => $order['id'], 'user_id' => $u['id'], 'note' => $note]);
    log_activity('order.note', 'order', (int)$order['id'], 'Internal note on ' . $order['order_number']);
    flash('success', 'Internal note added. Customers never see these.');
    redirect('/admin/orders/' . $order['id'] . '#notes');
}

function admin_orders_delete(array $p): void
{
    $u = require_staff('orders.delete');
    $order = find_order((int)$p['id']);
    if (!$order) abort(404);
    if (trim((string)input('confirm_number')) !== $order['order_number']) {
        flash('danger', 'Type the order number exactly to confirm deletion.');
        redirect('/admin/orders/' . $order['id'] . '#danger');
    }
    if (!password_verify((string)($_POST['current_password'] ?? ''), $u['password_hash'])) {
        flash('danger', 'Your password is incorrect.');
        redirect('/admin/orders/' . $order['id'] . '#danger');
    }
    $files = array_column(rows('SELECT stored_path FROM order_attachments WHERE order_id = ? UNION SELECT ma.stored_path FROM message_attachments ma JOIN messages m ON m.id = ma.message_id JOIN conversations c ON c.id = m.conversation_id WHERE c.order_id = ?', [$order['id'], $order['id']]), 'stored_path');
    q('DELETE FROM orders WHERE id = ?', [$order['id']]); // cascades to attachments, history, notes, conversation, messages
    foreach (array_unique($files) as $f) delete_attachment_file($f);
    q('DELETE FROM notifications WHERE link LIKE ? OR link LIKE ?', ['/admin/orders/' . $order['id'] . '%', '%/' . $order['order_number'] . '%']);
    log_activity('order.deleted', 'order', (int)$order['id'], 'Deleted ' . $order['order_number'] . ' (' . $order['customer_name'] . ', ' . $order['customer_email'] . ')');
    flash('success', 'Order ' . $order['order_number'] . ' and its files were deleted.');
    redirect('/admin/orders');
}

function admin_orders_inbox(array $p = []): void
{
    $u = require_staff('messages.manage');
    $search = mb_substr(query('q'), 0, 80);
    $filter = query('filter');
    $where = '1=1';
    $params = [];
    if ($search !== '') {
        $where = '(o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ? OR o.project_title LIKE ? OR c.id IN (SELECT conversation_id FROM messages WHERE body LIKE ?))';
        $params = array_fill(0, 5, '%' . $search . '%');
    }
    $threads = inbox_rows_local($filter === 'unread' ? 'HAVING unread > 0' : '', $params, 100, $where);
    $current = null;
    if (!empty($p['id'])) {
        $current = row('SELECT o.*, c.id AS conversation_id FROM conversations c JOIN orders o ON o.id = c.order_id WHERE c.id = ?', [(int)$p['id']]);
        if (!$current) abort(404);
    }
    render('admin/inbox', compact('u', 'threads', 'current', 'search', 'filter'), 'admin', ['title' => 'Inbox', 'active' => 'inbox']);
}

function inbox_rows_local(string $having, array $params, int $limit, string $where): array
{
    require_once APP . '/controllers/admin.php';
    return inbox_rows($having, $params, $limit, $where);
}

/** Creates a fresh private tracking link (the old one stops working) — for customers who lost theirs. */
function admin_orders_new_link(array $p): void
{
    require_staff('orders.manage');
    $order = find_order((int)$p['id']);
    if (!$order) abort(404);
    $key = new_access_key();
    q('UPDATE orders SET access_token_hash = ?, access_token_enc = ? WHERE id = ?', [hash('sha256', $key), encrypt_secret($key), $order['id']]);
    log_activity('order.link', 'order', (int)$order['id'], 'New tracking link for ' . $order['order_number']);
    flash('success', 'New tracking link created. Send it to the customer below; the previous link no longer works.');
    redirect('/admin/orders/' . $order['id'] . '#share');
}
