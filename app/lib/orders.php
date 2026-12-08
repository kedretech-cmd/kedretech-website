<?php
/* Orders, conversations and messages — shared by the public site, customer portal and admin. */

const ORDER_STATUSES = [
    'pending'          => ['Pending', 'secondary', 'bi-hourglass', 5],
    'under_review'     => ['Under review', 'info', 'bi-search', 15],
    'accepted'         => ['Accepted', 'primary', 'bi-check2-circle', 25],
    'in_progress'      => ['In progress', 'warning', 'bi-gear', 50],
    'waiting_customer' => ['Waiting for you', 'orange', 'bi-chat-dots', 50],
    'completed'        => ['Completed', 'success', 'bi-patch-check', 100],
    'cancelled'        => ['Cancelled', 'danger', 'bi-x-circle', 0],
];
const ACTIVE_STATUSES = ['accepted', 'in_progress', 'waiting_customer'];

function status_label(string $s, bool $forStaff = false): string
{
    if ($forStaff && $s === 'waiting_customer') return 'Waiting for customer';
    return ORDER_STATUSES[$s][0] ?? ucfirst($s);
}

function status_badge(string $s, bool $forStaff = false): string
{
    $tone = ORDER_STATUSES[$s][1] ?? 'secondary';
    return '<span class="kt-status kt-status-' . e($tone) . '"><i class="bi ' . e(ORDER_STATUSES[$s][2] ?? 'bi-circle') . '" aria-hidden="true"></i>' . e(status_label($s, $forStaff)) . '</span>';
}

/** Customer-facing steps for the progress tracker. */
function order_steps(): array
{
    return ['pending' => 'Received', 'under_review' => 'Reviewed', 'accepted' => 'Accepted', 'in_progress' => 'In progress', 'completed' => 'Completed'];
}

function new_order_number(): string
{
    for ($i = 0; $i < 8; $i++) {
        $n = 'KT-' . date('ymd') . '-' . strtoupper(substr(str_replace(['0', 'O', 'I', '1'], '', bin2hex(random_bytes(6))), 0, 4));
        if (strlen($n) === 14 && !val('SELECT 1 FROM orders WHERE order_number = ?', [$n])) return $n;
    }
    return 'KT-' . date('ymdHis') . '-' . random_int(10, 99);
}

function new_access_key(): string
{
    return rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
}

function order_tracking_url(string $number, string $key): string
{
    return abs_url('/track/' . rawurlencode($number) . '?key=' . rawurlencode($key));
}

function find_order_by_number(string $number): ?array
{
    return row('SELECT o.*, c.id AS conversation_id FROM orders o LEFT JOIN conversations c ON c.order_id = o.id WHERE o.order_number = ?', [$number]);
}

function find_order(int $id): ?array
{
    return row('SELECT o.*, c.id AS conversation_id FROM orders o LEFT JOIN conversations c ON c.order_id = o.id WHERE o.id = ?', [$id]);
}

/** Guests prove access with the private key; it is remembered in their session. */
function grant_guest_access(int $orderId): void
{
    $_SESSION['guest_orders'] = array_values(array_unique(array_merge($_SESSION['guest_orders'] ?? [], [$orderId])));
}

function guest_has_access(int $orderId): bool
{
    return in_array($orderId, $_SESSION['guest_orders'] ?? [], true);
}

/** 'staff' | 'customer' | null — who the current visitor is for this order. */
function order_viewer_role(array $order): ?string
{
    $u = current_user();
    if ($u && (int)$u['is_staff'] === 1 && can('orders.view')) return 'staff';
    if ($u && $order['user_id'] && (int)$order['user_id'] === (int)$u['id']) return 'customer';
    if (guest_has_access((int)$order['id'])) return 'customer';
    return null;
}

function ensure_conversation(int $orderId): int
{
    $id = val('SELECT id FROM conversations WHERE order_id = ?', [$orderId]);
    if ($id) return (int)$id;
    return db_insert('conversations', ['order_id' => $orderId]);
}

function record_status_change(int $orderId, ?string $old, string $new, string $note = '', ?int $by = null): void
{
    db_insert('order_status_history', [
        'order_id' => $orderId, 'old_status' => $old, 'new_status' => $new,
        'note' => $note !== '' ? mb_substr($note, 0, 500) : null, 'changed_by' => $by,
    ]);
}

/**
 * Adds a message (with optional validated attachments) to an order conversation and notifies the other side.
 * $senderType: 'customer' | 'staff' | 'system'
 */
function post_message(array $order, string $senderType, ?int $senderId, string $body, array $files = []): int
{
    $convId = (int)($order['conversation_id'] ?? 0) ?: ensure_conversation((int)$order['id']);
    $stored = [];
    try {
        $msgId = db_tx(function () use ($convId, $senderType, $senderId, $body, $files, &$stored, $order) {
            $id = db_insert('messages', ['conversation_id' => $convId, 'sender_id' => $senderId, 'sender_type' => $senderType, 'body' => $body]);
            foreach ($files as $f) {
                $path = store_attachment($f);
                $stored[] = $path;
                db_insert('message_attachments', ['message_id' => $id, 'original_name' => $f['name'], 'stored_path' => $path, 'mime_type' => $f['mime'], 'size_bytes' => $f['size']]);
                db_insert('order_attachments', ['order_id' => $order['id'], 'uploaded_by' => $senderId, 'original_name' => $f['name'], 'stored_path' => $path, 'mime_type' => $f['mime'], 'size_bytes' => $f['size']]);
            }
            q('UPDATE conversations SET last_message_at = NOW() WHERE id = ?', [$convId]);
            return $id;
        });
    } catch (Throwable $e) {
        foreach ($stored as $p) delete_attachment_file($p);
        throw $e;
    }

    $preview = excerpt($body !== '' ? $body : count($files) . ' file(s) attached', 140);
    if ($senderType === 'customer') {
        notify_staff('messages.manage', 'message', 'New message on ' . $order['order_number'], $order['customer_name'] . ': ' . $preview, '/admin/orders/' . $order['id'] . '#chat');
        telegram_alert('💬 <b>New message</b> on ' . e($order['order_number']) . "\n" . e($order['customer_name']) . ': ' . e($preview) . "\n" . abs_url('/admin/orders/' . $order['id']));
        // When the customer replies to a "waiting for you" order, put it back in progress automatically
        if ($order['status'] === 'waiting_customer') {
            q("UPDATE orders SET status = 'in_progress' WHERE id = ?", [$order['id']]);
            record_status_change((int)$order['id'], 'waiting_customer', 'in_progress', 'Customer replied', null);
        }
    } elseif ($senderType === 'staff') {
        if ($order['user_id']) {
            notify_user((int)$order['user_id'], 'message', 'New reply on ' . $order['order_number'], $preview, '/account/orders/' . $order['order_number'] . '#chat');
        }
        // E-mail at most once per 15 minutes per order so a quick back-and-forth doesn't flood the inbox
        $key = 'mailed_' . $order['id'];
        $last = (int)val("SELECT UNIX_TIMESTAMP(MAX(created_at)) FROM messages WHERE conversation_id = ? AND sender_type = 'staff' AND id < ?", [$convId, $msgId]);
        if (time() - $last > 900) {
            mail_later($order['customer_email'], 'New reply about your order ' . $order['order_number'],
                "Hello {$order['customer_name']},\n\nWe replied to your order “{$order['project_title']}”:\n\n{$preview}\n\nOpen your order to read the full message and reply.",
                $order['user_id'] ? abs_url('/account/orders/' . $order['order_number']) : abs_url('/track'), 'Open your order');
        }
    }
    return $msgId;
}

/** Messages after $afterId, shaped for the chat UI. Marks the other side's messages as read. */
function fetch_messages(int $conversationId, string $viewerRole, int $afterId = 0, int $limit = 200): array
{
    $msgs = rows('SELECT m.id, m.sender_type, m.body, m.read_at, m.created_at, u.name AS sender_name
                  FROM messages m LEFT JOIN users u ON u.id = m.sender_id
                  WHERE m.conversation_id = ? AND m.id > ? ORDER BY m.id ASC LIMIT ' . (int)$limit, [$conversationId, $afterId]);
    if (!$msgs) return [];
    $ids = array_column($msgs, 'id');
    $atts = [];
    foreach (rows('SELECT id, message_id, original_name, mime_type, size_bytes FROM message_attachments WHERE message_id IN (' . in_list($ids) . ')', $ids) as $a) {
        $atts[$a['message_id']][] = [
            'name'  => $a['original_name'],
            'size'  => file_size((int)$a['size_bytes']),
            'image' => str_starts_with($a['mime_type'], 'image/'),
            'url'   => url('/files/message/' . $a['id']),
        ];
    }
    // Mark incoming messages as read
    $otherSide = $viewerRole === 'staff' ? 'customer' : 'staff';
    q("UPDATE messages SET read_at = NOW() WHERE conversation_id = ? AND sender_type = ? AND read_at IS NULL", [$conversationId, $otherSide]);
    if ($viewerRole === 'customer' && ($u = current_user())) {
        q("UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND type = 'message' AND read_at IS NULL AND link LIKE ?", [$u['id'], '%' . val('SELECT o.order_number FROM conversations c JOIN orders o ON o.id = c.order_id WHERE c.id = ?', [$conversationId]) . '%']);
    }

    $out = [];
    foreach ($msgs as $m) {
        $mine = $m['sender_type'] === $viewerRole;
        $name = match ($m['sender_type']) {
            'staff'  => $viewerRole === 'staff' ? ($m['sender_name'] ?: 'Staff') : site_name(),
            'system' => 'Update',
            default  => $viewerRole === 'staff' ? ($m['sender_name'] ?: 'Customer') : 'You',
        };
        $out[] = [
            'id'    => (int)$m['id'],
            'type'  => $m['sender_type'],
            'mine'  => $mine,
            'name'  => $name,
            'body'  => $m['body'],
            'time'  => fmt_datetime($m['created_at']),
            'ts'    => strtotime($m['created_at']),
            'read'  => $m['read_at'] !== null,
            'files' => $atts[$m['id']] ?? [],
        ];
    }
    return $out;
}

/** Unread customer messages across all conversations (admin badge). */
function staff_unread_messages(): int
{
    return (int)val("SELECT COUNT(*) FROM messages WHERE sender_type = 'customer' AND read_at IS NULL");
}

/** Unread staff messages for a customer's orders. */
function customer_unread_messages(int $userId): int
{
    return (int)val("SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id = m.conversation_id JOIN orders o ON o.id = c.order_id
                     WHERE o.user_id = ? AND m.sender_type = 'staff' AND m.read_at IS NULL", [$userId])
         + (int)val("SELECT COUNT(*) FROM inquiry_messages m JOIN contact_messages c ON c.id = m.contact_message_id
                     WHERE c.user_id = ? AND m.sender_type = 'staff' AND m.read_at IS NULL", [$userId]);
}

function contact_links(array $order): array
{
    $l = [];
    if (!empty($order['customer_phone'])) {
        $l[] = ['Call', 'bi-telephone', 'tel:+' . intl_phone($order['customer_phone'])];
        $l[] = ['WhatsApp', 'bi-whatsapp', 'https://wa.me/' . intl_phone($order['customer_phone'])];
    }
    if (!empty($order['customer_telegram'])) $l[] = ['Telegram', 'bi-telegram', 'https://t.me/' . rawurlencode($order['customer_telegram'])];
    $l[] = ['E-mail', 'bi-envelope', 'mailto:' . $order['customer_email'] . '?subject=' . rawurlencode('Your order ' . $order['order_number'])];
    return $l;
}
