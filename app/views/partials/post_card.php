<?php $i = $i ?? 0; $eager = $eager ?? false; $long = $long ?? 140; ?>
<article class="card kt-ui-card h-100 kt-post-card kt-post-tile<?= !empty($lead) ? ' is-lead' : '' ?> kt-reveal" style="--i: <?= (int)$i % 3 ?>">
  <div class="kt-card-media"><?= post_cover($p + ['title' => $p['title']], $eager) ?></div>
  <div class="card-body d-flex flex-column">
    <span class="kt-meta mb-1"><?= isset($meta) ? e($meta) : e(($p['category'] ?? '') ?: 'Article') . (!empty($showDate) ? ' · ' . e(fmt_date($p['published_at'])) : '') . ' · ' . (int)$p['read_minutes'] . ' min read' ?></span>
    <h3 class="card-title"><a class="stretched-link" href="<?= e(url('/blog/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
    <p class="card-text mb-0"><?= e(excerpt($p['excerpt'], $long)) ?></p>
  </div>
</article>
