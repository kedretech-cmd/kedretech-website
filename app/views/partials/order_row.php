<a class="kt-order-row" href="<?= e(url($href)) ?>">
  <div class="kt-order-main">
    <strong class="text-truncate"><?= e($o['project_title']) ?></strong>
    <span class="kt-meta"><?= e($o['order_number']) ?> · <?= e($o['service_name']) ?> · <?= e(fmt_date($o['created_at'])) ?></span>
  </div>
  <?php if (!empty($o['unread'])): ?><span class="kt-badge-dot" title="Unread messages"><?= (int)$o['unread'] ?></span><?php endif; ?>
  <?= status_badge($o['status']) ?>
  <div class="w-100 d-flex align-items-center gap-2" style="max-width: 100%"><div class="kt-progress flex-grow-1"><span style="width:<?= (int)$o['progress'] ?>%"></span></div><small class="text-secondary"><?= (int)$o['progress'] ?>%</small></div>
</a>
