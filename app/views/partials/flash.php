<?php $flashes = take_flashes(); if ($flashes): ?>
<div class="kt-toasts" role="status" aria-live="polite">
<?php foreach ($flashes as $f):
    $type = in_array($f['type'], ['success', 'danger', 'warning', 'info'], true) ? $f['type'] : 'info';
    $ic = ['success' => 'bi-check-circle-fill', 'danger' => 'bi-exclamation-octagon-fill', 'warning' => 'bi-exclamation-triangle-fill', 'info' => 'bi-info-circle-fill'][$type]; ?>
  <div class="alert alert-<?= $type ?> alert-dismissible shadow-sm mb-0 d-flex gap-2 align-items-start" data-autohide="<?= $type === 'success' ? '6000' : '' ?>">
    <i class="bi <?= $ic ?> mt-1" role="img" aria-label="<?= $type === 'danger' ? 'Error' : ucfirst($type) ?>"></i>
    <div><?= e($f['message']) ?></div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
