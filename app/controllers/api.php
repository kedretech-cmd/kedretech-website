<?php
/* JSON endpoints for live messaging and badges, and permission-checked private file downloads. */

function api_order_for_chat(int $id): array
{
    $order = find_order($id);
    if (!$order) json_response(['ok' => false, 'error' => 'Order not found.'], 404);
    $role = order_viewer_role($order);
    if (!$role) json_response(['ok' => false, 'error' => 'You don’t have access to this conversation.'], 403);
    if ($role === 'staff' && !can('messages.manage') && !can('orders.view')) json_response(['ok' => false, 'error' => 'Forbidden'], 403);
    return [$order, $role];
}

function api_messages(array $p): void
{
    [$order, $role] = api_order_for_chat((int)$p['id']);
    $convId = (int)($order['conversation_id'] ?: ensure_conversation((int)$order['id']));
    $after = max(0, int_input('after'));
    // Release the session lock so polling never blocks other pages in the same browser
    session_write_close();
    $messages = fetch_messages($convId, $role, $after);
    $theirsRead = (int)val('SELECT COALESCE(MAX(id),0) FROM messages WHERE conversation_id = ? AND sender_type = ? AND read_at IS NOT NULL', [$convId, $role]);
    json_response(['ok' => true, 'messages' => $messages, 'read_up_to' => $theirsRead, 'status' => $order['status'], 'status_label' => status_label($order['status'], $role === 'staff')]);
}

function api_send_message(array $p): void
{
    [$order, $role] = api_order_for_chat((int)$p['id']);
    if ($role === 'staff' && !can('messages.manage')) json_response(['ok' => false, 'error' => 'Your role can read but not send messages.'], 403);
    $body = trim(mb_substr((string)($_POST['body'] ?? ''), 0, 5000));
    [$files, $err] = validate_attachments(uploaded_files('files'));
    if ($err) json_response(['ok' => false, 'error' => $err], 422);
    if ($body === '' && !$files) json_response(['ok' => false, 'error' => 'Write a message or attach a file.'], 422);
    if (!rate_limit('msg', 40, 600)) json_response(['ok' => false, 'error' => 'You’re sending messages very quickly. Wait a moment and try again.'], 429);

    $u = current_user();
    $senderId = $u ? (int)$u['id'] : null;
    if ($role === 'customer' && $u && (int)$u['is_staff'] === 1) $senderId = null;
    $id = post_message($order, $role, $senderId, $body, $files);
    if ($role === 'staff') log_activity('message.sent', 'order', (int)$order['id'], 'Replied on ' . $order['order_number']);
    json_response(['ok' => true, 'id' => $id]);
}

function api_inquiry_for_chat(int $id): array
{
    $inq = find_inquiry($id);
    if (!$inq) json_response(['ok' => false, 'error' => 'Conversation not found.'], 404);
    $role = inquiry_viewer_role($inq);
    if (!$role) json_response(['ok' => false, 'error' => 'You don’t have access to this conversation.'], 403);
    return [$inq, $role];
}

function api_inquiry_messages(array $p): void
{
    [$inq, $role] = api_inquiry_for_chat((int)$p['id']);
    $after = max(0, int_input('after'));
    session_write_close();
    $messages = fetch_inquiry_messages($inq, $role, $after);
    $readUpTo = (int)val('SELECT COALESCE(MAX(id),0) FROM inquiry_messages WHERE contact_message_id = ? AND sender_type = ? AND read_at IS NOT NULL', [$inq['id'], $role]);
    json_response(['ok' => true, 'messages' => $messages, 'read_up_to' => $readUpTo]);
}

function api_inquiry_send(array $p): void
{
    [$inq, $role] = api_inquiry_for_chat((int)$p['id']);
    $body = trim(mb_substr((string)($_POST['body'] ?? ''), 0, 5000));
    if ($body === '') json_response(['ok' => false, 'error' => 'Write a message first.'], 422);
    if (!rate_limit('msg', 40, 600)) json_response(['ok' => false, 'error' => 'You’re sending messages very quickly. Wait a moment and try again.'], 429);
    $u = current_user();
    $id = post_inquiry_message($inq, $role, $u ? (int)$u['id'] : null, $body);
    if ($role === 'staff') log_activity('inquiry.reply', 'inquiry', (int)$inq['id'], 'Replied to “' . excerpt($inq['subject'], 80) . '”');
    json_response(['ok' => true, 'id' => $id]);
}

function api_badges(): void
{
    $u = current_user();
    if (!$u) json_response(['ok' => true, 'messages' => 0, 'notifications' => 0]);
    session_write_close();
    $isStaff = (int)$u['is_staff'] === 1;
    json_response([
        'ok' => true,
        'messages' => $isStaff ? (can('messages.manage') || can('orders.view') ? staff_unread_messages() : 0) : customer_unread_messages((int)$u['id']),
        'notifications' => unread_notifications((int)$u['id']),
        'orders' => $isStaff && can('orders.view') ? (int)val("SELECT COUNT(*) FROM orders WHERE status = 'pending'") : 0,
        'inquiries' => $isStaff && can('inquiries.manage') ? inquiry_unread_for_staff() : 0,
    ]);
}

function api_file_message(array $p): void
{
    $a = row('SELECT ma.*, c.order_id FROM message_attachments ma JOIN messages m ON m.id = ma.message_id JOIN conversations c ON c.id = m.conversation_id WHERE ma.id = ?', [(int)$p['id']]);
    if (!$a) abort(404);
    $order = find_order((int)$a['order_id']);
    if (!$order || !order_viewer_role($order)) abort(404);
    send_private_file($a['stored_path'], $a['original_name'], $a['mime_type']);
}

function api_file_order(array $p): void
{
    $a = row('SELECT * FROM order_attachments WHERE id = ?', [(int)$p['id']]);
    if (!$a) abort(404);
    $order = find_order((int)$a['order_id']);
    if (!$order || !order_viewer_role($order)) abort(404);
    if (is_staff()) log_activity('file.download', 'order', (int)$order['id'], $a['original_name']);
    send_private_file($a['stored_path'], $a['original_name'], $a['mime_type']);
}

/* ---------- Web Push subscriptions (blog notifications) ---------- */
function api_push_key(): void
{
    $k = push_public_key();
    $dbg = '';
    if ($k === '') {
        $r = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $dbg = 'keygen=' . ($r ? 'ok' : 'fail') . ' err=' . (openssl_error_string() ?: '-')
             . ' setting_pub=' . (setting('vapid_public_key') !== '' ? 'set' : 'empty')
             . ' setting_enc=' . (setting('vapid_private_key_enc') !== '' ? 'set' : 'empty')
             . ' gmp=' . (extension_loaded('gmp') ? 'y' : 'n') . ' bcmath=' . (extension_loaded('bcmath') ? 'y' : 'n')
             . ' curl=' . (extension_loaded('curl') ? 'y' : 'n');
        if ($r) { $d = openssl_pkey_get_details($r); $dbg .= ' details=' . ($d ? implode(',', array_keys($d)) . '/' . (isset($d['ec']) ? implode(',', array_keys($d['ec'])) : 'noec') : 'fail'); }
    }
    json_response(['ok' => true, 'publicKey' => $k, 'dbg' => $dbg]);
}
function api_push_subscribe(): void
{
    $sub = json_decode((string)($_POST['subscription'] ?? ''), true);
    if (!is_array($sub) || !push_subscribe($sub, (string)($_SERVER['HTTP_USER_AGENT'] ?? ''))) {
        json_response(['ok' => false, 'error' => 'Invalid subscription.'], 422);
    }
    json_response(['ok' => true]);
}
function api_push_unsubscribe(): void
{
    push_unsubscribe((string)($_POST['endpoint'] ?? ''));
    json_response(['ok' => true]);
}
