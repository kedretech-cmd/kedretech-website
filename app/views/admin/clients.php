<?php $v = fn($k, $d = '') => old($k, $edit[$k] ?? $d); ?>
<div class="kt-admin-head"><div><h1>Client logos</h1><p>Shown as “Trusted by” on the home page. Only add real clients who agreed to be shown. The section stays hidden until one is published.</p></div></div>
<div class="row g-3">
  <div class="col-lg-7"><div class="kt-card">
    <?php if ($items): foreach ($items as $c): ?>
      <div class="kt-card-body border-bottom d-flex gap-3 align-items-center">
        <img src="<?= e(media($c['logo_path'])) ?>" alt="" style="width:96px;height:48px;object-fit:contain" class="border rounded bg-white p-1">
        <div class="flex-grow-1"><strong><?= e($c['name']) ?></strong><?php if ($c['website_url']): ?><small class="d-block text-secondary"><?= e($c['website_url']) ?></small><?php endif; ?>
          <span class="kt-status kt-status-<?= $c['is_published'] ? 'success' : 'secondary' ?>"><?= $c['is_published'] ? 'Published' : 'Hidden' ?></span></div>
        <div class="d-flex flex-column gap-1"><a class="btn btn-sm btn-light" href="<?= e(url('/admin/clients', ['edit' => $c['id']])) ?>">Edit</a>
          <form method="post" action="<?= e(url('/admin/clients/' . $c['id'] . '/delete')) ?>" data-confirm="Delete this logo?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger w-100" type="submit">Delete</button></form></div>
      </div>
    <?php endforeach; else: ?><div class="kt-card-body"><div class="kt-empty"><i class="bi bi-buildings" aria-hidden="true"></i>No client logos yet.</div></div><?php endif; ?>
  </div></div>
  <div class="col-lg-5"><form class="kt-card kt-card-body" method="post" action="<?= e(url('/admin/clients')) ?>" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <h2 class="h6 mb-3"><?= $edit ? 'Edit client logo' : 'Add a client logo' ?></h2>
    <div class="mb-2"><label class="form-label small" for="cln">Client name</label><input class="form-control" id="cln" name="name" required value="<?= e($v('name')) ?>"></div>
    <div class="mb-2"><label class="form-label small" for="clu">Website (optional)</label><input class="form-control" id="clu" type="url" name="website_url" placeholder="https://" value="<?= e($v('website_url')) ?>"></div>
    <div class="mb-2"><label class="form-label small" for="cll">Logo<?= $edit ? ' (leave empty to keep the current one)' : '' ?></label><input class="form-control" id="cll" type="file" name="logo" accept="<?= e(image_accept()) ?>" <?= $edit ? '' : 'required' ?>></div>
    <div class="mb-2"><label class="form-label small" for="clo">Sort order</label><input class="form-control" id="clo" type="number" name="sort_order" value="<?= (int)$v('sort_order', 10) ?>"></div>
    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="clp" name="is_published" value="1" <?= $v('is_published', 1) ? 'checked' : '' ?>><label class="form-check-label" for="clp">Published</label></div>
    <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Save</button><?php if ($edit): ?><a class="btn btn-light" href="<?= e(url('/admin/clients')) ?>">Cancel</a><?php endif; ?></div>
  </form></div>
</div>
