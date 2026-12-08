<?php $err = errors(); ?>
<div class="kt-panel mb-4">
  <h2 class="h5 mb-3">Personal information</h2>
  <form method="post" action="<?= e(url('/account/profile')) ?>" data-validate>
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label" for="p-name">Full name</label><input class="form-control<?= invalid('name') ?>" id="p-name" name="name" required minlength="2" autocomplete="name" value="<?= e(old('name', $u['name'])) ?>"><?= field_error('name') ?></div>
      <div class="col-md-6"><label class="form-label" for="p-email">E-mail</label><input class="form-control<?= invalid('email') ?>" id="p-email" type="email" name="email" required autocomplete="email" value="<?= e(old('email', $u['email'])) ?>"><?= field_error('email') ?></div>
      <div class="col-md-6"><label class="form-label" for="p-phone">Phone</label><input class="form-control<?= invalid('phone') ?>" id="p-phone" type="tel" name="phone" autocomplete="tel" value="<?= e(old('phone', (string)$u['phone'])) ?>"><?= field_error('phone') ?></div>
      <div class="col-md-6"><label class="form-label" for="p-tg">Telegram username</label><div class="input-group"><span class="input-group-text">@</span><input class="form-control<?= invalid('telegram') ?>" id="p-tg" name="telegram" value="<?= e(old('telegram', (string)$u['telegram'])) ?>"></div><?= field_error('telegram') ?></div>
      <div class="col-md-6"><label class="form-label" for="p-company">Company <span class="text-secondary fw-normal">(optional)</span></label><input class="form-control" id="p-company" name="company" autocomplete="organization" value="<?= e(old('company', (string)$u['company'])) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="p-cur">Current password <span class="text-secondary fw-normal">(only to change e-mail)</span></label><input class="form-control<?= invalid('current_password') ?>" id="p-cur" type="password" name="current_password" autocomplete="current-password"><?= field_error('current_password') ?></div>
    </div>
    <button class="btn btn-primary mt-4" type="submit">Save changes</button>
  </form>
</div>

<div class="kt-panel mb-4" id="password">
  <h2 class="h5 mb-3">Change password</h2>
  <form method="post" action="<?= e(url('/account/password')) ?>" data-validate>
    <?= csrf_field() ?>
    <input type="text" name="username" value="<?= e($u['email']) ?>" autocomplete="username" hidden>
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label" for="pw-cur">Current password</label><input class="form-control<?= invalid('pw_current') ?>" id="pw-cur" type="password" name="current_password" required autocomplete="current-password"><?= field_error('pw_current') ?></div>
      <div class="col-md-4"><label class="form-label" for="pw-new">New password</label><input class="form-control<?= invalid('pw_new') ?>" id="pw-new" type="password" name="password" required minlength="8" autocomplete="new-password"><?= field_error('pw_new') ?></div>
      <div class="col-md-4"><label class="form-label" for="pw-new2">Repeat new password</label><input class="form-control<?= invalid('pw_confirm') ?>" id="pw-new2" type="password" name="password_confirm" required autocomplete="new-password"><?= field_error('pw_confirm') ?></div>
    </div>
    <p class="small text-secondary mt-2 mb-0">At least 8 characters, with letters and numbers. Other devices are signed out.</p>
    <button class="btn btn-primary mt-3" type="submit">Change password</button>
  </form>
</div>

<?php if ((int)$u['is_staff'] !== 1): ?>
<div class="kt-panel border-danger-subtle" id="delete">
  <h2 class="h5 text-danger mb-2">Delete account</h2>
  <p class="text-secondary small">Your login and profile are deleted permanently. Your order records stay with us for accounting and can no longer be opened from an account. This can’t be undone.</p>
  <?php if (isset($err['delete'])): ?><div class="alert alert-danger small py-2"><?= e($err['delete']) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('/account/delete')) ?>" data-confirm="Delete your account permanently?" class="row g-2 align-items-end">
    <?= csrf_field() ?>
    <div class="col-md-5"><label class="form-label small" for="d-pass">Your password</label><input class="form-control" id="d-pass" type="password" name="current_password" required autocomplete="current-password"></div>
    <div class="col-md-4"><label class="form-label small" for="d-confirm">Type DELETE</label><input class="form-control" id="d-confirm" name="confirm" required pattern="DELETE" autocomplete="off"></div>
    <div class="col-md-3"><button class="btn btn-outline-danger w-100" type="submit">Delete account</button></div>
  </form>
</div>
<?php endif; ?>
