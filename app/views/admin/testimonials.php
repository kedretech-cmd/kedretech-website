<?php $v = fn($k, $d = '') => old($k, $edit[$k] ?? $d); ?>
<div class="kt-admin-head"><div><h1>Testimonials</h1><p>Only publish real client feedback you have permission to share. The home page section is hidden while none are published.</p></div></div>
<div class="row g-3">
  <div class="col-lg-7"><div class="kt-card">
    <?php if ($items): foreach ($items as $t): ?>
      <div class="kt-card-body border-bottom d-flex gap-3">
        <span class="kt-avatar"><?= e(initials($t['name'])) ?></span>
        <div class="flex-grow-1"><strong><?= e($t['name']) ?></strong> <span class="text-secondary small"><?= e($t['role_company']) ?></span><div class="kt-stars small"><?= str_repeat('★', (int)$t['rating']) ?></div><p class="small mb-2">“<?= e($t['quote']) ?>”</p>
          <span class="kt-status kt-status-<?= $t['is_published'] ? 'success' : 'secondary' ?>"><?= $t['is_published'] ? 'Published' : 'Hidden' ?></span></div>
        <div class="d-flex flex-column gap-1"><a class="btn btn-sm btn-light" href="<?= e(url('/admin/testimonials', ['edit' => $t['id']])) ?>">Edit</a>
          <form method="post" action="<?= e(url('/admin/testimonials/' . $t['id'] . '/delete')) ?>" data-confirm="Delete this testimonial?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger w-100" type="submit">Delete</button></form></div>
      </div>
    <?php endforeach; else: ?><div class="kt-card-body"><div class="kt-empty"><i class="bi bi-chat-quote" aria-hidden="true"></i>No testimonials yet. Ask a happy client for a sentence or two and add it here.</div></div><?php endif; ?>
  </div></div>
  <div class="col-lg-5"><form class="kt-card kt-card-body" method="post" action="<?= e(url('/admin/testimonials')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <h2 class="h6 mb-3"><?= $edit ? 'Edit testimonial' : 'Add a testimonial' ?></h2>
    <div class="mb-2"><label class="form-label small" for="tn">Client name</label><input class="form-control" id="tn" name="name" required value="<?= e($v('name')) ?>"></div>
    <div class="mb-2"><label class="form-label small" for="tr">Role and company</label><input class="form-control" id="tr" name="role_company" value="<?= e($v('role_company')) ?>" placeholder="Owner, Habesha Bites"></div>
    <div class="mb-2"><label class="form-label small" for="tq">Their words</label><textarea class="form-control" id="tq" name="quote" rows="4" required><?= e($v('quote')) ?></textarea></div>
    <div class="row g-2 mb-2"><div class="col-6"><label class="form-label small" for="tra">Rating</label><select class="form-select" id="tra" name="rating"><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= (int)$v('rating', 5) === $i ? 'selected' : '' ?>><?= $i ?> star<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?></select></div><div class="col-6"><label class="form-label small" for="tso">Sort order</label><input class="form-control" id="tso" type="number" name="sort_order" value="<?= (int)$v('sort_order', 10) ?>"></div></div>
    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="tp" name="is_published" value="1" <?= $v('is_published', 1) ? 'checked' : '' ?>><label class="form-check-label" for="tp">Published</label></div>
    <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Save</button><?php if ($edit): ?><a class="btn btn-light" href="<?= e(url('/admin/testimonials')) ?>">Cancel</a><?php endif; ?></div>
  </form></div>
</div>
