<?php
$u = current_user();
$unreadNotes = unread_notifications((int)$u['id']);
$unreadMsgs = customer_unread_messages((int)$u['id']);
$act = $page['active'] ?? '';
$nav = [
  ['dashboard', '/account', 'bi-grid', 'Dashboard', 0],
  ['orders', '/account/orders', 'bi-bag', 'My orders', $unreadMsgs],
  ['notifications', '/account/notifications', 'bi-bell', 'Notifications', $unreadNotes],
  ['profile', '/account/profile', 'bi-person', 'Profile & security', 0],
];
ob_start(); ?>
<div class="kt-mist border-bottom">
  <div class="container py-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <p class="mb-1 text-secondary small">Customer portal</p>
      <h1 class="h3 mb-0">Hello, <?= e(explode(' ', $u['name'])[0]) ?></h1>
    </div>
    <a class="btn btn-primary" href="<?= e(url('/order')) ?>"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New order</a>
  </div>
</div>
<div class="container py-4 py-lg-5">
  <div class="row g-4">
    <div class="col-lg-3">
      <nav class="kt-portal-nav nav flex-lg-column flex-nowrap overflow-auto gap-1 pb-2 pb-lg-0" aria-label="Account">
        <?php foreach ($nav as [$key, $href, $ic, $label, $badge]): ?>
          <a class="nav-link text-nowrap<?= $act === $key ? ' active" aria-current="page' : '' ?>" href="<?= e(url($href)) ?>">
            <i class="bi <?= $ic ?>" aria-hidden="true"></i><?= e($label) ?>
            <?php if ($key !== 'dashboard' && $key !== 'profile'): ?><span class="kt-badge-dot ms-auto" data-badge="<?= $key === 'orders' ? 'messages' : 'notifications' ?>"<?= $badge ? '' : ' hidden' ?>><?= (int)$badge ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
        <form method="post" action="<?= e(url('/logout')) ?>" class="mt-lg-3">
          <?= csrf_field() ?>
          <button class="nav-link border-0 bg-transparent w-100 text-start text-nowrap" type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Sign out</button>
        </form>
      </nav>
    </div>
    <div class="col-lg-9"><?= $content ?></div>
  </div>
</div>
<?php
$content = ob_get_clean();
require APP . '/views/layouts/public.php';
