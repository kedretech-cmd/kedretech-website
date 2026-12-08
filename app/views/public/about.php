<?= partial('page_head', ['title' => 'About ' . site_name(), 'lead' => setting('about_intro'), 'crumbs' => [['About', null]]]) ?>
<section class="kt-section">
  <div class="container">
    <div class="row g-4 mb-5">
      <div class="col-md-6"><div class="kt-panel h-100"><h2 class="h4">Our mission</h2><p class="mb-0 text-secondary"><?= e(setting('about_mission')) ?></p></div></div>
      <div class="col-md-6"><div class="kt-panel kt-panel-tint h-100"><h2 class="h4">Our vision</h2><p class="mb-0 text-secondary"><?= e(setting('about_vision')) ?></p></div></div>
    </div>
    <?php if ($values = pairs(setting('about_values'))): ?>
    <h2 class="mb-4">What we value</h2>
    <div class="row g-4 mb-5">
      <?php foreach ($values as [$t, $d]): ?><div class="col-sm-6 col-lg-3"><div class="kt-why"><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div></div><?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<section class="kt-section kt-mist">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-start">
      <div class="col-lg-6">
        <h2 class="mb-3">How we work</h2>
        <p class="lead"><?= e(setting('about_approach')) ?></p>
        <?php if ($process = pairs(setting('process_items'))): ?>
        <ol class="kt-timeline mt-4">
          <?php foreach ($process as [$t, $d]): ?><li><strong><?= e($t) ?></strong><small><?= e($d) ?></small></li><?php endforeach; ?>
        </ol>
        <?php endif; ?>
      </div>
      <div class="col-lg-6">
        <h2 class="mb-3">Skills and expertise</h2>
        <ul class="kt-chip-list mb-4">
          <?php foreach (lines(setting('about_skills')) as $s): ?><li class="kt-chip fs-6"><?= e($s) ?></li>
          <?php endforeach; ?></ul>
        <h3 class="h5 mt-4">What we do</h3>
        <ul class="kt-check-list"><?php foreach ($services as $s): ?><li><a href="<?= e(url('/services/' . $s['slug'])) ?>"><?= e($s['title']) ?></a></li><?php endforeach; ?></ul>
      </div>
    </div>
  </div>
</section>
<?php if ($stats): ?>
<section class="kt-section-sm"><div class="container"><div class="kt-stats"><?php foreach (array_slice($stats, 0, 4) as [$v, $l]): ?><div class="kt-stat"><strong><?= e($v) ?></strong><span><?= e($l) ?></span></div><?php endforeach; ?></div></div></section>
<?php endif; ?>
<?= partial('cta') ?>
