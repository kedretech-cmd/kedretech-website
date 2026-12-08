<?php $v = fn($k, $d = '') => old($k, $edit[$k] ?? $d); ?>
<div class="kt-admin-head"><div><h1>FAQs</h1><p>Shown on the home page (and marked up for Google).</p></div></div>
<div class="row g-3">
  <div class="col-lg-7"><div class="kt-card">
    <?php if ($items): foreach ($items as $f): ?>
      <div class="kt-card-body border-bottom d-flex gap-3">
        <div class="flex-grow-1"><strong><?= e($f['question']) ?></strong><p class="small text-secondary mb-1"><?= e(excerpt($f['answer'], 160)) ?></p><span class="kt-status kt-status-<?= $f['is_published'] ? 'success' : 'secondary' ?>"><?= $f['is_published'] ? 'Published' : 'Hidden' ?></span> <small class="text-secondary">Order <?= (int)$f['sort_order'] ?></small></div>
        <div class="d-flex flex-column gap-1"><a class="btn btn-sm btn-light" href="<?= e(url('/admin/faqs', ['edit' => $f['id']])) ?>">Edit</a>
          <form method="post" action="<?= e(url('/admin/faqs/' . $f['id'] . '/delete')) ?>" data-confirm="Delete this question?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger w-100" type="submit">Delete</button></form></div>
      </div>
    <?php endforeach; else: ?><div class="kt-card-body"><div class="kt-empty"><i class="bi bi-question-circle" aria-hidden="true"></i>No FAQs yet.</div></div><?php endif; ?>
  </div></div>
  <div class="col-lg-5"><form class="kt-card kt-card-body" method="post" action="<?= e(url('/admin/faqs')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <h2 class="h6 mb-3"><?= $edit ? 'Edit question' : 'Add a question' ?></h2>
    <div class="mb-2"><label class="form-label small" for="fq">Question</label><input class="form-control" id="fq" name="question" required value="<?= e($v('question')) ?>"></div>
    <div class="mb-2"><label class="form-label small" for="fa">Answer</label><textarea class="form-control" id="fa" name="answer" rows="5" required><?= e($v('answer')) ?></textarea></div>
    <div class="mb-2"><label class="form-label small" for="fso">Sort order</label><input class="form-control" id="fso" type="number" name="sort_order" value="<?= (int)$v('sort_order', 100) ?>"></div>
    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="fp" name="is_published" value="1" <?= $v('is_published', 1) ? 'checked' : '' ?>><label class="form-check-label" for="fp">Published</label></div>
    <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Save</button><?php if ($edit): ?><a class="btn btn-light" href="<?= e(url('/admin/faqs')) ?>">Cancel</a><?php endif; ?></div>
  </form></div>
</div>
