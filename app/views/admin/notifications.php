<div class="kt-admin-head"><div><h1>Notifications</h1></div><?php if ($items): ?><form method="post" action="<?= e(url('/admin/notifications/read')) ?>"><?= csrf_field() ?><button class="btn btn-outline-primary" type="submit">Mark all as read</button></form><?php endif; ?></div>
<?php if ($items): ?><div class="kt-card"><?php foreach ($items as $n): ?><?= partial('notification_row', ['n' => $n]) ?><?php endforeach; ?></div><?= pagination_links($pg) ?>
<?php else: ?><div class="kt-empty"><i class="bi bi-bell" aria-hidden="true"></i>You’re all caught up.</div><?php endif; ?>
