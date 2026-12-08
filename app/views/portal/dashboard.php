<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><div class="kt-kpi"><strong><?= (int)$counts['total'] ?></strong><span>All orders</span></div></div>
  <div class="col-6 col-md-3"><div class="kt-kpi"><strong><?= (int)$counts['review'] ?></strong><span>Being reviewed</span></div></div>
  <div class="col-6 col-md-3"><div class="kt-kpi"><strong><?= (int)$counts['active'] ?></strong><span>In progress</span></div></div>
  <div class="col-6 col-md-3"><div class="kt-kpi"><strong><?= (int)$counts['completed'] ?></strong><span>Completed</span></div></div>
</div>
<?php if ($unread): ?>
  <div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2"><span><i class="bi bi-chat-dots me-2" aria-hidden="true"></i>You have <?= (int)$unread ?> unread message<?= $unread > 1 ? 's' : '' ?> from our team.</span><a class="btn btn-sm btn-primary" href="<?= e(url('/account/orders')) ?>">View orders</a></div>
<?php endif; ?>
<h2 class="h5 mb-3">Open orders</h2>
<?php if ($active): foreach ($active as $o): ?>
  <?= partial('order_row', ['o' => $o, 'href' => '/account/orders/' . $o['order_number']]) ?>
<?php endforeach; else: ?>
  <div class="kt-empty mb-4"><i class="bi bi-bag-plus" aria-hidden="true"></i><p class="mb-3">You have no open orders.</p><a class="btn btn-primary" href="<?= e(url('/order')) ?>">Start a project</a></div>
<?php endif; ?>
<?php if ($questions): ?>
<h2 class="h5 mt-4 mb-3">Your messages to us</h2>
<?php foreach ($questions as $qn): ?>
  <a class="kt-order-row" href="<?= e(url('/inquiry/' . $qn['id'])) ?>">
    <div class="kt-order-main"><strong class="text-truncate"><?= e($qn['subject']) ?></strong><span class="kt-meta"><?= e(fmt_date($qn['created_at'])) ?><?= $qn['status'] === 'replied' ? ' · Replied' : '' ?></span></div>
    <?php if ($qn['unread']): ?><span class="kt-badge-dot" title="New replies"><?= (int)$qn['unread'] ?></span><?php endif; ?>
    <i class="bi bi-chevron-right text-secondary" aria-hidden="true"></i>
  </a>
<?php endforeach; ?>
<?php endif; ?>
<?php if ($notifications): ?>
<h2 class="h5 mt-4 mb-3">Recent updates</h2>
<div class="kt-panel p-0">
  <?php foreach ($notifications as $n): ?><?= partial('notification_row', ['n' => $n]) ?><?php endforeach; ?>
</div>
<?php endif; ?>
