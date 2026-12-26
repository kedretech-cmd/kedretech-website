<?php
/** Shared <head>. Expects $page (title, description, canonical, image, noindex, schema, type) and $css (extra stylesheet). */
$title = page_title($page['title'] ?? '');
$desc = $page['description'] ?: setting('seo_description');
// Pages that pass description_full keep their approved meta text untruncated (home).
$descMeta = !empty($page['description_full']) ? $desc : excerpt($desc, 160);
$descSocial = !empty($page['description_full']) ? $desc : excerpt($desc, 200);
$image = $page['image'] ?: abs_url(setting('og_image', 'assets/img/og-image.jpg'));
$canonical = $page['canonical'] ?? null;
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($descMeta) ?>">
<?php if (!empty($page['noindex'])): ?><meta name="robots" content="noindex, follow">
<?php else: ?><meta name="robots" content="index, follow, max-image-preview:large">
<?php endif; ?>
<?php if ($canonical): ?><link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<?php endif; ?>
<meta property="og:type" content="<?= e($page['type'] ?? 'website') ?>">
<meta property="og:site_name" content="<?= e(site_name()) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($descSocial) ?>">
<meta property="og:image" content="<?= e($image) ?>">
<meta property="og:image:alt" content="<?= e($page['title'] ?: site_name() . ' — ' . setting('site_tagline')) ?>">
<meta name="twitter:title" content="<?= e($title) ?>">
<meta name="twitter:description" content="<?= e($descSocial) ?>">
<meta name="twitter:image" content="<?= e($image) ?>">
<meta property="og:locale" content="<?= ($page['lang'] ?? 'en') === 'am' ? 'am_ET' : 'en_US' ?>">
<meta name="twitter:card" content="summary_large_image">
<?php if (($page['type'] ?? '') === 'article'): ?>
<meta property="og:image:width" content="1600">
<meta property="og:image:height" content="900">
<?php if (!empty($page['published'])): ?><meta property="article:published_time" content="<?= e($page['published']) ?>"><?php endif; ?>
<?php if (!empty($page['modified'])): ?><meta property="article:modified_time" content="<?= e($page['modified']) ?>"><?php endif; ?>
<?php if (!empty($page['section'])): ?><meta property="article:section" content="<?= e($page['section']) ?>"><?php endif; ?>
<?php endif; ?>
<meta name="theme-color" content="#1d1033">
<link rel="manifest" href="/manifest.webmanifest">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="KEDRE TECH">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<?php if (setting('google_verification')): ?><meta name="google-site-verification" content="<?= e(setting('google_verification')) ?>">
<?php endif; ?>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="base-path" content="<?= e(base_path()) ?>">
<link rel="icon" type="image/png" sizes="32x32" href="/uploads/icons/favicon-32.png?v=2">
<link rel="apple-touch-icon" href="/uploads/icons/apple-touch-icon.png?v=2">
<link rel="preload" href="<?= e(url('assets/fonts/onest-latin-wght-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Ethiopic:wght@400;600;700;800&family=Noto+Serif+Ethiopic:wght@600;700;800;900&display=swap">
<link rel="stylesheet" href="<?= e(url('assets/vendor/bootstrap/bootstrap.min.css')) ?>?v=5.3.8">
<link rel="stylesheet" href="<?= e(url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>?v=1.13.2">
<link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
<?php if (!empty($css)): ?><link rel="stylesheet" href="<?= e(asset($css)) ?>">
<?php endif; ?>
<?php
// One site-wide @graph (Organization, WebSite, ProfessionalService), then the page's own schema.
// Page schema that repeats a site-wide type is skipped so nothing is printed twice.
echo json_ld(site_schema_graph()), "\n";
foreach ((array)($page['schema'] ?? []) as $s) {
    if (in_array($s['@type'] ?? '', ['Organization', 'WebSite', 'ProfessionalService', 'LocalBusiness'], true)) continue;
    echo json_ld($s), "\n";
}
?>
