<?php
/* Authentication, roles and permissions. */

function current_user(): ?array
{
    if (array_key_exists('_kt_user', $GLOBALS)) return $GLOBALS['_kt_user'];
    $uid = $_SESSION['uid'] ?? null;
    if (!$uid) return $GLOBALS['_kt_user'] = null;
    $u = row('SELECT u.*, r.name AS role_name, r.label AS role_label, r.is_staff
              FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$uid]);
    // Signed out if the account was suspended/deleted or the password changed elsewhere
    if (!$u || $u['status'] !== 'active' || ($_SESSION['pwv'] ?? '') !== substr(hash('sha256', $u['password_hash']), 0, 16)) {
        unset($_SESSION['uid'], $_SESSION['pwv']);
        return $GLOBALS['_kt_user'] = null;
    }
    return $GLOBALS['_kt_user'] = $u;
}

function is_logged_in(): bool { return current_user() !== null; }

function is_staff(): bool
{
    $u = current_user();
    return $u && (int)$u['is_staff'] === 1;
}

function is_admin(): bool
{
    $u = current_user();
    return $u && $u['role_name'] === 'admin';
}

function user_permissions(): array
{
    static $perms = null;
    $u = current_user();
    if (!$u) return [];
    if ($perms === null) {
        $perms = array_column(rows('SELECT p.name FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?', [$u['role_id']]), 'name');
    }
    return $perms;
}

function can(string $permission): bool
{
    if (!is_staff()) return false;
    if (is_admin()) return true;
    return in_array($permission, user_permissions(), true);
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$user['id'];
    $_SESSION['pwv'] = substr(hash('sha256', $user['password_hash']), 0, 16);
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    unset($GLOBALS['_kt_user']);
    q('UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?', [client_ip(), $user['id']]);
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        // Transparently upgrade hashes when PHP's default algorithm changes
        $plain = $_POST['password'] ?? '';
        if ($plain !== '') {
            $h = password_hash($plain, PASSWORD_DEFAULT);
            q('UPDATE users SET password_hash = ? WHERE id = ?', [$h, $user['id']]);
            $_SESSION['pwv'] = substr(hash('sha256', $h), 0, 16);
        }
    }
}

/** Call after the signed-in user changes their own password so this session stays valid. */
function refresh_password_marker(string $newHash): void
{
    $_SESSION['pwv'] = substr(hash('sha256', $newHash), 0, 16);
    unset($GLOBALS['_kt_user']);
}

function logout_user(): void
{
    $_SESSION = [];
    $GLOBALS['_kt_user'] = null;
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    }
    session_destroy();
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? url('/account');
        flash('info', 'Please sign in to continue.');
        redirect('/login');
    }
    return $u;
}

function require_customer(): array
{
    $u = require_login();
    if ((int)$u['is_staff'] === 1) redirect('/admin');
    return $u;
}

function require_staff(?string $permission = null): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? url('/admin');
        redirect('/admin/login');
    }
    if ((int)$u['is_staff'] !== 1) {
        // Signed in with a customer account: explain and offer to switch, instead of a bare 403
        http_response_code(403);
        render('auth/staff_only', ['u' => $u], 'auth', ['title' => 'Staff area', 'noindex' => true]);
        exit;
    }
    if ($permission && !can($permission)) {
        // The admin home page: send staff to the first section their role can open
        if ($permission === 'dashboard.view') {
            foreach (['orders.view' => '/admin/orders', 'messages.manage' => '/admin/inbox', 'customers.view' => '/admin/customers',
                      'inquiries.manage' => '/admin/inquiries', 'services.manage' => '/admin/services', 'portfolio.manage' => '/admin/portfolio',
                      'blog.manage' => '/admin/blog', 'content.manage' => '/admin/testimonials', 'reports.view' => '/admin/reports',
                      'settings.manage' => '/admin/settings', 'users.manage' => '/admin/users', 'activity.view' => '/admin/activity'] as $perm => $to) {
                if (can($perm)) redirect($to);
            }
            redirect('/admin/profile');
        }
        abort(403, 'Your role (' . $u['role_label'] . ') can’t open this page. Ask an administrator to change your role in Roles & permissions.');
    }
    return $u;
}

function password_problem(string $password): ?string
{
    if (mb_strlen($password) < 8) return 'Use at least 8 characters.';
    if (mb_strlen($password) > 200) return 'That password is too long.';
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) return 'Use both letters and numbers.';
    $common = ['password1', 'password123', '12345678a', 'qwerty123', 'kedretech1', 'kedretech123'];
    if (in_array(strtolower($password), $common, true)) return 'That password is too easy to guess.';
    return null;
}

function role_id(string $name): int
{
    return (int)val('SELECT id FROM roles WHERE name = ?', [$name]);
}

/** Staff users holding a permission (admins always included) — used for notifications. */
function staff_with_permission(string $permission): array
{
    return rows("SELECT DISTINCT u.id, u.name, u.email FROM users u
                 JOIN roles r ON r.id = u.role_id
                 LEFT JOIN role_permissions rp ON rp.role_id = r.id
                 LEFT JOIN permissions p ON p.id = rp.permission_id
                 WHERE u.status = 'active' AND r.is_staff = 1 AND (r.name = 'admin' OR p.name = ?)", [$permission]);
}

function attempt_login(string $email, string $password): array
{
    $email = mb_strtolower(trim($email));
    if (!rate_limit('login', 8, 900)) {
        return [false, 'Too many sign-in attempts. Please wait 15 minutes and try again.'];
    }
    // Per-account bucket too, so distributed guessing can't grind one account down.
    if (!rate_limit('login-acct-' . hash('sha256', $email), 20, 900)) {
        return [false, 'Too many sign-in attempts for this account. Please wait 15 minutes and try again.'];
    }
    $user = row('SELECT u.*, r.is_staff FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ?', [$email]);
    // Always run password_verify so response time doesn't reveal whether the e-mail exists
    $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
    $ok = password_verify($password, $hash);
    if (!$user || !$ok) return [false, 'The e-mail or password is incorrect.'];
    if ($user['status'] !== 'active') return [false, 'This account is suspended. Please contact us.'];
    rate_limit_clear('login');
    login_user($user);
    return [true, $user];
}
