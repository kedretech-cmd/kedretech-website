<section class="kt-section-sm pb-5" aria-labelledby="cta-h">
  <div class="container">
    <div class="kt-cta kt-reveal">
      <div class="row align-items-center g-4 position-relative" style="z-index:1">
        <div class="col-lg-7">
          <h2 id="cta-h"><?= e(setting('cta_title', 'Have a project in mind?')) ?></h2>
          <p class="mb-0"><?= e(setting('cta_text')) ?></p>
        </div>
        <div class="col-lg-5 d-flex flex-wrap gap-2 justify-content-lg-end">
          <a class="btn btn-primary btn-lg" href="<?= e(url('/order')) ?>">Start your order</a>
          <?php if ($tgo = telegram_bot_link('order')): ?><a class="btn btn-light-outline btn-lg" href="<?= e($tgo) ?>" rel="noopener" target="_blank"><i class="bi bi-telegram me-2" aria-hidden="true"></i>Order on Telegram</a>
          <?php elseif ($tg = setting('contact_telegram')): ?><a class="btn btn-light-outline btn-lg" href="https://t.me/<?= e($tg) ?>" rel="noopener" target="_blank"><i class="bi bi-telegram me-2" aria-hidden="true"></i>Message on Telegram</a><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
