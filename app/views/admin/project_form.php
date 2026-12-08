<?php $p = $project; $v = fn($k, $d = '') => old($k, $p[$k] ?? $d); ?>
<div class="kt-admin-head"><div><a class="small text-decoration-none" href="<?= e(url('/admin/portfolio')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Portfolio</a><h1 class="mt-1"><?= $p ? 'Edit ' . e($p['title']) : 'New project' ?></h1></div><?php if ($p): ?><a class="btn btn-light" href="<?= e(url('/portfolio/' . $p['slug'])) ?>" target="_blank" rel="noopener"><i class="bi bi-eye me-1" aria-hidden="true"></i>View on site</a><?php endif; ?></div>
<form method="post" action="<?= e(url('/admin/portfolio/save')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($p['id'] ?? 0) ?>">
  <div class="row g-3">
    <div class="col-xl-8">
      <div class="kt-card kt-card-body mb-3"><div class="row g-3">
        <div class="col-md-8"><label class="form-label" for="pt">Title</label><input class="form-control<?= invalid('title') ?>" id="pt" name="title" required data-slug-source value="<?= e($v('title')) ?>"><?= field_error('title') ?></div>
        <div class="col-md-4"><label class="form-label" for="pc">Category</label><input class="form-control<?= invalid('category') ?>" id="pc" name="category" list="cats" required value="<?= e($v('category')) ?>"><datalist id="cats"><?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist><?= field_error('category') ?></div>
        <div class="col-12"><label class="form-label" for="ps">Summary</label><input class="form-control<?= invalid('summary') ?>" id="ps" name="summary" maxlength="300" required value="<?= e($v('summary')) ?>"><?= field_error('summary') ?></div>
        <div class="col-12"><label class="form-label" for="pd">Project details</label><textarea class="form-control<?= invalid('description') ?>" id="pd" name="description" rows="8" required><?= e($v('description')) ?></textarea><?= field_error('description') ?><div class="kt-md-help mt-1">Formatting: <code>## Heading</code> · <code>**bold**</code> · <code>- list item</code> · <code>[link](https://…)</code></div></div>
        <div class="col-md-6"><label class="form-label" for="ptech">Technologies</label><input class="form-control" id="ptech" name="technologies" value="<?= e($v('technologies')) ?>" placeholder="PHP, MySQL, Bootstrap"><div class="form-text">Comma separated.</div></div>
        <div class="col-md-6"><label class="form-label" for="pl">Live preview link</label><input class="form-control<?= invalid('live_url') ?>" id="pl" type="url" name="live_url" value="<?= e($v('live_url')) ?>" placeholder="https://"><?= field_error('live_url') ?></div>
      </div></div>
      <div class="kt-card mb-3" id="images">
        <div class="kt-card-head"><h2>Images</h2><span class="small text-secondary">Lowest order number = cover</span></div>
        <div class="kt-card-body">
          <?php if ($images): ?><div class="kt-img-grid mb-3"><?php foreach ($images as $img): ?>
            <figure><img src="<?= e(media($img['image_path'])) ?>" alt="" loading="lazy"><figcaption>
              <input class="form-control form-control-sm" name="img_alt[<?= (int)$img['id'] ?>]" value="<?= e($img['alt_text']) ?>" placeholder="Describe the image" aria-label="Image description">
              <div class="d-flex gap-1 align-items-center"><label class="small text-secondary" for="io<?= (int)$img['id'] ?>">Order</label><input class="form-control form-control-sm" id="io<?= (int)$img['id'] ?>" type="number" name="img_sort[<?= (int)$img['id'] ?>]" value="<?= (int)$img['sort_order'] ?>">
              <button class="btn btn-sm btn-outline-danger" type="submit" form="delimg<?= (int)$img['id'] ?>" aria-label="Remove image"><i class="bi bi-trash" aria-hidden="true"></i></button></div>
            </figcaption></figure>
          <?php endforeach; ?></div><?php endif; ?>
          <label class="form-label" for="pimgs">Add images</label>
          <input class="form-control<?= invalid('images') ?>" id="pimgs" type="file" name="images[]" multiple accept="<?= e(image_accept()) ?>"><?= field_error('images') ?>
          <div class="form-text">JPG, PNG, WebP, GIF, AVIF or BMP, up to 8 MB each, 12 at a time. Resized and optimised automatically.</div>
        </div>
      </div>
    </div>
    <div class="col-xl-4">
      <div class="kt-card kt-card-body mb-3">
        <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="pp" name="is_published" value="1" <?= $v('is_published', 1) ? 'checked' : '' ?>><label class="form-check-label" for="pp">Published</label></div>
        <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="pf" name="is_featured" value="1" <?= $v('is_featured', 0) ? 'checked' : '' ?>><label class="form-check-label" for="pf">Featured on the home page</label></div>
        <div class="mb-2"><label class="form-label small" for="psv">Related service</label><select class="form-select" id="psv" name="service_id"><option value="">None</option><?php foreach ($services as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$v('service_id') === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['title']) ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label small" for="pcl">Client</label><input class="form-control" id="pcl" name="client_name" value="<?= e($v('client_name')) ?>"></div>
        <div class="mb-2"><label class="form-label small" for="pco">Completed on</label><input class="form-control" id="pco" type="date" name="completed_on" value="<?= e($v('completed_on')) ?>"></div>
        <div class="mb-2"><label class="form-label small" for="pac">Cover colour (when there are no images)</label><input class="form-control form-control-color w-100" id="pac" type="color" name="accent_color" value="<?= e($v('accent_color', '#16789A')) ?>"></div>
        <div class="mb-2"><label class="form-label small" for="pso">Sort order</label><input class="form-control" id="pso" type="number" name="sort_order" value="<?= (int)$v('sort_order', 100) ?>"></div>
        <div><label class="form-label small" for="psl">URL slug</label><input class="form-control" id="psl" name="slug" data-slug-target value="<?= e($p['slug'] ?? '') ?>"></div>
      </div>
      <button class="btn btn-primary w-100" type="submit">Save project</button>
    </div>
  </div>
</form>
<?php foreach ($images as $img): ?><form id="delimg<?= (int)$img['id'] ?>" method="post" action="<?= e(url('/admin/portfolio/image/' . $img['id'] . '/delete')) ?>" data-confirm="Remove this image?"><?= csrf_field() ?></form><?php endforeach; ?>
<?php if ($p): ?><form class="mt-4" method="post" action="<?= e(url('/admin/portfolio/' . $p['id'] . '/delete')) ?>" data-confirm="Delete this project and all its images?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Delete project</button></form><?php endif; ?>
