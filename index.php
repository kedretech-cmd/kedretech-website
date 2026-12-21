<?php
/* KEDRE TECH — single entry point. Every page request is routed from here. */

// PHP built-in server (local testing): serve real static files directly, but never private folders.
if (PHP_SAPI === 'cli-server') {
    $p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (preg_match('~^/(app|storage|install|docs|tests|\.git)(/|$)~', $p)) { http_response_code(403); exit('Forbidden'); }
    if ($p !== '/' && is_file(__DIR__ . $p) && !str_ends_with($p, '.php')) return false;
}

// Legacy .html URLs from the old site: permanent redirect to the clean URL
// so Google consolidates them instead of indexing duplicates.
$ktLegacy = ['/index.html'=>'/','/home.html'=>'/','/projects.html'=>'/portfolio','/projects'=>'/portfolio','/portfolio.html'=>'/portfolio','/about.html'=>'/about','/contact.html'=>'/contact','/services.html'=>'/services','/blog.html'=>'/blog','/order.html'=>'/order','/privacy.html'=>'/privacy'];
$ktReqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (isset($ktLegacy[$ktReqPath])) { header('Location: ' . $ktLegacy[$ktReqPath], true, 301); exit; }

require __DIR__ . '/app/bootstrap.php';

$routes = [
    // Public site
    ['GET',  '/',                         'site@home'],
    ['GET',  '/services',                 'site@services'],
    ['GET',  '/services/{slug}',          'site@service'],
    ['GET',  '/portfolio',                'site@portfolio'],
    ['GET',  '/portfolio/{slug}',         'site@project'],
    ['GET',  '/about',                    'site@about'],
    ['GET',  '/contact',                  'site@contact'],
    ['POST', '/contact',                  'site@contact_submit'],
    ['GET',  '/inquiry/{id}',             'site@inquiry'],
    ['GET',  '/blog',                     'site@blog'],
    ['GET',  '/blog/category/{slug}',     'site@blog'],
    ['GET',  '/blog/tag/{slug}',          'site@blog'],
    ['GET',  '/blog/{slug}',              'site@post'],
    ['GET',  '/privacy',                  'site@privacy'],
    ['GET',  '/sitemap.xml',              'site@sitemap'],
    ['GET',  '/media',                    'site@media'],
    ['GET',  '/robots.txt',               'site@robots'],

    // Ordering and guest tracking
    ['GET',  '/order',                    'ordering@form'],
    ['POST', '/order',                    'ordering@submit'],
    ['GET',  '/order/confirmation',       'ordering@confirmation'],
    ['GET',  '/track',                    'ordering@track_form'],
    ['POST', '/track',                    'ordering@track_lookup'],
    ['GET',  '/track/{number}',           'ordering@track'],
    ['POST', '/track/{number}/claim',     'ordering@claim'],

    // Accounts
    ['GET',  '/login',                    'account@login_form'],
    ['POST', '/login',                    'account@login'],
    ['GET',  '/admin/login',              'account@admin_login_form'],
    ['POST', '/admin/login',              'account@login'],
    ['GET',  '/register',                 'account@register_form'],
    ['POST', '/register',                 'account@register'],
    ['POST', '/auth/google',              'account@google'],
    ['POST', '/logout',                   'account@logout'],
    ['GET',  '/forgot-password',          'account@forgot_form'],
    ['POST', '/forgot-password',          'account@forgot'],
    ['GET',  '/reset-password/{token}',   'account@reset_form'],
    ['POST', '/reset-password/{token}',   'account@reset'],
    ['GET',  '/setup',                    'account@setup_form'],
    ['POST', '/setup',                    'account@setup'],

    // Customer portal
    ['GET',  '/account',                  'portal@dashboard'],
    ['GET',  '/account/orders',           'portal@orders'],
    ['GET',  '/account/orders/{number}',  'portal@order'],
    ['GET',  '/account/notifications',    'portal@notifications'],
    ['POST', '/account/notifications/read', 'portal@notifications_read'],
    ['GET',  '/account/profile',          'portal@profile'],
    ['POST', '/account/profile',          'portal@profile_save'],
    ['POST', '/account/password',         'portal@password_save'],
    ['POST', '/account/delete',           'portal@delete_account'],

    // AJAX API (messaging and notifications)
    ['GET',  '/api/orders/{id}/messages', 'api@messages'],
    ['POST', '/api/orders/{id}/messages', 'api@send_message'],
    ['GET',  '/api/inquiries/{id}/messages', 'api@inquiry_messages'],
    ['POST', '/api/inquiries/{id}/messages', 'api@inquiry_send'],
    ['GET',  '/api/badges',               'api@badges'],
    ['GET',  '/api/push/key',             'api@push_key'],
    ['POST', '/api/push/subscribe',       'api@push_subscribe'],
    ['POST', '/api/push/unsubscribe',     'api@push_unsubscribe'],

    // Private files (permission-checked)
    ['GET',  '/files/message/{id}',       'api@file_message'],
    ['GET',  '/files/order/{id}',         'api@file_order'],

    // Admin
    ['GET',  '/admin',                         'admin@dashboard'],
    ['GET',  '/admin/orders',                  'admin_orders@index'],
    ['GET',  '/admin/orders/export',           'admin_orders@export'],
    ['GET',  '/admin/orders/{id}',             'admin_orders@show'],
    ['POST', '/admin/orders/{id}/status',      'admin_orders@status'],
    ['POST', '/admin/orders/{id}/note',        'admin_orders@note'],
    ['POST', '/admin/orders/{id}/delete',      'admin_orders@delete'],
    ['POST', '/admin/orders/{id}/link',        'admin_orders@new_link'],
    ['GET',  '/admin/inbox',                   'admin_orders@inbox'],
    ['GET',  '/admin/inbox/{id}',              'admin_orders@inbox'],
    ['GET',  '/admin/customers',               'admin_people@customers'],
    ['GET',  '/admin/customers/{id}',          'admin_people@customer'],
    ['POST', '/admin/customers/{id}',          'admin_people@customer_save'],
    ['POST', '/admin/customers/{id}/status',   'admin_people@customer_status'],
    ['POST', '/admin/customers/{id}/reset-link', 'admin_people@customer_reset_link'],
    ['GET',  '/admin/users',                   'admin_people@users'],
    ['GET',  '/admin/users/new',               'admin_people@user_form'],
    ['GET',  '/admin/users/{id}/edit',         'admin_people@user_form'],
    ['POST', '/admin/users/save',              'admin_people@user_save'],
    ['GET',  '/admin/roles',                   'admin_people@roles'],
    ['POST', '/admin/roles',                   'admin_people@roles_save'],
    ['POST', '/admin/roles/create',            'admin_people@role_create'],
    ['POST', '/admin/roles/{id}/delete',       'admin_people@role_delete'],
    ['GET',  '/admin/inquiries',               'admin_people@inquiries'],
    ['GET',  '/admin/inquiries/{id}',          'admin_people@inquiry'],
    ['POST', '/admin/inquiries/{id}',          'admin_people@inquiry_update'],
    ['POST', '/admin/inquiries/{id}/link',     'admin_people@inquiry_link'],
    ['GET',  '/admin/services',                'admin_content@services'],
    ['GET',  '/admin/services/new',            'admin_content@service_form'],
    ['GET',  '/admin/services/{id}/edit',      'admin_content@service_form'],
    ['POST', '/admin/services/save',           'admin_content@service_save'],
    ['POST', '/admin/services/{id}/delete',    'admin_content@service_delete'],
    ['GET',  '/admin/portfolio',               'admin_content@portfolio'],
    ['GET',  '/admin/portfolio/new',           'admin_content@project_form'],
    ['GET',  '/admin/portfolio/{id}/edit',     'admin_content@project_form'],
    ['POST', '/admin/portfolio/save',          'admin_content@project_save'],
    ['POST', '/admin/portfolio/{id}/delete',   'admin_content@project_delete'],
    ['POST', '/admin/portfolio/image/{id}/delete', 'admin_content@project_image_delete'],
    ['GET',  '/admin/blog',                    'admin_content@posts'],
    ['GET',  '/admin/blog/new',                'admin_content@post_form'],
    ['GET',  '/admin/blog/{id}/edit',          'admin_content@post_form'],
    ['POST', '/admin/blog/save',               'admin_content@post_save'],
    ['POST', '/admin/blog/{id}/delete',        'admin_content@post_delete'],
    ['GET',  '/admin/blog/taxonomy',           'admin_content@taxonomy'],
    ['POST', '/admin/blog/taxonomy',           'admin_content@taxonomy_save'],
    ['GET',  '/admin/testimonials',            'admin_content@testimonials'],
    ['POST', '/admin/testimonials',            'admin_content@testimonial_save'],
    ['POST', '/admin/testimonials/{id}/delete', 'admin_content@testimonial_delete'],
    ['GET',  '/admin/clients',                 'admin_content@clients'],
    ['POST', '/admin/clients',                 'admin_content@client_save'],
    ['POST', '/admin/clients/{id}/delete',     'admin_content@client_delete'],
    ['GET',  '/admin/faqs',                    'admin_content@faqs'],
    ['POST', '/admin/faqs',                    'admin_content@faq_save'],
    ['POST', '/admin/faqs/{id}/delete',        'admin_content@faq_delete'],
    ['GET',  '/admin/settings',                'admin@settings'],
    ['POST', '/admin/settings',                'admin@settings_save'],
    ['POST', '/admin/settings/test-email',     'admin@test_email'],
    ['GET',  '/admin/reports',                 'admin@reports'],
    ['GET',  '/admin/reports/export',          'admin@reports_export'],
    ['GET',  '/admin/activity',                'admin@activity'],
    ['GET',  '/admin/notifications',           'admin@notifications'],
    ['POST', '/admin/notifications/read',      'admin@notifications_read'],
    ['GET',  '/admin/profile',                 'admin@profile'],
    ['POST', '/admin/profile',                 'admin@profile_save'],
];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'HEAD') $method = 'GET';
$path = request_path();
$allowed = [];

foreach ($routes as [$m, $pattern, $handler]) {
    $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
    if (!preg_match($regex, $path, $match)) continue;
    if ($m !== $method) { $allowed[] = $m; continue; }
    $params = array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY);
    [$file, $fn] = explode('@', $handler);
    require_once APP . '/controllers/' . $file . '.php';
    if ($method === 'POST' && $path !== '/auth/google') verify_csrf(); // Google redirect POST carries g_csrf_token, checked in handler
    call_user_func($file . '_' . $fn, $params);
    exit;
}

if ($allowed) {
    header('Allow: ' . implode(', ', array_unique($allowed)));
    if ($method === 'POST') redirect($path); // e.g. a form re-submitted after logout

}
abort(404);
