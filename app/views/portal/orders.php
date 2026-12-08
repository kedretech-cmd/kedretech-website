<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h2 class="h4 mb-0">My orders</h2>
  <nav class="d-flex gap-1" aria-label="Filter orders">
    <?php foreach (['' => 'All', 'active' => 'Open', 'completed' => 'Completed'] as $k => $l): ?><a class="kt-chip<?= $filter === $k ? ' active' : '' ?>" href="<?= e(url('/account/orders', $k ? ['show' => $k] : [])) ?>"><?= $l ?></a>
<?php endforeach; ?>
  </nav>
</div>
<?php if ($orders): foreach ($orders as $o): ?>
  <?= partial('order_row', ['o' => $o, 'href' => '/account/orders/' . $o['order_number']]) ?>
<?php endforeach; else: ?>
  <div class="kt-empty"><i class="bi bi-bag" aria-hidden="true"></i><p class="mb-3">No orders here yet.</p><a class="btn btn-primary" href="<?= e(url('/order')) ?>">Start a project</a></div>
<?php endif; ?>
