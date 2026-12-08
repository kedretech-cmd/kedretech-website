<?php $conv = $totals['total'] ? round($totals['accepted'] / $totals['total'] * 100) : 0; $done = $totals['total'] ? round($totals['completed'] / $totals['total'] * 100) : 0; ?>
<div class="kt-admin-head">
  <div><h1>Reports</h1><p>Order and customer trends.</p></div>
  <div class="d-flex flex-wrap gap-2">
    <div class="btn-group" role="group" aria-label="Period"><?php foreach ([6, 12, 24] as $m): ?><a class="btn btn-sm <?= $months === $m ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= e(url('/admin/reports', ['months' => $m])) ?>"><?= $m ?> months</a><?php endforeach; ?></div>
    <div class="dropdown"><button class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-download me-1" aria-hidden="true"></i>Export CSV</button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="<?= e(url('/admin/reports/export', ['type' => 'monthly'])) ?>">Monthly summary (24 months)</a></li>
        <li><a class="dropdown-item" href="<?= e(url('/admin/reports/export', ['type' => 'services'])) ?>">Orders by service</a></li>
        <li><a class="dropdown-item" href="<?= e(url('/admin/reports/export', ['type' => 'customers'])) ?>">Customers</a></li>
        <li><a class="dropdown-item" href="<?= e(url('/admin/orders/export')) ?>">All orders</a></li>
      </ul></div>
  </div>
</div>
<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="kt-stat-card"><span class="kt-stat-ic"><i class="bi bi-bag" aria-hidden="true"></i></span><span><strong><?= (int)$totals['total'] ?></strong><span>Orders (all time)</span></span></div></div>
  <div class="col-6 col-xl-3"><div class="kt-stat-card is-good"><span class="kt-stat-ic"><i class="bi bi-check2-circle" aria-hidden="true"></i></span><span><strong><?= $conv ?>%</strong><span>Accepted (conversion)</span></span></div></div>
  <div class="col-6 col-xl-3"><div class="kt-stat-card is-good"><span class="kt-stat-ic"><i class="bi bi-patch-check" aria-hidden="true"></i></span><span><strong><?= $done ?>%</strong><span>Completed</span></span></div></div>
  <div class="col-6 col-xl-3"><div class="kt-stat-card"><span class="kt-stat-ic"><i class="bi bi-reply" aria-hidden="true"></i></span><span><strong><?= $avgReply !== null ? ($avgReply < 60 ? round($avgReply) . ' min' : round($avgReply / 60, 1) . ' h') : '—' ?></strong><span>Avg. first reply (90 days)</span></span></div></div>
</div>
<div class="row g-3">
  <div class="col-xl-8"><div class="kt-card"><div class="kt-card-head"><h2>Monthly orders and completed projects</h2></div><div class="kt-card-body"><div class="kt-chart-box"><canvas id="chartTrend" role="img" aria-label="Line chart of monthly orders and completed projects"></canvas></div></div></div></div>
  <div class="col-xl-4"><div class="kt-card h-100"><div class="kt-card-head"><h2>Status distribution</h2></div><div class="kt-card-body"><?php if ($byStatus): ?><div class="kt-chart-box"><canvas id="chartStatus" role="img" aria-label="Doughnut chart of order statuses"></canvas></div><?php else: ?><p class="text-secondary mb-0">No orders yet.</p><?php endif; ?></div></div></div>
  <div class="col-xl-6"><div class="kt-card"><div class="kt-card-head"><h2>Most requested services</h2></div><div class="kt-card-body"><?php if ($services): ?><div class="kt-chart-box"><canvas id="chartServices" role="img" aria-label="Bar chart of orders by service"></canvas></div><?php else: ?><p class="text-secondary mb-0">No orders yet.</p><?php endif; ?></div></div></div>
  <div class="col-xl-6"><div class="kt-card"><div class="kt-card-head"><h2>Customer growth</h2></div><div class="kt-card-body"><div class="kt-chart-box"><canvas id="chartCustomers" role="img" aria-label="Bar chart of new customer accounts per month"></canvas></div></div></div></div>
  <div class="col-12"><div class="kt-card"><div class="kt-card-head"><h2>Services table</h2></div><div class="table-responsive"><table class="table kt-table kt-table-stack mb-0"><thead><tr><th>Service</th><th>Orders</th><th>Completed</th><th>Completion rate</th></tr></thead><tbody>
    <?php foreach ($services as $s): ?><tr><td class="kt-td-main"><?= e($s['service_name']) ?></td><td data-label="Orders"><?= (int)$s['n'] ?></td><td data-label="Completed"><?= (int)$s['done'] ?></td><td data-label="Rate"><?= $s['n'] ? round($s['done'] / $s['n'] * 100) : 0 ?>%</td></tr><?php endforeach; ?>
  </tbody></table></div></div></div>
</div>
<script type="application/json" id="kt-chart-data"><?= json_encode($chart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
