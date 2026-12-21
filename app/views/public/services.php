<?= partial('page_head', ['title' => 'Services', 'lead' => 'From your first website to the systems that run your company — designed, built and supported by one team in Addis Ababa.', 'crumbs' => [['Services', null]]]) ?>
<section class="kt-section">
  <div class="container">
    <div class="row g-3 g-lg-4">
      <?php foreach ($services as $i => $s): ?>
        <div class="col-sm-6 col-lg-4"><?= partial('service_card', ['s' => $s, 'i' => $i]) ?></div>
      <?php endforeach; ?>
    </div>
    <?php if (!$services): ?><div class="kt-empty"><i class="bi bi-grid" aria-hidden="true"></i>Services will appear here soon.</div><?php endif; ?>
  </div>
</section>
<?php if ($pricingFaqs): ?>
<section class="kt-section kt-mist" aria-labelledby="pricing-h">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-4">
        <h2 id="pricing-h">How pricing works</h2>
        <p class="lead mt-3">Every project gets a free written quote with the scope, price and timeline before any work starts.</p>
        <a class="btn btn-primary" href="<?= e(url('/order')) ?>">Get a free quote</a>
      </div>
      <div class="col-lg-8">
        <div class="accordion kt-faq kt-faq-cards" id="pricingFaq">
          <?php foreach ($pricingFaqs as $i => $f): ?>
            <div class="accordion-item">
              <h3 class="accordion-header m-0"><button class="accordion-button<?= $i ? ' collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#pf<?= $i ?>" aria-expanded="<?= $i ? 'false' : 'true' ?>" aria-controls="pf<?= $i ?>"><?= e($f['question']) ?></button></h3>
              <div id="pf<?= $i ?>" class="accordion-collapse collapse<?= $i ? '' : ' show' ?>" data-bs-parent="#pricingFaq"><div class="accordion-body"><?= e($f['answer']) ?></div></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>
<section class="kt-section" aria-labelledby="explore-h">
  <div class="container text-center">
    <h2 id="explore-h">Explore our work and ideas</h2>
    <p class="lead mt-3">See real websites and apps we have built, and read practical guides for your business.</p>
    <p class="mt-4"><a class="btn btn-primary btn-lg me-2" href="<?= e(url('/portfolio')) ?>">See our website portfolio</a>
    <a class="btn btn-outline-primary btn-lg" href="<?= e(url('/blog')) ?>">Read our business blog</a></p>
  </div>
</section>
<?= partial('cta') ?>
