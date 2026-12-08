<?php $v = fn($k, $d = '') => old($k, $s[$k] ?? $d); ?>
<div class="kt-admin-head"><div><a class="small text-decoration-none" href="<?= e(url('/admin/services')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Services</a><h1 class="mt-1"><?= $s ? 'Edit ' . e($s['title']) : 'New service' ?></h1></div><?php if ($s): ?><a class="btn btn-light" href="<?= e(url('/services/' . $s['slug'])) ?>" target="_blank" rel="noopener"><i class="bi bi-eye me-1" aria-hidden="true"></i>View on site</a><?php endif; ?></div>
<form method="post" action="<?= e(url('/admin/services/save')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($s['id'] ?? 0) ?>">
  <div class="row g-3">
    <div class="col-xl-8">
      <div class="kt-card kt-card-body mb-3">
        <div class="row g-3">
          <div class="col-md-8"><label class="form-label" for="st">Name</label><input class="form-control<?= invalid('title') ?>" id="st" name="title" required data-slug-source value="<?= e($v('title')) ?>"><?= field_error('title') ?></div>
          <div class="col-md-4"><label class="form-label" for="si">Icon</label><input class="form-control" id="si" name="icon" value="<?= e($v('icon', 'bi-stars')) ?>" pattern="bi-[a-z0-9-]+"><div class="form-text">A <a href="https://icons.getbootstrap.com/" target="_blank" rel="noopener">Bootstrap icon</a> name, e.g. bi-window-stack</div></div>
          <div class="col-12"><label class="form-label" for="ssd">Summary</label><input class="form-control<?= invalid('short_description') ?>" id="ssd" name="short_description" maxlength="300" required value="<?= e($v('short_description')) ?>"><?= field_error('short_description') ?><div class="form-text">One sentence for cards and search results.</div></div>
          <div class="col-12"><label class="form-label" for="sd">Full description</label><textarea class="form-control<?= invalid('description') ?>" id="sd" name="description" rows="7" required><?= e($v('description')) ?></textarea><?= field_error('description') ?><div class="form-text">Leave an empty line between paragraphs.</div></div>
          <div class="col-md-6"><label class="form-label" for="sb">Benefits</label><textarea class="form-control" id="sb" name="benefits" rows="6"><?= e($v('benefits')) ?></textarea><div class="form-text">One per line.</div></div>
          <div class="col-md-6"><label class="form-label" for="sf">What’s included</label><textarea class="form-control" id="sf" name="features" rows="6"><?= e($v('features')) ?></textarea><div class="form-text">One per line.</div></div>
        </div>
      </div>
      <div class="kt-card kt-card-body">
        <h2 class="h6">Search engines</h2>
        <div class="mb-2"><label class="form-label small" for="sst">SEO title <span id="sstc" class="text-secondary fw-normal"></span></label><input class="form-control" id="sst" name="seo_title" maxlength="160" data-count="sstc" data-count-max="60" value="<?= e($v('seo_title')) ?>" placeholder="Defaults to the name"></div>
        <div><label class="form-label small" for="ssdd">SEO description <span id="ssdc" class="text-secondary fw-normal"></span></label><textarea class="form-control" id="ssdd" name="seo_description" rows="2" maxlength="300" data-count="ssdc" data-count-max="160" placeholder="Defaults to the summary"><?= e($v('seo_description')) ?></textarea></div>
      </div>
    </div>
    <div class="col-xl-4">
      <div class="kt-card kt-card-body mb-3">
        <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="sp" name="is_published" value="1" <?= $v('is_published', 1) ? 'checked' : '' ?>><label class="form-check-label" for="sp">Published</label></div>
        <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="sfe" name="is_featured" value="1" <?= $v('is_featured', 0) ? 'checked' : '' ?>><label class="form-check-label" for="sfe">Featured</label></div>
        <div class="mb-2"><label class="form-label small" for="spf">Starting price (<?= e(setting('currency', 'ETB')) ?>)</label><input class="form-control<?= invalid('price_from') ?>" id="spf" name="price_from" inputmode="decimal" value="<?= e($v('price_from')) ?>" placeholder="Empty = request a quote"><?= field_error('price_from') ?><div class="form-text">Shown as “Starting from …” on the service card and page.</div></div>
        <div class="mb-2"><label class="form-label small" for="spn">Price note</label><input class="form-control" id="spn" name="price_note" maxlength="80" value="<?= e($v('price_note', 'Request a quote')) ?>"></div>
        <div class="mb-2"><label class="form-label small" for="sdt">Typical timeline</label><input class="form-control" id="sdt" name="delivery_time" maxlength="60" value="<?= e($v('delivery_time')) ?>" placeholder="e.g. 2–4 weeks"></div>
        <div class="mb-2"><label class="form-label small" for="sso">Sort order</label><input class="form-control" id="sso" type="number" name="sort_order" value="<?= (int)$v('sort_order', 100) ?>"></div>
        <div><label class="form-label small" for="ssl">URL slug</label><input class="form-control" id="ssl" name="slug" data-slug-target value="<?= e($s['slug'] ?? '') ?>"></div>
      </div>
      <div class="kt-card kt-card-body mb-3">
        <label class="form-label" for="simg">Image</label>
        <?php if (!empty($s['image_path'])): ?><img class="img-fluid rounded mb-2 border" src="<?= e(media($s['image_path'])) ?>" alt=""><div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="srm" name="remove_image" value="1"><label class="form-check-label small" for="srm">Remove image</label></div><?php endif; ?>
        <input class="form-control<?= invalid('image') ?>" id="simg" type="file" name="image" accept="<?= e(image_accept()) ?>"><?= field_error('image') ?><div class="form-text">Optional. Resized and converted to WebP automatically.</div>
      </div>
      <button class="btn btn-primary w-100" type="submit">Save service</button>
    </div>
  </div>
</form>
<?php if ($s): ?>
<form class="mt-4" method="post" action="<?= e(url('/admin/services/' . $s['id'] . '/delete')) ?>" data-confirm="Delete this service? Existing orders keep its name."><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Delete service</button></form>
<?php endif; ?>
