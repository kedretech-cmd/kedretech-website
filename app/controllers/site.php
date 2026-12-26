<?php
/* Public pages: home, services, portfolio, about, contact, blog, privacy, sitemap, robots. */

function published_services(): array
{
    return rows('SELECT * FROM services WHERE is_published = 1 ORDER BY sort_order, title');
}

/** Portfolio rows with their cover image (lowest sort_order). */
function portfolio_with_covers(string $where = '1=1', array $params = [], string $limit = ''): array
{
    return rows("SELECT p.*, (SELECT pi.image_path FROM portfolio_images pi WHERE pi.portfolio_id = p.id ORDER BY pi.sort_order, pi.id LIMIT 1) AS cover,
                        (SELECT pi.alt_text FROM portfolio_images pi WHERE pi.portfolio_id = p.id ORDER BY pi.sort_order, pi.id LIMIT 1) AS cover_alt
                 FROM portfolio p WHERE p.is_published = 1 AND $where ORDER BY p.is_featured DESC, p.sort_order, p.id DESC $limit", $params);
}

function site_home(): void
{
    $services = published_services();
    $projects = portfolio_with_covers('1=1', [], 'LIMIT 6');
    $testimonials = rows('SELECT * FROM testimonials WHERE is_published = 1 ORDER BY sort_order, id DESC LIMIT 6');
    $clients = rows('SELECT * FROM client_logos WHERE is_published = 1 ORDER BY sort_order, id LIMIT 12');
    $faqs = rows('SELECT * FROM faqs WHERE is_published = 1 ORDER BY sort_order, id LIMIT 12');
    // Featured article under the hero: newest Featured post from the last 24 hours
    // (the daily evening post rotates it), else newest Featured overall, else newest published
    $featuredPost = row("SELECT p.id, p.title, p.slug, p.excerpt, p.published_at, p.read_minutes, CHAR_LENGTH(p.content) AS content_chars, p.featured_image, p.image_alt, p.is_featured, c.name AS category
                   FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id
                   WHERE p.status = 'published' AND p.published_at <= NOW()
                   ORDER BY (p.is_featured = 1 AND p.published_at >= NOW() - INTERVAL 24 HOUR) DESC,
                            p.is_featured DESC, p.published_at DESC, p.id DESC LIMIT 1");
    // "From the blog" below: latest articles, excluding the featured one shown under the hero
    $posts = rows("SELECT p.title, p.slug, p.excerpt, p.published_at, p.read_minutes, CHAR_LENGTH(p.content) AS content_chars, p.featured_image, p.image_alt, p.is_featured, c.name AS category
                   FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id
                   WHERE p.status = 'published' AND p.published_at <= NOW() AND p.id <> ? ORDER BY p.published_at DESC, p.id DESC LIMIT 3",
                   [(int)($featuredPost['id'] ?? 0)]);
    $schema = [];   // Organization / WebSite / ProfessionalService come from the shared <head>
    if ($faqs) {
        $schema[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => [
            '@type' => 'Question', 'name' => $f['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer']]], $faqs)];
    }
    render('public/home', compact('services', 'projects', 'testimonials', 'clients', 'faqs', 'posts', 'featuredPost'), 'public', [
        'title' => 'Website Development in Ethiopia | Web Design Addis Ababa — KEDRE TECH',
        'description' => 'KEDRE TECH builds fast business websites, web apps, online stores and ERP in Addis Ababa, Ethiopia. Website design, graphic design, video editing and data entry — free quote, reply in 24h. የድረ-ገጽ አገልግሎት በኢትዮጵያ።',
        'description_full' => true, 'canonical' => abs_url('/'), 'schema' => $schema,
    ]);
}

function site_services(): void
{
    $services = published_services();
    $pricingFaqs = rows("SELECT question, answer FROM faqs WHERE is_published = 1 AND (question LIKE '%price%' OR question LIKE '%cost%' OR question LIKE '%quote%') ORDER BY sort_order, id LIMIT 4");
    render('public/services', compact('services', 'pricingFaqs'), 'public', [
        'title' => 'Website, App & ERP Services in Ethiopia',
        'description' => 'Website development, web applications, e-commerce, ERP solutions, graphic design, video editing, data entry, software installation and custom software from KEDRE TECH in Addis Ababa.',
        'canonical' => abs_url('/services'),
    ]);
}

function site_service(array $p): void
{
    $aliases = ['erp-systems' => 'erp-solutions', 'data-entry-services' => 'data-entry'];
    if (isset($aliases[$p['slug']])) redirect('/services/' . $aliases[$p['slug']], 301);
    $s = row('SELECT * FROM services WHERE slug = ? AND is_published = 1', [$p['slug']]);
    if (!$s) abort(404);
    $projects = portfolio_with_covers('p.service_id = ?', [$s['id']], 'LIMIT 3');
    $others = rows('SELECT slug, title, icon, short_description FROM services WHERE is_published = 1 AND id <> ? ORDER BY sort_order LIMIT 3', [$s['id']]);
    $posts = rows("SELECT title, slug, excerpt, published_at, read_minutes, CHAR_LENGTH(content) AS content_chars, featured_image, image_alt FROM blog_posts WHERE status = 'published' AND published_at <= NOW() ORDER BY published_at DESC LIMIT 3");
    $schema = [[
        '@context' => 'https://schema.org', '@type' => 'Service', 'name' => $s['title'], 'description' => $s['short_description'],
        'provider' => ['@id' => canonical_url('/') . '#organization'], 'areaServed' => ['@type' => 'Country', 'name' => 'Ethiopia'], 'url' => canonical_url('/services/' . $s['slug']),
    ], breadcrumb_schema([['Services', '/services'], [$s['title'], '/services/' . $s['slug']]])];
    render('public/service', compact('s', 'projects', 'others', 'posts'), 'public', [
        'title' => $s['seo_title'] ?: $s['title'] . ' in Ethiopia — Price & Portfolio | KEDRE TECH',
        'description' => $s['seo_description'] ?: ($s['short_description'] . ' By KEDRE TECH in Addis Ababa, Ethiopia.'),
        'canonical' => abs_url('/services/' . $s['slug']),
        'image' => $s['image_path'] ? abs_url($s['image_path']) : null,
        'schema' => $schema,
    ]);
}

function breadcrumb_schema(array $items): array
{
    $list = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => canonical_url('/')]];
    foreach ($items as $i => [$name, $path]) $list[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $name, 'item' => canonical_url($path)];
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
}

function site_portfolio(): void
{
    $categories = array_column(rows('SELECT DISTINCT category FROM portfolio WHERE is_published = 1 ORDER BY category'), 'category');
    $cat = query('category');
    if (!in_array($cat, $categories, true)) $cat = '';
    [$where, $params] = $cat ? ['p.category = ?', [$cat]] : ['1=1', []];
    $total = (int)val("SELECT COUNT(*) FROM portfolio p WHERE p.is_published = 1 AND $where", $params);
    $pg = public_page($total, 9, '/portfolio', $cat ? ['category' => $cat] : []);
    $projects = portfolio_with_covers($where, $params, "LIMIT {$pg['per']} OFFSET {$pg['offset']}");
    $canonQuery = array_filter(['category' => $cat ?: null, 'page' => $pg['page'] > 1 ? $pg['page'] : null]);
    render('public/portfolio', compact('projects', 'categories', 'cat', 'pg'), 'public', [
        'title' => ($cat ? $cat . ' projects in Ethiopia' : 'Our Work — Websites & Apps Built in Ethiopia') . ($pg['page'] > 1 ? ' — page ' . $pg['page'] : ''),
        'description' => 'Websites, web applications and mobile apps designed and built by KEDRE TECH in Addis Ababa, Ethiopia — see real projects and live results.',
        'canonical' => abs_url('/portfolio' . ($canonQuery ? '?' . http_build_query($canonQuery) : '')),
    ]);
}

function site_project(array $p): void
{
    $project = row('SELECT p.*, s.title AS service_title, s.slug AS service_slug FROM portfolio p LEFT JOIN services s ON s.id = p.service_id WHERE p.slug = ? AND p.is_published = 1', [$p['slug']]);
    if (!$project) abort(404);
    $images = rows('SELECT * FROM portfolio_images WHERE portfolio_id = ? ORDER BY sort_order, id', [$project['id']]);
    $project['cover'] = $images[0]['image_path'] ?? null;
    $project['cover_alt'] = $images[0]['alt_text'] ?? null;
    $more = portfolio_with_covers('p.id <> ?', [$project['id']], 'LIMIT 3');
    render('public/project', compact('project', 'images', 'more'), 'public', [
        'title' => $project['title'] . ' — Project by KEDRE TECH Ethiopia',
        'description' => $project['summary'] . ' Designed and built by KEDRE TECH in Addis Ababa, Ethiopia.',
        'canonical' => abs_url('/portfolio/' . $project['slug']),
        'image' => $project['cover'] ? abs_url($project['cover']) : null,
        'schema' => [breadcrumb_schema([['Portfolio', '/portfolio'], [$project['title'], '/portfolio/' . $project['slug']]])],
    ]);
}

function site_about(): void
{
    $stats = pairs(setting('stats'));
    $services = published_services();
    render('public/about', compact('stats', 'services'), 'public', [
        'title' => 'About KEDRE TECH — Digital Company in Addis Ababa',
        'description' => excerpt(setting('about_intro'), 160),
        'canonical' => abs_url('/about'),
    ]);
}

function site_contact(): void
{
    render('public/contact', [], 'public', [
        'title' => 'Contact KEDRE TECH in Addis Ababa, Ethiopia',
        'description' => 'Call, message on Telegram or send us a message. KEDRE TECH, Addis Ababa, Ethiopia.',
        'canonical' => abs_url('/contact'),
    ]);
}

function site_contact_submit(): void
{
    if (honeypot_tripped()) { flash('success', 'Thank you — your message has been sent.'); redirect('/contact'); }
    $d = [
        'name'    => mb_substr((string)input('name'), 0, 120),
        'email'   => mb_strtolower(mb_substr((string)input('email'), 0, 180)),
        'phone'   => mb_substr((string)input('phone'), 0, 40),
        'subject' => mb_substr((string)input('subject'), 0, 160),
        'message' => mb_substr((string)input('message'), 0, 5000),
    ];
    $err = [];
    if (mb_strlen($d['name']) < 2) $err['name'] = 'Enter your name.';
    if (!valid_email($d['email'])) $err['email'] = 'Enter an e-mail address in the format you@example.com.';
    if ($d['phone'] !== '' && !valid_phone($d['phone'])) $err['phone'] = 'Enter a phone number using digits, for example 0912345678.';
    if (mb_strlen($d['subject']) < 3) $err['subject'] = 'Enter a short subject.';
    if (mb_strlen($d['message']) < 10) $err['message'] = 'Write at least a sentence so we can help.';
    if ($err) { keep_old_input(); set_errors($err); redirect('/contact#contact-form'); }
    if (!rate_limit('contact', 5, 3600)) {
        keep_old_input();
        flash('danger', 'You have sent several messages in the last hour. Please call or message us on Telegram instead.');
        redirect('/contact');
    }
    $d['ip_hash'] = ip_hash();
    $d['phone'] = $d['phone'] ?: null;
    $u = current_user();
    if ($u && (int)$u['is_staff'] !== 1) $d['user_id'] = $u['id'];
    $id = db_insert('contact_messages', $d);
    $link = inquiry_issue_link($id);
    grant_inquiry_access($id);
    $_SESSION['inquiry_links'][$id] = $link;
    notify_staff('inquiries.manage', 'inquiry', 'New inquiry: ' . $d['subject'], $d['name'] . ' — ' . excerpt($d['message'], 120), '/admin/inquiries/' . $id);
    telegram_alert('✉️ <b>New inquiry</b>' . "\n" . e($d['name']) . ' (' . e($d['email']) . ')' . "\n<b>" . e($d['subject']) . "</b>\n" . e(excerpt($d['message'], 300)) . "\n" . abs_url('/admin/inquiries/' . $id));
    mail_owner('New inquiry: ' . $d['subject'], "From: {$d['name']} <{$d['email']}>\n\n{$d['message']}", abs_url('/admin/inquiries/' . $id));
    mail_later($d['email'], 'We received your message: ' . $d['subject'], "Hello {$d['name']},\n\nThanks for contacting " . site_name() . ". We'll reply within one working day. Use the private link below to read our reply and continue the conversation.", $link, 'Open the conversation');
    flash('success', 'Thank you — your message has been sent. Our reply will appear on this page.');
    redirect('/inquiry/' . $id);
}

/** Private conversation page for a contact inquiry (opened with its key, or by the signed-in sender). */
function site_inquiry(array $p): void
{
    $inq = find_inquiry((int)$p['id']);
    if (!$inq) abort(404);
    $key = query('key');
    if ($key !== '') {
        if (!$inq['access_token_hash'] || !hash_equals($inq['access_token_hash'], hash('sha256', $key))) {
            if (!rate_limit('track', 10, 900)) abort(429);
            flash('danger', 'That conversation link is not valid. Please contact us again.');
            redirect('/contact');
        }
        grant_inquiry_access((int)$inq['id']);
        redirect('/inquiry/' . $inq['id']); // keep the key out of the address bar and history
    }
    $role = inquiry_viewer_role($inq);
    if ($role === 'staff') redirect('/admin/inquiries/' . $inq['id']);
    if ($role !== 'customer') {
        if (!current_user()) { $_SESSION['intended'] = url('/inquiry/' . $inq['id']); flash('info', 'Open the private link we sent you, or sign in to see this conversation.'); redirect('/login'); }
        abort(404);
    }
    $link = $_SESSION['inquiry_links'][$inq['id']] ?? null;
    render('public/inquiry', compact('inq', 'link'), 'public', ['title' => $inq['subject'], 'noindex' => true]);
}

function site_blog(array $p = []): void
{
    $where = ["p.status = 'published'", 'p.published_at <= NOW()'];
    $params = [];
    $heading = 'Blog';
    $filter = null;
    $canon = '/blog';
    $path = request_path();
    if (isset($p['slug']) && str_starts_with($path, '/blog/category/')) {
        $filter = row('SELECT * FROM blog_categories WHERE slug = ?', [$p['slug']]);
        if (!$filter) abort(404);
        $where[] = 'p.category_id = ?'; $params[] = $filter['id'];
        $heading = $filter['name']; $canon = '/blog/category/' . $filter['slug'];
    } elseif (isset($p['slug'])) {
        $filter = row('SELECT * FROM blog_tags WHERE slug = ?', [$p['slug']]);
        if (!$filter) abort(404);
        $where[] = 'p.id IN (SELECT post_id FROM blog_post_tags WHERE tag_id = ?)'; $params[] = $filter['id'];
        $heading = 'Tagged “' . $filter['name'] . '”'; $canon = '/blog/tag/' . $filter['slug'];
    }
    $search = mb_substr(query('q'), 0, 80);
    if ($search !== '') {
        $where[] = "(p.title LIKE ? OR p.excerpt LIKE ?)";
        $params[] = '%' . like_escape($search) . '%'; $params[] = '%' . like_escape($search) . '%';
    }
    $w = implode(' AND ', $where);
    $pg = public_page((int)val("SELECT COUNT(*) FROM blog_posts p WHERE $w", $params), 9, request_path(), array_filter(['q' => $search]));
    $posts = rows("SELECT p.*, c.name AS category, c.slug AS category_slug FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id
                   WHERE $w ORDER BY p.published_at DESC, p.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
    $categories = rows("SELECT c.name, c.slug, COUNT(p.id) n FROM blog_categories c JOIN blog_posts p ON p.category_id = c.id AND p.status = 'published' GROUP BY c.id, c.name, c.slug ORDER BY c.name");
    render('public/blog', compact('posts', 'categories', 'heading', 'search', 'pg', 'filter'), 'public', [
        'title' => $heading === 'Blog' ? 'የቴክና የንግድ ብሎግ — Blog' : $heading . ' — Blog',
        'description' => 'Practical articles on web development, mobile apps, design and engineering from the KEDRE TECH team.',
        'canonical' => abs_url($search !== '' ? '/blog' : $canon . ($pg['page'] > 1 ? '?page=' . $pg['page'] : '')),
        'noindex' => $search !== '' || str_starts_with($path, '/blog/tag/') || str_starts_with($path, '/blog/category/'),
    ]);
}

function site_post(array $p): void
{
    $post = row("SELECT p.*, c.name AS category, c.slug AS category_slug, u.name AS author FROM blog_posts p
                 LEFT JOIN blog_categories c ON c.id = p.category_id LEFT JOIN users u ON u.id = p.author_id
                 WHERE p.slug = ? AND p.status = 'published' AND p.published_at <= NOW()", [$p['slug']]);
    if (!$post) {
        // Staff can preview drafts
        if (is_staff() && can('blog.manage')) $post = row('SELECT p.*, c.name AS category, c.slug AS category_slug, NULL AS author FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id WHERE p.slug = ?', [$p['slug']]);
        if (!$post) abort(404);
    }
    $viewed = $_SESSION['viewed_posts'] ?? [];
    if (!in_array((int)$post['id'], $viewed, true)) {
        q('UPDATE blog_posts SET views = views + 1 WHERE id = ?', [$post['id']]);
        $_SESSION['viewed_posts'] = array_slice(array_merge($viewed, [(int)$post['id']]), -50);
    }
    $tags = rows('SELECT t.name, t.slug FROM blog_tags t JOIN blog_post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = ? ORDER BY t.name', [$post['id']]);
    $moreLinks = post_links($post['links'] ?? '');
    $related = rows("SELECT title, slug, excerpt, published_at, read_minutes, CHAR_LENGTH(content) AS content_chars, featured_image, image_alt FROM blog_posts WHERE status = 'published' AND published_at <= NOW() AND id <> ?
                     ORDER BY (category_id <=> ?) DESC, published_at DESC LIMIT 3", [$post['id'], $post['category_id']]);
    $org = ['@id' => canonical_url('/') . '#organization'];
    $canonicalPost = canonical_url('/blog/' . $post['slug']);
    $published = (string)($post['published_at'] ?: $post['created_at'] ?? 'now');
    $schema = [array_filter([
        '@context' => 'https://schema.org', '@type' => 'BlogPosting',
        'headline' => $post['title'],
        'description' => excerpt(($post['seo_description'] ?? '') ?: $post['excerpt'], 300),
        'image' => $post['featured_image'] ? abs_url($post['featured_image']) : abs_url(setting('og_image', 'assets/img/og-image.jpg')),
        'datePublished' => date('c', strtotime($published)),
        'dateModified' => date('c', max(strtotime($published), strtotime((string)($post['updated_at'] ?? $published)))),
        // Full Organization node (not just @id) so validators that read one script block still see it
        'author' => $org + ['@type' => 'Organization', 'name' => 'KEDRE TECH', 'url' => canonical_url('/')],
        'publisher' => $org + ['@type' => 'Organization', 'name' => 'KEDRE TECH', 'url' => canonical_url('/'),
                               'logo' => ['@type' => 'ImageObject', 'url' => canonical_url(setting('logo_path', 'assets/img/logo-mark.webp'))]],
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonicalPost],
        'url' => $canonicalPost,
        'inLanguage' => is_amharic($post['title'] . ' ' . $post['content']) ? 'am' : 'en',
        'articleSection' => $post['category'] ?: null,
    ], fn($v) => $v !== null && $v !== ''), breadcrumb_schema([['Blog', '/blog'], [$post['title'], '/blog/' . $post['slug']]])];
    render('public/post', compact('post', 'tags', 'related', 'moreLinks'), 'public', [
        'title' => $post['seo_title'] ?: $post['title'],
        'description' => $post['seo_description'] ?: $post['excerpt'],
        'canonical' => abs_url('/blog/' . $post['slug']),
        'image' => $post['featured_image'] ? abs_url($post['featured_image']) : null,
        'type' => 'article',
        'lang' => is_amharic($post['title'] . ' ' . $post['content']) ? 'am' : 'en',
        'published' => date('c', strtotime($published)),
        'modified' => date('c', max(strtotime($published), strtotime((string)($post['updated_at'] ?? $published)))),
        'section' => $post['category'] ?: null,
        'noindex' => $post['status'] !== 'published',
        'schema' => $schema,
    ]);
}

function site_privacy(): void
{
    render('public/privacy', [], 'public', ['title' => 'Privacy policy', 'description' => 'How KEDRE TECH collects, uses and protects your information.', 'canonical' => abs_url('/privacy')]);
}

function site_sitemap(): void
{
    $max = fn(string $sql) => (string)(val($sql) ?: date('Y-m-d H:i:s'));
    $svcMod  = $max('SELECT MAX(updated_at) FROM services WHERE is_published = 1');
    $pfMod   = $max('SELECT MAX(updated_at) FROM portfolio WHERE is_published = 1');
    $blogMod = $max("SELECT MAX(GREATEST(updated_at, published_at)) FROM blog_posts WHERE status = 'published' AND published_at <= NOW()");
    $setMod  = $max('SELECT MAX(updated_at) FROM website_settings');
    $homeMod = max($svcMod, $pfMod, $blogMod, $setMod);

    // [path, lastmod, priority, images[[url, title]]]
    $urls = [
        ['/', $homeMod, '1.0', [[setting('og_image', 'assets/img/og-image.jpg'), site_name()]]],
        ['/services', $svcMod, '0.9', []],
        ['/portfolio', $pfMod, '0.8', []],
        ['/blog', $blogMod, '0.7', []],
        ['/about', $setMod, '0.6', []],
        ['/contact', $setMod, '0.6', []],
        ['/order', $svcMod, '0.7', []],
        ['/privacy', null, '0.2', []],
    ];
    foreach (rows('SELECT slug, title, image_path, updated_at FROM services WHERE is_published = 1 ORDER BY sort_order') as $r) {
        $urls[] = ['/services/' . $r['slug'], $r['updated_at'], '0.8', $r['image_path'] ? [[$r['image_path'], $r['title']]] : []];
    }
    $imgs = [];
    foreach (rows('SELECT i.portfolio_id, i.image_path, COALESCE(i.alt_text, p.title) t FROM portfolio_images i JOIN portfolio p ON p.id = i.portfolio_id ORDER BY i.sort_order, i.id') as $i) {
        $imgs[$i['portfolio_id']][] = [$i['image_path'], $i['t']];
    }
    foreach (rows('SELECT id, slug, updated_at FROM portfolio WHERE is_published = 1 ORDER BY sort_order') as $r) {
        $urls[] = ['/portfolio/' . $r['slug'], $r['updated_at'], '0.6', array_slice($imgs[$r['id']] ?? [], 0, 10)];
    }
    foreach (rows("SELECT slug, title, featured_image, GREATEST(updated_at, published_at) m FROM blog_posts WHERE status = 'published' AND published_at <= NOW() ORDER BY published_at DESC") as $r) {
        $urls[] = ['/blog/' . $r['slug'], $r['m'], '0.6', $r['featured_image'] ? [[$r['featured_image'], $r['title']]] : []];
    }

    header('Content-Type: application/xml; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    header('X-Robots-Tag: noindex'); // the sitemap file itself shouldn't appear in search results
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<?xml-stylesheet type="text/xsl" href="' . e(url('assets/sitemap.xsl')) . '"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    foreach ($urls as [$path, $mod, $pri, $images]) {
        echo '  <url>' . "\n" . '    <loc>' . e(canonical_url($path)) . '</loc>' . "\n";
        if ($mod) echo '    <lastmod>' . date('c', strtotime($mod)) . '</lastmod>' . "\n";
        echo '    <priority>' . $pri . '</priority>' . "\n";
        foreach ($images as [$img, $title]) {
            if ($img) echo '    <image:image><image:loc>' . e(abs_url($img)) . '</image:loc><image:title>' . e($title) . '</image:title></image:image>' . "\n";
        }
        echo '  </url>' . "\n";
    }
    echo '</urlset>' . "\n";
}

function site_robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    $private = ['/admin', '/account', '/track', '/inquiry/', '/order/confirmation', '/api/', '/files/', '/setup', '/login', '/register', '/forgot-password', '/reset-password'];
    echo "User-agent: *\nAllow: /\n";
    foreach ($private as $p) echo 'Disallow: ' . base_path() . $p . "\n";
    echo "\nSitemap: " . canonical_url('/sitemap.xml') . "\n";
}

/**
 * Serves a public image through PHP. Used automatically by the browser when a direct /uploads/… image
 * fails to load (for example when a host's folder rules block it). Only images inside uploads/ and assets/img/.
 */
function site_media(): void
{
    $rel = ltrim(str_replace('\\', '/', (string)($_GET['f'] ?? '')), '/');
    if (!preg_match('~^(uploads|assets/img)/[A-Za-z0-9._/-]+$~', $rel) || str_contains($rel, '..')) abort(404);
    $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
    if (!isset(IMAGE_MIME_BY_EXT[$ext])) abort(404);
    $path = realpath(ROOT . '/' . $rel);
    $okBase = false;
    foreach (['uploads', 'assets/img'] as $b) {
        $base = realpath(ROOT . '/' . $b);
        if ($path && $base && str_starts_with($path, $base . DIRECTORY_SEPARATOR)) $okBase = true;
    }
    if (!$okBase || !is_file($path)) abort(404);
    $etag = '"' . md5($rel . filemtime($path) . filesize($path)) . '"';
    header('Cache-Control: public, max-age=2592000');
    header('ETag: ' . $etag);
    if (trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); exit; }
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: ' . IMAGE_MIME_BY_EXT[$ext]);
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

