<?php
/* Admin: services, portfolio, blog (posts, categories, tags), testimonials and FAQs. */

function unique_slug(string $table, string $wanted, int $exceptId = 0): string
{
    $base = slugify($wanted);
    $slug = $base;
    for ($i = 2; val("SELECT 1 FROM `$table` WHERE slug = ? AND id <> ?", [$slug, $exceptId]); $i++) $slug = $base . '-' . $i;
    return $slug;
}

/* ---------- Services ---------- */
function admin_content_services(): void
{
    $u = require_staff('services.manage');
    $services = rows('SELECT s.*, (SELECT COUNT(*) FROM orders o WHERE o.service_id = s.id) orders FROM services s ORDER BY s.sort_order, s.title');
    render('admin/services', compact('u', 'services'), 'admin', ['title' => 'Services', 'active' => 'services']);
}

function admin_content_service_form(array $p = []): void
{
    $u = require_staff('services.manage');
    $s = isset($p['id']) ? row('SELECT * FROM services WHERE id = ?', [(int)$p['id']]) : null;
    if (isset($p['id']) && !$s) abort(404);
    render('admin/service_form', compact('u', 's'), 'admin', ['title' => $s ? 'Edit service' : 'New service', 'active' => 'services']);
}

function admin_content_service_save(): void
{
    require_staff('services.manage');
    $id = int_input('id');
    $old = $id ? row('SELECT * FROM services WHERE id = ?', [$id]) : null;
    if ($id && !$old) abort(404);
    $price = trim((string)input('price_from'));
    $d = [
        'title' => mb_substr((string)input('title'), 0, 140),
        'icon' => preg_match('/^bi-[a-z0-9-]+$/', (string)input('icon')) ? (string)input('icon') : 'bi-stars',
        'short_description' => mb_substr((string)input('short_description'), 0, 300),
        'description' => mb_substr((string)input('description'), 0, 20000),
        'benefits' => mb_substr((string)input('benefits'), 0, 5000) ?: null,
        'features' => mb_substr((string)input('features'), 0, 5000) ?: null,
        'price_from' => $price === '' ? null : (float)str_replace([',', ' '], '', $price),
        'price_note' => mb_substr((string)input('price_note'), 0, 80) ?: null,
        'delivery_time' => mb_substr((string)input('delivery_time'), 0, 60) ?: null,
        'is_published' => input('is_published') ? 1 : 0,
        'is_featured' => input('is_featured') ? 1 : 0,
        'sort_order' => int_input('sort_order'),
        'seo_title' => mb_substr((string)input('seo_title'), 0, 160) ?: null,
        'seo_description' => mb_substr((string)input('seo_description'), 0, 300) ?: null,
    ];
    $err = [];
    if (mb_strlen($d['title']) < 2) $err['title'] = 'Enter a service name.';
    if (mb_strlen($d['short_description']) < 10) $err['short_description'] = 'Write a one-sentence summary.';
    if (mb_strlen($d['description']) < 20) $err['description'] = 'Write a fuller description.';
    if ($price !== '' && (!is_numeric(str_replace([',', ' '], '', $price)) || $d['price_from'] < 0)) $err['price_from'] = 'Enter a number, or leave empty for “Request a quote”.';
    [$img, $imgErr] = save_public_image('image', 'services', 1400);
    if ($imgErr) $err['image'] = $imgErr;
    if ($err) { set_errors($err); keep_old_input(); redirect($id ? "/admin/services/$id/edit" : '/admin/services/new'); }
    $d['slug'] = unique_slug('services', input('slug') ?: $d['title'], $id);
    if ($img) { $d['image_path'] = $img; if ($old) delete_public_file($old['image_path']); }
    if (input('remove_image') && $old) { delete_public_file($old['image_path']); $d['image_path'] = null; }
    if ($old) { db_update('services', $d, 'id = ?', [$id]); log_activity('service.updated', 'service', $id, $d['title']); }
    else { $id = db_insert('services', $d); log_activity('service.created', 'service', $id, $d['title']); }
    flash('success', 'Service “' . $d['title'] . '” saved.');
    redirect('/admin/services');
}

function admin_content_service_delete(array $p): void
{
    require_staff('services.manage');
    $s = row('SELECT * FROM services WHERE id = ?', [(int)$p['id']]);
    if (!$s) abort(404);
    // Orders keep the service name (snapshot) and lose only the link.
    q('DELETE FROM services WHERE id = ?', [$s['id']]);
    delete_public_file($s['image_path']);
    log_activity('service.deleted', 'service', (int)$s['id'], $s['title']);
    flash('success', 'Service deleted. Existing orders keep the service name.');
    redirect('/admin/services');
}

/* ---------- Portfolio ---------- */
function admin_content_portfolio(): void
{
    $u = require_staff('portfolio.manage');
    $projects = rows('SELECT p.*, (SELECT COUNT(*) FROM portfolio_images i WHERE i.portfolio_id = p.id) images,
                      (SELECT image_path FROM portfolio_images i WHERE i.portfolio_id = p.id ORDER BY sort_order, id LIMIT 1) cover
                      FROM portfolio p ORDER BY p.sort_order, p.id DESC');
    render('admin/portfolio', compact('u', 'projects'), 'admin', ['title' => 'Portfolio', 'active' => 'portfolio']);
}

function admin_content_project_form(array $p = []): void
{
    $u = require_staff('portfolio.manage');
    $project = isset($p['id']) ? row('SELECT * FROM portfolio WHERE id = ?', [(int)$p['id']]) : null;
    if (isset($p['id']) && !$project) abort(404);
    $images = $project ? rows('SELECT * FROM portfolio_images WHERE portfolio_id = ? ORDER BY sort_order, id', [$project['id']]) : [];
    $services = rows('SELECT id, title FROM services ORDER BY sort_order');
    $categories = array_column(rows('SELECT DISTINCT category FROM portfolio ORDER BY category'), 'category');
    render('admin/project_form', compact('u', 'project', 'images', 'services', 'categories'), 'admin', ['title' => $project ? 'Edit project' : 'New project', 'active' => 'portfolio']);
}

function admin_content_project_save(): void
{
    require_staff('portfolio.manage');
    $id = int_input('id');
    $old = $id ? row('SELECT * FROM portfolio WHERE id = ?', [$id]) : null;
    if ($id && !$old) abort(404);
    $color = (string)input('accent_color');
    $d = [
        'title' => mb_substr((string)input('title'), 0, 140),
        'category' => mb_substr((string)input('category'), 0, 80),
        'service_id' => int_input('service_id') ?: null,
        'client_name' => mb_substr((string)input('client_name'), 0, 140) ?: null,
        'summary' => mb_substr((string)input('summary'), 0, 300),
        'description' => mb_substr((string)input('description'), 0, 20000),
        'technologies' => mb_substr(implode(', ', array_filter(array_map('trim', explode(',', (string)input('technologies'))))), 0, 500) ?: null,
        'live_url' => trim((string)input('live_url')) ?: null,
        'accent_color' => preg_match('/^#[0-9A-Fa-f]{6}$/', $color) ? strtoupper($color) : '#16789A',
        'completed_on' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('completed_on')) ? (string)input('completed_on') : null,
        'is_published' => input('is_published') ? 1 : 0,
        'is_featured' => input('is_featured') ? 1 : 0,
        'sort_order' => int_input('sort_order'),
    ];
    $err = [];
    if (mb_strlen($d['title']) < 2) $err['title'] = 'Enter a project title.';
    if (mb_strlen($d['category']) < 2) $err['category'] = 'Enter a category, e.g. Website or Mobile App.';
    if (mb_strlen($d['summary']) < 10) $err['summary'] = 'Write a one-sentence summary.';
    if (mb_strlen($d['description']) < 20) $err['description'] = 'Describe the project.';
    if ($d['live_url'] && !valid_url($d['live_url'])) $err['live_url'] = 'Live links must start with https://';
    if ($d['service_id'] && !val('SELECT 1 FROM services WHERE id = ?', [$d['service_id']])) $d['service_id'] = null;
    $files = uploaded_files('images');
    if (count($files) > 12) $err['images'] = 'Upload up to 12 images at a time.';
    if ($err) { set_errors($err); keep_old_input(); redirect($id ? "/admin/portfolio/$id/edit" : '/admin/portfolio/new'); }
    $d['slug'] = unique_slug('portfolio', input('slug') ?: $d['title'], $id);
    if ($old) db_update('portfolio', $d, 'id = ?', [$id]);
    else $id = db_insert('portfolio', $d);

    // Image order and alt text for existing images
    foreach ((array)($_POST['img_sort'] ?? []) as $imgId => $sort) {
        q('UPDATE portfolio_images SET sort_order = ?, alt_text = ? WHERE id = ? AND portfolio_id = ?', [(int)$sort, mb_substr((string)($_POST['img_alt'][$imgId] ?? ''), 0, 255) ?: null, (int)$imgId, $id]);
    }
    $next = (int)val('SELECT COALESCE(MAX(sort_order), 0) FROM portfolio_images WHERE portfolio_id = ?', [$id]);
    $failed = 0;
    foreach ($files as $f) {
        [$path, $e, $w, $h] = save_public_image_file($f, 'portfolio', 1600);
        if ($e) { $failed++; continue; }
        $next += 10;
        db_insert('portfolio_images', ['portfolio_id' => $id, 'image_path' => $path, 'alt_text' => $d['title'] . ' screenshot', 'width' => $w, 'height' => $h, 'sort_order' => $next]);
    }
    log_activity($old ? 'portfolio.updated' : 'portfolio.created', 'portfolio', $id, $d['title']);
    flash($failed ? 'warning' : 'success', 'Project saved.' . ($failed ? " $failed image(s) were skipped — use JPG, PNG or WebP under 8 MB." : ''));
    redirect("/admin/portfolio/$id/edit");
}

function admin_content_project_delete(array $p): void
{
    require_staff('portfolio.manage');
    $project = row('SELECT * FROM portfolio WHERE id = ?', [(int)$p['id']]);
    if (!$project) abort(404);
    $imgs = array_column(rows('SELECT image_path FROM portfolio_images WHERE portfolio_id = ?', [$project['id']]), 'image_path');
    q('DELETE FROM portfolio WHERE id = ?', [$project['id']]);
    foreach ($imgs as $i) delete_public_file($i);
    log_activity('portfolio.deleted', 'portfolio', (int)$project['id'], $project['title']);
    flash('success', 'Project deleted.');
    redirect('/admin/portfolio');
}

function admin_content_project_image_delete(array $p): void
{
    require_staff('portfolio.manage');
    $img = row('SELECT * FROM portfolio_images WHERE id = ?', [(int)$p['id']]);
    if (!$img) abort(404);
    q('DELETE FROM portfolio_images WHERE id = ?', [$img['id']]);
    delete_public_file($img['image_path']);
    flash('success', 'Image removed.');
    redirect('/admin/portfolio/' . $img['portfolio_id'] . '/edit#images');
}

/* ---------- Blog ---------- */
function admin_content_posts(): void
{
    $u = require_staff('blog.manage');
    $where = '1=1';
    $params = [];
    if (in_array(query('status'), ['draft', 'published'], true)) { $where .= ' AND p.status = ?'; $params[] = query('status'); }
    if (($s = query('q')) !== '') { $where .= ' AND p.title LIKE ?'; $params[] = "%$s%"; }
    $pg = paginate((int)val("SELECT COUNT(*) FROM blog_posts p WHERE $where", $params), 20);
    $posts = rows("SELECT p.*, c.name AS category FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id WHERE $where ORDER BY COALESCE(p.published_at, p.created_at) DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
    render('admin/posts', compact('u', 'posts', 'pg'), 'admin', ['title' => 'Blog', 'active' => 'blog']);
}

function admin_content_post_form(array $p = []): void
{
    $u = require_staff('blog.manage');
    $post = isset($p['id']) ? row('SELECT * FROM blog_posts WHERE id = ?', [(int)$p['id']]) : null;
    if (isset($p['id']) && !$post) abort(404);
    $categories = rows('SELECT * FROM blog_categories ORDER BY name');
    $tags = $post ? implode(', ', array_column(rows('SELECT t.name FROM blog_tags t JOIN blog_post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = ? ORDER BY t.name', [$post['id']]), 'name')) : '';
    $allTags = array_column(rows('SELECT name FROM blog_tags ORDER BY name'), 'name');
    render('admin/post_form', compact('u', 'post', 'categories', 'tags', 'allTags'), 'admin', ['title' => $post ? 'Edit article' : 'New article', 'active' => 'blog']);
}

function admin_content_post_save(): void
{
    $u = require_staff('blog.manage');
    $id = int_input('id');
    $old = $id ? row('SELECT * FROM blog_posts WHERE id = ?', [$id]) : null;
    if ($id && !$old) abort(404);
    $status = input('status') === 'published' ? 'published' : 'draft';
    $pub = (string)input('published_at');
    $content = mb_substr((string)($_POST['content'] ?? ''), 0, 200000);
    $d = [
        'title' => mb_substr((string)input('title'), 0, 200),
        'category_id' => int_input('category_id') ?: null,
        'excerpt' => mb_substr((string)input('excerpt'), 0, 500),
        'content' => $content,
        'image_alt' => mb_substr((string)input('image_alt'), 0, 255) ?: null,
        'status' => $status,
        'is_featured' => input('is_featured') ? 1 : 0,
        'read_minutes' => max(1, min(60, (int)ceil(str_word_count(strip_tags($content)) / 220))),
        'seo_title' => mb_substr((string)input('seo_title'), 0, 160) ?: null,
        'seo_description' => mb_substr((string)input('seo_description'), 0, 300) ?: null,
        'links' => mb_substr(trim((string)($_POST['links'] ?? '')), 0, 3000) ?: null,
    ];
    if ($status === 'published') {
        $d['published_at'] = preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $pub) ? str_replace('T', ' ', $pub) . ':00' : ($old['published_at'] ?? date('Y-m-d H:i:s'));
    } else {
        $d['published_at'] = $old['published_at'] ?? null;
    }
    $err = [];
    if (mb_strlen($d['title']) < 3) $err['title'] = 'Enter a title.';
    if (mb_strlen($d['excerpt']) < 10) $err['excerpt'] = 'Write a short summary (shown in lists and search results).';
    if (mb_strlen(trim($content)) < 20) $err['content'] = 'Write the article.';
    if ($d['links'] && count(post_links($d['links'])) < count(lines($d['links']))) $err['links'] = 'Each line needs a label and a link starting with https:// or / — e.g. “Our services | /services”.';
    [$img, $imgErr] = save_public_image('featured_image', 'blog', 1600);
    if ($imgErr) $err['featured_image'] = $imgErr;
    if ($err) { set_errors($err); keep_old_input(); redirect($id ? "/admin/blog/$id/edit" : '/admin/blog/new'); }
    $d['slug'] = unique_slug('blog_posts', input('slug') ?: $d['title'], $id);
    if ($img) { $d['featured_image'] = $img; if ($old) delete_public_file($old['featured_image']); }
    if (input('remove_image') && $old) { delete_public_file($old['featured_image']); $d['featured_image'] = null; }
    if ($old) db_update('blog_posts', $d, 'id = ?', [$id]);
    else { $d['author_id'] = $u['id']; $id = db_insert('blog_posts', $d); }

    // Tags: comma separated, created when new
    q('DELETE FROM blog_post_tags WHERE post_id = ?', [$id]);
    foreach (array_unique(array_filter(array_map(fn($t) => mb_substr(trim($t), 0, 60), explode(',', (string)input('tags'))))) as $tag) {
        $slug = slugify($tag);
        $tid = val('SELECT id FROM blog_tags WHERE slug = ?', [$slug]) ?: db_insert('blog_tags', ['name' => $tag, 'slug' => $slug]);
        q('INSERT IGNORE INTO blog_post_tags (post_id, tag_id) VALUES (?, ?)', [$id, $tid]);
    }
    log_activity($old ? 'blog.updated' : 'blog.created', 'blog_post', $id, $d['title'] . " ($status)");
    if ($status === 'published' && (!$old || ($old['status'] ?? '') !== 'published')) {
        push_notify_new_blog($d['slug'], $d['title']);
    }
    flash('success', $status === 'published' ? 'Article published.' : 'Draft saved.');
    redirect("/admin/blog/$id/edit");
}

function admin_content_post_delete(array $p): void
{
    require_staff('blog.manage');
    $post = row('SELECT * FROM blog_posts WHERE id = ?', [(int)$p['id']]);
    if (!$post) abort(404);
    q('DELETE FROM blog_posts WHERE id = ?', [$post['id']]);
    delete_public_file($post['featured_image']);
    log_activity('blog.deleted', 'blog_post', (int)$post['id'], $post['title']);
    flash('success', 'Article deleted.');
    redirect('/admin/blog');
}

function admin_content_taxonomy(): void
{
    $u = require_staff('blog.manage');
    $categories = rows('SELECT c.*, (SELECT COUNT(*) FROM blog_posts p WHERE p.category_id = c.id) posts FROM blog_categories c ORDER BY c.name');
    $tags = rows('SELECT t.*, (SELECT COUNT(*) FROM blog_post_tags pt WHERE pt.tag_id = t.id) posts FROM blog_tags t ORDER BY t.name');
    render('admin/taxonomy', compact('u', 'categories', 'tags'), 'admin', ['title' => 'Categories & tags', 'active' => 'blog']);
}

function admin_content_taxonomy_save(): void
{
    require_staff('blog.manage');
    $a = (string)input('action');
    $id = int_input('id');
    $name = mb_substr(trim((string)input('name')), 0, 100);
    switch ($a) {
        case 'category_save':
            if (mb_strlen($name) < 2) { flash('danger', 'Enter a category name.'); break; }
            $d = ['name' => $name, 'slug' => unique_slug('blog_categories', $name, $id), 'description' => mb_substr((string)input('description'), 0, 300) ?: null];
            $id ? db_update('blog_categories', $d, 'id = ?', [$id]) : db_insert('blog_categories', $d);
            flash('success', 'Category saved.');
            break;
        case 'category_delete':
            q('DELETE FROM blog_categories WHERE id = ?', [$id]);
            flash('success', 'Category deleted. Its articles are now uncategorised.');
            break;
        case 'tag_save':
            if (mb_strlen($name) < 2) { flash('danger', 'Enter a tag name.'); break; }
            $slug = slugify($name);
            if (val('SELECT 1 FROM blog_tags WHERE slug = ? AND id <> ?', [$slug, $id])) { flash('danger', 'That tag already exists.'); break; }
            $id ? db_update('blog_tags', ['name' => $name, 'slug' => $slug], 'id = ?', [$id]) : db_insert('blog_tags', ['name' => $name, 'slug' => $slug]);
            flash('success', 'Tag saved.');
            break;
        case 'tag_delete':
            q('DELETE FROM blog_tags WHERE id = ?', [$id]);
            flash('success', 'Tag deleted.');
            break;
    }
    log_activity('blog.taxonomy', 'blog', $id ?: null, $a . ' ' . $name);
    redirect('/admin/blog/taxonomy');
}

/* ---------- Testimonials & FAQs (simple inline CRUD) ---------- */
function admin_content_testimonials(): void
{
    $u = require_staff('content.manage');
    $items = rows('SELECT * FROM testimonials ORDER BY sort_order, id DESC');
    $edit = int_input('edit') ? row('SELECT * FROM testimonials WHERE id = ?', [int_input('edit')]) : null;
    render('admin/testimonials', compact('u', 'items', 'edit'), 'admin', ['title' => 'Testimonials', 'active' => 'testimonials']);
}

function admin_content_testimonial_save(): void
{
    require_staff('content.manage');
    $id = int_input('id');
    $d = ['name' => mb_substr((string)input('name'), 0, 120), 'role_company' => mb_substr((string)input('role_company'), 0, 160) ?: null,
          'quote' => mb_substr((string)input('quote'), 0, 2000), 'rating' => max(1, min(5, int_input('rating', 5))),
          'is_published' => input('is_published') ? 1 : 0, 'sort_order' => int_input('sort_order')];
    if (mb_strlen($d['name']) < 2 || mb_strlen($d['quote']) < 10) { flash('danger', 'Enter the client’s name and their words.'); keep_old_input(); redirect('/admin/testimonials' . ($id ? '?edit=' . $id : '')); }
    $id ? db_update('testimonials', $d, 'id = ?', [$id]) : ($id = db_insert('testimonials', $d));
    log_activity('testimonial.saved', 'testimonial', $id, $d['name']);
    flash('success', 'Testimonial saved.');
    redirect('/admin/testimonials');
}

function admin_content_testimonial_delete(array $p): void
{
    require_staff('content.manage');
    q('DELETE FROM testimonials WHERE id = ?', [(int)$p['id']]);
    log_activity('testimonial.deleted', 'testimonial', (int)$p['id']);
    flash('success', 'Testimonial deleted.');
    redirect('/admin/testimonials');
}

function admin_content_faqs(): void
{
    $u = require_staff('content.manage');
    $items = rows('SELECT * FROM faqs ORDER BY sort_order, id');
    $edit = int_input('edit') ? row('SELECT * FROM faqs WHERE id = ?', [int_input('edit')]) : null;
    render('admin/faqs', compact('u', 'items', 'edit'), 'admin', ['title' => 'FAQs', 'active' => 'faqs']);
}

function admin_content_faq_save(): void
{
    require_staff('content.manage');
    $id = int_input('id');
    $d = ['question' => mb_substr((string)input('question'), 0, 255), 'answer' => mb_substr((string)input('answer'), 0, 3000),
          'is_published' => input('is_published') ? 1 : 0, 'sort_order' => int_input('sort_order')];
    if (mb_strlen($d['question']) < 5 || mb_strlen($d['answer']) < 5) { flash('danger', 'Enter a question and an answer.'); keep_old_input(); redirect('/admin/faqs' . ($id ? '?edit=' . $id : '')); }
    $id ? db_update('faqs', $d, 'id = ?', [$id]) : ($id = db_insert('faqs', $d));
    log_activity('faq.saved', 'faq', $id, $d['question']);
    flash('success', 'FAQ saved.');
    redirect('/admin/faqs');
}

function admin_content_faq_delete(array $p): void
{
    require_staff('content.manage');
    q('DELETE FROM faqs WHERE id = ?', [(int)$p['id']]);
    log_activity('faq.deleted', 'faq', (int)$p['id']);
    flash('success', 'FAQ deleted.');
    redirect('/admin/faqs');
}

/* ---------- Client logos (“Trusted by” on the home page) ---------- */
function admin_content_clients(): void
{
    $u = require_staff('content.manage');
    $items = rows('SELECT * FROM client_logos ORDER BY sort_order, id');
    $edit = int_input('edit') ? row('SELECT * FROM client_logos WHERE id = ?', [int_input('edit')]) : null;
    render('admin/clients', compact('u', 'items', 'edit'), 'admin', ['title' => 'Client logos', 'active' => 'clients']);
}

function admin_content_client_save(): void
{
    require_staff('content.manage');
    $id = int_input('id');
    $old = $id ? row('SELECT * FROM client_logos WHERE id = ?', [$id]) : null;
    $d = ['name' => mb_substr(trim((string)input('name')), 0, 140), 'website_url' => trim((string)input('website_url')) ?: null,
          'is_published' => input('is_published') ? 1 : 0, 'sort_order' => int_input('sort_order')];
    $back = '/admin/clients' . ($id ? '?edit=' . $id : '');
    if (mb_strlen($d['name']) < 2) { flash('danger', 'Enter the client’s name (used as the logo’s description).'); keep_old_input(); redirect($back); }
    if ($d['website_url'] && !valid_url($d['website_url'])) { flash('danger', 'Website links must start with https://'); keep_old_input(); redirect($back); }
    [$img, $err] = save_public_image('logo', 'settings', 600);
    if ($err) { flash('danger', $err); keep_old_input(); redirect($back); }
    if (!$img && !$old) { flash('danger', 'Upload the client’s logo (PNG with a transparent background looks best).'); keep_old_input(); redirect($back); }
    if ($img) { $d['logo_path'] = $img; if ($old) delete_public_file($old['logo_path']); }
    $old ? db_update('client_logos', $d, 'id = ?', [$id]) : ($id = db_insert('client_logos', $d));
    log_activity('client_logo.saved', 'client_logo', $id, $d['name']);
    flash('success', 'Client logo saved. Only add logos of real clients who agreed to be shown.');
    redirect('/admin/clients');
}

function admin_content_client_delete(array $p): void
{
    require_staff('content.manage');
    $c = row('SELECT * FROM client_logos WHERE id = ?', [(int)$p['id']]);
    if (!$c) abort(404);
    q('DELETE FROM client_logos WHERE id = ?', [$c['id']]);
    delete_public_file($c['logo_path']);
    log_activity('client_logo.deleted', 'client_logo', (int)$c['id'], $c['name']);
    flash('success', 'Client logo deleted.');
    redirect('/admin/clients');
}
