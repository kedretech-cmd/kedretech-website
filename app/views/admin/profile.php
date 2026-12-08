<div class="kt-admin-head"><div><h1>My profile</h1><p><?= e($u['email']) ?> · <?= e($u['role_label']) ?></p></div></div>
<div class="row g-3" style="max-width: 980px">
  <div class="col-lg-6"><form class="kt-card kt-card-body h-100" method="post" action="<?= e(url('/admin/profile')) ?>"><?= csrf_field() ?>
    <h2 class="h6 mb-3">Details</h2>
    <div class="mb-2"><label class="form-label small" for="an">Name</label><input class="form-control<?= invalid('name') ?>" id="an" name="name" required value="<?= e($u['name']) ?>"><?= field_error('name') ?></div>
    <div class="mb-3"><label class="form-label small" for="ap">Phone</label><input class="form-control<?= invalid('phone') ?>" id="ap" name="phone" value="<?= e((string)$u['phone']) ?>"><?= field_error('phone') ?></div>
    <p class="small text-secondary">To change your e-mail or role, ask an administrator (Staff accounts).</p>
    <button class="btn btn-primary" type="submit">Save</button>
  </form></div>
  <div class="col-lg-6" id="password"><form class="kt-card kt-card-body h-100" method="post" action="<?= e(url('/account/password')) ?>"><?= csrf_field() ?>
    <h2 class="h6 mb-3">Change password</h2>
    <input type="text" name="username" value="<?= e($u['email']) ?>" autocomplete="username" hidden>
    <div class="mb-2"><label class="form-label small" for="pc">Current password</label><input class="form-control<?= invalid('pw_current') ?>" id="pc" type="password" name="current_password" required autocomplete="current-password"><?= field_error('pw_current') ?></div>
    <div class="mb-2"><label class="form-label small" for="pn">New password</label><input class="form-control<?= invalid('pw_new') ?>" id="pn" type="password" name="password" required minlength="8" autocomplete="new-password"><?= field_error('pw_new') ?></div>
    <div class="mb-3"><label class="form-label small" for="pn2">Repeat new password</label><input class="form-control<?= invalid('pw_confirm') ?>" id="pn2" type="password" name="password_confirm" required autocomplete="new-password"><?= field_error('pw_confirm') ?></div>
    <button class="btn btn-primary" type="submit">Change password</button>
  </form></div>
</div>
