<?php
$isCustomer = $u && (int)$u['is_staff'] !== 1;
$pick = (string)old('service_id', '');
if ($pick === '' && $selected !== '') foreach ($services as $s) if ($s['slug'] === $selected) $pick = (string)$s['id'];
$err = errors();
$errIcon = '<i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> ';
?>
<?= partial('page_head', ['title' => 'Start a project', 'lead' => 'Tell us what you need. It takes about three minutes, and you’ll get an order number and a private conversation with our team straight away.', 'crumbs' => [['Start a project', null]]]) ?>
<section class="kt-section">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-8">
        <?php if (!$u): ?>
          <div class="alert alert-light border d-flex flex-wrap gap-2 justify-content-between align-items-center mb-4">
            <span><i class="bi bi-person-check me-2 text-primary" aria-hidden="true"></i>Have an account? Sign in to keep all your orders in one place.</span>
            <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/login')) ?>">Sign in</a>
          </div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/order')) ?>" enctype="multipart/form-data" data-validate>
          <?= csrf_field() ?><?= honeypot_field() ?>

          <fieldset class="kt-form-step">
            <h2><span class="kt-step-n" aria-hidden="true">1</span>Which service do you need?</h2>
            <legend class="visually-hidden">Service</legend>
            <div class="kt-service-pick">
              <?php foreach ($services as $i => $s): ?>
                <div>
                  <input type="radio" name="service_id" id="svc<?= (int)$s['id'] ?>" value="<?= (int)$s['id'] ?>" <?= $pick === (string)$s['id'] ? 'checked' : '' ?> <?= $i === 0 ? 'required' : '' ?>>
                  <label for="svc<?= (int)$s['id'] ?>"><i class="bi <?= e($s['icon']) ?>" aria-hidden="true"></i><?= e($s['title']) ?></label>
                </div>
              <?php endforeach; ?>
            </div>
            <?php if (isset($err['service_id'])): ?><div class="text-danger small mt-2"><?= $errIcon . e($err['service_id']) ?></div><?php endif; ?>
          </fieldset>

          <fieldset class="kt-form-step">
            <h2><span class="kt-step-n" aria-hidden="true">2</span>About the project</h2>
            <legend class="visually-hidden">Project</legend>
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label kt-required" for="o-title">Project title</label>
                <input class="form-control<?= invalid('project_title') ?>" id="o-title" name="project_title" required minlength="3" maxlength="160" placeholder="e.g. Website for my bakery" value="<?= e(old('project_title')) ?>" data-error="o-title-err">
                <div class="kt-field-error" id="o-title-err"><?= $errIcon ?>Give your project a short title.</div>
                <?= field_error('project_title') ?>
              </div>
              <div class="col-12">
                <label class="form-label kt-required" for="o-desc">Describe your project</label>
                <span class="form-text d-block mb-1" id="o-desc-hint">What should it do, who is it for, and are there examples you like?</span>
                <textarea class="form-control<?= invalid('description') ?>" id="o-desc" name="description" rows="6" required minlength="20" maxlength="10000" aria-describedby="o-desc-hint" data-error="o-desc-err"><?= e(old('description')) ?></textarea>
                <div class="kt-field-error" id="o-desc-err"><?= $errIcon ?>Write at least a couple of sentences (20+ characters).</div>
                <?= field_error('description') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label kt-required" for="o-budget">Budget range</label>
                <select class="form-select<?= invalid('budget_range') ?>" id="o-budget" name="budget_range" required data-error="o-budget-err">
                  <option value="">Choose a range</option>
                  <?php foreach (budget_options() as $b): ?><option <?= old('budget_range') === $b ? 'selected' : '' ?>><?= e($b) ?></option><?php endforeach; ?>
                </select>
                <div class="kt-field-error" id="o-budget-err"><?= $errIcon ?>Choose a budget range.</div>
                <?= field_error('budget_range') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="o-deadline">Preferred deadline</label>
                <input class="form-control<?= invalid('deadline') ?>" id="o-deadline" type="date" name="deadline" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e(old('deadline')) ?>" data-error="o-deadline-err">
                <div class="kt-field-error" id="o-deadline-err"><?= $errIcon ?>Choose a date in the future.</div>
                <?= field_error('deadline') ?>
              </div>
              <div class="col-12">
                <label class="form-label" for="o-extra">Additional requirements</label>
                <textarea class="form-control" id="o-extra" name="additional_requirements" rows="3" maxlength="5000" placeholder="Languages (English / Amharic), payment methods, hosting, integrations…"><?= e(old('additional_requirements')) ?></textarea>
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
          </fieldset>

          <fieldset class="kt-form-step">
            <h2><span class="kt-step-n" aria-hidden="true">3</span>How can we reach you?</h2>
            <legend class="visually-hidden">Contact details</legend>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label kt-required" for="o-name">Full name</label>
                <input class="form-control<?= invalid('customer_name') ?>" id="o-name" name="customer_name" required minlength="2" maxlength="120" autocomplete="name" value="<?= e(old('customer_name', $isCustomer ? $u['name'] : '')) ?>" data-error="o-name-err">
                <div class="kt-field-error" id="o-name-err"><?= $errIcon ?>Enter your full name.</div>
                <?= field_error('customer_name') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label kt-required" for="o-email">E-mail</label>
                <input class="form-control<?= invalid('customer_email') ?>" id="o-email" type="email" name="customer_email" required maxlength="180" autocomplete="email" value="<?= e(old('customer_email', $isCustomer ? $u['email'] : '')) ?>" data-error="o-email-err">
                <div class="kt-field-error" id="o-email-err"><?= $errIcon ?>Enter an e-mail address in the format you@example.com.</div>
                <?= field_error('customer_email') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label kt-required" for="o-phone">Phone</label>
                <input class="form-control<?= invalid('customer_phone') ?>" id="o-phone" type="tel" name="customer_phone" required pattern="\+?[0-9 ()\-]{7,20}" maxlength="40" autocomplete="tel" placeholder="09XXXXXXXX" value="<?= e(old('customer_phone', $isCustomer ? (string)$u['phone'] : '')) ?>" data-error="o-phone-err">
                <div class="kt-field-error" id="o-phone-err"><?= $errIcon ?>Enter a phone number using digits, for example 0912345678.</div>
                <?= field_error('customer_phone') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="o-tg">Telegram username <span class="text-secondary fw-normal">(optional)</span></label>
                <div class="input-group">
                  <span class="input-group-text">@</span>
                  <input class="form-control<?= invalid('customer_telegram') ?>" id="o-tg" name="customer_telegram" maxlength="64" pattern="@?[A-Za-z0-9_]{4,32}" value="<?= e(old('customer_telegram', $isCustomer ? (string)$u['telegram'] : '')) ?>" data-error="o-tg-err">
                </div>
                <div class="kt-field-error" id="o-tg-err"><?= $errIcon ?>4–32 letters, numbers or underscores.</div>
                <?= field_error('customer_telegram') ?>
              </div>
              <div class="col-12">
                <div class="form-check">
                  <input class="form-check-input<?= invalid('agree') ?>" type="checkbox" id="o-agree" name="agree" value="1" required data-error="o-agree-err" <?= old('agree') ? 'checked' : '' ?>>
                  <label class="form-check-label" for="o-agree">You may contact me about this order. I’ve read the <a href="<?= e(url('/privacy')) ?>" target="_blank" rel="noopener">privacy policy<span class="visually-hidden"> (opens in a new tab)</span></a>.</label>
                  <div class="kt-field-error" id="o-agree-err"><?= $errIcon ?>Please confirm so we can contact you.</div>
                  <?= field_error('agree') ?>
                </div>
              </div>
            </div>
          </fieldset>

          <div class="d-flex flex-wrap gap-3 align-items-center pt-2">
            <button class="btn btn-primary btn-lg" type="submit" data-busy="Sending your order…">Submit order</button>
            <span class="text-secondary small">No payment now. We review your order and send a quote first.</span>
          </div>
        </form>
      </div>
      <div class="col-lg-4">
        <aside class="kt-panel kt-panel-tint kt-sticky">
          <h2 class="h5 mb-3">What happens next</h2>
          <ol class="kt-timeline mb-4">
            <li><strong>You get an order number</strong><small>Plus a private link to follow it and message us.</small></li>
            <li><strong>We review your request</strong><small>Usually within one working day, with any questions in your order conversation.</small></li>
            <li><strong>You receive a quote</strong><small>Clear scope, price and timeline before work begins.</small></li>
            <li><strong>We build and keep you updated</strong><small>Every status change shows up in your order.</small></li>
          </ol>
          <?php if ($tgo = telegram_bot_link($selected !== '' ? 'svc_' . $selected : 'order')): ?>
          <div class="kt-panel p-3 mb-3 bg-white">
            <p class="small fw-semibold mb-1"><i class="bi bi-telegram text-primary me-1" aria-hidden="true"></i>Prefer Telegram?</p>
            <p class="small text-secondary mb-2">Place the same order in our Telegram bot and chat with us there.</p>
            <a class="btn btn-sm btn-outline-primary" href="<?= e($tgo) ?>" target="_blank" rel="noopener">Order on Telegram</a>
          </div>
          <?php endif; ?>
          <p class="small mb-1 fw-semibold">Prefer to talk first?</p>
          <p class="small mb-0"><a href="tel:+<?= e(intl_phone(setting('contact_phone'))) ?>"><?= e(setting('contact_phone')) ?></a> · <a href="https://t.me/<?= e(setting('contact_telegram')) ?>" target="_blank" rel="noopener">@<?= e(setting('contact_telegram')) ?></a></p>
        </aside>
      </div>
    </div>
  </div>
</section>
