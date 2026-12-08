<div class="kt-panel">
  <h1 class="h3 mb-1">Create the first administrator</h1>
  <?php if (!$ok): ?>
    <div class="alert alert-warning mt-3 mb-0"><?= e($msg) ?></div>
  <?php else: ?>
    <p class="text-secondary mb-4">This page works only once, while no administrator exists. You need the <code>setup_token</code> from <code>app/config.php</code>.</p>
    <form method="post" action="<?= e(url('/setup')) ?>" data-validate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="s-token">Setup token</label><input class="form-control<?= invalid('setup_token') ?>" id="s-token" type="password" name="setup_token" required autocomplete="off"><?= field_error('setup_token') ?></div>
      <div class="mb-3"><label class="form-label" for="s-name">Your name</label><input class="form-control<?= invalid('name') ?>" id="s-name" name="name" required autocomplete="name" value="<?= e(old('name')) ?>"><?= field_error('name') ?></div>
      <div class="mb-3"><label class="form-label" for="s-email">E-mail</label><input class="form-control<?= invalid('email') ?>" id="s-email" type="email" name="email" required autocomplete="username" value="<?= e(old('email')) ?>"><?= field_error('email') ?></div>
      <div class="mb-4"><label class="form-label" for="s-pass">Password</label><span class="form-text d-block mb-1">At least 12 characters with letters and numbers.</span><input class="form-control<?= invalid('password') ?>" id="s-pass" type="password" name="password" required minlength="12" autocomplete="new-password"><?= field_error('password') ?></div>
      <button class="btn btn-primary w-100" type="submit">Create administrator</button>
    </form>
  <?php endif; ?>
</div>
