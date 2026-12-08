<?php $href = $n['link'] ?: '#'; ?>
<a class="d-flex gap-3 px-3 py-3 border-bottom text-decoration-none<?= $n['read_at'] ? ' text-secondary' : ' text-body' ?>" href="<?= e($href !== '#' ? url($href) : '#') ?>">
  <i class="bi <?= $n['type'] === 'message' ? 'bi-chat-dots' : ($n['type'] === 'order_status' ? 'bi-arrow-repeat' : ($n['type'] === 'inquiry' ? 'bi-envelope' : 'bi-bag')) ?> fs-5 text-primary" aria-hidden="true"></i>
  <span class="flex-grow-1 min-w-0">
    <span class="d-block<?= $n['read_at'] ? '' : ' fw-semibold' ?>"><?= e($n['title']) ?><?= $n['read_at'] ? '' : ' <span class="visually-hidden">(unread)</span>' ?></span>
    <?php if ($n['body']): ?><span class="d-block small text-truncate"><?= e($n['body']) ?></span><?php endif; ?>
  </span>
  <small class="text-secondary text-nowrap"><?= e(time_ago($n['created_at'])) ?></small>
</a>
