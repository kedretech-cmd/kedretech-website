<div class="kt-admin-head">
  <div><h1>Good <?= (int)date('G') < 12 ? 'morning' : ((int)date('G') < 17 ? 'afternoon' : 'evening') ?>, <?= e(explode(' ', $u['name'])[0]) ?></h1><p><?= e(date('l, j F Y')) ?></p></div>
  <?php if (can('orders.view')): ?><a class="btn btn-primary" href="<?= e(url('/admin/orders', ['status' => 'pending'])) ?>"><i class="bi bi-inbox me-1" aria-hidden="true"></i>Review new orders</a><?php endif; ?>
</div>

<div class="row g-3 mb-4">
  <?php $cards = [
    ['Total orders', $k['total'], 'bi-bag', '/admin/orders', ''],
    ['New this week', $k['new7'], 'bi-stars', '/admin/orders', ''],
    ['Pending review', $k['pending'], 'bi-hourglass-split', '/admin/orders?status=pending', (int)$k['pending'] ? 'is-warn' : ''],
    ['Active projects', $k['active'], 'bi-gear', '/admin/orders?status=active', ''],
    ['Completed', $k['completed'], 'bi-patch-check', '/admin/orders?status=completed', 'is-good'],
    ['Customers', $k['customers'], 'bi-people', '/admin/customers', ''],
    ['Unread messages', $k['unread'], 'bi-chat-left-dots', '/admin/inbox?filter=unread', $k['unread'] ? 'is-alert' : ''],
    ['Live services', $k['services'], 'bi-grid-1x2', '/admin/services', ''],
  ];
  foreach ($cards as [$label, $n, $ic, $href, $tone]): ?>
    <div class="col-6 col-md-4 col-xl-3">
      <a class="kt-stat-card <?= $tone ?>" href="<?= e(url($href)) ?>"><span class="kt-stat-ic"><i class="bi <?= $ic ?>" aria-hidden="true"></i></span><span><strong><?= (int)$n ?></strong><span><?= e($label) ?></span></span></a>
    </div>
  <?php endforeach; ?>
</div>
<?php if ($todo): ?>
  <div class="kt-card mb-3 border-warning-subtle">
    <div class="kt-card-head"><h2><i class="bi bi-list-check me-1" aria-hidden="true"></i>Owner checklist — only you can fill these in</h2><span class="small text-secondary">Hidden from visitors until done</span></div>
    <ul class="list-unstyled mb-0">
      <?php foreach ($todo as [$text, $href]): ?><li class="border-bottom"><a class="d-flex justify-content-between align-items-center gap-2 px-3 py-2 text-decoration-none" href="<?= e(url($href)) ?>"><span><i class="bi bi-circle me-2 text-warning" aria-hidden="true"></i><?= e($text) ?></span><i class="bi bi-chevron-right text-secondary" aria-hidden="true"></i></a></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>
<?php if ($k['inquiries'] && can('inquiries.manage')): ?>
  <div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2"><span><i class="bi bi-envelope me-2" aria-hidden="true"></i><?= (int)$k['inquiries'] ?> new contact inquir<?= $k['inquiries'] > 1 ? 'ies' : 'y' ?></span><a class="btn btn-sm btn-primary" href="<?= e(url('/admin/inquiries', ['status' => 'new'])) ?>">Open inquiries</a></div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-xl-8"><div class="kt-card h-100"><div class="kt-card-head"><h2>Orders, last 6 months</h2><?php if (can('reports.view')): ?><a class="small" href="<?= e(url('/admin/reports')) ?>">Full reports</a><?php endif; ?></div><div class="kt-card-body"><div class="kt-chart-box"><canvas id="chartOrders" aria-label="Bar chart of orders per month" role="img"></canvas></div></div></div></div>
  <div class="col-xl-4"><div class="kt-card h-100"><div class="kt-card-head"><h2>Orders by status</h2></div><div class="kt-card-body"><?php if ($chart['status']): ?><div class="kt-chart-box"><canvas id="chartStatus" aria-label="Doughnut chart of orders by status" role="img"></canvas></div><?php else: ?><p class="text-secondary mb-0">No orders yet.</p><?php endif; ?></div></div></div>
</div>

<div class="row g-3">
  <?php if (can('orders.view')): ?>
  <div class="col-xl-7">
    <div class="kt-card">
      <div class="kt-card-head"><h2>Latest orders</h2><a class="small" href="<?= e(url('/admin/orders')) ?>">All orders</a></div>
      <?php if ($recentOrders): ?>
      <div class="table-responsive"><table class="table kt-table kt-table-stack table-hover">
        <thead><tr><th>Order</th><th>Customer</th><th>Service</th><th>Status</th><th>Placed</th></tr></thead>
        <tbody><?php foreach ($recentOrders as $o): ?>
          <tr><td class="kt-td-main"><a class="kt-row-link" href="<?= e(url('/admin/orders/' . $o['id'])) ?>"><?= e($o['order_number']) ?></a><div class="small text-secondary text-truncate" style="max-width:220px"><?= e($o['project_title']) ?></div></td>
          <td data-label="Customer"><?= e($o['customer_name']) ?></td><td data-label="Service"><?= e($o['service_name']) ?></td><td data-label="Status"><?= status_badge($o['status'], true) ?></td><td data-label="Placed" class="text-nowrap"><?= e(time_ago($o['created_at'])) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
      <?php else: ?><div class="kt-card-body"><div class="kt-empty"><i class="bi bi-bag" aria-hidden="true"></i>No orders yet. They’ll appear here the moment a customer submits one.</div></div><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
  <div class="col-xl-5">
    <?php if (can('messages.manage')): ?>
    <div class="kt-card mb-3">
      <div class="kt-card-head"><h2>Waiting for a reply</h2><a class="small" href="<?= e(url('/admin/inbox')) ?>">Inbox</a></div>
      <?php if ($conversations): foreach ($conversations as $c): ?>
        <a class="kt-thread unread" href="<?= e(url('/admin/inbox/' . $c['conversation_id'])) ?>"><div class="d-flex justify-content-between gap-2"><strong><?= e($c['customer_name']) ?></strong><span class="kt-badge-dot"><?= (int)$c['unread'] ?></span></div><p><?= e(excerpt($c['last_body'], 90)) ?></p></a>
      <?php endforeach; else: ?><div class="kt-card-body text-secondary small"><i class="bi bi-check2-all me-1" aria-hidden="true"></i>All customer messages have been read.</div><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($activity): ?>
    <div class="kt-card">
      <div class="kt-card-head"><h2>Recent activity</h2><a class="small" href="<?= e(url('/admin/activity')) ?>">Activity log</a></div>
      <div class="kt-card-body"><ol class="kt-timeline mb-0">
        <?php foreach ($activity as $a): ?><li><?= e($a['description'] ?: $a['action']) ?><small><?= e($a['name'] ?: 'System') ?> · <?= e(time_ago($a['created_at'])) ?></small></li><?php endforeach; ?>
      </ol></div>
    </div>
    <?php endif; ?>
  </div>
</div>
<script type="application/json" id="kt-chart-data"><?= json_encode($chart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
