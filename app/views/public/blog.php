<?= partial('page_head', ['title' => $heading, 'lead' => $filter ? null : 'Practical notes on building websites, apps and systems — written for business owners and developers.', 'crumbs' => $filter ? [['Blog', '/blog'], [$heading, null]] : [['Blog', null]]]) ?>
<section class="kt-section">
  <div class="container">
    <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-4">
      <nav aria-label="Categories">
        <a class="kt-chip<?= !$filter ? ' active' : '' ?>" href="<?= e(url('/blog')) ?>"<?= !$filter ? ' aria-current="page"' : '' ?>>All</a>
        <?php foreach ($categories as $c): ?><a class="kt-chip<?= $filter && ($filter['slug'] ?? '') === $c['slug'] ? ' active' : '' ?>" href="<?= e(url('/blog/category/' . $c['slug'])) ?>"<?= $filter && ($filter['slug'] ?? '') === $c['slug'] ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?></a>
<?php endforeach; ?>
      </nav>
      <form class="d-flex gap-2" role="search" method="get" action="<?= e(url(request_path())) ?>">
        <label class="visually-hidden" for="blog-q">Search articles</label>
        <input class="form-control" id="blog-q" type="search" name="q" value="<?= e($search) ?>" placeholder="Search articles">
        <button class="btn btn-outline-primary" type="submit" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button>
      </form>
    </div>
    <div class="row g-4 g-lg-5">
      <?php foreach ($posts as $i => $p): ?>
        <div class="col-md-6 col-lg-4"><?= partial('post_card', ['p' => $p, 'i' => $i, 'eager' => $i < 3 && $pg['page'] === 1, 'showDate' => true, 'long' => 150]) ?></div>
      <?php endforeach; ?>
    </div>
    <?php if (!$posts): ?><div class="kt-empty"><i class="bi bi-journal-text" aria-hidden="true"></i><?= $search !== '' ? 'No articles match “' . e($search) . '”. Try another word.' : 'No articles here yet.' ?></div><?php endif; ?>
    <?= pagination_links($pg) ?>
  </div>
</section>
