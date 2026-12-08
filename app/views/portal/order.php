<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div><a class="small text-decoration-none" href="<?= e(url('/account/orders')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> All orders</a><h2 class="h4 mb-0 mt-1"><?= e($order['project_title']) ?></h2></div>
</div>
<?= partial('order_overview', ['order' => $order, 'history' => $history, 'attachments' => $attachments]) ?>
