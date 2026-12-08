<?php
/* Conversation panel. Either pass $order (+ $role), or $endpoint, $title, $subtitle, $role and $allowFiles. */
if (isset($order)) {
    $endpoint = $endpoint ?? url('/api/orders/' . $order['id'] . '/messages');
    $title = $title ?? ($role === 'staff' ? $order['customer_name'] : 'Conversation with ' . site_name());
    $subtitle = $subtitle ?? $order['order_number'] . ' · ' . $order['project_title'];
    $chatId = $chatId ?? 'o' . $order['id'];
}
$allowFiles = $allowFiles ?? true;
$chatId = $chatId ?? 'c' . substr(md5($endpoint), 0, 6);
?>
<section class="kt-chat<?= $role === 'staff' ? ' kt-chat-admin' : '' ?>" id="chat" data-chat data-endpoint="<?= e($endpoint) ?>" aria-label="<?= e($title) ?>">
  <div class="kt-chat-head">
    <div class="min-w-0">
      <h2 class="text-truncate"><?= e($title) ?></h2>
      <small class="text-secondary d-block text-truncate"><?= e($subtitle) ?></small>
    </div>
    <span class="kt-live">Connecting…</span>
  </div>
  <div class="kt-chat-log" aria-live="polite" aria-relevant="additions">
    <p class="kt-chat-empty">Loading messages…</p>
  </div>
  <form class="kt-chat-form" enctype="multipart/form-data" novalidate>
    <label class="visually-hidden" for="chatBody<?= e($chatId) ?>">Message</label>
    <div class="kt-composer">
      <?php if ($allowFiles): ?>
      <span class="btn btn-outline-primary kt-chat-attach" title="Attach files">
        <i class="bi bi-paperclip" aria-hidden="true"></i><span class="visually-hidden">Attach files</span>
        <input type="file" name="files[]" multiple accept="<?= e(attachment_accept()) ?>" aria-label="Attach files">
      </span>
      <?php endif; ?>
      <textarea class="form-control" id="chatBody<?= e($chatId) ?>" name="body" rows="1" maxlength="5000" placeholder="<?= $role === 'staff' ? 'Type your reply…' : 'Write a message…' ?>"></textarea>
      <button class="btn btn-primary kt-send" type="submit"><i class="bi bi-send-fill" aria-hidden="true"></i><span class="kt-send-label">Send</span></button>
    </div>
    <div class="d-flex justify-content-between gap-2">
      <span class="kt-chat-files"></span>
      <span class="kt-chat-error" role="alert"></span>
    </div>
    <small class="kt-chat-hint text-secondary d-none d-md-block">Enter to send · Shift + Enter for a new line<?= $allowFiles ? ' · up to ' . upload_max_files() . ' files, ' . (int)config('uploads.max_file_mb', 10) . ' MB each' : '' ?></small>
  </form>
</section>
