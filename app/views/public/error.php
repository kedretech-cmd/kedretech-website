<section class="kt-section">
  <div class="container text-center" style="max-width: 560px">
    <p class="kt-display text-secondary" style="font-size:4rem;line-height:1"><?= (int)$code ?></p>
    <h1 class="h2"><?= e($title) ?></h1>
    <p class="lead mx-auto"><?= e($message) ?></p>
    <div class="d-flex justify-content-center flex-wrap gap-2 mt-4">
      <a class="btn btn-primary" href="<?= e(url('/')) ?>">Go to the home page</a>
      <a class="btn btn-outline-primary" href="<?= e(url('/contact')) ?>">Contact us</a>
    </div>
  </div>
</section>
