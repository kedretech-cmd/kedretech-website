<?php
/* Template rendering. Views are plain PHP files in app/views; every value is escaped with e(). */

/**
 * @param string $view   e.g. 'public/home'
 * @param array  $data   variables for the view
 * @param string $layout 'public' | 'portal' | 'admin' | 'auth' | 'none'
 * @param array  $meta   title, description, canonical, image, noindex, schema (array), active
 */
function render(string $view, array $data = [], string $layout = 'public', array $meta = []): void
{
    $file = APP . '/views/' . $view . '.php';
    if (!is_file($file)) throw new RuntimeException("View not found: $view");
    $content = (function () use ($file, $data) {
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return ob_get_clean();
    })();
    if ($layout === 'none') { echo $content; return; }
    $page = $meta + ['title' => '', 'description' => '', 'canonical' => null, 'image' => null, 'noindex' => false, 'schema' => []];
    (function () use ($layout, $content, $page, $data) {
        extract($data, EXTR_SKIP);
        require APP . '/views/layouts/' . $layout . '.php';
    })();
}

/** Renders a partial and returns its HTML. */
function partial(string $name, array $data = []): string
{
    $file = APP . '/views/partials/' . $name . '.php';
    return (function () use ($file, $data) {
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return ob_get_clean();
    })();
}

function page_title(string $title): string
{
    $site = site_name();
    return $title === '' ? setting('seo_title', $site) : $title . ' | ' . $site;
}

function icon(string $name, string $class = ''): string
{
    return '<i class="bi ' . e($name) . ($class ? ' ' . e($class) : '') . '" aria-hidden="true"></i>';
}

function json_ld(array $data): string
{
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}

function pagination_links(array $p): string
{
    if ($p['pages'] <= 1) return '';
    $h = '<nav aria-label="Pages" class="mt-4"><ul class="pagination justify-content-center flex-wrap">';
    $h .= '<li class="page-item' . ($p['page'] <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . e(page_url(max(1, $p['page'] - 1))) . '">Previous</a></li>';
    for ($i = max(1, $p['page'] - 2); $i <= min($p['pages'], $p['page'] + 2); $i++) {
        $h .= '<li class="page-item' . ($i === $p['page'] ? ' active" aria-current="page' : '') . '"><a class="page-link" href="' . e(page_url($i)) . '">' . $i . '</a></li>';
    }
    $h .= '<li class="page-item' . ($p['page'] >= $p['pages'] ? ' disabled' : '') . '"><a class="page-link" href="' . e(page_url(min($p['pages'], $p['page'] + 1))) . '">Next</a></li>';
    return $h . '</ul></nav>';
}

/** Renders a logo image tag using the configured logo. */
function logo_img(string $class = '', int $h = 40): string
{
    $src = setting('logo_path', 'assets/img/logo-mark.webp');
    $w = (int)round($h * 163 / 229);
    return '<img src="' . e(media($src)) . '" alt="" width="' . $w . '" height="' . $h . '" class="' . e($class) . '">';
}

/** Project cover: first uploaded image (screenshot or preview illustration), or the branded placeholder image. */
function project_cover(array $p, string $class = '', bool $eager = false): string
{
    $src = !empty($p['cover']) ? $p['cover'] : 'assets/img/project-placeholder.webp';
    $alt = !empty($p['cover_alt']) ? $p['cover_alt'] : $p['title'] . ' — project preview';
    return '<img src="' . e(media($src)) . '" alt="' . e($alt) . '" class="' . e($class) . '"'
        . ($eager ? ' fetchpriority="high"' : ' loading="lazy"') . ' width="1200" height="840">';
}

/** Blog post image: the featured image, or the branded blog placeholder. */
function post_cover(array $p, bool $eager = false): string
{
    $src = !empty($p['featured_image']) ? $p['featured_image'] : 'assets/img/blog-placeholder.webp';
    $alt = !empty($p['featured_image']) ? ($p['image_alt'] ?: $p['title']) : '';
    return '<img src="' . e(media($src)) . '" alt="' . e($alt) . '" width="1600" height="900"' . ($eager ? '' : ' loading="lazy"') . '>';
}

/** Technology list as readable text: "React Native, TypeScript, Node.js". */
function tech_list(?string $csv, int $limit = 0): string
{
    $items = array_values(array_filter(array_map('trim', explode(',', (string)$csv)), fn($t) => $t !== ''));
    if ($limit > 0) $items = array_slice($items, 0, $limit);
    return implode(', ', $items);
}

/** Service picture: the image uploaded in the admin, else the built-in illustration for the slug, else a branded default. */
function service_visual(array $s, string $class = '', bool $eager = false): string
{
    $src = !empty($s['image_path']) ? $s['image_path'] : null;
    if (!$src) {
        $file = 'assets/img/services/' . preg_replace('/[^a-z0-9-]/', '', (string)($s['slug'] ?? '')) . '.webp';
        $src = is_file(ROOT . '/' . $file) ? $file : 'assets/img/services/default.webp';
    }
    return '<img src="' . e(media($src)) . '" alt="Illustration for ' . e($s['title'] ?? 'this service') . '" class="' . e($class) . '" width="800" height="500"'
        . ($eager ? ' fetchpriority="high"' : ' loading="lazy" decoding="async"') . '>';
}
