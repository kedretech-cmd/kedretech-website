<?php
/* Daily blog sync endpoint: kedre.tech -> Vercel copy. Key-protected (sha256 hash only). */
require dirname(__DIR__) . '/app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
$key = $_SERVER['HTTP_X_IMPORT_KEY'] ?? '';
if (!hash_equals('824574e919826703cfd51aecf7d6dfeb3352439785501d01a73168a1653fff44', hash('sha256', $key))) {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit;
}
$payload = json_decode(file_get_contents('php://input'), true);
$posts = $payload['posts'] ?? null;
if (!is_array($posts)) { http_response_code(400); echo json_encode(['error' => 'bad json']); exit; }

$adminId = val("SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'admin' LIMIT 1");
$created = 0; $updated = 0;
foreach ($posts as $p) {
    $catId = val('SELECT id FROM blog_categories WHERE slug = ?', [$p['category_slug']]);
    if (!$catId) $catId = db_insert('blog_categories', ['name' => $p['category'], 'slug' => $p['category_slug']]);
    $data = [
        'category_id' => $catId, 'author_id' => $adminId, 'title' => $p['title'],
        'excerpt' => mb_substr($p['summary'], 0, 500), 'content' => $p['body'],
        'featured_image' => $p['image'], 'image_alt' => mb_substr((string)$p['image_alt'], 0, 255),
        'status' => 'published', 'published_at' => $p['published_at'],
        'read_minutes' => max(1, (int)round(mb_strlen($p['body']) / 900)),
        'is_featured' => (int)$p['featured'],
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
        $tagId = val('SELECT id FROM blog_tags WHERE slug = ?', [$tagSlug]);
        if (!$tagId) $tagId = db_insert('blog_tags', ['name' => mb_substr($tag, 0, 60), 'slug' => $tagSlug]);
        q('INSERT IGNORE INTO blog_post_tags (post_id, tag_id) VALUES (?, ?)', [$postId, $tagId]);
    }
}
$removed = 0;
if (!empty($payload['final']) && !empty($payload['slugs'])) {
    $all = $payload['slugs'];
    $in = implode(',', array_fill(0, count($all), '?'));
    $removed = q("DELETE FROM blog_posts WHERE slug NOT IN ($in)", $all)->rowCount();
}
echo json_encode(['created' => $created, 'updated' => $updated, 'removed' => $removed,
                  'total' => (int)val('SELECT COUNT(*) FROM blog_posts')]);
