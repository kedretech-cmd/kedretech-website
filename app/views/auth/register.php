<div class="kt-panel">
  <h1 class="h3 mb-1">Create your account</h1>
  <p class="text-secondary mb-4">Place orders, follow progress and talk to our team in one place.</p>
  <?php require APP . '/views/partials/google_button.php'; ?>
  <form method="post" action="<?= e(url('/register')) ?>" data-validate>
    <?= csrf_field() ?><?= honeypot_field() ?>
    <div class="mb-3">
      <label class="form-label kt-required" for="r-name">Full name</label>
      <input class="form-control<?= invalid('name') ?>" id="r-name" name="name" required minlength="2" maxlength="120" autocomplete="name" value="<?= e(old('name')) ?>" data-error="r-name-err">
      <div class="kt-field-error" id="r-name-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> Enter your full name.</div><?= field_error('name') ?>
    </div>
    <div class="mb-3">
      <label class="form-label kt-required" for="r-email">E-mail</label>
      <input class="form-control<?= invalid('email') ?>" id="r-email" type="email" name="email" required maxlength="180" autocomplete="email" value="<?= e(old('email')) ?>" data-error="r-email-err">
      <div class="kt-field-error" id="r-email-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> Enter an e-mail address in the format you@example.com.</div><?= field_error('email') ?>
    </div>
    <div class="mb-3">
      <label class="form-label" for="r-phone">Phone <span class="text-secondary fw-normal">(optional)</span></label>
      <input class="form-control<?= invalid('phone') ?>" id="r-phone" type="tel" name="phone" maxlength="40" autocomplete="tel" pattern="\+?[0-9 ()\-]{7,20}" value="<?= e(old('phone')) ?>" data-error="r-phone-err">
      <div class="kt-field-error" id="r-phone-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> Use digits, for example 0912345678.</div><?= field_error('phone') ?>
    </div>
    <div class="mb-3">
      <label class="form-label kt-required" for="r-pass">Password</label>
      <span class="form-text d-block mb-1" id="r-pass-hint">At least 8 characters, with letters and numbers.</span>
      <input class="form-control<?= invalid('password') ?>" id="r-pass" type="password" name="password" required minlength="8" pattern="(?=.*[A-Za-z])(?=.*\d).{8,}" autocomplete="new-password" aria-describedby="r-pass-hint" data-error="r-pass-err">
      <div class="kt-field-error" id="r-pass-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> The password doesn’t meet the rule above.</div><?= field_error('password') ?>
    </div>
    <div class="form-check mb-4">
      <input class="form-check-input<?= invalid('agree') ?>" type="checkbox" id="r-agree" name="agree" value="1" required data-error="r-agree-err">
      <label class="form-check-label" for="r-agree">I accept the <a href="<?= e(url('/privacy')) ?>" target="_blank">privacy policy</a>.</label>
      <div class="kt-field-error" id="r-agree-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> Please accept to continue.</div><?= field_error('agree') ?>
    </div>
    <button class="btn btn-primary w-100 btn-lg" type="submit" data-busy="Creating your account…">Create account</button>
  </form>
  <p class="text-center mt-4 mb-0">Already have an account? <a href="<?= e(url('/login')) ?>">Sign in</a></p>
</div>
