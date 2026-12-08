<div class="kt-admin-head"><div><h1>Roles & permissions</h1><p>Give each person only the access they need. Administrators always have full access.</p></div></div>
<form method="post" action="<?= e(url('/admin/roles')) ?>">
  <?= csrf_field() ?>
  <div class="kt-card mb-3"><div class="table-responsive"><table class="table kt-table kt-perm-table mb-0">
    <thead><tr><th>Permission</th><?php foreach ($roles as $r): ?><th class="text-center"><?= e($r['label']) ?><div class="small fw-normal text-secondary"><?= (int)$r['members'] ?> member<?= $r['members'] == 1 ? '' : 's' ?></div></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php $group = null; foreach ($perms as $p): if ($p['group_name'] !== $group): $group = $p['group_name']; ?>
      <tr class="table-light"><th colspan="<?= count($roles) + 1 ?>" class="small text-uppercase-0 fw-bold"><?= e($group) ?></th></tr>
    <?php endif; ?>
      <tr><td><?= e($p['label']) ?><div class="small text-secondary"><?= e($p['name']) ?></div></td>
      <?php foreach ($roles as $r): $isAdmin = $r['name'] === 'admin'; ?>
        <td class="text-center"><input class="form-check-input" type="checkbox" name="perm[<?= (int)$r['id'] ?>][<?= (int)$p['id'] ?>]" value="1" aria-label="<?= e($r['label'] . ': ' . $p['label']) ?>" <?= $isAdmin || isset($grants[$r['id']][$p['id']]) ? 'checked' : '' ?> <?= $isAdmin ? 'disabled' : '' ?>></td>
      <?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div></div>
  <button class="btn btn-primary" type="submit">Save permissions</button>
</form>
<div class="row g-3 mt-2">
  <div class="col-lg-6"><div class="kt-card"><div class="kt-card-head"><h2>Add a role</h2></div><form class="kt-card-body" method="post" action="<?= e(url('/admin/roles/create')) ?>"><?= csrf_field() ?>
    <div class="mb-2"><label class="form-label small" for="rl">Role name</label><input class="form-control" id="rl" name="label" required placeholder="e.g. Designer"></div>
    <div class="mb-3"><label class="form-label small" for="rd">Description</label><input class="form-control" id="rd" name="description"></div>
    <button class="btn btn-outline-primary btn-sm" type="submit">Create role</button></form></div></div>
  <div class="col-lg-6"><div class="kt-card"><div class="kt-card-head"><h2>Custom roles</h2></div><div class="kt-card-body">
    <?php $custom = array_filter($roles, fn($r) => !(int)$r['is_system']); if ($custom): foreach ($custom as $r): ?>
      <form class="d-flex justify-content-between align-items-center py-1" method="post" action="<?= e(url('/admin/roles/' . $r['id'] . '/delete')) ?>" data-confirm="Delete the role <?= e($r['label']) ?>?"><?= csrf_field() ?><span><?= e($r['label']) ?></span><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
    <?php endforeach; else: ?><p class="small text-secondary mb-0">No custom roles yet. Built-in roles can be adjusted above but not deleted.</p><?php endif; ?>
  </div></div></div>
</div>
