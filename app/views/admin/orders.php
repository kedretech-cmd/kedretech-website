<div class="kt-admin-head">
  <div><h1>Orders</h1><p><?= (int)$pg['total'] ?> matching order<?= $pg['total'] === 1 ? '' : 's' ?></p></div>
  <?php if (can('reports.view') || can('orders.manage')): ?><a class="btn btn-outline-primary" href="<?= e(url('/admin/orders/export', array_filter($f))) ?>"><i class="bi bi-download me-1" aria-hidden="true"></i>Export CSV</a><?php endif; ?>
</div>
<nav class="kt-tabs" aria-label="Filter by status">
  <?php $total = array_sum($counts); $tabs = ['' => ['All', $total], 'active' => ['Active', ($counts['accepted'] ?? 0) + ($counts['in_progress'] ?? 0) + ($counts['waiting_customer'] ?? 0)]];
  foreach (ORDER_STATUSES as $k => $s) $tabs[$k] = [status_label($k, true), $counts[$k] ?? 0];
  foreach ($tabs as $k => [$l, $n]): ?>
    <a class="<?= $f['status'] === $k ? 'active' : '' ?>" href="<?= e(url('/admin/orders', array_filter(['status' => $k, 'q' => $f['q'], 'service' => $f['service'] ?: null, 'from' => $f['from'], 'to' => $f['to']]))) ?>"><?= e($l) ?><span class="kt-count"><?= (int)$n ?></span></a>
  <?php endforeach; ?>
</nav>
<form class="kt-card kt-card-body mb-3 kt-filter-bar" method="get" action="<?= e(url('/admin/orders')) ?>">
  <input type="hidden" name="status" value="<?= e($f['status']) ?>">
  <div class="flex-grow-1"><label class="form-label small" for="f-q">Search</label><input class="form-control" id="f-q" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Order number, name, e-mail, phone, title"></div>
  <div><label class="form-label small" for="f-svc">Service</label><select class="form-select" id="f-svc" name="service"><option value="">All services</option><?php foreach ($services as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $f['service'] === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['title']) ?></option><?php endforeach; ?></select></div>
  <div><label class="form-label small" for="f-from">From</label><input class="form-control" id="f-from" type="date" name="from" value="<?= e($f['from']) ?>"></div>
  <div><label class="form-label small" for="f-to">To</label><input class="form-control" id="f-to" type="date" name="to" value="<?= e($f['to']) ?>"></div>
  <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Filter</button><?php if (array_filter($f)): ?><a class="btn btn-outline-secondary" href="<?= e(url('/admin/orders')) ?>">Clear</a><?php endif; ?></div>
</form>
<div class="kt-card">
  <?php if ($orders): ?>
  <div class="table-responsive"><table class="table kt-table kt-table-stack table-hover">
    <thead><tr><th>Order</th><th>Customer</th><th>Service</th><th>Budget</th><th>Deadline</th><th>Status</th><th>Placed</th></tr></thead>
    <tbody><?php foreach ($orders as $o): ?>
      <tr>
        <td class="kt-td-main"><a class="kt-row-link" href="<?= e(url('/admin/orders/' . $o['id'])) ?>"><?= e($o['order_number']) ?></a><?php if ($o['unread']): ?> <span class="kt-badge-dot" title="Unread messages"><?= (int)$o['unread'] ?></span><?php endif; ?><div class="small text-secondary text-truncate" style="max-width:260px"><?= e($o['project_title']) ?></div></td>
        <td data-label="Customer"><?= e($o['customer_name']) ?><div class="small text-secondary"><?= e($o['customer_phone']) ?><?= $o['user_id'] ? '' : ' · guest' ?></div></td>
        <td data-label="Service"><?= e($o['service_name']) ?></td>
        <td data-label="Budget" class="text-nowrap"><?= e($o['budget_range']) ?></td>
        <td data-label="Deadline" class="text-nowrap"><?= e($o['deadline'] ? fmt_date($o['deadline']) : '—') ?></td>
        <td data-label="Status"><?= status_badge($o['status'], true) ?></td>
        <td data-label="Placed" class="text-nowrap"><?= e(fmt_date($o['created_at'])) ?></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php else: ?><div class="kt-card-body"><div class="kt-empty"><i class="bi bi-search" aria-hidden="true"></i>No orders match these filters.</div></div><?php endif; ?>
</div>
<?= pagination_links($pg) ?>
