<?php $role = 'customer'; ?>
<?= partial('page_head', ['title' => $order['project_title'], 'lead' => null, 'crumbs' => [['Track an order', '/track'], [$order['order_number'], null]]]) ?>
<section class="kt-section pt-4">
  <div class="container">
    <?php if ($u && (int)$u['is_staff'] !== 1 && !$order['user_id']): ?>
      <form class="alert alert-light border d-flex flex-wrap gap-2 justify-content-between align-items-center" method="post" action="<?= e(url('/track/' . $order['order_number'] . '/claim')) ?>">
        <?= csrf_field() ?>
        <span>Add this order to your account so it’s always in your dashboard.</span>
        <button class="btn btn-sm btn-primary" type="submit">Add to my account</button>
      </form>
    <?php elseif (!$u): ?>
      <div class="alert alert-light border small mb-4">You’re viewing this order with its private link. <a href="<?= e(url('/register')) ?>">Create an account</a> to keep all your orders in one place.</div>
    <?php endif; ?>
    <?= partial('order_overview', ['order' => $order, 'history' => $history, 'attachments' => $attachments]) ?>
  </div>
</section>
