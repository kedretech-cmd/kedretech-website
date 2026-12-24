<?php $i = $i ?? 0; ?>
<article class="card kt-ui-card h-100 kt-project-wrap kt-reveal" style="--i: <?= (int)$i % 3 ?>">
  <div class="kt-card-media"><?= project_cover($p, 'card-img-top') ?></div>
  <div class="card-body d-flex flex-column">
    <span class="kt-meta mb-1"><?= e($p['category']) ?></span>
    <h3 class="card-title"><a class="stretched-link kt-project" href="<?= e(url('/portfolio/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
    <p class="card-text"><?= e($p['summary']) ?></p>
    <?php if (!empty($p['technologies'])): ?>
      <p class="kt-tech mt-auto"><i class="bi bi-cpu" aria-hidden="true"></i> <span class="visually-hidden">Technologies: </span><?= e(tech_list($p['technologies'], 4)) ?></p>
    <?php endif; ?>
  </div>
  <div class="card-footer bg-transparent d-flex flex-wrap align-items-center justify-content-between gap-2">
    <a class="kt-live-link kt-above mt-0" href="<?= e(url('/portfolio/' . $p['slug'])) ?>">View case study <i class="bi bi-arrow-right" aria-hidden="true"></i><span class="visually-hidden">: <?= e($p['title']) ?></span></a>
    <?php if (!empty($p['live_url'])): ?>
    <a class="kt-live-link kt-above mt-0" href="<?= e($p['live_url']) ?>" target="_blank" rel="noopener">Live preview <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span class="visually-hidden"> of <?= e($p['title']) ?> (opens in a new tab)</span></a>
    <?php endif; ?>
  </div>
</article>
