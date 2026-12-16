<?php
/* Sign-in, registration, password reset, sign-out and first-administrator setup. */

function account_login_form(): void
{
    if ($u = current_user()) redirect((int)$u['is_staff'] === 1 ? '/admin' : '/account');
    render('auth/login', ['admin' => false], 'auth', ['title' => 'Sign in', 'noindex' => true]);
}

function account_admin_login_form(): void
{
    if ($u = current_user()) {
        if ((int)$u['is_staff'] === 1) redirect('/admin');
        render('auth/staff_only', ['u' => $u], 'auth', ['title' => 'Staff area', 'noindex' => true]);
        return;
    }
    $needsSetup = !val("SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'admin' LIMIT 1");
    render('auth/login', ['admin' => true, 'needsSetup' => $needsSetup], 'auth', ['title' => 'Staff sign in', 'noindex' => true]);
}

function account_login(): void
{
    $isAdminForm = request_path() === '/admin/login';
    $back = $isAdminForm ? '/admin/login' : '/login';
    [$ok, $result] = attempt_login((string)input('email'), (string)($_POST['password'] ?? ''));
    if (!$ok) {
        keep_old_input();
        flash('danger', $result);
        redirect($back);
    }
    $isStaff = (int)$result['is_staff'] === 1;
    if ($isStaff) log_activity('auth.login', 'user', (int)$result['id'], 'Staff sign-in');
    $intended = $_SESSION['intended'] ?? '';
    unset($_SESSION['intended']);
    $base = base_path();
    $intendedPath = $intended && str_starts_with($intended, $base . '/') ? substr($intended, strlen($base)) : '';
    if ($intendedPath && !str_starts_with($intendedPath, '//')) {
        $toAdmin = str_starts_with($intendedPath, '/admin');
        if ($toAdmin === $isStaff) redirect($intendedPath);
    }
    redirect($isStaff ? '/admin' : '/account');
}

function account_register_form(): void
{
    if (current_user()) redirect('/account');
    render('auth/register', [], 'auth', ['title' => 'Create an account', 'noindex' => true]);
}

function account_register(): void
{
    if (honeypot_tripped()) redirect('/');
    $name = mb_substr((string)input('name'), 0, 120);
    $email = mb_strtolower(mb_substr((string)input('email'), 0, 180));
    $phone = mb_substr((string)input('phone'), 0, 40);
    $pass = (string)($_POST['password'] ?? '');
    $err = [];
    if (mb_strlen($name) < 2) $err['name'] = 'Enter your full name.';
    if (!valid_email($email)) $err['email'] = 'Enter an e-mail address in the format you@example.com.';
    if ($phone !== '' && !valid_phone($phone)) $err['phone'] = 'Enter a phone number using digits, for example 0912345678.';
    if ($p = password_problem($pass)) $err['password'] = $p;
    if (!input('agree')) $err['agree'] = 'Please accept the privacy policy to continue.';
    if (!$err && val('SELECT 1 FROM users WHERE email = ?', [$email])) $err['email'] = 'An account with this e-mail already exists. Sign in or reset your password.';
    if ($err) { keep_old_input(); set_errors($err); redirect('/register'); }
    if (!rate_limit('register', 5, 3600)) { flash('danger', 'Too many accounts created from this connection. Please try later.'); redirect('/register'); }

    $id = db_insert('users', [
        'role_id' => role_id('customer'), 'name' => $name, 'email' => $email, 'phone' => $phone ?: null,
        'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
    ]);
    $user = row('SELECT * FROM users WHERE id = ?', [$id]);
    login_user($user);

    // Orders opened as a guest in this browser (with their private key) join the new account.
    $guest = $_SESSION['guest_orders'] ?? [];
    if ($guest) q('UPDATE orders SET user_id = ? WHERE user_id IS NULL AND id IN (' . in_list($guest) . ')', array_merge([$id], $guest));

    mail_later($email, 'Welcome to ' . site_name(), "Hello {$name},\n\nYour account is ready. From your dashboard you can place orders, follow their progress and message our team.", abs_url('/account'), 'Open your dashboard');
    flash('success', 'Welcome, ' . $name . '! Your account is ready.');
    redirect('/account');
}

function account_logout(): void
{
    $wasStaff = is_staff();
    if ($wasStaff) log_activity('auth.logout', 'user', (int)current_user()['id'], 'Staff sign-out');
    logout_user();
    session_start();
    flash('success', 'You have been signed out.');
    redirect($wasStaff || input('next') === 'admin' ? '/admin/login' : '/');
}

function account_forgot_form(): void
{
    render('auth/forgot', [], 'auth', ['title' => 'Reset your password', 'noindex' => true]);
}

function account_forgot(): void
{
    $email = mb_strtolower(trim((string)input('email')));
    $generic = 'If an account exists for that e-mail, we have sent a link to reset the password. It expires in 60 minutes.';
    if (!rate_limit('forgot', 5, 3600)) { flash('info', $generic); redirect('/forgot-password'); }
    $user = valid_email($email) ? row("SELECT id, name, email FROM users WHERE email = ? AND status = 'active'", [$email]) : null;
    if ($user) {
        $link = create_reset_link((int)$user['id']);
        mail_later($user['email'], 'Reset your ' . site_name() . ' password',
            "Hello {$user['name']},\n\nSomeone (hopefully you) asked to reset your password. The link below works once and expires in 60 minutes.\n\nIf you didn’t ask for this, you can ignore this e-mail — your password stays the same.",
            $link, 'Choose a new password');
    }
    flash('info', $generic);
    redirect('/forgot-password');
}

function create_reset_link(int $userId, int $minutes = 60): string
{
    $token = bin2hex(random_bytes(32));
    q('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$userId]);
    db_insert('password_resets', ['user_id' => $userId, 'token_hash' => hash('sha256', $token), 'expires_at' => date('Y-m-d H:i:s', time() + $minutes * 60)]);
    return abs_url('/reset-password/' . $token);
}

function find_reset(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
    return row('SELECT pr.*, u.email FROM password_resets pr JOIN users u ON u.id = pr.user_id WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()', [hash('sha256', $token)]);
}

function account_reset_form(array $p): void
{
    $reset = find_reset($p['token']);
    render('auth/reset', ['reset' => $reset, 'token' => $p['token']], 'auth', ['title' => 'Choose a new password', 'noindex' => true]);
}

function account_reset(array $p): void
{
    $reset = find_reset($p['token']);
    if (!$reset) { flash('danger', 'This reset link has expired or was already used. Request a new one.'); redirect('/forgot-password'); }
    $pass = (string)($_POST['password'] ?? '');
    if ($msg = password_problem($pass)) { set_errors(['password' => $msg]); redirect('/reset-password/' . $p['token']); }
    if ($pass !== (string)($_POST['password_confirm'] ?? '')) { set_errors(['password_confirm' => 'The two passwords don’t match.']); redirect('/reset-password/' . $p['token']); }
    db_tx(function () use ($reset, $pass) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $reset['user_id']]);
        q('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$reset['user_id']]);
    });
    log_activity('auth.password_reset', 'user', (int)$reset['user_id'], 'Password reset via link');
    flash('success', 'Your password has been changed. You can sign in now.');
    redirect('/login');
}

/* ---------- First administrator ---------- */
function setup_allowed(): array
{
    $token = (string)config('app.setup_token', '');
    if (strlen($token) < 24) return [false, 'Setup is locked. Add a setup_token of at least 24 random characters to app/config.php, then reload this page.'];
    if (val("SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'admin' LIMIT 1")) return [false, 'An administrator already exists. Sign in at /admin/login.'];
    return [true, ''];
}

function account_setup_form(): void
{
    [$ok, $msg] = setup_allowed();
    render('auth/setup', ['ok' => $ok, 'msg' => $msg], 'auth', ['title' => 'Create the first administrator', 'noindex' => true]);
}

function account_setup(): void
{
    [$ok, $msg] = setup_allowed();
    if (!$ok) { flash('danger', $msg); redirect('/setup'); }
    if (!rate_limit('setup', 5, 900)) { flash('danger', 'Too many attempts. Wait 15 minutes.'); redirect('/setup'); }
    $name = mb_substr((string)input('name'), 0, 120);
    $email = mb_strtolower(trim((string)input('email')));
    $pass = (string)($_POST['password'] ?? '');
    $err = [];
    if (!hash_equals((string)config('app.setup_token'), (string)($_POST['setup_token'] ?? ''))) $err['setup_token'] = 'The setup token doesn’t match the one in app/config.php.';
    if (mb_strlen($name) < 2) $err['name'] = 'Enter your name.';
    if (!valid_email($email)) $err['email'] = 'Enter a valid e-mail address.';
    if (mb_strlen($pass) < 12 || ($p = password_problem($pass))) $err['password'] = 'Use at least 12 characters with letters and numbers.';
    if (!$err && val('SELECT 1 FROM users WHERE email = ?', [$email])) $err['email'] = 'This e-mail is already used by another account.';
    if ($err) { keep_old_input(); set_errors($err); redirect('/setup'); }
    $id = db_insert('users', ['role_id' => role_id('admin'), 'name' => $name, 'email' => $email, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
    login_user(row('SELECT * FROM users WHERE id = ?', [$id]));
    log_activity('setup.admin_created', 'user', $id, 'First administrator created');
    flash('success', 'Administrator created. You can now remove setup_token from app/config.php.');
    redirect('/admin');
}

function account_google(): void
{
    $xhr = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    $fail = function (string $msg, int $code) use ($xhr): never {
        if ($xhr) json_response(['ok' => false, 'error' => $msg], $code);
        flash('danger', $msg);
        redirect('/login');
    };
    // CSRF: fetch mode sends our signed _csrf; Google redirect mode sends
    // g_csrf_token which must match the cookie Google set (double-submit).
    $g = (string)($_POST['g_csrf_token'] ?? '');
    $csrfOk = csrf_valid((string)($_POST['_csrf'] ?? ''))
        || ($g !== '' && hash_equals((string)($_COOKIE['g_csrf_token'] ?? ''), $g));
    if (!$csrfOk) $fail('Your session expired. Reload the page and try again.', 419);
    $clientId = (string)config('google.client_id', '');
    $credential = (string)($_POST['credential'] ?? '');
    if ($clientId === '' || $credential === '' || !rate_limit('google-login', 20, 900)) {
        $fail('Google sign-in is not available right now.', 400);
    }
    $ctx = stream_context_create(['http' => ['timeout' => 10, 'ignore_errors' => true]]);
    $raw = @file_get_contents('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($credential), false, $ctx);
    $info = $raw ? json_decode($raw, true) : null;
    $valid = is_array($info)
        && hash_equals($clientId, (string)($info['aud'] ?? ''))
        && in_array((string)($info['iss'] ?? ''), ['accounts.google.com', 'https://accounts.google.com'], true)
        && (int)($info['exp'] ?? 0) > time()
        && (($info['email_verified'] ?? '') === 'true' || ($info['email_verified'] ?? false) === true)
        && valid_email(mb_strtolower((string)($info['email'] ?? '')));
    if (!$valid) $fail('Google sign-in could not be verified. Try again.', 401);
    $email = mb_strtolower((string)$info['email']);
    $name = mb_substr(trim((string)($info['name'] ?? '')), 0, 120) ?: explode('@', $email)[0];
    $user = row('SELECT u.*, r.is_staff FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ?', [$email]);
    if (!$user) {
        $id = db_insert('users', [
            'role_id' => role_id('customer'), 'name' => $name, 'email' => $email,
            'password_hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
        ]);
        $user = row('SELECT u.*, r.is_staff FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$id]);
        $guest = $_SESSION['guest_orders'] ?? [];
        if ($guest) q('UPDATE orders SET user_id = ? WHERE user_id IS NULL AND id IN (' . in_list($guest) . ')', array_merge([$id], $guest));
    }
    if ($user['status'] !== 'active') $fail('This account is suspended. Please contact us.', 403);
    login_user($user);
    $to = (int)$user['is_staff'] === 1 ? '/admin' : '/account';
    if ($xhr) json_response(['ok' => true, 'redirect' => url($to)]);
    flash('success', 'Welcome, ' . $user['name'] . '!');
    redirect($to);
}
