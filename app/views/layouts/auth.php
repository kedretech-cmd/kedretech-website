<!doctype html>
<html lang="en">
<head>
<?php require APP . '/views/partials/head.php'; ?>
</head>
<body>
<main class="kt-auth" id="main">
  <div class="kt-auth-card">
    <a class="kt-brand mb-4 justify-content-center" href="<?= e(url('/')) ?>"><?= logo_img('', 44) ?><span class="kt-brand-name"><?= e(site_name()) ?><small><?= e(setting('site_tagline')) ?></small></span></a>
    <?= $content ?>
    <p class="text-center mt-4 small"><a href="<?= e(url('/')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to the website</a></p>
  </div>
  <aside class="kt-auth-aside" aria-hidden="true">
    <p class="mb-0 fw-semibold" style="color:#9DB4BF"><?= e(site_name()) ?></p>
    <div>
      <h2 class="mb-3">Every order has its own conversation.</h2>
      <p style="color:#B9CDD7;max-width:30rem">Follow progress, share files and talk directly with the team building your project — all in one place.</p>
    </div>
    <p class="small mb-0" style="color:#9DB4BF"><?= e(setting('contact_phone')) ?> · @<?= e(setting('contact_telegram')) ?></p>
  </aside>
</main>
<?php require APP . '/views/partials/flash.php'; ?>
<script src="<?= e(url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>?v=5.3.8" defer></script>
<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
</body>
</html>
