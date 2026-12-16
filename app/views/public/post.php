<article>
  <header class="kt-page-head">
    <div class="container" style="max-width: 820px">
      <nav aria-label="Breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(url('/')) ?>">Home</a></li>
        <li class="breadcrumb-item"><a href="<?= e(url('/blog')) ?>">Blog</a></li>
        <?php if ($post['category']): ?><li class="breadcrumb-item"><a href="<?= e(url('/blog/category/' . $post['category_slug'])) ?>"><?= e($post['category']) ?></a></li><?php endif; ?>
      </ol></nav>
      <?php if ($post['status'] !== 'published'): ?><p class="badge text-bg-warning">Draft preview — not visible to the public</p><?php endif; ?>
      <h1><?= e($post['title']) ?></h1>
      <p class="kt-meta mb-0"><?= e(fmt_date($post['published_at'] ?: $post['created_at'], 'j F Y')) ?> · <?= (int)$post['read_minutes'] ?> min read<?= $post['author'] ? ' · ' . e($post['author']) : '' ?></p>
    </div>
  </header>
  <div class="container py-5" style="max-width: 820px">
    <?php if ($post['featured_image']): ?><img class="img-fluid rounded-4 border mb-5 w-100" src="<?= e(media($post['featured_image'])) ?>" alt="<?= e($post['image_alt'] ?: $post['title']) ?>" fetchpriority="high" width="1600" height="900"><?php endif; ?>
    <div class="kt-prose"><?= md($post['content']) ?></div>
    <?php if ($moreLinks): ?>
      <aside class="kt-more-links mt-5" aria-labelledby="more-info-h">
        <h2 id="more-info-h" class="h5 mb-3"><i class="bi bi-link-45deg me-1" aria-hidden="true"></i>More info</h2>
        <ul>
          <?php foreach ($moreLinks as [$label, $href, $ext]): ?>
            <li><a href="<?= e($ext ? $href : url($href)) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?>><?= e($label) ?><?php if ($ext): ?> <i class="bi bi-box-arrow-up-right small" aria-hidden="true"></i><span class="visually-hidden"> (opens in a new tab)</span><?php endif; ?></a>
              <?php if ($ext): ?><small class="d-block text-secondary"><?= e(parse_url($href, PHP_URL_HOST)) ?></small><?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
      </aside>
    <?php endif; ?>
    <?php if ($tags): ?><div class="mt-5"><?php foreach ($tags as $t): ?><a class="kt-chip" href="<?= e(url('/blog/tag/' . $t['slug'])) ?>">#<?= e($t['name']) ?></a>
<?php endforeach; ?></div><?php endif; ?>
    <?php $shareUrl = abs_url('/blog/' . $post['slug']); $shareText = $post['title']; ?>
    <div class="mt-5 d-flex flex-wrap gap-2 align-items-center" aria-label="Share this article">
      <strong class="me-1">አጋራ · Share:</strong>
      <a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener" href="https://t.me/share/url?url=<?= e(rawurlencode($shareUrl)) ?>&amp;text=<?= e(rawurlencode($shareText)) ?>"><i class="bi bi-telegram me-1" aria-hidden="true"></i>Telegram</a>
      <a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener" href="https://wa.me/?text=<?= e(rawurlencode($shareText . ' ' . $shareUrl)) ?>"><i class="bi bi-whatsapp me-1" aria-hidden="true"></i>WhatsApp</a>
      <a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=<?= e(rawurlencode($shareUrl)) ?>"><i class="bi bi-facebook me-1" aria-hidden="true"></i>Facebook</a>
      <a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= e(rawurlencode($shareUrl)) ?>"><i class="bi bi-linkedin me-1" aria-hidden="true"></i>LinkedIn</a>
    </div>
    <div class="kt-panel kt-panel-tint mt-5 d-flex flex-wrap gap-3 justify-content-between align-items-center">
      <div><strong class="d-block">Need help with something like this?</strong><span class="text-secondary">Tell us about your project and we’ll reply within one working day.</span></div>
      <a class="btn btn-primary" href="<?= e(url('/order')) ?>">Start a project</a>
    </div>
  </div>
</article>
<?php if ($related): ?>
<section class="kt-section kt-mist">
  <div class="container">
    <h2 class="mb-4">Keep reading</h2>
    <div class="row g-4"><?php foreach ($related as $ri => $r): ?>
      <div class="col-md-4"><?= partial('post_card', ['p' => $r + ['category' => null, 'featured_image' => $r['featured_image'] ?? null, 'image_alt' => $r['image_alt'] ?? null], 'i' => $ri, 'long' => 120, 'meta' => fmt_date($r['published_at']) . ' · ' . (int)$r['read_minutes'] . ' min']) ?></div>
    <?php endforeach; ?></div>
  </div>
</section>
<?php endif; ?>
