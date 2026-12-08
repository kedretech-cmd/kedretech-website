<?= partial('page_head', ['title' => $inq['subject'], 'lead' => 'Your conversation with ' . site_name() . '. We usually reply within one working day — replies appear here automatically.', 'crumbs' => [['Contact', '/contact'], ['Your message', null]]]) ?>
<section class="kt-section pt-4">
  <div class="container" style="max-width: 860px">
    <?php if ($link): ?>
      <div class="kt-panel kt-panel-tint mb-3">
        <p class="fw-semibold mb-1"><i class="bi bi-bookmark-star me-1" aria-hidden="true"></i>Save this private link to come back to our reply</p>
        <p class="small text-secondary mb-2">Anyone with the link can read this conversation, so keep it private.</p>
        <div class="input-group"><input class="form-control" id="inqUrl" value="<?= e($link) ?>" readonly aria-label="Private conversation link"><button class="btn btn-outline-primary" type="button" data-copy="inqUrl"><i class="bi bi-clipboard" aria-hidden="true"></i> Copy</button></div>
      </div>
    <?php endif; ?>
    <?= partial('chat', ['endpoint' => url('/api/inquiries/' . $inq['id'] . '/messages'), 'title' => 'Conversation with ' . site_name(), 'subtitle' => $inq['subject'], 'role' => 'customer', 'allowFiles' => false, 'chatId' => 'i' . $inq['id']]) ?>
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mt-3">
      <span class="small text-secondary">Ready to start a project? Orders get a tracker and file sharing.</span>
      <a class="btn btn-primary" href="<?= e(url('/order')) ?>">Start a project</a>
    </div>
  </div>
</section>
