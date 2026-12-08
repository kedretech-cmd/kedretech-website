<?php
/* Two-way conversations on contact-form inquiries.
   The sender follows replies with a private link (like guest orders), or in their dashboard when signed in. */

function find_inquiry(int $id): ?array
{
    return row('SELECT * FROM contact_messages WHERE id = ?', [$id]);
}

/** Creates (or rotates) the private key for an inquiry and returns the full reply link. */
function inquiry_issue_link(int $id): string
{
    $key = new_access_key();
    q('UPDATE contact_messages SET access_token_hash = ?, access_token_enc = ? WHERE id = ?', [hash('sha256', $key), encrypt_secret($key), $id]);
    return abs_url('/inquiry/' . $id . '?key=' . rawurlencode($key));
}

/** The existing reply link if it can be decrypted, otherwise null. */
function inquiry_link(array $inq): ?string
{
    $key = decrypt_secret($inq['access_token_enc'] ?? null);
    return $key ? abs_url('/inquiry/' . $inq['id'] . '?key=' . rawurlencode($key)) : null;
}

function grant_inquiry_access(int $id): void
{
    $_SESSION['guest_inquiries'] = array_values(array_unique(array_merge($_SESSION['guest_inquiries'] ?? [], [$id])));
}

/** 'staff' | 'customer' | null */
function inquiry_viewer_role(array $inq): ?string
{
    $u = current_user();
    if ($u && (int)$u['is_staff'] === 1 && can('inquiries.manage')) return 'staff';
    if ($u && $inq['user_id'] && (int)$inq['user_id'] === (int)$u['id']) return 'customer';
    if (in_array((int)$inq['id'], $_SESSION['guest_inquiries'] ?? [], true)) return 'customer';
    return null;
}

function post_inquiry_message(array $inq, string $senderType, ?int $senderId, string $body): int
{
    $id = db_insert('inquiry_messages', ['contact_message_id' => $inq['id'], 'sender_id' => $senderId, 'sender_type' => $senderType, 'body' => $body]);
    $preview = excerpt($body, 140);
    if ($senderType === 'staff') {
        q("UPDATE contact_messages SET status = 'replied', last_reply_at = NOW() WHERE id = ?", [$inq['id']]);
        if ($inq['user_id']) notify_user((int)$inq['user_id'], 'message', 'Reply to “' . excerpt($inq['subject'], 60) . '”', $preview, '/inquiry/' . $inq['id']);
        $link = inquiry_link($inq);
        if ($link) mail_later($inq['email'], 'Re: ' . $inq['subject'], "Hello {$inq['name']},\n\n{$body}\n\nYou can reply using the link below.", $link, 'Read and reply');
    } else {
        q("UPDATE contact_messages SET status = IF(status = 'archived', 'new', IF(status = 'replied', 'read', status)), last_reply_at = NOW() WHERE id = ?", [$inq['id']]);
        notify_staff('inquiries.manage', 'inquiry', 'New reply: ' . excerpt($inq['subject'], 60), $inq['name'] . ': ' . $preview, '/admin/inquiries/' . $inq['id']);
        telegram_alert('✉️ <b>Reply to inquiry</b> “' . e($inq['subject']) . "”\n" . e($inq['name']) . ': ' . e($preview) . "\n" . abs_url('/admin/inquiries/' . $inq['id']));
    }
    return $id;
}

/** Thread in the same shape as order messages (the original inquiry is shown as the first message). */
function fetch_inquiry_messages(array $inq, string $viewerRole, int $afterId = 0): array
{
    $out = [];
    if ($afterId === 0) {
        $out[] = ['id' => 0, 'type' => 'customer', 'mine' => $viewerRole === 'customer', 'name' => $viewerRole === 'customer' ? 'You' : $inq['name'],
                  'body' => $inq['message'], 'time' => fmt_datetime($inq['created_at']), 'ts' => strtotime($inq['created_at']), 'read' => true, 'files' => []];
    }
    $msgs = rows('SELECT m.*, u.name AS sender_name FROM inquiry_messages m LEFT JOIN users u ON u.id = m.sender_id WHERE m.contact_message_id = ? AND m.id > ? ORDER BY m.id LIMIT 300', [$inq['id'], $afterId]);
    $other = $viewerRole === 'staff' ? 'customer' : 'staff';
    q('UPDATE inquiry_messages SET read_at = NOW() WHERE contact_message_id = ? AND sender_type = ? AND read_at IS NULL', [$inq['id'], $other]);
    if ($viewerRole === 'customer' && ($u = current_user())) {
        q("UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL AND link = ?", [$u['id'], '/inquiry/' . $inq['id']]);
    }
    foreach ($msgs as $m) {
        $out[] = [
            'id' => (int)$m['id'], 'type' => $m['sender_type'], 'mine' => $m['sender_type'] === $viewerRole,
            'name' => $m['sender_type'] === 'staff' ? ($viewerRole === 'staff' ? ($m['sender_name'] ?: 'Staff') : site_name()) : ($viewerRole === 'staff' ? $inq['name'] : 'You'),
            'body' => $m['body'], 'time' => fmt_datetime($m['created_at']), 'ts' => strtotime($m['created_at']), 'read' => $m['read_at'] !== null, 'files' => [],
        ];
    }
    return $out;
}

function inquiry_unread_for_staff(): int
{
    return (int)val("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")
         + (int)val("SELECT COUNT(*) FROM inquiry_messages WHERE sender_type = 'customer' AND read_at IS NULL");
}
