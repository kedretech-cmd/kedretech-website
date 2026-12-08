<div class="kt-admin-head"><div><h1>Inquiries</h1><p>Messages from the contact form. Open one to reply — the sender sees your reply on their private conversation page.</p></div></div>
<nav class="kt-tabs" aria-label="Filter inquiries"><?php foreach (['' => 'Open', 'new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'archived' => 'Archived'] as $k => $l): ?><a class="<?= $status === $k ? 'active' : '' ?>" href="<?= e(url('/admin/inquiries', array_filter(['status' => $k]))) ?>"><?= $l ?></a><?php endforeach; ?></nav>
<form class="mb-3" method="get"><input type="hidden" name="status" value="<?= e($status) ?>"><div class="input-group" style="max-width:420px"><input class="form-control" type="search" name="q" value="<?= e(query('q')) ?>" placeholder="Search inquiries" aria-label="Search inquiries"><button class="btn btn-outline-primary" type="submit">Search</button></div></form>
<div class="kt-card">
  <?php if ($items): ?><div class="table-responsive"><table class="table kt-table kt-table-stack table-hover">
    <thead><tr><th>From</th><th>Subject</th><th>Last activity</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($items as $i): ?><tr>
      <td class="kt-td-main"><a class="kt-row-link" href="<?= e(url('/admin/inquiries/' . $i['id'])) ?>"><?= $i['status'] === 'new' ? '<strong>' . e($i['name']) . '</strong>' : e($i['name']) ?></a><?php if ($i['unread']): ?> <span class="kt-badge-dot" title="Unread replies"><?= (int)$i['unread'] ?></span><?php endif; ?><div class="small text-secondary"><?= e($i['email']) ?></div></td>
      <td data-label="Subject"><?= e($i['subject']) ?><div class="small text-secondary text-truncate" style="max-width:340px"><?= e(excerpt($i['message'], 90)) ?></div></td>
      <td data-label="Last activity" class="text-nowrap"><?= e(time_ago($i['last_reply_at'] ?: $i['created_at'])) ?><?php if ($i['replies']): ?><div class="small text-secondary"><?= (int)$i['replies'] ?> message<?= $i['replies'] > 1 ? 's' : '' ?></div><?php endif; ?></td>
      <td data-label="Status"><span class="kt-status kt-status-<?= ['new' => 'warning', 'read' => 'secondary', 'replied' => 'success', 'archived' => 'secondary'][$i['status']] ?>"><?= e(ucfirst($i['status'])) ?></span></td>
    </tr><?php endforeach; ?></tbody></table></div>
  <?php else: ?><div class="kt-card-body"><div class="kt-empty"><i class="bi bi-envelope-open" aria-hidden="true"></i>No inquiries here.</div></div><?php endif; ?>
</div>
<?= pagination_links($pg) ?>
