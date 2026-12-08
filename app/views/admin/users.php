<div class="kt-admin-head"><div><h1>Staff accounts</h1><p>People who can sign in to this dashboard. Customers are managed under Customers.</p></div><a class="btn btn-primary" href="<?= e(url('/admin/users/new')) ?>"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>Add staff</a></div>
<div class="kt-card"><div class="table-responsive"><table class="table kt-table kt-table-stack table-hover">
  <thead><tr><th>Name</th><th>Role</th><th>Last sign-in</th><th>Status</th><th></th></tr></thead>
  <tbody><?php foreach ($users as $s): ?><tr>
    <td class="kt-td-main"><strong><?= e($s['name']) ?></strong><?= (int)$s['id'] === (int)$u['id'] ? ' <span class="badge text-bg-light border">You</span>' : '' ?><div class="small text-secondary"><?= e($s['email']) ?></div></td>
    <td data-label="Role"><?= e($s['role_label']) ?></td><td data-label="Last sign-in"><?= e($s['last_login_at'] ? time_ago($s['last_login_at']) : 'Never') ?></td>
    <td data-label="Status"><span class="kt-status kt-status-<?= $s['status'] === 'active' ? 'success' : 'danger' ?>"><?= e(ucfirst($s['status'])) ?></span></td>
    <td data-label=""><a class="btn btn-sm btn-light" href="<?= e(url('/admin/users/' . $s['id'] . '/edit')) ?>">Edit</a></td>
  </tr><?php endforeach; ?></tbody>
</table></div></div>
