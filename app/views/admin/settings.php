<div class="kt-admin-head"><div><h1>Settings</h1><p>Everything here updates the live website immediately.</p></div></div>
<nav class="kt-tabs" aria-label="Settings sections"><?php foreach ($schema as $k => [$label]): ?><a class="<?= $tab === $k ? 'active' : '' ?>" href="<?= e(url('/admin/settings', ['tab' => $k])) ?>"><?= e($label) ?></a><?php endforeach; ?></nav>
<form class="kt-card kt-card-body" style="max-width: 900px" method="post" action="<?= e(url('/admin/settings')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="tab" value="<?= e($tab) ?>">
  <?php foreach ($schema[$tab][1] as $f): [$key, $label, $type] = $f; $help = $f[3] ?? ''; $val = setting($key); $id = 'set_' . $key; ?>
    <div class="mb-4">
      <?php if ($type === 'image'): ?>
        <span class="form-label d-block"><?= e($label) ?></span>
        <?php if ($val): ?><img src="<?= e(media($val)) ?>" alt="" class="border rounded p-1 mb-2 bg-white" style="max-height:<?= $key === 'logo_path' ? '80' : '140' ?>px"><?php endif; ?>
        <input class="form-control<?= invalid($key) ?>" id="<?= $id ?>" type="file" name="<?= e($key) ?>_file" accept="<?= e(image_accept()) ?>" aria-label="Upload <?= e($label) ?>"><?= field_error($key) ?>
        <div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="<?= $id ?>_reset" name="<?= e($key) ?>_reset" value="1"><label class="form-check-label small" for="<?= $id ?>_reset">Restore the original</label></div>
      <?php else: ?>
        <label class="form-label" for="<?= $id ?>"><?= e($label) ?></label>
        <?php if (in_array($type, ['textarea', 'pairs', 'lines'], true)): ?>
          <textarea class="form-control<?= invalid($key) ?><?= $type !== 'textarea' ? ' font-monospace small' : '' ?>" id="<?= $id ?>" name="<?= e($key) ?>" rows="<?= $type === 'textarea' ? 3 : 5 ?>"><?= e($val) ?></textarea>
        <?php else: ?>
          <input class="form-control<?= invalid($key) ?>" id="<?= $id ?>" type="<?= $type === 'url' ? 'url' : ($type === 'email' ? 'email' : 'text') ?>" name="<?= e($key) ?>" value="<?= e($val) ?>">
        <?php endif; ?>
        <?= field_error($key) ?>
      <?php endif; ?>
      <?php if ($help): ?><div class="form-text"><?= e($help) ?></div><?php endif; ?>
    </div>
  <?php endforeach; ?>
  <button class="btn btn-primary" type="submit">Save <?= e(strtolower($schema[$tab][0])) ?> settings</button>
</form>
<?php if ($tab === 'contact'): ?>
<div class="kt-card kt-card-body mt-3" style="max-width: 900px">
  <h2 class="h6">E-mail delivery</h2>
  <p class="small text-secondary mb-2">Driver in app/config.php: <strong><?= e($mailDriver) ?></strong>. Telegram alerts: <strong><?= config('telegram.bot_token') || config('telegram.relay_url') ? 'configured' : 'not configured' ?></strong>. Server settings (SMTP password, Telegram token) stay in app/config.php and are never shown here.</p>
  <form method="post" action="<?= e(url('/admin/settings/test-email')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-primary" type="submit">Send me a test e-mail</button></form>
</div>
<?php endif; ?>
