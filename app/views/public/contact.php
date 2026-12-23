<?php $map = setting('map_query'); $methods = contact_methods(); ?>
<?= partial('page_head', ['title' => 'Contact us', 'lead' => 'Call, text, message us on Telegram or WhatsApp, or send the form below. To start a project, the order form gets you an order number and a private conversation straight away.', 'crumbs' => [['Contact', null]]]) ?>
<section class="kt-section">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-5">
        <div class="kt-panel">
          <?php foreach ($methods as [$key, $label, $show, $ic, $href, $web]): if ($key === 'sms') continue; ?>
            <div class="kt-contact-row"><i class="bi <?= e($ic) ?>" aria-hidden="true"></i><div>
              <strong><?= $key === 'call' ? 'Phone — call or text' : e($label) ?></strong>
              <a href="<?= e($href) ?>"<?= $web ? ' target="_blank" rel="noopener"' : '' ?>><?= e($show) ?></a>
              <?php if ($key === 'call'): ?><span class="kt-contact-actions"><a href="<?= e($href) ?>"><i class="bi bi-telephone-outbound" aria-hidden="true"></i>Call</a><a href="sms:+<?= e(intl_phone(setting('contact_phone'))) ?>"><i class="bi bi-chat-text" aria-hidden="true"></i>Send a text</a></span><?php endif; ?>
            </div></div>
          <?php endforeach; ?>
          <?php if ($tgo = telegram_bot_link('order')): ?><div class="kt-contact-row"><i class="bi bi-robot" aria-hidden="true"></i><div><strong>Order on Telegram</strong><a href="<?= e($tgo) ?>" target="_blank" rel="noopener">@<?= e(setting('telegram_bot')) ?></a></div></div><?php endif; ?>
          <div class="kt-contact-row"><i class="bi bi-geo-alt" aria-hidden="true"></i><div><strong>Location</strong><?= setting('contact_street') ? e(setting('contact_street')) . '<br>' : '' ?><?= e(setting('contact_address', 'Addis Ababa, Ethiopia')) ?><?php if ($area = setting('service_area')): ?><span class="d-block small text-secondary mt-1"><?= e($area) ?></span><?php endif; ?></div></div>
          <?php if (is_staff() && !setting('contact_street')): ?><div class="kt-contact-row"><i class="bi bi-pencil-square" aria-hidden="true"></i><div><strong>Street address — placeholder (staff only)</strong><span class="small">Add your street address in <a href="<?= e(url('/admin/settings', ['tab' => 'contact'])) ?>">Admin → Settings → Contact</a>. Visitors don’t see this note.</span></div></div><?php endif; ?>
          <?php if ($h = setting('contact_hours')): ?><div class="kt-contact-row"><i class="bi bi-clock" aria-hidden="true"></i><div><strong>Working hours</strong><?= e($h) ?></div></div><?php endif; ?>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="kt-panel" id="contact-form">
          <h2 class="h3 mb-1">Send us a message</h2>
          <p class="text-secondary mb-4">We reply within one working day. Fields marked * are required.</p>
          <form method="post" action="<?= e(url('/contact')) ?>" data-validate>
            <?= csrf_field() ?><?= honeypot_field() ?>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label kt-required" for="c-name">Your name</label>
                <input class="form-control<?= invalid('name') ?>" id="c-name" name="name" required minlength="2" maxlength="120" autocomplete="name" value="<?= e(old('name', current_user()['name'] ?? '')) ?>" data-error="c-name-err">
                <div class="kt-field-error" id="c-name-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> Enter your name.</div>
                <?= field_error('name') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label kt-required" for="c-email">E-mail</label>
                <input class="form-control<?= invalid('email') ?>" id="c-email" type="email" name="email" required maxlength="180" autocomplete="email" value="<?= e(old('email', current_user()['email'] ?? '')) ?>" data-error="c-email-err">
                <div class="kt-field-error" id="c-email-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> Enter an e-mail address in the format you@example.com.</div>
                <?= field_error('email') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="c-phone">Phone</label>
                <input class="form-control<?= invalid('phone') ?>" id="c-phone" type="tel" name="phone" maxlength="40" autocomplete="tel" pattern="\+?[0-9 ()\-]{7,20}" value="<?= e(old('phone')) ?>" data-error="c-phone-err">
                <div class="kt-field-error" id="c-phone-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> Use digits, for example 0912345678.</div>
                <?= field_error('phone') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label kt-required" for="c-subject">Subject</label>
                <input class="form-control<?= invalid('subject') ?>" id="c-subject" name="subject" required minlength="3" maxlength="160" value="<?= e(old('subject')) ?>" data-error="c-subject-err">
                <div class="kt-field-error" id="c-subject-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> Enter a short subject.</div>
                <?= field_error('subject') ?>
              </div>
              <div class="col-12">
                <label class="form-label kt-required" for="c-message">Message</label>
                <textarea class="form-control<?= invalid('message') ?>" id="c-message" name="message" rows="6" required minlength="10" maxlength="5000" data-error="c-message-err"><?= e(old('message')) ?></textarea>
                <div class="kt-field-error" id="c-message-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> Write at least a sentence (10+ characters).</div>
                <?= field_error('message') ?>
              </div>
              <div class="col-12 d-flex flex-wrap gap-3 align-items-center justify-content-between">
                <small class="text-secondary">We use your details only to reply. <a href="<?= e(url('/privacy')) ?>">Privacy policy</a></small>
                <button class="btn btn-primary btn-lg" type="submit">Send message</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
    <?php $social = social_links(); if ($social || $map): ?>
    <div class="row g-4 g-lg-5 mt-1">
      <?php if ($social): ?>
      <div class="col-lg-5">
        <h2 class="h6 mb-2">Follow us</h2>
        <ul class="kt-follow kt-follow-light">
          <?php foreach ($social as $so): ?><li><a href="<?= e($so['url']) ?>" target="_blank" rel="noopener"><i class="bi <?= e($so['icon']) ?>" aria-hidden="true"></i><span><strong><?= e($so['label']) ?></strong><small><?= e($so['display']) ?></small></span><span class="visually-hidden"> (opens in a new tab)</span></a></li>
          <?php endforeach; ?></ul>
      </div>
      <?php endif; ?>
      <?php if ($map): ?>
      <div class="<?= $social ? 'col-lg-7' : 'col-12' ?>">
        <iframe class="kt-map" title="Map showing <?= e($map) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=<?= e(rawurlencode($map)) ?>&amp;output=embed"></iframe>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
