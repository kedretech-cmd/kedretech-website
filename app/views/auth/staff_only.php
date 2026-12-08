<div class="kt-panel">
  <h1 class="h3 mb-2"><i class="bi bi-shield-lock text-primary me-1" aria-hidden="true"></i>This is the staff area</h1>
  <p class="text-secondary">You’re signed in as <strong><?= e($u['name']) ?></strong> (<?= e($u['email']) ?>), which is a <strong>customer account</strong>. Customer accounts can’t open the admin dashboard.</p>
  <p class="text-secondary mb-4">If you’re the owner or a team member, sign out and sign in with your <strong>staff or administrator</strong> e-mail.</p>
  <form method="post" action="<?= e(url('/logout')) ?>" class="mb-2">
    <?= csrf_field() ?><input type="hidden" name="next" value="admin">
    <button class="btn btn-primary w-100 btn-lg" type="submit"><i class="bi bi-arrow-left-right me-1" aria-hidden="true"></i>Sign out and use a staff account</button>
  </form>
  <a class="btn btn-outline-primary w-100" href="<?= e(url('/account')) ?>">Go to my customer dashboard</a>
  <p class="small text-secondary mt-4 mb-0">Forgot the administrator password? Use <a href="<?= e(url('/forgot-password')) ?>">Reset password</a> with the administrator e-mail, or ask another administrator for a reset link.</p>
</div>
