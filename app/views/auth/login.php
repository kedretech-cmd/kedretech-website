<div class="kt-panel">
  <h1 class="h3 mb-1"><?= $admin ? 'Staff sign in' : 'Sign in' ?></h1>
  <p class="text-secondary mb-4"><?= $admin ? 'Administrators and staff only.' : 'Follow your orders and message our team.' ?></p>
  <?php if (!empty($needsSetup)): ?><div class="alert alert-info small">No administrator exists yet. <a href="<?= e(url('/setup')) ?>">Create the first administrator</a>.</div><?php endif; ?>
  <?php if (!$admin) require APP . '/views/partials/google_button.php'; ?>
  <form method="post" action="<?= e(url($admin ? '/admin/login' : '/login')) ?>" data-validate>
    <?= csrf_field() ?>
    <div class="mb-3">
      <label class="form-label" for="l-email">E-mail</label>
      <input class="form-control" id="l-email" type="email" name="email" required autocomplete="username" value="<?= e(old('email')) ?>" autofocus data-error="l-email-err">
      <div class="kt-field-error" id="l-email-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> Enter your e-mail address.</div>
    </div>
    <div class="mb-3">
      <div class="d-flex justify-content-between"><label class="form-label" for="l-pass">Password</label><a class="small" href="<?= e(url('/forgot-password')) ?>">Forgot password?</a></div>
      <input class="form-control" id="l-pass" type="password" name="password" required autocomplete="current-password" data-error="l-pass-err">
      <div class="kt-field-error" id="l-pass-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> Enter your password.</div>
    </div>
    <button class="btn btn-primary w-100 btn-lg" type="submit" data-busy="Signing in…">Sign in</button>
  </form>
  <?php if (!$admin): ?><p class="text-center mt-4 mb-0">New here? <a href="<?= e(url('/register')) ?>">Create an account</a></p><?php endif; ?>
</div>
