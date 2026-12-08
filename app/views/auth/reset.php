<div class="kt-panel">
  <h1 class="h3 mb-1">Choose a new password</h1>
  <?php if (!$reset): ?>
    <p class="text-secondary">This link has expired or was already used.</p>
    <a class="btn btn-primary" href="<?= e(url('/forgot-password')) ?>">Request a new link</a>
  <?php else: ?>
    <p class="text-secondary mb-4">For <?= e($reset['email']) ?></p>
    <form method="post" action="<?= e(url('/reset-password/' . $token)) ?>" data-validate>
      <?= csrf_field() ?>
      <input type="text" name="username" value="<?= e($reset['email']) ?>" autocomplete="username" hidden>
      <div class="mb-3">
        <label class="form-label" for="n-pass">New password</label>
        <span class="form-text d-block mb-1" id="n-pass-hint">At least 8 characters, with letters and numbers.</span>
        <input class="form-control<?= invalid('password') ?>" id="n-pass" type="password" name="password" required minlength="8" pattern="(?=.*[A-Za-z])(?=.*\d).{8,}" autocomplete="new-password" aria-describedby="n-pass-hint" data-error="n-pass-err">
        <div class="kt-field-error" id="n-pass-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> The password doesn’t meet the rule above.</div><?= field_error('password') ?>
      </div>
      <div class="mb-4">
        <label class="form-label" for="n-pass2">Repeat new password</label>
        <input class="form-control<?= invalid('password_confirm') ?>" id="n-pass2" type="password" name="password_confirm" required autocomplete="new-password">
        <?= field_error('password_confirm') ?>
      </div>
      <button class="btn btn-primary w-100" type="submit">Save new password</button>
    </form>
  <?php endif; ?>
</div>
