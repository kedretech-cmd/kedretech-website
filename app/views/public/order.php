<?php
$isCustomer = $u && (int)$u['is_staff'] !== 1;
$pick = (string)old('service_id', '');
if ($pick === '' && $selected !== '') foreach ($services as $s) if ($s['slug'] === $selected) $pick = (string)$s['id'];
$err = errors();
$errIcon = '<i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> ';
?>
<?= partial('page_head', ['title' => 'Start a project', 'lead' => 'Pick a service, tell us in one sentence, leave your phone — done in under a minute. No payment now.', 'crumbs' => [['Start a project', null]]]) ?>
<section class="kt-section">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-8">
        <form method="post" action="<?= e(url('/order')) ?>" enctype="multipart/form-data" data-validate class="kt-order-simple">
          <?= csrf_field() ?><?= honeypot_field() ?>

          <?php $chosen = null; foreach ($services as $s) if ((string)$s['id'] === $pick) $chosen = $s; ?>
          <?php if ($chosen && $selected !== ''): ?>
          <div class="d-flex align-items-center gap-3 p-3 rounded-4 border bg-light mb-1">
            <span class="fs-3 text-primary"><i class="bi <?= e($chosen['icon']) ?>" aria-hidden="true"></i></span>
            <div class="flex-grow-1"><small class="text-secondary d-block">You chose</small><strong class="fs-5"><?= e($chosen['title']) ?></strong></div>
            <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/order')) ?>">Change</a>
          </div>
          <input type="hidden" name="service_id" value="<?= (int)$chosen['id'] ?>">
          <?php else: ?>
          <h2 class="h4 mb-3">What do you need?</h2>
          <div class="kt-service-pick kt-service-pick-grid">
            <?php foreach ($services as $i => $s): ?>
              <div>
                <input type="radio" name="service_id" id="svc<?= (int)$s['id'] ?>" value="<?= (int)$s['id'] ?>" <?= $pick === (string)$s['id'] ? 'checked' : '' ?> <?= $i === 0 ? 'required' : '' ?>>
                <label for="svc<?= (int)$s['id'] ?>"><i class="bi <?= e($s['icon']) ?>" aria-hidden="true"></i><?= e($s['title']) ?></label>
              </div>
            <?php endforeach; ?>
          </div>
          <?php if (isset($err['service_id'])): ?><div class="text-danger small mt-2"><?= $errIcon . e($err['service_id']) ?></div><?php endif; ?>
          <?php endif; ?>

          <div class="mt-4">
            <label class="form-label fw-semibold" for="o-desc">Tell us about it</label>
            <textarea class="form-control form-control-lg<?= invalid('description') ?>" id="o-desc" name="description" rows="3" required minlength="10" maxlength="10000" placeholder="e.g. I need a website for my bakery in Addis Ababa, with a menu and online orders." data-error="o-desc-err"><?= e(old('description')) ?></textarea>
            <div class="kt-field-error" id="o-desc-err"><?= $errIcon ?>Write at least one short sentence.</div>
            <?= field_error('description') ?>
          </div>

          <div class="row g-3 mt-1">
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="o-name">Your name</label>
              <input class="form-control form-control-lg<?= invalid('customer_name') ?>" id="o-name" name="customer_name" required minlength="2" maxlength="120" autocomplete="name" placeholder="Full name" value="<?= e(old('customer_name', $isCustomer ? $u['name'] : '')) ?>" data-error="o-name-err">
              <div class="kt-field-error" id="o-name-err"><?= $errIcon ?>Enter your name.</div>
              <?= field_error('customer_name') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="o-phone">Phone / Telegram</label>
              <input class="form-control form-control-lg<?= invalid('customer_phone') ?>" id="o-phone" type="tel" name="customer_phone" required pattern="\+?[0-9 ()\-]{7,20}" maxlength="40" autocomplete="tel" placeholder="09XXXXXXXX" value="<?= e(old('customer_phone', $isCustomer ? (string)$u['phone'] : '')) ?>" data-error="o-phone-err">
              <div class="kt-field-error" id="o-phone-err"><?= $errIcon ?>Enter a phone number, for example 0912345678.</div>
              <?= field_error('customer_phone') ?>
            </div>
          </div>

          <details class="kt-order-more mt-4">
            <summary>Add more details <span class="text-secondary fw-normal">(optional — budget, deadline, files…)</span></summary>
            <div class="row g-3 mt-1">
              <div class="col-md-6">
                <label class="form-label" for="o-email">E-mail <span class="text-secondary fw-normal">(optional)</span></label>
                <input class="form-control<?= invalid('customer_email') ?>" id="o-email" type="email" name="customer_email" maxlength="180" autocomplete="email" placeholder="you@example.com" value="<?= e(old('customer_email', $isCustomer ? $u['email'] : '')) ?>" data-error="o-email-err">
                <div class="kt-field-error" id="o-email-err"><?= $errIcon ?>Enter an e-mail address in the format you@example.com.</div>
                <?= field_error('customer_email') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="o-budget">Budget range</label>
                <select class="form-select" id="o-budget" name="budget_range">
                  <option value="">Not sure yet</option>
                  <?php foreach (budget_options() as $b): ?><option <?= old('budget_range') === $b ? 'selected' : '' ?>><?= e($b) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="o-deadline">Preferred deadline</label>
                <input class="form-control<?= invalid('deadline') ?>" id="o-deadline" type="date" name="deadline" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e(old('deadline')) ?>" data-error="o-deadline-err">
                <div class="kt-field-error" id="o-deadline-err"><?= $errIcon ?>Choose a date in the future.</div>
                <?= field_error('deadline') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="o-tg">Telegram username</label>
                <div class="input-group">
                  <span class="input-group-text">@</span>
                  <input class="form-control<?= invalid('customer_telegram') ?>" id="o-tg" name="customer_telegram" maxlength="64" pattern="@?[A-Za-z0-9_]{4,32}" value="<?= e(old('customer_telegram', $isCustomer ? (string)$u['telegram'] : '')) ?>" data-error="o-tg-err">
                </div>
                <div class="kt-field-error" id="o-tg-err"><?= $errIcon ?>4–32 letters, numbers or underscores.</div>
                <?= field_error('customer_telegram') ?>
              </div>
              <div class="col-12">
                <span class="form-label d-block">Reference files</span>
                <div class="kt-drop" data-file-drop>
                  <i class="bi bi-cloud-arrow-up fs-3 text-primary d-block" aria-hidden="true"></i>
                  <span class="fw-semibold">Drop files here or tap to choose</span>
                  <small class="d-block text-secondary">Logos, sketches, documents · up to <?= upload_max_files() ?> files, <?= (int)config('uploads.max_file_mb', 10) ?> MB each</small>
                  <input type="file" name="attachments[]" multiple accept="<?= e(attachment_accept()) ?>" data-max-mb="<?= (int)config('uploads.max_file_mb', 10) ?>" aria-label="Reference files">
                </div>
                <ul class="kt-file-list"></ul>
                <?php if (isset($err['attachments'])): ?><div class="text-danger small mt-2"><?= $errIcon . e($err['attachments']) ?></div><?php endif; ?>
              </div>
            </div>
          </details>

          <input type="hidden" name="agree" value="1">
          <button class="btn btn-primary btn-lg w-100 mt-4 py-3 fs-5" type="submit" data-busy="Sending…">Send my order <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></button>
          <p class="text-secondary small text-center mt-2 mb-0">No payment now — we review and send a quote first. By sending, you agree we may contact you about this order (<a href="<?= e(url('/privacy')) ?>" target="_blank" rel="noopener">privacy policy</a>).</p>
          <?php if (!$u): ?><p class="text-secondary small text-center mt-2 mb-0">Have an account? <a href="<?= e(url('/login')) ?>">Sign in</a> to keep orders in one place.</p><?php endif; ?>
        </form>
      </div>
      <div class="col-lg-4">
        <aside class="kt-panel kt-panel-tint kt-sticky">
          <h2 class="h5 mb-3">What happens next</h2>
          <ol class="kt-timeline mb-4">
            <li><strong>You get an order number</strong><small>Plus a private link to follow it and message us.</small></li>
            <li><strong>We review your request</strong><small>Usually within one working day.</small></li>
            <li><strong>You receive a quote</strong><small>Clear scope, price and timeline before work begins.</small></li>
          </ol>
          <?php if ($tgo = telegram_bot_link($selected !== '' ? 'svc_' . $selected : 'order')): ?>
          <a class="btn btn-outline-primary w-100 mb-2" href="<?= e($tgo) ?>" target="_blank" rel="noopener"><i class="bi bi-telegram me-1" aria-hidden="true"></i>Order on Telegram instead</a>
          <?php endif; ?>
          <p class="small mb-0 text-center">Prefer to talk? <a href="tel:+<?= e(intl_phone(setting('contact_phone'))) ?>"><?= e(setting('contact_phone')) ?></a></p>
        </aside>
      </div>
    </div>
  </div>
</section>
