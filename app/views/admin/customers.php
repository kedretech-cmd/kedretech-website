<div class="kt-admin-head">
  <div><h1>Customers</h1><p><?= (int)$pg['total'] ?> registered · <?= (int)$guests ?> guest e-mail<?= $guests === 1 ? '' : 's' ?> with orders</p></div>
  <?php if (can('reports.view')): ?><a class="btn btn-outline-primary" href="<?= e(url('/admin/reports/export', ['type' => 'customers'])) ?>"><i class="bi bi-download me-1" aria-hidden="true"></i>Export CSV</a><?php endif; ?>
</div>
<form class="kt-card kt-card-body mb-3 kt-filter-bar" method="get">
  <div class="flex-grow-1"><label class="form-label small" for="cq">Search</label><input class="form-control" id="cq" type="search" name="q" value="<?= e(query('q')) ?>" placeholder="Name, e-mail, phone, company"></div>
  <div><label class="form-label small" for="cs">Status</label><select class="form-select" id="cs" name="status"><option value="">All</option><option value="active" <?= query('status') === 'active' ? 'selected' : '' ?>>Active</option><option value="suspended" <?= query('status') === 'suspended' ? 'selected' : '' ?>>Suspended</option></select></div>
  <button class="btn btn-primary" type="submit">Filter</button>
</form>
<div class="kt-card">
  <?php if ($customers): ?>
  <div class="table-responsive"><table class="table kt-table kt-table-stack table-hover">
    <thead><tr><th>Customer</th><th>Phone</th><th>Orders</th><th>Last order</th><th>Joined</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($customers as $c): ?>
      <tr><td class="kt-td-main"><a class="kt-row-link" href="<?= e(url('/admin/customers/' . $c['id'])) ?>"><?= e($c['name']) ?></a><div class="small text-secondary"><?= e($c['email']) ?></div></td>
      <td data-label="Phone"><?= e($c['phone'] ?: '—') ?></td><td data-label="Orders"><?= (int)$c['orders'] ?></td><td data-label="Last order"><?= e($c['last_order'] ? fmt_date($c['last_order']) : '—') ?></td><td data-label="Joined"><?= e(fmt_date($c['created_at'])) ?></td>
      <td data-label="Status"><span class="kt-status kt-status-<?= $c['status'] === 'active' ? 'success' : 'danger' ?>"><?= e(ucfirst($c['status'])) ?></span></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php else: ?><div class="kt-card-body"><div class="kt-empty"><i class="bi bi-people" aria-hidden="true"></i>No customers found.</div></div><?php endif; ?>
</div>
<?= pagination_links($pg) ?>
