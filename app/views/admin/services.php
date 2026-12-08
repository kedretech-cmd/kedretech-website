<div class="kt-admin-head"><div><h1>Services</h1><p>What appears on the Services page, the home page and the order form.</p></div><a class="btn btn-primary" href="<?= e(url('/admin/services/new')) ?>"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New service</a></div>
<div class="kt-card"><div class="table-responsive"><table class="table kt-table kt-table-stack table-hover">
  <thead><tr><th>Service</th><th>Price</th><th>Orders</th><th>Order</th><th>Visibility</th><th></th></tr></thead>
  <tbody><?php foreach ($services as $s): ?><tr>
    <td class="kt-td-main"><i class="bi <?= e($s['icon']) ?> text-primary me-2" aria-hidden="true"></i><a class="kt-row-link" href="<?= e(url('/admin/services/' . $s['id'] . '/edit')) ?>"><?= e($s['title']) ?></a><div class="small text-secondary text-truncate" style="max-width:360px"><?= e($s['short_description']) ?></div></td>
    <td data-label="Price"><?= $s['price_from'] !== null ? 'From ' . e(money((float)$s['price_from'])) : e($s['price_note'] ?: 'Quote') . ' <span class="badge text-bg-warning" title="Add a starting price in Edit, or keep it as a quote">No price set</span>' ?></td>
    <td data-label="Orders"><?= (int)$s['orders'] ?></td><td data-label="Sort"><?= (int)$s['sort_order'] ?></td>
    <td data-label="Visibility"><span class="kt-status kt-status-<?= $s['is_published'] ? 'success' : 'secondary' ?>"><?= $s['is_published'] ? 'Published' : 'Hidden' ?></span><?= $s['is_featured'] ? ' <span class="kt-status kt-status-primary">Featured</span>' : '' ?></td>
    <td data-label="" class="text-nowrap"><a class="btn btn-sm btn-light" href="<?= e(url('/services/' . $s['slug'])) ?>" target="_blank" rel="noopener" aria-label="View <?= e($s['title']) ?>"><i class="bi bi-eye" aria-hidden="true"></i></a> <a class="btn btn-sm btn-light" href="<?= e(url('/admin/services/' . $s['id'] . '/edit')) ?>">Edit</a></td>
  </tr><?php endforeach; ?></tbody>
</table></div><?php if (!$services): ?><div class="kt-card-body"><div class="kt-empty"><i class="bi bi-grid-1x2" aria-hidden="true"></i>No services yet. Add your first one.</div></div><?php endif; ?></div>
