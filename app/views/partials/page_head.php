<header class="kt-page-head">
  <div class="container">
    <?php if (!empty($crumbs)): ?>
    <nav aria-label="Breadcrumb"><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= e(url('/')) ?>">Home</a></li>
      <?php foreach ($crumbs as $i => [$label, $href]): ?>
        <li class="breadcrumb-item<?= $href ? '' : ' active' ?>"<?= $href ? '' : ' aria-current="page"' ?>><?= $href ? '<a href="' . e(url($href)) . '">' . e($label) . '</a>' : e($label) ?></li>
      <?php endforeach; ?>
    </ol></nav>
    <?php endif; ?>
    <h1><?= e($title) ?></h1>
    <?php if (!empty($lead)): ?><p class="lead"><?= e($lead) ?></p><?php endif; ?>
  </div>
</header>
