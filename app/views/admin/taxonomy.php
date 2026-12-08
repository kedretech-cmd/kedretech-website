<div class="kt-admin-head"><div><a class="small text-decoration-none" href="<?= e(url('/admin/blog')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Blog</a><h1 class="mt-1">Categories & tags</h1></div></div>
<div class="row g-3">
  <?php foreach ([['category', 'Categories', $categories], ['tag', 'Tags', $tags]] as [$type, $label, $list]): ?>
  <div class="col-lg-6"><div class="kt-card">
    <div class="kt-card-head"><h2><?= $label ?></h2></div>
    <div class="kt-card-body">
      <?php foreach ($list as $c): ?>
        <div class="d-flex gap-2 align-items-center mb-2">
          <form class="d-flex gap-2 flex-grow-1" method="post" action="<?= e(url('/admin/blog/taxonomy')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $type ?>_save"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <input class="form-control form-control-sm" name="name" value="<?= e($c['name']) ?>" aria-label="<?= ucfirst($type) ?> name" required><span class="small text-secondary text-nowrap align-self-center"><?= (int)$c['posts'] ?> posts</span><button class="btn btn-sm btn-light" type="submit">Save</button></form>
          <form method="post" action="<?= e(url('/admin/blog/taxonomy')) ?>" data-confirm="Delete “<?= e($c['name']) ?>”?"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $type ?>_delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete <?= e($c['name']) ?>"><i class="bi bi-trash" aria-hidden="true"></i></button></form>
        </div>
      <?php endforeach; ?>
      <form class="d-flex gap-2 mt-3 pt-3 border-top" method="post" action="<?= e(url('/admin/blog/taxonomy')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $type ?>_save">
        <input class="form-control form-control-sm" name="name" placeholder="New <?= $type ?>" aria-label="New <?= $type ?>" required><button class="btn btn-sm btn-primary text-nowrap" type="submit">Add <?= $type ?></button></form>
    </div>
  </div></div>
  <?php endforeach; ?>
</div>
