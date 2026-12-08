<?php
/* Command-line alternative to /setup (for hosts with SSH):
       php install/create-admin.php "Your Name" you@example.com
   You will be asked for the password (not shown, not stored in shell history). */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$_SERVER['REQUEST_URI'] = '/'; $_SERVER['SCRIPT_NAME'] = '/index.php';
require dirname(__DIR__) . '/app/bootstrap.php';
[$name, $email] = [$argv[1] ?? '', strtolower(trim($argv[2] ?? ''))];
if (mb_strlen($name) < 2 || !valid_email($email)) { fwrite(STDERR, "Usage: php install/create-admin.php \"Full Name\" email@example.com\n"); exit(1); }
if (val('SELECT 1 FROM users WHERE email = ?', [$email])) { fwrite(STDERR, "An account with this e-mail already exists.\n"); exit(1); }
echo 'Password (12+ characters): ';
if (DIRECTORY_SEPARATOR === '/') system('stty -echo');
$pass = trim((string)fgets(STDIN));
if (DIRECTORY_SEPARATOR === '/') system('stty echo');
echo "\n";
if (mb_strlen($pass) < 12 || password_problem($pass)) { fwrite(STDERR, "Use at least 12 characters with letters and numbers.\n"); exit(1); }
$id = db_insert('users', ['role_id' => role_id('admin'), 'name' => $name, 'email' => $email, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
echo "Administrator #$id created. Sign in at " . abs_url('/admin/login') . "\n";
