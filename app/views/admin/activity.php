<div class="kt-admin-head"><div><h1>Activity log</h1><p>Sensitive actions by staff: sign-ins, status changes, deletions, settings and exports.</p></div>
<form method="get" class="d-flex gap-2"><input class="form-control" type="search" name="q" value="<?= e(query('q')) ?>" placeholder="Search" aria-label="Search activity"><button class="btn btn-outline-primary" type="submit">Search</button></form></div>
<div class="kt-card"><div class="table-responsive"><table class="table kt-table kt-table-stack">
  <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
  <tbody><?php foreach ($items as $a): ?><tr>
    <td data-label="When" class="text-nowrap"><?= e(fmt_datetime($a['created_at'])) ?></td><td data-label="Who"><?= e($a['name'] ?: 'System / deleted user') ?></td>
    <td data-label="Action"><code><?= e($a['action']) ?></code></td>
    <td data-label="Details"><?= e($a['description']) ?><?php if ($a['entity_type'] === 'order' && $a['entity_id'] && $a['action'] !== 'order.deleted'): ?> · <a href="<?= e(url('/admin/orders/' . $a['entity_id'])) ?>">open</a><?php endif; ?></td>
    <td data-label="IP" class="small text-secondary"><?= e($a['ip_address']) ?></td>
  </tr><?php endforeach; ?></tbody>
</table></div><?php if (!$items): ?><div class="kt-card-body text-secondary">Nothing recorded yet.</div><?php endif; ?></div>
<?= pagination_links($pg) ?>
