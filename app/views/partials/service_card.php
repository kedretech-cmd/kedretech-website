<?php $i = $i ?? 0; ?>
<article class="card kt-ui-card h-100 kt-reveal" style="--i: <?= (int)$i % 3 ?>">
  <div class="kt-card-media"><?= service_visual($s, 'card-img-top') ?></div>
  <div class="card-body d-flex flex-column">
    <div class="d-flex align-items-center gap-2 mb-2"><span class="kt-card-icon"><i class="bi <?= e($s['icon'] ?? 'bi-stars') ?>" aria-hidden="true"></i></span></div>
    <h3 class="card-title"><a class="stretched-link" href="<?= e(url('/services/' . $s['slug'])) ?>"><?= e($s['title']) ?></a></h3>
    <?php if (($s['price_from'] ?? null) === null && is_staff()): ?><p class="mb-2 kt-above"><span class="badge text-bg-warning text-wrap text-start">Staff only: price placeholder — set “Starting from” in Admin → Services</span></p><?php endif; ?>
    <p class="card-text mb-0"><?= e($s['short_description']) ?></p>
  </div>
  <div class="card-footer d-flex justify-content-between align-items-center gap-2 bg-transparent">
    <span class="small text-secondary"><?= ($s['price_from'] ?? null) !== null ? 'Starting from <span class="kt-price">' . e(money((float)$s['price_from'])) . '</span>' : '<span class="kt-price">' . e(($s['price_note'] ?? '') ?: 'Request a quote') . '</span><span class="d-block small">Free quote</span>' ?></span>
    <a class="btn btn-sm btn-primary" href="<?= e(url('/order', ['service' => $s['slug']])) ?>" aria-label="Order <?= e($s['title']) ?>">Order</a>
  </div>
</article>
