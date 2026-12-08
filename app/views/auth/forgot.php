<div class="kt-panel">
  <h1 class="h3 mb-1">Reset your password</h1>
  <p class="text-secondary mb-4">Enter the e-mail you signed up with and we’ll send you a link to choose a new password.</p>
  <form method="post" action="<?= e(url('/forgot-password')) ?>" data-validate>
    <?= csrf_field() ?>
    <div class="mb-4">
      <label class="form-label" for="f-email">E-mail</label>
      <input class="form-control" id="f-email" type="email" name="email" required autocomplete="email" data-error="f-email-err">
      <div class="kt-field-error" id="f-email-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> Enter an e-mail address in the format you@example.com.</div>
    </div>
    <button class="btn btn-primary w-100" type="submit">Send reset link</button>
  </form>
  <p class="small text-secondary mt-4 mb-0">No e-mail arriving? Check spam, or contact us on Telegram (@<?= e(setting('contact_telegram')) ?>) and we can send you a secure reset link directly.</p>
  <p class="text-center mt-3 mb-0"><a href="<?= e(url('/login')) ?>">Back to sign in</a></p>
</div>
