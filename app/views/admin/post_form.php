<?php $p = $post; $v = fn($k, $d = '') => old($k, $p[$k] ?? $d); $pubVal = $p && $p['published_at'] ? date('Y-m-d\TH:i', strtotime($p['published_at'])) : ''; ?>
<div class="kt-admin-head"><div><a class="small text-decoration-none" href="<?= e(url('/admin/blog')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Blog</a><h1 class="mt-1"><?= $p ? 'Edit article' : 'New article' ?></h1></div><?php if ($p): ?><a class="btn btn-light" href="<?= e(url('/blog/' . $p['slug'])) ?>" target="_blank" rel="noopener"><i class="bi bi-eye me-1" aria-hidden="true"></i><?= $p['status'] === 'published' ? 'View' : 'Preview' ?></a><?php endif; ?></div>
<form method="post" action="<?= e(url('/admin/blog/save')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($p['id'] ?? 0) ?>">
  <div class="row g-3">
    <div class="col-xl-8">
      <div class="kt-card kt-card-body mb-3">
        <div class="mb-3"><label class="form-label" for="bt">Title</label><input class="form-control form-control-lg<?= invalid('title') ?>" id="bt" name="title" required data-slug-source value="<?= e($v('title')) ?>"><?= field_error('title') ?></div>
        <div class="mb-3"><label class="form-label" for="be">Summary</label><textarea class="form-control<?= invalid('excerpt') ?>" id="be" name="excerpt" rows="2" maxlength="500" required><?= e($v('excerpt')) ?></textarea><?= field_error('excerpt') ?></div>
        <div><label class="form-label" for="bc">Article</label><textarea class="form-control font-monospace<?= invalid('content') ?>" id="bc" name="content" rows="22" required><?= e($v('content')) ?></textarea><?= field_error('content') ?>
          <div class="kt-md-help mt-1">Formatting: <code>## Heading</code> · <code>### Subheading</code> · <code>**bold**</code> · <code>*italic*</code> · <code>- list</code> · <code>1. numbered</code> · <code>&gt; quote</code> · <code>[link](https://…)</code> · <code>```code```</code>. Read time is calculated automatically.</div></div>
      </div>
      <div class="kt-card kt-card-body mb-3">
        <label class="form-label" for="blinks"><i class="bi bi-link-45deg" aria-hidden="true"></i> More info links</label>
        <textarea class="form-control font-monospace small<?= invalid('links') ?>" id="blinks" name="links" rows="4" placeholder="Our ERP Solutions | /services/erp-solutions&#10;Official guide | https://example.com/guide"><?= e($v('links')) ?></textarea><?= field_error('links') ?>
        <div class="form-text">Shown as a “More info” list at the end of the article. One per line: <code>Label | link</code>. Web links open in a new tab; links starting with <code>/</code> go to pages on this site.</div>
      </div>
      <div class="kt-card kt-card-body">
        <h2 class="h6">Search engines</h2>
        <div class="mb-2"><label class="form-label small" for="bst">SEO title <span id="bstc" class="text-secondary fw-normal"></span></label><input class="form-control" id="bst" name="seo_title" maxlength="160" data-count="bstc" data-count-max="60" value="<?= e($v('seo_title')) ?>" placeholder="Defaults to the title"></div>
        <div><label class="form-label small" for="bsd">SEO description <span id="bsdc" class="text-secondary fw-normal"></span></label><textarea class="form-control" id="bsd" name="seo_description" rows="2" maxlength="300" data-count="bsdc" data-count-max="160" placeholder="Defaults to the summary"><?= e($v('seo_description')) ?></textarea></div>
      </div>
    </div>
    <div class="col-xl-4">
      <div class="kt-card kt-card-body mb-3">
        <div class="mb-2"><label class="form-label small" for="bs">Status</label><select class="form-select" id="bs" name="status"><option value="draft">Draft</option><option value="published" <?= $v('status') === 'published' ? 'selected' : '' ?>>Published</option></select></div>
        <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="bfeat" name="is_featured" value="1" <?= $v('is_featured', 0) ? 'checked' : '' ?>><label class="form-check-label" for="bfeat">Featured on the home page</label></div>
        <div class="mb-2"><label class="form-label small" for="bp">Publish date</label><input class="form-control" id="bp" type="datetime-local" name="published_at" value="<?= e($pubVal) ?>"><div class="form-text">Leave empty for now. A future date schedules the article.</div></div>
        <div class="mb-2"><label class="form-label small" for="bcat">Category</label><select class="form-select" id="bcat" name="category_id"><option value="">None</option><?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$v('category_id') === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label small" for="btags">Tags</label><input class="form-control" id="btags" name="tags" list="taglist" value="<?= e(old('tags', $tags)) ?>" placeholder="PHP, Security"><datalist id="taglist"><?php foreach ($allTags as $t): ?><option value="<?= e($t) ?>"><?php endforeach; ?></datalist><div class="form-text">Comma separated. New tags are created automatically.</div></div>
        <div><label class="form-label small" for="bsl">URL slug</label><input class="form-control" id="bsl" name="slug" data-slug-target value="<?= e($p['slug'] ?? '') ?>"></div>
      </div>
      <div class="kt-card kt-card-body mb-3">
        <label class="form-label" for="bimg">Featured image</label>
        <?php if (!empty($p['featured_image'])): ?><img class="img-fluid rounded mb-2 border" src="<?= e(media($p['featured_image'])) ?>" alt=""><div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="brm" name="remove_image" value="1"><label class="form-check-label small" for="brm">Remove image</label></div><?php endif; ?>
        <input class="form-control<?= invalid('featured_image') ?>" id="bimg" type="file" name="featured_image" accept="<?= e(image_accept()) ?>"><?= field_error('featured_image') ?>
        <div class="form-text">Shown as the thumbnail on the home page and blog. 1600 × 900 px works best.</div>
        <label class="form-label small mt-2" for="balt">Image description (alt text)</label><input class="form-control" id="balt" name="image_alt" value="<?= e($v('image_alt')) ?>">
      </div>
      <button class="btn btn-primary w-100" type="submit">Save article</button>
    </div>
  </div>
</form>
<?php if ($p): ?><form class="mt-4" method="post" action="<?= e(url('/admin/blog/' . $p['id'] . '/delete')) ?>" data-confirm="Delete this article permanently?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Delete article</button></form><?php endif; ?>
