<?php
$u = current_user();
$act = $page['active'] ?? '';
$badgeMsgs = can('messages.manage') ? staff_unread_messages() : 0;
$badgeOrders = can('orders.view') ? (int)val("SELECT COUNT(*) FROM orders WHERE status = 'pending'") : 0;
$badgeInq = can('inquiries.manage') ? inquiry_unread_for_staff() : 0;
$badgeNotes = unread_notifications((int)$u['id']);
$groups = [
  'Overview' => [
    ['dashboard', '/admin', 'bi-speedometer2', 'Dashboard', 'dashboard.view', 0, ''],
    ['reports', '/admin/reports', 'bi-graph-up', 'Reports', 'reports.view', 0, ''],
  ],
  'Work' => [
    ['orders', '/admin/orders', 'bi-bag-check', 'Orders', 'orders.view', $badgeOrders, 'orders'],
    ['inbox', '/admin/inbox', 'bi-chat-left-text', 'Inbox', 'messages.manage', $badgeMsgs, 'messages'],
    ['customers', '/admin/customers', 'bi-people', 'Customers', 'customers.view', 0, ''],
    ['inquiries', '/admin/inquiries', 'bi-envelope', 'Inquiries', 'inquiries.manage', $badgeInq, 'inquiries'],
  ],
  'Website' => [
    ['services', '/admin/services', 'bi-grid-1x2', 'Services', 'services.manage', 0, ''],
    ['portfolio', '/admin/portfolio', 'bi-images', 'Portfolio', 'portfolio.manage', 0, ''],
    ['blog', '/admin/blog', 'bi-journal-text', 'Blog', 'blog.manage', 0, ''],
    ['testimonials', '/admin/testimonials', 'bi-chat-quote', 'Testimonials', 'content.manage', 0, ''],
    ['clients', '/admin/clients', 'bi-buildings', 'Client logos', 'content.manage', 0, ''],
    ['faqs', '/admin/faqs', 'bi-question-circle', 'FAQs', 'content.manage', 0, ''],
    ['settings', '/admin/settings', 'bi-sliders', 'Settings', 'settings.manage', 0, ''],
  ],
  'System' => [
    ['users', '/admin/users', 'bi-person-badge', 'Staff accounts', 'users.manage', 0, ''],
    ['roles', '/admin/roles', 'bi-shield-lock', 'Roles & permissions', 'users.manage', 0, ''],
    ['activity', '/admin/activity', 'bi-clock-history', 'Activity log', 'activity.view', 0, ''],
  ],
];
$css = 'assets/css/admin.css';
?>
<!doctype html>
<html lang="en">
<head>
<?php $page['noindex'] = true; require APP . '/views/partials/head.php'; ?>
</head>
<body class="kt-admin">
<a class="skip-link" href="#main">Skip to content</a>
<div class="kt-admin-shell">
  <aside class="offcanvas-lg offcanvas-start kt-sidebar" tabindex="-1" id="adminNav" aria-label="Admin navigation">
    <div class="kt-sidebar-head">
      <a class="kt-brand" href="<?= e(url('/admin')) ?>"><?= logo_img('', 34) ?><span class="kt-brand-name"><?= e(site_name()) ?><small>Admin</small></span></a>
      <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#adminNav" aria-label="Close menu"></button>
    </div>
    <nav class="kt-sidebar-nav">
      <?php foreach ($groups as $gLabel => $items):
        $visible = array_filter($items, fn($i) => can($i[4]));
        if (!$visible) continue; ?>
        <p class="kt-sidebar-group"><?= e($gLabel) ?></p>
        <?php foreach ($visible as [$key, $href, $ic, $label, $perm, $badge, $badgeKey]): ?>
          <a class="kt-sidebar-link<?= $act === $key ? ' active" aria-current="page' : '' ?>" href="<?= e(url($href)) ?>">
            <i class="bi <?= $ic ?>" aria-hidden="true"></i><span><?= e($label) ?></span>
            <?php if ($badgeKey || $badge): ?><span class="kt-badge-dot ms-auto"<?= $badgeKey ? ' data-badge="' . $badgeKey . '"' : '' ?><?= $badge ? '' : ' hidden' ?>><?= (int)$badge ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
    <div class="kt-sidebar-foot">
      <a class="kt-sidebar-link" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span>View website</span></a>
    </div>
  </aside>

  <div class="kt-admin-main">
    <header class="kt-topbar">
      <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminNav" aria-controls="adminNav" aria-label="Open menu"><i class="bi bi-list fs-5" aria-hidden="true"></i></button>
      <?php if (can('orders.view')): ?>
      <form class="kt-topbar-search d-none d-md-block" action="<?= e(url('/admin/orders')) ?>" method="get" role="search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input class="form-control form-control-sm" type="search" name="q" placeholder="Search orders, customers, phone…" aria-label="Search orders">
      </form>
      <?php endif; ?>
      <div class="ms-auto d-flex align-items-center gap-2">
        <a class="btn btn-sm btn-light position-relative" href="<?= e(url('/admin/notifications')) ?>" aria-label="Notifications">
          <i class="bi bi-bell fs-6" aria-hidden="true"></i>
          <span class="kt-badge-dot position-absolute top-0 start-100 translate-middle" data-badge="notifications"<?= $badgeNotes ? '' : ' hidden' ?>><?= $badgeNotes ?></span>
        </a>
        <div class="dropdown">
          <button class="btn btn-sm btn-light d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="kt-avatar kt-avatar-sm"><?= e(initials($u['name'])) ?></span>
            <span class="d-none d-sm-inline text-start lh-sm"><span class="d-block fw-semibold"><?= e($u['name']) ?></span><small class="text-secondary"><?= e($u['role_label']) ?></small></span>
            <i class="bi bi-chevron-down small" aria-hidden="true"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm">
            <li><a class="dropdown-item" href="<?= e(url('/admin/profile')) ?>"><i class="bi bi-person me-2" aria-hidden="true"></i>My profile</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="dropdown-item" type="submit"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Sign out</button></form></li>
          </ul>
        </div>
      </div>
    </header>
    <main id="main" class="kt-admin-content">
      <?= $content ?>
    </main>
  </div>
</div>
<?php require APP . '/views/partials/flash.php'; ?>
<script src="<?= e(url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>?v=5.3.8" defer></script>
<?php if (!empty($page['charts'])): ?><script src="<?= e(url('assets/vendor/chartjs/chart.umd.min.js')) ?>?v=4.6.1" defer></script><?php endif; ?>
<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
<script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
