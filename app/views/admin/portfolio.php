<div class="kt-admin-head"><div><h1>Portfolio</h1><p>Projects shown on the Portfolio page and the home page (featured first).</p></div><a class="btn btn-primary" href="<?= e(url('/admin/portfolio/new')) ?>"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New project</a></div>
<div class="kt-card"><div class="table-responsive"><table class="table kt-table kt-table-stack table-hover">
  <thead><tr><th>Project</th><th>Category</th><th>Images</th><th>Visibility</th><th></th></tr></thead>
  <tbody><?php foreach ($projects as $p): ?><tr>
    <td class="kt-td-main"><span class="kt-thumb-cover me-2"><?= project_cover($p) ?></span><a class="kt-row-link" href="<?= e(url('/admin/portfolio/' . $p['id'] . '/edit')) ?>"><?= e($p['title']) ?></a></td>
    <td data-label="Category"><?= e($p['category']) ?></td><td data-label="Images"><?= (int)$p['images'] ?></td>
    <td data-label="Visibility"><span class="kt-status kt-status-<?= $p['is_published'] ? 'success' : 'secondary' ?>"><?= $p['is_published'] ? 'Published' : 'Hidden' ?></span><?= $p['is_featured'] ? ' <span class="kt-status kt-status-primary">Featured</span>' : '' ?></td>
    <td data-label="" class="text-nowrap"><a class="btn btn-sm btn-light" href="<?= e(url('/portfolio/' . $p['slug'])) ?>" target="_blank" rel="noopener" aria-label="View"><i class="bi bi-eye" aria-hidden="true"></i></a> <a class="btn btn-sm btn-light" href="<?= e(url('/admin/portfolio/' . $p['id'] . '/edit')) ?>">Edit</a></td>
  </tr><?php endforeach; ?></tbody>
</table></div><?php if (!$projects): ?><div class="kt-card-body"><div class="kt-empty"><i class="bi bi-images" aria-hidden="true"></i>No projects yet.</div></div><?php endif; ?></div>
