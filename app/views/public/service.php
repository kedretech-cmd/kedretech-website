<?= partial('page_head', ['title' => $s['title'], 'lead' => $s['short_description'], 'crumbs' => [['Services', '/services'], [$s['title'], null]]]) ?>
<section class="kt-section">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-7">
        <div class="mb-4"><?= service_visual($s, 'kt-service-hero-img', true) ?></div>
        <div class="kt-prose mb-5"><?= paragraphs($s['description']) ?></div>
        <div class="row g-4">
          <?php if ($b = lines($s['benefits'])): ?>
          <div class="col-md-6">
            <h2 class="h4 mb-3">What you gain</h2>
            <ul class="kt-check-list"><?php foreach ($b as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
          </div>
          <?php endif; ?>
          <?php if ($f = lines($s['features'])): ?>
          <div class="col-md-6">
            <h2 class="h4 mb-3">What’s included</h2>
            <ul class="kt-check-list"><?php foreach ($f as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-lg-5">
        <aside class="kt-panel kt-sticky" aria-label="Order this service">
          <div class="kt-service-icon"><i class="bi <?= e($s['icon']) ?>" aria-hidden="true"></i></div>
          <dl class="mb-4">
            <dt class="text-secondary small fw-semibold">Price</dt>
            <dd class="fs-4 fw-bold mb-1 kt-display"><?= $s['price_from'] !== null ? 'Starting from ' . e(money((float)$s['price_from'])) : e($s['price_note'] ?: 'Request a quote') ?></dd>
            <dd class="small text-secondary mb-3">Free written quote before any work starts. <a href="<?= e(url('/services')) ?>#pricing-h">How pricing works</a></dd>
            <?php if ($s['price_from'] === null && is_staff()): ?><dd class="small mb-3"><span class="badge text-bg-warning">Staff only</span> Price placeholder — set a “Starting from” price in <a href="<?= e(url('/admin/services/' . $s['id'] . '/edit')) ?>">Admin → Services</a>, or leave it as a quote.</dd><?php endif; ?>
            <?php if ($s['delivery_time']): ?><dt class="text-secondary small fw-semibold">Typical timeline</dt><dd class="fw-semibold mb-0"><?= e($s['delivery_time']) ?></dd><?php endif; ?>
          </dl>
          <a class="btn btn-primary btn-lg w-100 mb-2" href="<?= e(url('/order', ['service' => $s['slug']])) ?>">Order this service</a>
          <?php if ($tgo = telegram_bot_link('svc_' . $s['slug'])): ?><a class="btn btn-outline-primary w-100 mb-2" href="<?= e($tgo) ?>" target="_blank" rel="noopener"><i class="bi bi-telegram me-2" aria-hidden="true"></i>Order on Telegram</a><?php endif; ?>
          <a class="btn btn-outline-primary w-100" href="<?= e(url('/contact')) ?>">Ask a question first</a>
          <p class="small text-secondary mt-3 mb-0">You’ll get an order number straight away and a reply in your order conversation, usually within one working day.</p>
        </aside>
      </div>
    </div>
  </div>
</section>
<?php if ($projects): ?>
<section class="kt-section kt-mist">
  <div class="container">
    <h2 class="mb-4">Related work</h2>
    <div class="row g-4"><?php foreach ($projects as $p): ?><div class="col-md-4"><?= partial('project_card', ['p' => $p]) ?></div><?php endforeach; ?></div>
  </div>
</section>
<?php endif; ?>
<?php if ($others): ?>
<section class="kt-section">
  <div class="container">
    <h2 class="mb-4">Other services</h2>
    <div class="row g-3"><?php foreach ($others as $o): $o += ['price_from' => null, 'price_note' => 'Request a quote']; ?><div class="col-md-4"><?= partial('service_card', ['s' => $o]) ?></div><?php endforeach; ?></div>
  </div>
</section>
<?php endif; ?>
<?php if (!empty($posts)): ?>
<section class="kt-section kt-mist">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><div><h2 class="mb-1">የቅርብ ጊዜ ጽሑፎች <span lang="en">· Latest articles</span></h2><p class="mb-0 text-secondary">Practical Amharic guides for Ethiopian businesses.</p></div><a class="btn btn-outline-primary" href="<?= e(url('/blog')) ?>">All articles</a></div>
    <div class="row g-4"><?php foreach ($posts as $ri => $r): ?><div class="col-md-4"><?= partial('post_card', ['p' => $r + ['category' => null], 'i' => $ri, 'long' => 120, 'meta' => fmt_date($r['published_at']) . ' \u00b7 ' . (int)$r['read_minutes'] . ' min']) ?></div><?php endforeach; ?></div>
  </div>
</section>
<?php endif; ?>
