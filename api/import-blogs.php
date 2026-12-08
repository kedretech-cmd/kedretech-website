<?php
/* One-time blog sync importer (kedre.tech -> Vercel copy). Removed after use. */
require dirname(__DIR__) . '/app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
$key = $_SERVER['HTTP_X_IMPORT_KEY'] ?? '';
if (!hash_equals('c2200e2d3ef42302612976ac57e6a8efaccb4d1b7434f31b34525ad658e71af3', hash('sha256', $key))) {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit;
}
$payload = json_decode(file_get_contents('php://input'), true);
$posts = $payload['posts'] ?? null;
if (!is_array($posts)) { http_response_code(400); echo json_encode(['error' => 'bad json']); exit; }

$pdo = db();
$adminId = val("SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'admin' LIMIT 1");
$created = 0; $updated = 0; $slugs = [];
foreach ($posts as $p) {
    $slugs[] = $p['slug'];
    $catId = val('SELECT id FROM blog_categories WHERE slug = ?', [$p['category_slug']]);
    if (!$catId) $catId = db_insert('blog_categories', ['name' => $p['category'], 'slug' => $p['category_slug']]);
    $words = max(1, (int)round(mb_strlen($p['body']) / 900));
    $data = [
        'category_id' => $catId, 'author_id' => $adminId, 'title' => $p['title'],
        'excerpt' => mb_substr($p['summary'], 0, 500), 'content' => $p['body'],
        'featured_image' => $p['image'], 'image_alt' => mb_substr((string)$p['image_alt'], 0, 255),
        'status' => 'published', 'published_at' => $p['published_at'],
        'read_minutes' => $words, 'is_featured' => (int)$p['featured'],
        'seo_title' => mb_substr((string)$p['seo_title'], 0, 160),
        'seo_description' => mb_substr((string)$p['seo_description'], 0, 300),
    ];
    $existing = val('SELECT id FROM blog_posts WHERE slug = ?', [$p['slug']]);
    if ($existing) {
        $set = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($data)));
        q("UPDATE blog_posts SET $set WHERE id = ?", [...array_values($data), $existing]);
        $postId = $existing; $updated++;
    } else {
        $postId = db_insert('blog_posts', $data + ['slug' => $p['slug']]);
        $created++;
    }
    q('DELETE FROM blog_post_tags WHERE post_id = ?', [$postId]);
    foreach ($p['tags'] as $tag) {
        $tagSlug = slugify($tag);
        if ($tagSlug === '') $tagSlug = 'tag-' . substr(md5($tag), 0, 8);
        $tagId = val('SELECT id FROM blog_tags WHERE slug = ?', [$tagSlug]);
        if (!$tagId) $tagId = db_insert('blog_tags', ['name' => mb_substr($tag, 0, 60), 'slug' => $tagSlug]);
        q('INSERT IGNORE INTO blog_post_tags (post_id, tag_id) VALUES (?, ?)', [$postId, $tagId]);
    }
}
/* On the final batch, remove seed/old posts not in the full synced set. */
$removed = 0;
if (!empty($payload['final']) && !empty($payload['slugs'])) {
    $all = $payload['slugs'];
    $in = implode(',', array_fill(0, count($all), '?'));
    $removed = q("DELETE FROM blog_posts WHERE slug NOT IN ($in)", $all)->rowCount();
}
echo json_encode(['created' => $created, 'updated' => $updated, 'removed' => $removed,
                  'total' => (int)val('SELECT COUNT(*) FROM blog_posts')]);
