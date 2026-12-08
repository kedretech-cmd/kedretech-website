<?php
/* Customer-facing order view (portal and guest tracking). Expects $order, $history, $attachments. */
$steps = order_steps();
$keys = array_keys($steps);
$cur = $order['status'] === 'waiting_customer' ? 'in_progress' : $order['status'];
$curIdx = array_search($cur, $keys, true);
$cancelled = $order['status'] === 'cancelled';
?>
<div class="row g-4">
  <div class="col-xl-5 order-xl-2">
    <div class="kt-panel mb-4">
      <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
        <div><span class="kt-meta">Order</span><div class="fw-bold kt-display fs-5"><?= e($order['order_number']) ?></div></div>
        <span data-order-status-badge><?= status_badge($order['status']) ?></span>
      </div>
      <?php if ($order['status'] === 'waiting_customer'): ?>
        <div class="alert alert-warning small py-2"><i class="bi bi-chat-dots me-1" aria-hidden="true"></i>We’re waiting for your reply — please check the conversation.</div>
      <?php endif; ?>
      <?php if ($cancelled): ?>
        <div class="alert alert-danger small py-2 mb-3">This order was cancelled. See the conversation for details, or message us if you have questions.</div>
      <?php else: ?>
        <ol class="kt-tracker mb-3" aria-label="Progress">
          <?php foreach ($keys as $i => $k): ?>
            <li class="<?= $curIdx !== false && $i <= $curIdx ? 'done' : '' ?><?= $i === $curIdx ? ' current' : '' ?>"<?= $i === $curIdx ? ' aria-current="step"' : '' ?>><?= e($steps[$k]) ?></li>
          <?php endforeach; ?>
        </ol>
        <div class="d-flex justify-content-between small text-secondary mb-1"><span>Overall progress</span><span><?= (int)$order['progress'] ?>%</span></div>
        <div class="kt-progress" role="progressbar" aria-label="Overall progress" aria-valuenow="<?= (int)$order['progress'] ?>" aria-valuemin="0" aria-valuemax="100"><span style="width:<?= (int)$order['progress'] ?>%"></span></div>
      <?php endif; ?>
    </div>

    <div class="kt-panel mb-4">
      <h2 class="h6 mb-3">Details</h2>
      <dl class="row small mb-0">
        <dt class="col-5 text-secondary">Service</dt><dd class="col-7"><?= e($order['service_name']) ?></dd>
        <dt class="col-5 text-secondary">Budget</dt><dd class="col-7"><?= e($order['budget_range']) ?></dd>
        <dt class="col-5 text-secondary">Deadline</dt><dd class="col-7"><?= e($order['deadline'] ? fmt_date($order['deadline']) : 'Flexible') ?></dd>
        <dt class="col-5 text-secondary">Placed</dt><dd class="col-7"><?= e(fmt_datetime($order['created_at'])) ?></dd>
      </dl>
      <details class="mt-2">
        <summary class="small fw-semibold">Your project description</summary>
        <div class="small mt-2" style="white-space:pre-wrap"><?= e($order['description']) ?></div>
        <?php if ($order['additional_requirements']): ?><div class="small mt-2 text-secondary" style="white-space:pre-wrap"><?= e($order['additional_requirements']) ?></div><?php endif; ?>
      </details>
    </div>

    <?php if ($attachments): ?>
    <div class="kt-panel mb-4">
      <h2 class="h6 mb-3">Files (<?= count($attachments) ?>)</h2>
      <ul class="list-unstyled small mb-0">
        <?php foreach ($attachments as $a): ?>
          <li class="d-flex justify-content-between gap-2 py-1 border-bottom"><a class="text-truncate" href="<?= e(url('/files/order/' . $a['id'])) ?>" target="_blank" rel="noopener"><i class="bi bi-paperclip me-1" aria-hidden="true"></i><?= e($a['original_name']) ?></a><span class="text-secondary flex-none"><?= e(file_size((int)$a['size_bytes'])) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if ($history): ?>
    <div class="kt-panel">
      <h2 class="h6 mb-3">History</h2>
      <ol class="kt-timeline mb-0">
        <?php foreach (array_reverse($history) as $h): ?>
          <li><strong><?= e(status_label($h['new_status'])) ?></strong><?php if ($h['note']): ?><span class="d-block"><?= e($h['note']) ?></span><?php endif; ?><small><?= e(fmt_datetime($h['created_at'])) ?></small></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <?php endif; ?>
  </div>
  <div class="col-xl-7 order-xl-1">
    <?= partial('chat', ['order' => $order, 'role' => 'customer']) ?>
    <p class="small text-secondary mt-2">Prefer another channel? <a href="tel:+<?= e(intl_phone(setting('contact_phone'))) ?>">Call <?= e(setting('contact_phone')) ?></a><?php if ($tg = setting('contact_telegram')): ?> or <a href="https://t.me/<?= e($tg) ?>" target="_blank" rel="noopener">message @<?= e($tg) ?> on Telegram</a><?php endif; ?> — mention <?= e($order['order_number']) ?>.</p>
  </div>
</div>
