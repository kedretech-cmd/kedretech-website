<?php
/* Admin: customers, staff accounts, roles & permissions, contact inquiries. */

function admin_people_customers(): void
{
    $u = require_staff('customers.view');
    $where = 'r.is_staff = 0';
    $params = [];
    if (($s = mb_substr(query('q'), 0, 80)) !== '') { $where .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.company LIKE ?)'; $params = array_fill(0, 4, "%$s%"); }
    if (in_array(query('status'), ['active', 'suspended'], true)) { $where .= ' AND u.status = ?'; $params[] = query('status'); }
    $pg = paginate((int)val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE $where", $params), 25);
    $customers = rows("SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) orders, (SELECT MAX(created_at) FROM orders o WHERE o.user_id = u.id) last_order
                       FROM users u JOIN roles r ON r.id = u.role_id WHERE $where ORDER BY u.created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
    $guests = (int)val('SELECT COUNT(DISTINCT customer_email) FROM orders WHERE user_id IS NULL');
    render('admin/customers', compact('u', 'customers', 'pg', 'guests'), 'admin', ['title' => 'Customers', 'active' => 'customers']);
}

function load_customer(int $id): array
{
    $c = row('SELECT u.*, r.is_staff FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$id]);
    if (!$c || (int)$c['is_staff'] === 1) abort(404);
    return $c;
}

function admin_people_customer(array $p): void
{
    $u = require_staff('customers.view');
    $c = load_customer((int)$p['id']);
    $orders = rows("SELECT o.*, c.id AS conversation_id, (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id) msgs
                    FROM orders o LEFT JOIN conversations c ON c.order_id = o.id WHERE o.user_id = ? OR (o.user_id IS NULL AND o.customer_email = ?) ORDER BY o.created_at DESC", [$c['id'], $c['email']]);
    $resetLink = $_SESSION['reset_link_' . $c['id']] ?? null;
    unset($_SESSION['reset_link_' . $c['id']]);
    render('admin/customer', compact('u', 'c', 'orders', 'resetLink'), 'admin', ['title' => $c['name'], 'active' => 'customers']);
}

function admin_people_customer_save(array $p): void
{
    require_staff('customers.manage');
    $c = load_customer((int)$p['id']);
    $d = [
        'name' => mb_substr((string)input('name'), 0, 120), 'email' => mb_strtolower(trim((string)input('email'))),
        'phone' => mb_substr((string)input('phone'), 0, 40), 'telegram' => clean_telegram((string)input('telegram')), 'company' => mb_substr((string)input('company'), 0, 160),
    ];
    $err = [];
    if (mb_strlen($d['name']) < 2) $err['name'] = 'Enter a name.';
    if (!valid_email($d['email'])) $err['email'] = 'Enter a valid e-mail.';
    elseif (val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$d['email'], $c['id']])) $err['email'] = 'Another account uses this e-mail.';
    if ($d['phone'] !== '' && !valid_phone($d['phone'])) $err['phone'] = 'Enter a valid phone number.';
    if (!valid_telegram($d['telegram'])) $err['telegram'] = 'Invalid Telegram username.';
    if ($err) { set_errors($err); keep_old_input(); redirect('/admin/customers/' . $c['id']); }
    foreach (['phone', 'telegram', 'company'] as $k) $d[$k] = $d[$k] ?: null;
    db_update('users', $d, 'id = ?', [$c['id']]);
    log_activity('customer.updated', 'user', (int)$c['id'], 'Updated customer ' . $d['email']);
    flash('success', 'Customer details saved.');
    redirect('/admin/customers/' . $c['id']);
}

function admin_people_customer_status(array $p): void
{
    require_staff('customers.manage');
    $c = load_customer((int)$p['id']);
    $new = $c['status'] === 'active' ? 'suspended' : 'active';
    db_update('users', ['status' => $new], 'id = ?', [$c['id']]);
    log_activity('customer.' . $new, 'user', (int)$c['id'], ucfirst($new) . ' ' . $c['email']);
    flash('success', $c['name'] . ($new === 'active' ? ' can sign in again.' : ' is suspended and can no longer sign in.'));
    redirect('/admin/customers/' . $c['id']);
}

function admin_people_customer_reset_link(array $p): void
{
    require_staff('customers.manage');
    $c = load_customer((int)$p['id']);
    require_once APP . '/controllers/account.php';
    $_SESSION['reset_link_' . $c['id']] = create_reset_link((int)$c['id'], 24 * 60);
    log_activity('customer.reset_link', 'user', (int)$c['id'], 'Created password reset link for ' . $c['email']);
    flash('success', 'Reset link created. Send it to the customer privately (Telegram or SMS). It works once and expires in 24 hours.');
    redirect('/admin/customers/' . $c['id']);
}

/* ---------- Staff accounts ---------- */
function admin_people_users(): void
{
    $u = require_staff('users.manage');
    $users = rows('SELECT u.*, r.label AS role_label, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE r.is_staff = 1 ORDER BY r.id, u.name');
    render('admin/users', compact('u', 'users'), 'admin', ['title' => 'Staff accounts', 'active' => 'users']);
}

function admin_people_user_form(array $p = []): void
{
    $u = require_staff('users.manage');
    $edit = isset($p['id']) ? row('SELECT u.*, r.is_staff FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [(int)$p['id']]) : null;
    if (isset($p['id']) && (!$edit || (int)$edit['is_staff'] !== 1)) abort(404);
    $roles = rows('SELECT * FROM roles WHERE is_staff = 1 ORDER BY id');
    render('admin/user_form', compact('u', 'edit', 'roles'), 'admin', ['title' => $edit ? 'Edit staff account' : 'Add staff account', 'active' => 'users']);
}

function admin_people_user_save(): void
{
    $me = require_staff('users.manage');
    $id = int_input('id');
    $edit = $id ? row('SELECT u.*, r.name AS role_name, r.is_staff FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$id]) : null;
    if ($id && (!$edit || (int)$edit['is_staff'] !== 1)) abort(404);
    $roleId = int_input('role_id');
    $role = row('SELECT * FROM roles WHERE id = ? AND is_staff = 1', [$roleId]);
    $d = ['name' => mb_substr((string)input('name'), 0, 120), 'email' => mb_strtolower(trim((string)input('email'))), 'phone' => mb_substr((string)input('phone'), 0, 40) ?: null,
          'status' => input('status') === 'suspended' ? 'suspended' : 'active'];
    $pass = (string)($_POST['password'] ?? '');
    $err = [];
    if (mb_strlen($d['name']) < 2) $err['name'] = 'Enter a name.';
    if (!valid_email($d['email'])) $err['email'] = 'Enter a valid e-mail.';
    elseif (val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$d['email'], $id])) $err['email'] = 'Another account uses this e-mail.';
    if (!$role) $err['role_id'] = 'Choose a staff role.';
    if (!$edit || $pass !== '') { if ($m = password_problem($pass)) $err['password'] = $m; }
    // Never lock out the last administrator, and never demote or suspend yourself.
    if ($edit && $edit['role_name'] === 'admin' && ($role['name'] ?? '') !== 'admin' || $edit && $edit['role_name'] === 'admin' && $d['status'] === 'suspended') {
        $admins = (int)val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'admin' AND u.status = 'active'");
        if ($admins <= 1) $err['role_id'] = 'This is the only active administrator. Add another administrator first.';
    }
    if ($edit && (int)$edit['id'] === (int)$me['id'] && ($roleId !== (int)$edit['role_id'] || $d['status'] !== 'active')) $err['role_id'] = 'You can’t change your own role or suspend yourself.';
    if ($err) { set_errors($err); keep_old_input(); redirect($edit ? '/admin/users/' . $id . '/edit' : '/admin/users/new'); }
    $d['role_id'] = $roleId;
    if ($pass !== '') $d['password_hash'] = password_hash($pass, PASSWORD_DEFAULT);
    if ($edit) {
        db_update('users', $d, 'id = ?', [$id]);
        log_activity('staff.updated', 'user', $id, "Updated {$d['email']} (role: {$role['label']}, {$d['status']})");
        flash('success', 'Staff account saved.');
    } else {
        $id = db_insert('users', $d);
        log_activity('staff.created', 'user', $id, "Created {$d['email']} as {$role['label']}");
        mail_later($d['email'], 'Your ' . site_name() . ' staff account', "Hello {$d['name']},\n\nA staff account was created for you with the role “{$role['label']}”. The administrator will share your temporary password privately. Please change it after signing in.", abs_url('/admin/login'), 'Sign in');
        flash('success', 'Staff account created. Share the temporary password privately and ask them to change it.');
    }
    redirect('/admin/users');
}

/* ---------- Roles & permissions ---------- */
function admin_people_roles(): void
{
    $u = require_staff('users.manage');
    $roles = rows('SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) members FROM roles r WHERE r.is_staff = 1 ORDER BY r.id');
    $perms = rows('SELECT * FROM permissions ORDER BY group_name, id');
    $grants = [];
    foreach (rows('SELECT role_id, permission_id FROM role_permissions') as $g) $grants[$g['role_id']][$g['permission_id']] = true;
    render('admin/roles', compact('u', 'roles', 'perms', 'grants'), 'admin', ['title' => 'Roles & permissions', 'active' => 'roles']);
}

function admin_people_roles_save(): void
{
    require_staff('users.manage');
    $posted = $_POST['perm'] ?? [];
    $permIds = array_map('intval', array_column(rows('SELECT id FROM permissions'), 'id'));
    db_tx(function () use ($posted, $permIds) {
        foreach (rows("SELECT id FROM roles WHERE is_staff = 1 AND name <> 'admin'") as $r) {
            q('DELETE FROM role_permissions WHERE role_id = ?', [$r['id']]);
            foreach ((array)($posted[$r['id']] ?? []) as $pid => $on) {
                if (in_array((int)$pid, $permIds, true)) q('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)', [$r['id'], (int)$pid]);
            }
        }
    });
    log_activity('roles.updated', 'role', null, 'Updated role permissions');
    flash('success', 'Permissions saved.');
    redirect('/admin/roles');
}

function admin_people_role_create(): void
{
    require_staff('users.manage');
    $label = mb_substr(trim((string)input('label')), 0, 80);
    $name = str_replace('-', '_', slugify($label));
    if (mb_strlen($label) < 2 || val('SELECT 1 FROM roles WHERE name = ?', [$name])) { flash('danger', 'Enter a new, unique role name.'); redirect('/admin/roles'); }
    $id = db_insert('roles', ['name' => $name, 'label' => $label, 'description' => mb_substr((string)input('description'), 0, 255) ?: null, 'is_staff' => 1, 'is_system' => 0]);
    q("INSERT INTO role_permissions (role_id, permission_id) SELECT ?, id FROM permissions WHERE name = 'dashboard.view'", [$id]);
    log_activity('role.created', 'role', $id, 'Created role ' . $label);
    flash('success', 'Role “' . $label . '” created. Tick its permissions below.');
    redirect('/admin/roles');
}

function admin_people_role_delete(array $p): void
{
    require_staff('users.manage');
    $r = row('SELECT * FROM roles WHERE id = ?', [(int)$p['id']]);
    if (!$r || (int)$r['is_system'] === 1) { flash('danger', 'Built-in roles can’t be deleted.'); redirect('/admin/roles'); }
    if (val('SELECT 1 FROM users WHERE role_id = ? LIMIT 1', [$r['id']])) { flash('danger', 'Move the staff using this role to another role first.'); redirect('/admin/roles'); }
    q('DELETE FROM roles WHERE id = ?', [$r['id']]);
    log_activity('role.deleted', 'role', (int)$r['id'], 'Deleted role ' . $r['label']);
    flash('success', 'Role deleted.');
    redirect('/admin/roles');
}

/* ---------- Contact inquiries ---------- */
function admin_people_inquiries(): void
{
    $u = require_staff('inquiries.manage');
    $where = '1=1';
    $params = [];
    $status = query('status');
    if (in_array($status, ['new', 'read', 'replied', 'archived'], true)) { $where .= ' AND status = ?'; $params[] = $status; }
    else { $status = ''; $where .= " AND status <> 'archived'"; }
    if (($s = mb_substr(query('q'), 0, 80)) !== '') { $where .= ' AND (name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)'; $params = array_merge($params, array_fill(0, 4, "%$s%")); }
    $pg = paginate((int)val("SELECT COUNT(*) FROM contact_messages WHERE $where", $params), 25);
    $items = rows("SELECT c.*, (SELECT COUNT(*) FROM inquiry_messages m WHERE m.contact_message_id = c.id AND m.sender_type = 'customer' AND m.read_at IS NULL) unread,
                   (SELECT COUNT(*) FROM inquiry_messages m WHERE m.contact_message_id = c.id) replies
                   FROM contact_messages c WHERE $where ORDER BY COALESCE(c.last_reply_at, c.created_at) DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
    render('admin/inquiries', compact('u', 'items', 'pg', 'status'), 'admin', ['title' => 'Inquiries', 'active' => 'inquiries']);
}

function admin_people_inquiry(array $p): void
{
    $u = require_staff('inquiries.manage');
    $item = row('SELECT * FROM contact_messages WHERE id = ?', [(int)$p['id']]);
    if (!$item) abort(404);
    if ($item['status'] === 'new') { q("UPDATE contact_messages SET status = 'read' WHERE id = ?", [$item['id']]); $item['status'] = 'read'; }
    q("UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND link = ? AND read_at IS NULL", [$u['id'], '/admin/inquiries/' . $item['id']]);
    $account = row('SELECT id FROM users WHERE email = ?', [$item['email']]);
    $link = inquiry_link($item);
    render('admin/inquiry', compact('u', 'item', 'account', 'link'), 'admin', ['title' => 'Inquiry', 'active' => 'inquiries']);
}

function admin_people_inquiry_link(array $p): void
{
    require_staff('inquiries.manage');
    $item = find_inquiry((int)$p['id']);
    if (!$item) abort(404);
    inquiry_issue_link((int)$item['id']);
    log_activity('inquiry.link', 'inquiry', (int)$item['id'], 'Created reply link');
    flash('success', 'Reply link created. Send it with WhatsApp, Telegram or SMS so they can read your replies.');
    redirect('/admin/inquiries/' . $item['id'] . '#share');
}

function admin_people_inquiry_update(array $p): void
{
    require_staff('inquiries.manage');
    $item = row('SELECT * FROM contact_messages WHERE id = ?', [(int)$p['id']]);
    if (!$item) abort(404);
    $action = (string)input('action');
    if ($action === 'delete') {
        q('DELETE FROM contact_messages WHERE id = ?', [$item['id']]);
        log_activity('inquiry.deleted', 'inquiry', (int)$item['id'], 'Deleted inquiry from ' . $item['email']);
        flash('success', 'Inquiry deleted.');
        redirect('/admin/inquiries');
    }
    if (in_array($action, ['read', 'replied', 'archived', 'new'], true)) {
        q('UPDATE contact_messages SET status = ? WHERE id = ?', [$action, $item['id']]);
        flash('success', 'Marked as ' . $action . '.');
    }
    redirect('/admin/inquiries/' . $item['id']);
}
