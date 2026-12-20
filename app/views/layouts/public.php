<?php $u = current_user(); $services = $services ?? null; $navServices = rows('SELECT slug, title FROM services WHERE is_published = 1 ORDER BY sort_order LIMIT 12'); ?>
<!doctype html>
<html lang="<?= e($page['lang'] ?? 'en') ?>">
<head>
<?php require APP . '/views/partials/head.php'; ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<header class="kt-header" data-kt-header>
  <nav class="navbar navbar-expand-lg flex-nowrap" aria-label="Main">
    <div class="container flex-nowrap">
      <a class="kt-brand" href="<?= e(url('/')) ?>" aria-label="<?= e(site_name()) ?> home">
        <?= logo_img('', 40) ?>
        <span class="kt-brand-name"><?= e(site_name()) ?><small><?= e(setting('site_tagline', 'Digital solutions')) ?></small></span>
      </a>

      <div class="d-flex align-items-center gap-2 d-lg-none">
        <button type="button" class="btn btn-outline-primary btn-sm kt-push-bell" data-kt-push aria-label="ማሳወቂያ አብራ" title="አዲስ ጽሑፍ ሲወጣ አሳውቀኝ"><i class="bi bi-bell" aria-hidden="true"></i></button>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/order')) ?>">Get started</a>
        <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#siteNav" aria-controls="siteNav" aria-label="Open menu">
          <i class="bi bi-list fs-5" aria-hidden="true"></i>
        </button>
      </div>

      <div class="offcanvas-lg offcanvas-end flex-grow-1" tabindex="-1" id="siteNav" aria-labelledby="siteNavLabel">
        <div class="offcanvas-header border-bottom">
          <span class="kt-brand" id="siteNavLabel"><?= logo_img('', 32) ?><span class="kt-brand-name"><?= e(site_name()) ?></span></span>
          <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#siteNav" aria-label="Close menu"></button>
        </div>
        <div class="offcanvas-body align-items-lg-center">
          <ul class="navbar-nav mx-lg-auto gap-lg-1">
            <li class="nav-item"><a class="nav-link<?= active_nav('/', true) ?>" href="<?= e(url('/')) ?>">Home</a></li>
            <li class="nav-item"><a class="nav-link<?= active_nav('/services') ?>" href="<?= e(url('/services')) ?>">Services</a></li>
            <li class="nav-item"><a class="nav-link<?= active_nav('/portfolio') ?>" href="<?= e(url('/portfolio')) ?>">Portfolio</a></li>
            <li class="nav-item"><a class="nav-link<?= active_nav('/about') ?>" href="<?= e(url('/about')) ?>">About</a></li>
            <li class="nav-item"><a class="nav-link<?= active_nav('/blog') ?>" href="<?= e(url('/blog')) ?>">Blog</a></li>
            <li class="nav-item"><a class="nav-link<?= active_nav('/contact') ?>" href="<?= e(url('/contact')) ?>">Contact</a></li>
          </ul>
          <div class="d-flex flex-column flex-lg-row gap-2 mt-4 mt-lg-0">
            <?php if ($u): ?>
              <a class="btn btn-outline-primary" href="<?= e(url((int)$u['is_staff'] === 1 ? '/admin' : '/account')) ?>">
                <i class="bi bi-person-circle me-1" aria-hidden="true"></i><?= (int)$u['is_staff'] === 1 ? 'Dashboard' : 'My account' ?>
                <span class="kt-badge-dot ms-1" data-badge="messages" hidden></span>
              </a>
            <?php else: ?>
              <a class="btn btn-link text-decoration-none" href="<?= e(url('/login')) ?>">Sign in</a>
            <?php endif; ?>
            <button type="button" class="btn btn-outline-primary kt-push-bell" data-kt-push aria-label="ማሳወቂያ አብራ" title="አዲስ ጽሑፍ ሲወጣ አሳውቀኝ"><i class="bi bi-bell me-1" aria-hidden="true"></i><span data-kt-push-label>አሳውቀኝ</span></button>
            <a class="btn btn-primary d-none d-lg-inline-block" href="<?= e(url('/order')) ?>">Get started</a>
          </div>
        </div>
      </div>
    </div>
  </nav>
</header>

<main id="main">
<?= $content ?>
</main>

<footer class="kt-footer">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-4">
        <a class="kt-brand mb-3" href="<?= e(url('/')) ?>"><?= logo_img('', 44) ?><span class="kt-brand-name"><?= e(site_name()) ?><small><?= e(setting('site_tagline')) ?></small></span></a>
        <p class="mt-3 mb-4"><?= e(setting('footer_text')) ?></p>
        <button type="button" class="btn btn-outline-primary kt-push-bell mb-3" data-kt-push aria-label="ማሳወቂያ አብራ"><i class="bi bi-bell me-1" aria-hidden="true"></i><span data-kt-push-label>አዲስ ጽሑፍ ሲወጣ አሳውቀኝ</span></button>
        <?php if ($social = social_links()): ?>
        <h2 class="mt-4">Follow us</h2>
        <ul class="kt-follow">
          <?php foreach ($social as $so): ?><li><a href="<?= e($so['url']) ?>" target="_blank" rel="noopener"><i class="bi <?= e($so['icon']) ?>" aria-hidden="true"></i><?= e($so['label']) ?><span class="visually-hidden"> (opens in a new tab)</span></a></li>
          <?php endforeach; ?></ul>
        <?php endif; ?>
      </div>
      <div class="col-6 col-lg-3">
        <h2>Services</h2>
        <ul>
          <?php foreach ($navServices as $s): ?><li><a href="<?= e(url('/services/' . $s['slug'])) ?>"><?= e($s['title']) ?></a></li><?php endforeach; ?>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h2>Company</h2>
        <ul>
          <li><a href="<?= e(url('/about')) ?>">About</a></li>
          <li><a href="<?= e(url('/portfolio')) ?>">Portfolio</a></li>
          <li><a href="<?= e(url('/blog')) ?>">Blog</a></li>
          <li><a href="<?= e(url('/contact')) ?>">Contact</a></li>
          <li><a href="<?= e(url('/order')) ?>">Start a project</a></li>
          <li><a href="<?= e(url('/track')) ?>">Track an order</a></li>
          <?php if ($tgo = telegram_bot_link('order')): ?><li><a href="<?= e($tgo) ?>" target="_blank" rel="noopener">Order on Telegram</a></li><?php endif; ?>
          <li><a href="<?= e(url('/privacy')) ?>">Privacy</a></li>
        </ul>
      </div>
      <div class="col-lg-3">
        <h2>Contact</h2>
        <ul>
          <?php foreach (contact_methods() as [$key, $label, $show, $ic, $href, $web]): ?>
            <li><i class="bi <?= e($ic) ?> me-2" aria-hidden="true"></i><a href="<?= e($href) ?>"<?= $web ? ' target="_blank" rel="noopener"' : '' ?>><span class="visually-hidden"><?= e($label) ?>: </span><?= e($key === 'sms' ? 'Text ' . $show : $show) ?></a></li>
          <?php endforeach; ?>
          <li><i class="bi bi-geo-alt me-2" aria-hidden="true"></i><?= e(trim(setting('contact_street') . (setting('contact_street') ? ', ' : '') . setting('contact_address', 'Addis Ababa, Ethiopia'))) ?></li>
          <?php if ($area = setting('service_area')): ?><li class="small"><?= e($area) ?></li><?php endif; ?>
          <?php if ($h = setting('contact_hours')): ?><li><i class="bi bi-clock me-2" aria-hidden="true"></i><?= e($h) ?></li><?php endif; ?>
        </ul>
      </div>
    </div>
    <div class="kt-footer-bottom d-flex flex-column flex-md-row justify-content-between gap-2">
      <span>© <?= date('Y') ?> <?= e(site_name()) ?>. All rights reserved.</span>
      <span><a href="https://kedre.tech">kedre.tech</a> | <a href="https://kedre.pro.et" target="_blank" rel="noopener">kedre.pro.et</a> | <a href="https://t.me/kedres" target="_blank" rel="noopener">@kedres</a></span>
      <span>Addis Ababa, Ethiopia</span>
    </div>
  </div>
</footer>

<?php require APP . '/views/partials/flash.php'; ?>
<script src="<?= e(url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>?v=5.3.8" defer></script>
<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
<script src="<?= e(asset('assets/js/pwa.js')) ?>" defer></script>
</body>
</html>
