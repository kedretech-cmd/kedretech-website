<?php $o = $order; ?>
<div class="kt-admin-head">
  <div>
    <a class="small text-decoration-none" href="<?= e(url('/admin/orders')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Orders</a>
    <h1 class="mt-1"><?= e($o['project_title']) ?></h1>
    <p><?= e($o['order_number']) ?> · <?= e($o['service_name']) ?> · placed <?= e(fmt_datetime($o['created_at'])) ?></p>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-center"><?= status_badge($o['status'], true) ?></div>
</div>

<div class="row g-3">
  <div class="col-xxl-7 col-xl-7">
    <div class="kt-card mb-3">
      <div class="kt-card-head"><h2>What the customer asked</h2></div>
      <div class="kt-card-body"><div style="white-space:pre-wrap"><?= e($o['description']) ?></div>
      <p class="small text-secondary mt-2 mb-0"><?= e($o['customer_name']) ?> · <?= e($o['customer_phone']) ?><?= $o['customer_email'] ? ' · ' . e($o['customer_email']) : '' ?> · Budget: <?= e($o['budget_range']) ?></p></div>
    </div>
    <?php if (can('messages.manage')): ?>
      <?= partial('chat', ['order' => $o, 'role' => 'staff']) ?>
    <?php else: ?>
      <div class="kt-card kt-card-body text-secondary">Your role can view orders but not message customers.</div>
    <?php endif; ?>
  </div>

  <div class="col-xxl-5 col-xl-5">
    <?php if (can('orders.manage')): ?>
    <div class="kt-card mb-3">
      <div class="kt-card-head"><h2>Update status</h2></div>
      <div class="kt-card-body">
        <?php if (in_array($o['status'], ['pending', 'under_review'], true)): ?>
        <div class="d-flex gap-2 mb-3">
          <form method="post" action="<?= e(url('/admin/orders/' . $o['id'] . '/status')) ?>" class="flex-grow-1"><?= csrf_field() ?><input type="hidden" name="status" value="accepted"><input type="hidden" name="progress" value="25"><input type="hidden" name="email_customer" value="1"><input type="hidden" name="note" value="Your order has been accepted. We’ll share the next steps here."><button class="btn btn-success w-100" type="submit"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Accept</button></form>
          <button class="btn btn-outline-danger flex-grow-1" type="button" data-bs-toggle="collapse" data-bs-target="#rejectBox" aria-expanded="false"><i class="bi bi-x-circle me-1" aria-hidden="true"></i>Reject</button>
        </div>
        <form class="collapse mb-3" id="rejectBox" method="post" action="<?= e(url('/admin/orders/' . $o['id'] . '/status')) ?>"><?= csrf_field() ?>
          <input type="hidden" name="status" value="cancelled"><input type="hidden" name="email_customer" value="1">
          <label class="form-label small" for="rejNote">Reason (the customer will see this)</label>
          <textarea class="form-control mb-2" id="rejNote" name="note" rows="2" required maxlength="500"></textarea>
          <button class="btn btn-danger btn-sm" type="submit">Reject order</button>
        </form>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/admin/orders/' . $o['id'] . '/status')) ?>">
          <?= csrf_field() ?>
          <div class="row g-2">
            <div class="col-sm-7"><label class="form-label small" for="statusSelect">Status</label><select class="form-select" id="statusSelect" name="status"><?php foreach (ORDER_STATUSES as $k => $s): ?><option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= e(status_label($k, true)) ?></option><?php endforeach; ?></select></div>
            <div class="col-sm-5"><label class="form-label small" for="progressInput">Progress <output id="progressOut" class="fw-semibold"><?= (int)$o['progress'] ?>%</output></label><input class="form-range mt-2" id="progressInput" type="range" name="progress" min="0" max="100" step="5" value="<?= (int)$o['progress'] ?>"></div>
            <div class="col-12"><label class="form-label small" for="statusNote">Message to the customer <span class="text-secondary fw-normal">(optional, required to cancel)</span></label><textarea class="form-control" id="statusNote" name="note" rows="2" maxlength="500" placeholder="e.g. Design drafts are ready for your review."></textarea></div>
            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div class="form-check"><input class="form-check-input" type="checkbox" id="emailCust" name="email_customer" value="1" checked><label class="form-check-label small" for="emailCust">E-mail the customer</label></div>
              <button class="btn btn-primary" type="submit">Save update</button>
            </div>
          </div>
        </form>
      </div>
    </div>
    <?php endif; ?>

    <div class="kt-card mb-3">
      <div class="kt-card-head"><h2>Customer</h2><?php if ($o['user_id'] && can('customers.view')): ?><a class="small" href="<?= e(url('/admin/customers/' . $o['user_id'])) ?>">Profile</a><?php endif; ?></div>
      <div class="kt-card-body">
        <dl class="kt-dl mb-3">
          <dt>Name</dt><dd><?= e($o['customer_name']) ?> <?= $o['user_id'] ? '<span class="badge text-bg-light border">Account</span>' : '<span class="badge text-bg-light border">Guest</span>' ?></dd>
          <dt>E-mail</dt><dd><?= e($o['customer_email']) ?></dd>
          <dt>Phone</dt><dd><?= e($o['customer_phone']) ?></dd>
          <?php if ($o['customer_telegram']): ?><dt>Telegram</dt><dd>@<?= e($o['customer_telegram']) ?></dd><?php endif; ?>
        </dl>
        <div class="d-flex flex-wrap gap-2"><?php foreach (contact_links($o) as [$l, $ic, $href]): ?><a class="btn btn-sm btn-outline-primary" href="<?= e($href) ?>"<?= str_starts_with($href, 'http') ? ' target="_blank" rel="noopener"' : '' ?>><i class="bi <?= $ic ?> me-1" aria-hidden="true"></i><?= e($l) ?></a><?php endforeach; ?></div>
      </div>
    </div>

    <?php if (can('orders.manage')): $trk = ($k = decrypt_secret($o['access_token_enc'] ?? null)) ? order_tracking_url($o['order_number'], $k) : null; ?>
    <div class="kt-card mb-3" id="share">
      <div class="kt-card-head"><h2>Customer’s tracking link</h2></div>
      <div class="kt-card-body">
        <?php if ($trk): ?>
          <div class="input-group input-group-sm mb-2"><input class="form-control" id="trkLink" value="<?= e($trk) ?>" readonly aria-label="Tracking link"><button class="btn btn-outline-primary" type="button" data-copy="trkLink">Copy</button></div>
          <div class="d-flex flex-wrap gap-2 mb-2">
            <?php foreach (share_links('Hello ' . $o['customer_name'] . ', follow your order ' . $o['order_number'] . ' and chat with ' . site_name() . ' here:', $trk, $o['customer_phone']) as [$l, $ic, $href]): ?>
              <a class="btn btn-sm btn-outline-primary" href="<?= e($href) ?>" target="_blank" rel="noopener"><i class="bi <?= $ic ?> me-1" aria-hidden="true"></i><?= e($l) ?></a>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="small text-secondary mb-2">The link for this order can’t be shown (it was created before links could be re-shared).</p>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/admin/orders/' . $o['id'] . '/link')) ?>" data-confirm="Create a new link? The customer’s current link will stop working."><?= csrf_field() ?><button class="btn btn-sm btn-link px-0" type="submit"><?= $trk ? 'Replace with a new link' : 'Create a new tracking link' ?></button></form>
      </div>
    </div>
    <?php endif; ?>

    <div class="kt-card mb-3">
      <div class="kt-card-head"><h2>Project</h2></div>
      <div class="kt-card-body">
        <dl class="kt-dl mb-3">
          <dt>Service</dt><dd><?= e($o['service_name']) ?></dd>
          <dt>Budget</dt><dd><?= e($o['budget_range']) ?></dd>
          <dt>Deadline</dt><dd><?= e($o['deadline'] ? fmt_date($o['deadline']) : 'Flexible') ?></dd>
          <?php if ($o['accepted_at']): ?><dt>Accepted</dt><dd><?= e(fmt_datetime($o['accepted_at'])) ?></dd><?php endif; ?>
          <?php if ($o['completed_at']): ?><dt>Completed</dt><dd><?= e(fmt_datetime($o['completed_at'])) ?></dd><?php endif; ?>
        </dl>
        <h3 class="h6">Description</h3>
        <div class="small mb-3" style="white-space:pre-wrap"><?= e($o['description']) ?></div>
        <?php if ($o['additional_requirements']): ?><h3 class="h6">Additional requirements</h3><div class="small" style="white-space:pre-wrap"><?= e($o['additional_requirements']) ?></div><?php endif; ?>
      </div>
    </div>

    <div class="kt-card mb-3">
      <div class="kt-card-head"><h2>Files (<?= count($attachments) ?>)</h2></div>
      <div class="kt-card-body">
        <?php if ($attachments): ?><ul class="list-unstyled small mb-0"><?php foreach ($attachments as $a): ?>
          <li class="d-flex justify-content-between gap-2 py-2 border-bottom"><span class="text-truncate"><i class="bi bi-paperclip me-1" aria-hidden="true"></i><?= e($a['original_name']) ?><small class="d-block text-secondary"><?= e(file_size((int)$a['size_bytes'])) ?> · <?= e($a['uploader'] ?: 'Customer') ?> · <?= e(fmt_date($a['created_at'])) ?></small></span>
          <span class="d-flex gap-1 flex-none"><a class="btn btn-sm btn-light" href="<?= e(url('/files/order/' . $a['id'])) ?>" target="_blank" rel="noopener" aria-label="Open <?= e($a['original_name']) ?>"><i class="bi bi-eye" aria-hidden="true"></i></a><a class="btn btn-sm btn-light" href="<?= e(url('/files/order/' . $a['id'], ['download' => 1])) ?>" aria-label="Download <?= e($a['original_name']) ?>"><i class="bi bi-download" aria-hidden="true"></i></a></span></li>
        <?php endforeach; ?></ul><?php else: ?><p class="small text-secondary mb-0">No files yet. Files sent in the conversation appear here too.</p><?php endif; ?>
      </div>
    </div>

    <div class="kt-card mb-3" id="notes">
      <div class="kt-card-head"><h2><i class="bi bi-lock me-1" aria-hidden="true"></i>Internal notes</h2><span class="small text-secondary">Staff only</span></div>
      <div class="kt-card-body">
        <?php foreach ($notes as $n): ?><div class="kt-note"><?= e($n['note']) ?><small class="d-block text-secondary mt-1"><?= e($n['name'] ?: 'Staff') ?> · <?= e(fmt_datetime($n['created_at'])) ?></small></div><?php endforeach; ?>
        <?php if (can('orders.manage')): ?>
        <form method="post" action="<?= e(url('/admin/orders/' . $o['id'] . '/note')) ?>"><?= csrf_field() ?>
          <label class="visually-hidden" for="noteText">Add internal note</label>
          <textarea class="form-control mb-2" id="noteText" name="note" rows="2" required placeholder="Add a note for the team…"></textarea>
          <button class="btn btn-sm btn-outline-primary" type="submit">Add note</button>
        </form>
        <?php endif; ?>
      </div>
    </div>

    <div class="kt-card mb-3">
      <div class="kt-card-head"><h2>Status history</h2></div>
      <div class="kt-card-body"><ol class="kt-timeline mb-0"><?php foreach ($history as $h): ?><li><strong><?= e(status_label($h['new_status'], true)) ?></strong><?php if ($h['note']): ?><span class="d-block small"><?= e($h['note']) ?></span><?php endif; ?><small><?= e($h['name'] ?: 'System') ?> · <?= e(fmt_datetime($h['created_at'])) ?></small></li><?php endforeach; ?></ol></div>
    </div>

    <?php if ($otherOrders): ?>
    <div class="kt-card mb-3">
      <div class="kt-card-head"><h2>Other orders from this customer</h2></div>
      <div class="kt-card-body"><?php foreach ($otherOrders as $x): ?><a class="d-flex justify-content-between gap-2 small py-1 text-decoration-none" href="<?= e(url('/admin/orders/' . $x['id'])) ?>"><span class="text-truncate"><?= e($x['order_number']) ?> · <?= e($x['project_title']) ?></span><?= status_badge($x['status'], true) ?></a><?php endforeach; ?></div>
    </div>
    <?php endif; ?>

    <?php if (can('orders.delete')): ?>
    <div class="kt-card border-danger-subtle" id="danger">
      <div class="kt-card-head"><h2 class="text-danger">Delete order</h2></div>
      <div class="kt-card-body">
        <p class="small text-secondary">Deletes the order, its conversation and every uploaded file permanently. Cancel instead if you only want to close it.</p>
        <form method="post" action="<?= e(url('/admin/orders/' . $o['id'] . '/delete')) ?>" class="row g-2" data-confirm="Permanently delete <?= e($o['order_number']) ?> and all its files?">
          <?= csrf_field() ?>
          <div class="col-sm-6"><label class="form-label small" for="delNum">Type <strong><?= e($o['order_number']) ?></strong></label><input class="form-control form-control-sm" id="delNum" name="confirm_number" required autocomplete="off"></div>
          <div class="col-sm-6"><label class="form-label small" for="delPw">Your password</label><input class="form-control form-control-sm" id="delPw" type="password" name="current_password" required autocomplete="current-password"></div>
          <div class="col-12"><button class="btn btn-sm btn-outline-danger" type="submit">Delete permanently</button></div>
        </form>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>
