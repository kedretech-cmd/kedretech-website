<div class="kt-admin-head kt-compact"><div><h1>Inbox</h1></div><a class="btn btn-sm btn-outline-primary" href="<?= e(url("/admin/inquiries")) ?>"><i class="bi bi-envelope me-1" aria-hidden="true"></i>Contact inquiries</a></div>
<div class="kt-inbox<?= $current ? ' has-current' : '' ?>">
  <div class="kt-card kt-inbox-list">
    <form class="p-2 border-bottom" method="get" action="<?= e(url('/admin/inbox' . ($current ? '/' . $current['conversation_id'] : ''))) ?>" role="search">
      <div class="input-group input-group-sm mb-2"><input class="form-control" type="search" name="q" value="<?= e($search) ?>" placeholder="Search name, order, message…" aria-label="Search conversations"><button class="btn btn-outline-primary" type="submit" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button></div>
      <div class="d-flex gap-1">
        <a class="kt-chip<?= $filter !== 'unread' ? ' active' : '' ?>" href="<?= e(url('/admin/inbox', array_filter(['q' => $search]))) ?>">All</a>
        <a class="kt-chip<?= $filter === 'unread' ? ' active' : '' ?>" href="<?= e(url('/admin/inbox', array_filter(['q' => $search, 'filter' => 'unread']))) ?>">Unread</a>
      </div>
    </form>
    <div class="kt-thread-list">
      <?php foreach ($threads as $t): ?>
        <a class="kt-thread<?= $t['unread'] ? ' unread' : '' ?><?= $current && (int)$current['conversation_id'] === (int)$t['conversation_id'] ? ' active" aria-current="true' : '' ?>" href="<?= e(url('/admin/inbox/' . $t['conversation_id'], array_filter(['q' => $search, 'filter' => $filter]))) ?>">
          <div class="d-flex justify-content-between gap-2 align-items-center">
            <strong class="text-truncate"><?= e($t['customer_name']) ?></strong>
            <span class="d-flex align-items-center gap-2 flex-none"><?php if ($t['unread']): ?><span class="kt-badge-dot"><?= (int)$t['unread'] ?></span><?php endif; ?><small class="text-secondary"><?= e(time_ago($t['last_message_at'])) ?></small></span>
          </div>
          <div class="small text-secondary text-truncate"><?= e($t['order_number']) ?> · <?= e($t['project_title']) ?></div>
          <p><?= $t['last_sender'] === 'staff' ? 'You: ' : '' ?><?= e(excerpt($t['last_body'], 80)) ?></p>
        </a>
      <?php endforeach; ?>
      <?php if (!$threads): ?><div class="kt-card-body text-secondary small"><?= $search !== '' || $filter ? 'No conversations match.' : 'No conversations yet.' ?></div><?php endif; ?>
    </div>
  </div>
  <div>
    <?php if ($current): ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <a class="btn btn-sm btn-light d-lg-none" href="<?= e(url('/admin/inbox')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Conversations</a>
        <span class="d-flex gap-2 align-items-center"><?= status_badge($current['status'], true) ?><a class="btn btn-sm btn-outline-primary" href="<?= e(url('/admin/orders/' . $current['id'])) ?>">Open order</a></span>
        <span class="d-flex gap-1"><?php foreach (contact_links($current) as [$l, $ic, $href]): ?><a class="btn btn-sm btn-light" href="<?= e($href) ?>" title="<?= e($l) ?>" aria-label="<?= e($l) ?>"<?= str_starts_with($href, 'http') ? ' target="_blank" rel="noopener"' : '' ?>><i class="bi <?= $ic ?>" aria-hidden="true"></i></a><?php endforeach; ?></span>
      </div>
      <?= partial('chat', ['order' => $current, 'role' => 'staff']) ?>
    <?php else: ?>
      <div class="kt-card h-100 d-none d-lg-flex align-items-center justify-content-center"><div class="kt-empty border-0"><i class="bi bi-chat-left-text" aria-hidden="true"></i>Choose a conversation to read and reply.</div></div>
    <?php endif; ?>
  </div>
</div>
