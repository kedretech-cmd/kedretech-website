<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h2 class="h4 mb-0">Notifications</h2>
  <?php if ($items): ?><form method="post" action="<?= e(url('/account/notifications/read')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-primary" type="submit">Mark all as read</button></form><?php endif; ?>
</div>
<?php if ($items): ?>
  <div class="kt-panel p-0"><?php foreach ($items as $n): ?><?= partial('notification_row', ['n' => $n]) ?><?php endforeach; ?></div>
  <?= pagination_links($pg) ?>
<?php else: ?>
  <div class="kt-empty"><i class="bi bi-bell" aria-hidden="true"></i>You’re all caught up. Updates about your orders will appear here.</div>
<?php endif; ?>
