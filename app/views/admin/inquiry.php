<?php $phoneOk = $item['phone'] && strlen(intl_phone($item['phone'])) >= 11; ?>
<div class="kt-admin-head kt-compact">
  <div><a class="small text-decoration-none" href="<?= e(url('/admin/inquiries')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Inquiries</a>
    <h1 class="mt-1"><?= e($item['subject']) ?></h1>
    <p class="mb-0 text-secondary small">From <?= e($item['name']) ?> · <?= e(fmt_datetime($item['created_at'])) ?></p></div>
  <span class="kt-status kt-status-<?= ['new' => 'warning', 'read' => 'secondary', 'replied' => 'success', 'archived' => 'secondary'][$item['status']] ?>"><?= e(ucfirst($item['status'])) ?></span>
</div>
<div class="row g-3">
  <div class="col-xl-8">
    <?= partial('chat', ['endpoint' => url('/api/inquiries/' . $item['id'] . '/messages'), 'title' => $item['name'], 'subtitle' => $item['email'] . ($item['phone'] ? ' · ' . $item['phone'] : ''), 'role' => 'staff', 'allowFiles' => false, 'chatId' => 'i' . $item['id']]) ?>
    <p class="small text-secondary mt-2 mb-0"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Your reply appears on <?= e($item['name']) ?>’s private conversation page<?= $account ? ' and in their account dashboard' : '' ?>. Free hosting can’t send e-mail, so also send them the link below.</p>
  </div>
  <div class="col-xl-4">
    <div class="kt-card kt-card-body mb-3" id="share">
      <h2 class="h6 mb-2">Send them the conversation link</h2>
      <?php if ($link): ?>
        <div class="input-group input-group-sm mb-2"><input class="form-control" id="inqLink" value="<?= e($link) ?>" readonly aria-label="Private conversation link"><button class="btn btn-outline-primary" type="button" data-copy="inqLink">Copy</button></div>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach (share_links('Hello ' . $item['name'] . ', we replied to your message “' . excerpt($item['subject'], 60) . '” on ' . site_name() . '. Read and reply here:', $link, $phoneOk ? $item['phone'] : null) as [$l, $ic, $href]): ?>
            <a class="btn btn-sm btn-outline-primary" href="<?= e($href) ?>" target="_blank" rel="noopener"><i class="bi <?= $ic ?> me-1" aria-hidden="true"></i><?= e($l) ?></a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="small text-secondary">This inquiry has no private link yet (it was sent before this feature existed).</p>
        <form method="post" action="<?= e(url('/admin/inquiries/' . $item['id'] . '/link')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-link-45deg me-1" aria-hidden="true"></i>Create conversation link</button></form>
      <?php endif; ?>
    </div>
    <div class="kt-card kt-card-body mb-3">
      <dl class="kt-dl mb-3"><dt>E-mail</dt><dd><?= e($item['email']) ?></dd><dt>Phone</dt><dd><?= e($item['phone'] ?: '—') ?></dd><?php if ($account): ?><dt>Account</dt><dd><a href="<?= e(url('/admin/customers/' . $account['id'])) ?>">View customer</a></dd><?php endif; ?></dl>
      <div class="d-flex flex-wrap gap-2">
        <?php if ($phoneOk): ?><a class="btn btn-sm btn-light" href="tel:+<?= e(intl_phone($item['phone'])) ?>"><i class="bi bi-telephone me-1" aria-hidden="true"></i>Call</a><a class="btn btn-sm btn-light" href="https://wa.me/<?= e(intl_phone($item['phone'])) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1" aria-hidden="true"></i>WhatsApp</a><?php endif; ?>
        <a class="btn btn-sm btn-light" href="mailto:<?= e($item['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $item['subject'])) ?>"><i class="bi bi-envelope me-1" aria-hidden="true"></i>E-mail</a>
      </div>
    </div>
    <form class="kt-card kt-card-body d-flex flex-wrap gap-2" method="post" action="<?= e(url('/admin/inquiries/' . $item['id'])) ?>"><?= csrf_field() ?>
      <button class="btn btn-sm btn-outline-success" name="action" value="replied">Mark replied</button>
      <button class="btn btn-sm btn-outline-secondary" name="action" value="archived">Archive</button>
      <button class="btn btn-sm btn-outline-secondary" name="action" value="new">Mark unread</button>
    </form>
    <form class="mt-2" method="post" action="<?= e(url('/admin/inquiries/' . $item['id'])) ?>" data-confirm="Delete this inquiry and its conversation permanently?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-link text-danger px-0" type="submit">Delete inquiry</button></form>
  </div>
</div>
