<div class="kt-admin-head"><div><h1>Blog</h1><p>Articles, categories and tags. Featured articles appear on the home page (the newest fill any empty spots).</p></div><div class="d-flex gap-2"><a class="btn btn-outline-primary" href="<?= e(url('/admin/blog/taxonomy')) ?>">Categories & tags</a><a class="btn btn-primary" href="<?= e(url('/admin/blog/new')) ?>"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New article</a></div></div>
<nav class="kt-tabs" aria-label="Filter articles"><?php foreach (['' => 'All', 'published' => 'Published', 'draft' => 'Drafts'] as $k => $l): ?><a class="<?= query('status') === $k ? 'active' : '' ?>" href="<?= e(url('/admin/blog', array_filter(['status' => $k]))) ?>"><?= $l ?></a><?php endforeach; ?></nav>
<div class="kt-card"><div class="table-responsive"><table class="table kt-table kt-table-stack table-hover">
  <thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Published</th><th>Views</th><th></th></tr></thead>
  <tbody><?php foreach ($posts as $p): ?><tr>
    <td class="kt-td-main"><?php if ($p['featured_image']): ?><img class="kt-thumb me-2" src="<?= e(media($p['featured_image'])) ?>" alt="" loading="lazy"><?php endif; ?><a class="kt-row-link" href="<?= e(url('/admin/blog/' . $p['id'] . '/edit')) ?>"><?= e($p['title']) ?></a><?= $p['is_featured'] ? ' <span class="kt-status kt-status-primary"><i class="bi bi-star-fill" aria-hidden="true"></i>Featured</span>' : '' ?></td>
    <td data-label="Category"><?= e($p['category'] ?: '—') ?></td>
    <td data-label="Status"><span class="kt-status kt-status-<?= $p['status'] === 'published' ? ($p['published_at'] > date('Y-m-d H:i:s') ? 'info' : 'success') : 'secondary' ?>"><?= $p['status'] === 'published' ? ($p['published_at'] > date('Y-m-d H:i:s') ? 'Scheduled' : 'Published') : 'Draft' ?></span></td>
    <td data-label="Published"><?= e(fmt_date($p['published_at'])) ?></td><td data-label="Views"><?= (int)$p['views'] ?></td>
    <td data-label="" class="text-nowrap"><a class="btn btn-sm btn-light" href="<?= e(url('/blog/' . $p['slug'])) ?>" target="_blank" rel="noopener" aria-label="View"><i class="bi bi-eye" aria-hidden="true"></i></a> <a class="btn btn-sm btn-light" href="<?= e(url('/admin/blog/' . $p['id'] . '/edit')) ?>">Edit</a></td>
  </tr><?php endforeach; ?></tbody>
</table></div><?php if (!$posts): ?><div class="kt-card-body"><div class="kt-empty"><i class="bi bi-journal-text" aria-hidden="true"></i>No articles yet.</div></div><?php endif; ?></div>
<?= pagination_links($pg) ?>
