<?php $u = current_user(); ?>
<section class="kt-section">
  <div class="container" style="max-width: 720px">
    <div class="text-center mb-4">
      <div class="kt-service-icon mx-auto" style="background:#E3F4EA;color:#17603C"><i class="bi bi-check2-circle" aria-hidden="true"></i></div>
      <h1 class="h2">Thank you — your order is in</h1>
      <p class="lead mx-auto">We’ll review “<?= e($order['project_title']) ?>” and reply in your order conversation, usually within one working day.</p>
    </div>
    <div class="kt-panel mb-4">
      <dl class="row mb-0">
        <dt class="col-sm-4 text-secondary">Order number</dt><dd class="col-sm-8 fs-5 fw-bold kt-display"><?= e($order['order_number']) ?></dd>
        <dt class="col-sm-4 text-secondary">Service</dt><dd class="col-sm-8"><?= e($order['service_name']) ?></dd>
        <dt class="col-sm-4 text-secondary">Status</dt><dd class="col-sm-8"><?= status_badge($order['status']) ?></dd>
      </dl>
    </div>
    <?php if ($u && $order['user_id'] && (int)$order['user_id'] === (int)$u['id']): ?>
      <div class="d-flex flex-wrap gap-2 justify-content-center">
        <a class="btn btn-primary btn-lg" href="<?= e(url('/account/orders/' . $order['order_number'])) ?>">Open your order</a>
        <a class="btn btn-outline-primary btn-lg" href="<?= e(url('/account')) ?>">Go to your dashboard</a>
      </div>
    <?php else: ?>
      <div class="kt-panel kt-panel-tint mb-4">
        <h2 class="h5">Save your private tracking link</h2>
        <p class="small text-secondary">Use it to check progress and message us from any device. Anyone with this link can view the order, so keep it private.<?= config('mail.driver') !== 'none' ? ' We also e-mailed it to you.' : '' ?></p>
        <div class="input-group mb-3">
          <input class="form-control" id="trackUrl" value="<?= e($trackUrl) ?>" readonly aria-label="Private tracking link">
          <button class="btn btn-outline-primary" type="button" data-copy="trackUrl"><i class="bi bi-clipboard" aria-hidden="true"></i> Copy</button>
        </div>
        <p class="small fw-semibold mb-2">Save it to yourself so you never lose it:</p>
        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-success flex-grow-1" target="_blank" rel="noopener" href="https://wa.me/?text=<?= e(rawurlencode('My KEDRE TECH order ' . $order['order_number'] . ' — track and chat here: ' . $trackUrl)) ?>"><i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Save on WhatsApp</a>
          <a class="btn btn-primary flex-grow-1" target="_blank" rel="noopener" href="https://t.me/share/url?url=<?= e(rawurlencode($trackUrl)) ?>&text=<?= e(rawurlencode('My KEDRE TECH order ' . $order['order_number'])) ?>"><i class="bi bi-telegram me-1" aria-hidden="true"></i>Save on Telegram</a>
        </div>
      </div>
      <div class="d-flex flex-wrap gap-2 justify-content-center">
        <a class="btn btn-primary btn-lg" href="<?= e(url('/track/' . $order['order_number'])) ?>">Open your order</a>
        <a class="btn btn-outline-primary btn-lg" href="<?= e(url('/register')) ?>">Create an account</a>
      </div>
      <p class="text-center small text-secondary mt-3">Creating an account adds this order to it automatically.</p>
    <?php endif; ?>
  </div>
</section>
