<?= partial('page_head', ['title' => 'Portfolio', 'lead' => 'A selection of websites, web applications and mobile apps we have designed and built.', 'crumbs' => [['Portfolio', null]]]) ?>
<section class="kt-section">
  <div class="container">
    <?php if (count($categories) > 1): ?>
    <nav class="mb-4" aria-label="Filter by category">
      <a class="kt-chip<?= $cat === '' ? ' active' : '' ?>" href="<?= e(url('/portfolio')) ?>"<?= $cat === '' ? ' aria-current="page"' : '' ?>>All</a>
      <?php foreach ($categories as $c): ?><a class="kt-chip<?= $cat === $c ? ' active' : '' ?>" href="<?= e(url('/portfolio', ['category' => $c])) ?>"<?= $cat === $c ? ' aria-current="page"' : '' ?>><?= e($c) ?></a>
<?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <div class="row g-4 g-lg-5">
      <?php foreach ($projects as $i => $p): ?><div class="col-sm-6 col-lg-4"><?= partial('project_card', ['p' => $p, 'i' => $i]) ?></div><?php endforeach; ?>
    </div>
    <?php if (!$projects): ?><div class="kt-empty"><i class="bi bi-images" aria-hidden="true"></i>No projects in this category yet.</div><?php endif; ?>
    <?= pagination_links($pg) ?>
  </div>
</section>
<?= partial('cta') ?>
