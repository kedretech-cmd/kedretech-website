<div class="kt-admin-head">
  <div><a class="small text-decoration-none" href="<?= e(url('/admin/customers')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Customers</a><h1 class="mt-1"><?= e($c['name']) ?></h1><p>Customer since <?= e(fmt_date($c['created_at'])) ?> · last sign-in <?= e($c['last_login_at'] ? time_ago($c['last_login_at']) : 'never') ?></p></div>
  <span class="kt-status kt-status-<?= $c['status'] === 'active' ? 'success' : 'danger' ?>"><?= e(ucfirst($c['status'])) ?></span>
</div>
<?php if ($resetLink): ?>
  <div class="alert alert-warning"><strong>One-time password reset link</strong> (valid 24 hours — share privately):
    <div class="input-group mt-2"><input class="form-control" id="resetLink" value="<?= e($resetLink) ?>" readonly><button class="btn btn-outline-primary" type="button" data-copy="resetLink">Copy</button></div></div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-xl-5">
    <div class="kt-card mb-3">
      <div class="kt-card-head"><h2>Profile</h2></div>
      <div class="kt-card-body">
        <?php if (can('customers.manage')): ?>
        <form method="post" action="<?= e(url('/admin/customers/' . $c['id'])) ?>">
          <?= csrf_field() ?>
          <div class="mb-2"><label class="form-label small" for="cn">Name</label><input class="form-control<?= invalid('name') ?>" id="cn" name="name" value="<?= e(old('name', $c['name'])) ?>" required><?= field_error('name') ?></div>
          <div class="mb-2"><label class="form-label small" for="ce">E-mail</label><input class="form-control<?= invalid('email') ?>" id="ce" type="email" name="email" value="<?= e(old('email', $c['email'])) ?>" required><?= field_error('email') ?></div>
          <div class="row g-2 mb-2"><div class="col-6"><label class="form-label small" for="cp">Phone</label><input class="form-control<?= invalid('phone') ?>" id="cp" name="phone" value="<?= e(old('phone', (string)$c['phone'])) ?>"><?= field_error('phone') ?></div><div class="col-6"><label class="form-label small" for="ct">Telegram</label><input class="form-control<?= invalid('telegram') ?>" id="ct" name="telegram" value="<?= e(old('telegram', (string)$c['telegram'])) ?>"><?= field_error('telegram') ?></div></div>
          <div class="mb-3"><label class="form-label small" for="cc">Company</label><input class="form-control" id="cc" name="company" value="<?= e(old('company', (string)$c['company'])) ?>"></div>
          <button class="btn btn-primary btn-sm" type="submit">Save</button>
        </form>
        <?php else: ?>
        <dl class="kt-dl"><dt>E-mail</dt><dd><?= e($c['email']) ?></dd><dt>Phone</dt><dd><?= e($c['phone'] ?: '—') ?></dd><dt>Telegram</dt><dd><?= $c['telegram'] ? '@' . e($c['telegram']) : '—' ?></dd><dt>Company</dt><dd><?= e($c['company'] ?: '—') ?></dd></dl>
        <?php endif; ?>
        <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top">
          <?php if ($c['phone']): ?><a class="btn btn-sm btn-light" href="tel:+<?= e(intl_phone($c['phone'])) ?>"><i class="bi bi-telephone me-1" aria-hidden="true"></i>Call</a><a class="btn btn-sm btn-light" href="https://wa.me/<?= e(intl_phone($c['phone'])) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1" aria-hidden="true"></i>WhatsApp</a><?php endif; ?>
          <?php if ($c['telegram']): ?><a class="btn btn-sm btn-light" href="https://t.me/<?= e($c['telegram']) ?>" target="_blank" rel="noopener"><i class="bi bi-telegram me-1" aria-hidden="true"></i>Telegram</a><?php endif; ?>
          <a class="btn btn-sm btn-light" href="mailto:<?= e($c['email']) ?>"><i class="bi bi-envelope me-1" aria-hidden="true"></i>E-mail</a>
        </div>
      </div>
    </div>
    <?php if (can('customers.manage')): ?>
    <div class="kt-card">
      <div class="kt-card-head"><h2>Account</h2></div>
      <div class="kt-card-body d-flex flex-wrap gap-2">
        <form method="post" action="<?= e(url('/admin/customers/' . $c['id'] . '/reset-link')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-key me-1" aria-hidden="true"></i>Create password reset link</button></form>
        <form method="post" action="<?= e(url('/admin/customers/' . $c['id'] . '/status')) ?>" data-confirm="<?= $c['status'] === 'active' ? 'Suspend this customer? They will not be able to sign in.' : 'Reactivate this customer?' ?>"><?= csrf_field() ?><button class="btn btn-sm <?= $c['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>" type="submit"><?= $c['status'] === 'active' ? 'Suspend account' : 'Reactivate account' ?></button></form>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <div class="col-xl-7">
    <div class="kt-card">
      <div class="kt-card-head"><h2>Orders & conversations (<?= count($orders) ?>)</h2></div>
      <?php if ($orders): ?>
      <div class="table-responsive"><table class="table kt-table kt-table-stack">
        <thead><tr><th>Order</th><th>Status</th><th>Messages</th><th>Placed</th><th></th></tr></thead>
        <tbody><?php foreach ($orders as $o): ?><tr>
          <td class="kt-td-main"><a class="kt-row-link" href="<?= e(url('/admin/orders/' . $o['id'])) ?>"><?= e($o['order_number']) ?></a><div class="small text-secondary"><?= e($o['project_title']) ?><?= $o['user_id'] ? '' : ' · placed as guest' ?></div></td>
          <td data-label="Status"><?= status_badge($o['status'], true) ?></td><td data-label="Messages"><?= (int)$o['msgs'] ?></td><td data-label="Placed"><?= e(fmt_date($o['created_at'])) ?></td>
          <td data-label=""><?php if (can('messages.manage') && $o['conversation_id']): ?><a class="btn btn-sm btn-light" href="<?= e(url('/admin/inbox/' . $o['conversation_id'])) ?>">Conversation</a><?php endif; ?></td>
        </tr><?php endforeach; ?></tbody>
      </table></div>
      <?php else: ?><div class="kt-card-body text-secondary">No orders yet.</div><?php endif; ?>
    </div>
  </div>
</div>
