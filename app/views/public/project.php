<?= partial('page_head', ['title' => $project['title'], 'lead' => $project['summary'], 'crumbs' => [['Portfolio', '/portfolio'], [$project['title'], null]]]) ?>
<section class="kt-section">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-8">
        <?php if ($images): ?>
          <div class="kt-gallery mb-4" data-gallery>
            <img data-gallery-main src="<?= e(media($images[0]['image_path']) . '?v=20261214') ?>" alt="<?= e($images[0]['alt_text'] ?: $project['title']) ?>" fetchpriority="high" width="<?= (int)($images[0]['width'] ?: 1600) ?>" height="<?= (int)($images[0]['height'] ?: 1000) ?>" class="mb-2">
            <?php if (count($images) > 1): ?>
            <div class="kt-gallery-thumbs">
              <?php foreach ($images as $i => $img): ?>
                <button type="button" data-gallery-thumb data-src="<?= e(media($img['image_path'])) ?>" data-alt="<?= e($img['alt_text'] ?: $project['title']) ?>" aria-current="<?= $i ? 'false' : 'true' ?>" aria-label="Show image <?= $i + 1 ?>">
                  <img src="<?= e(media($img['image_path'])) ?>" alt="" loading="lazy" width="160" height="120">
                </button>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="kt-project-media mb-4"><?= project_cover($project, '', true) ?></div>
        <?php endif; ?>
        <div class="kt-prose"><?= md($project['description']) ?></div>
      </div>
      <div class="col-lg-4">
        <aside class="kt-panel kt-sticky">
          <h2 class="h5 mb-3">Project details</h2>
          <dl class="mb-4">
            <dt class="small text-secondary">Category</dt><dd><?= e($project['category']) ?></dd>
            <?php if ($project['client_name']): ?><dt class="small text-secondary">Client</dt><dd><?= e($project['client_name']) ?></dd><?php endif; ?>
            <?php if ($project['service_title']): ?><dt class="small text-secondary">Service</dt><dd><a href="<?= e(url('/services/' . $project['service_slug'])) ?>"><?= e($project['service_title']) ?></a></dd><?php endif; ?>
            <?php if ($project['completed_on']): ?><dt class="small text-secondary">Completed</dt><dd><?= e(fmt_date($project['completed_on'], 'F Y')) ?></dd><?php endif; ?>
            <?php if ($project['technologies']): ?><dt class="small text-secondary">Technologies</dt><dd><?= e(tech_list($project['technologies'])) ?></dd><?php endif; ?>
          </dl>
          <?php if ($project['live_url']): ?><a class="btn btn-outline-primary w-100 mb-2" href="<?= e($project['live_url']) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-2" aria-hidden="true"></i>Open live preview</a><?php endif; ?>
          <a class="btn btn-primary w-100" href="<?= e(url('/order', $project['service_slug'] ? ['service' => $project['service_slug']] : [])) ?>">Order something similar</a>
        </aside>
      </div>
    </div>
  </div>
</section>
<?php if ($more): ?>
<section class="kt-section kt-mist">
  <div class="container">
    <h2 class="mb-4">More projects</h2>
    <div class="row g-4"><?php foreach ($more as $p): ?><div class="col-md-4"><?= partial('project_card', ['p' => $p]) ?></div><?php endforeach; ?></div>
  </div>
</section>
<?php endif; ?>
