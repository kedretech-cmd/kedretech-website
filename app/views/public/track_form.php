<?= partial('page_head', ['title' => 'Track an order', 'lead' => 'Open your tracking link from the confirmation page or e-mail — or enter your order number and private key below.', 'crumbs' => [['Track an order', null]]]) ?>
<section class="kt-section">
  <div class="container" style="max-width: 640px">
    <form class="kt-panel" method="post" action="<?= e(url('/track')) ?>" data-validate>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label kt-required" for="t-num">Order number</label>
        <input class="form-control" id="t-num" name="order_number" placeholder="KT-261111-ABCD" value="<?= e(old('order_number')) ?>" autocapitalize="characters" required data-error="t-num-err">
        <div class="kt-field-error" id="t-num-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> Enter your order number.</div>
      </div>
      <div class="mb-4">
        <label class="form-label kt-required" for="t-key">Private key or tracking link</label>
        <input class="form-control" id="t-key" name="access_key" required autocomplete="off" data-error="t-key-err">
        <div class="kt-field-error" id="t-key-err"><i class="bi bi-exclamation-circle" role="img" aria-label="Error"></i> Paste the key or the whole tracking link.</div>
      </div>
      <button class="btn btn-primary w-100" type="submit">Open order</button>
      <p class="small text-secondary mt-3 mb-0">Lost the link? <a href="<?= e(url('/login')) ?>">Sign in</a> if you ordered with an account, or contact us on <a href="https://t.me/<?= e(setting('contact_telegram')) ?>" target="_blank" rel="noopener">Telegram</a> with your order number.</p>
    </form>
  </div>
</section>
