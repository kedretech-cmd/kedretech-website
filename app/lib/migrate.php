<?php
/* Automatic database upgrades. Runs once, on the first request after new files are uploaded,
   so existing sites never need a manual phpMyAdmin step. Each step is idempotent. */

const SCHEMA_VERSION = 7;

function column_exists(string $table, string $column): bool
{
    return (bool)val('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $column]);
}

function table_exists(string $table): bool
{
    return (bool)val('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table]);
}

function run_migrations(): void
{
    $current = (int)setting('schema_version', '1');
    if ($current >= SCHEMA_VERSION) return;
    try {
        if (!(int)val("SELECT GET_LOCK('kt_migrate', 10)")) return; // another request is upgrading
    } catch (Throwable $e) {
        // Named locks are unsupported on some managed MySQL (TiDB); steps are idempotent.
    }
    try {
        $current = (int)(val("SELECT setting_value FROM website_settings WHERE setting_key = 'schema_version'") ?: 1);
        if ($current < 2) migrate_to_2();
        if ($current < 3) migrate_to_3();
        if ($current < 4) migrate_to_4();
        if ($current < 5) migrate_to_5();
        if ($current < 6) migrate_to_6();
        if ($current < 7) migrate_to_7();
        save_setting('schema_version', (string)SCHEMA_VERSION, 'system');
    } catch (Throwable $e) {
        error_log('migration failed: ' . $e->getMessage());
    } finally {
        try { val("SELECT RELEASE_LOCK('kt_migrate')"); } catch (Throwable $e) { /* see GET_LOCK note */ }
    }
}

/** v2: replies to contact inquiries, re-shareable tracking links, featured blog posts. */
function migrate_to_2(): void
{
    $pdo = db();
    if (!column_exists('orders', 'access_token_enc')) {
        $pdo->exec("ALTER TABLE `orders` ADD COLUMN `access_token_enc` VARCHAR(255) NULL AFTER `access_token_hash`");
    }
    if (!column_exists('blog_posts', 'is_featured')) {
        $pdo->exec("ALTER TABLE `blog_posts` ADD COLUMN `is_featured` TINYINT(1) NOT NULL DEFAULT 0 AFTER `views`, ADD KEY `idx_bp_featured` (`is_featured`, `status`, `published_at`)");
        $pdo->exec("UPDATE `blog_posts` SET `is_featured` = 1 WHERE `featured_image` IS NOT NULL");
    }
    if (!column_exists('contact_messages', 'access_token_hash')) {
        $pdo->exec("ALTER TABLE `contact_messages`
            ADD COLUMN `user_id` INT UNSIGNED NULL AFTER `id`,
            ADD COLUMN `access_token_hash` CHAR(64) NULL AFTER `status`,
            ADD COLUMN `access_token_enc` VARCHAR(255) NULL AFTER `access_token_hash`,
            ADD COLUMN `last_reply_at` DATETIME NULL AFTER `access_token_enc`,
            ADD KEY `idx_cm_user` (`user_id`),
            ADD CONSTRAINT `fk_cm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL");
        // Link earlier inquiries to the customer account with the same e-mail so they can see replies in their dashboard
        $pdo->exec("UPDATE `contact_messages` c JOIN `users` u ON u.email = c.email JOIN `roles` r ON r.id = u.role_id AND r.is_staff = 0 SET c.user_id = u.id WHERE c.user_id IS NULL");
    }
    if (!table_exists('inquiry_messages')) {
        $pdo->exec("CREATE TABLE `inquiry_messages` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `contact_message_id` INT UNSIGNED NOT NULL,
            `sender_id` INT UNSIGNED NULL,
            `sender_type` ENUM('customer','staff') NOT NULL,
            `body` TEXT NOT NULL,
            `read_at` DATETIME NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_im_inquiry` (`contact_message_id`, `id`),
            KEY `idx_im_unread` (`contact_message_id`, `sender_type`, `read_at`),
            KEY `idx_im_sender` (`sender_id`),
            CONSTRAINT `fk_im_inquiry` FOREIGN KEY (`contact_message_id`) REFERENCES `contact_messages` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_im_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
}

/** Replaces a setting only when it still has an old default value (never overwrites the owner's own edits). */
function setting_upgrade(string $key, array $oldValues, string $new, string $group): void
{
    $cur = val('SELECT setting_value FROM website_settings WHERE setting_key = ?', [$key]);
    if ($cur === null) {
        q('INSERT INTO website_settings (setting_key, setting_value, setting_group) VALUES (?, ?, ?)', [$key, $new, $group]);
    } elseif (in_array((string)$cur, $oldValues, true)) {
        q('UPDATE website_settings SET setting_value = ? WHERE setting_key = ?', [$new, $key]);
    }
}

/** v3 (24 Nov 2026): Data Entry service, "ERP Solutions" name, Telegram @kedres, slogan, Instagram, address fields,
    pricing FAQs, preview images for portfolio projects without screenshots, November blog posts. */
function migrate_to_3(): void
{
    require_once APP . '/lib/content_v3.php';

    // Services
    q("UPDATE services SET title = 'ERP Solutions' WHERE slug = 'erp-systems' AND title = 'ERP Systems'");
    q("UPDATE services SET seo_title = REPLACE(seo_title, 'ERP Systems', 'ERP Solutions') WHERE seo_title LIKE '%ERP Systems%'");
    if (!val("SELECT 1 FROM services WHERE slug = 'data-entry'")) {
        db_insert('services', V3_DATA_ENTRY);
    }

    // Settings (old defaults only)
    setting_upgrade('contact_telegram', ['kedres22', '@kedres22'], 'kedres', 'contact');
    setting_upgrade('site_tagline', ['', 'Modern digital solutions & technology'], 'Turning Ideas Into Digital Solutions', 'general');
    setting_upgrade('social_instagram', [''], 'https://www.instagram.com/kedretech/', 'social');
    setting_upgrade('seo_description', [V3_OLD_SEO_DESCRIPTION], V3_SEO_DESCRIPTION, 'seo');
    setting_upgrade('hero_text', [V3_OLD_HERO_TEXT], V3_HERO_TEXT, 'home');
    setting_upgrade('about_intro', [V3_OLD_ABOUT_INTRO], V3_ABOUT_INTRO, 'about');
    setting_upgrade('stats', [V3_OLD_STATS, V3_STATS_11], V3_STATS, 'home');
    setting_upgrade('contact_street', [], '', 'contact');
    setting_upgrade('service_area', [], 'We serve clients in Addis Ababa, across Ethiopia and abroad — meetings and updates happen online.', 'contact');

    // Pricing FAQs
    foreach (V3_FAQS as [$question, $answer, $sort]) {
        if (!val('SELECT 1 FROM faqs WHERE question = ?', [$question])) {
            db_insert('faqs', ['question' => $question, 'answer' => $answer, 'sort_order' => $sort, 'is_published' => 1]);
        }
    }

    // Preview images for projects that have no screenshot yet
    foreach (rows('SELECT p.id, p.slug, p.title, p.category FROM portfolio p WHERE NOT EXISTS (SELECT 1 FROM portfolio_images i WHERE i.portfolio_id = p.id)') as $p) {
        $file = 'uploads/portfolio/mockup-' . $p['slug'] . '.webp';
        if (is_file(ROOT . '/' . $file)) {
            db_insert('portfolio_images', ['portfolio_id' => $p['id'], 'image_path' => $file, 'width' => 1200, 'height' => 840, 'sort_order' => 1000,
                'alt_text' => 'Illustrated preview of ' . $p['title'] . ' (' . strtolower($p['category']) . ')']);
        }
    }

    // November 2026 blog posts (published when this upgrade runs — real date, never back-dated)
    $catId = val("SELECT id FROM blog_categories WHERE slug = 'business'") ?: db_insert('blog_categories', ['name' => 'Business', 'slug' => 'business', 'description' => 'Pricing, planning and running projects.']);
    foreach (V3_POSTS as $post) {
        if (val('SELECT 1 FROM blog_posts WHERE slug = ?', [$post['slug']])) continue;
        $img = is_file(ROOT . '/' . $post['image']) ? $post['image'] : null;
        $pid = db_insert('blog_posts', [
            'category_id' => $catId, 'title' => $post['title'], 'slug' => $post['slug'], 'excerpt' => $post['excerpt'],
            'content' => $post['content'], 'featured_image' => $img, 'image_alt' => $img ? $post['title'] : null,
            'status' => 'published', 'published_at' => date('Y-m-d H:i:s'), 'is_featured' => 1,
            'read_minutes' => max(2, (int)ceil(str_word_count($post['content']) / 220)),
        ]);
        foreach ($post['tags'] as $tag) {
            $slug = slugify($tag);
            $tid = val('SELECT id FROM blog_tags WHERE slug = ?', [$slug]) ?: db_insert('blog_tags', ['name' => $tag, 'slug' => $slug]);
            q('INSERT IGNORE INTO blog_post_tags (post_id, tag_id) VALUES (?, ?)', [$pid, $tid]);
        }
    }
}

/** v4: live preview links for Silte Calendar and Akiya (only filled in when empty). */
function migrate_to_4(): void
{
    q("UPDATE portfolio SET live_url = 'https://yesilte.vercel.app' WHERE slug = 'silte-calendar' AND (live_url IS NULL OR live_url = '')");
    q("UPDATE portfolio SET live_url = 'https://akmel.my.id' WHERE slug = 'akiya' AND (live_url IS NULL OR live_url = '')");
}

/** v5 (24 Nov 2026): the owner's confirmed contact details, ERP URL /services/erp-solutions, client logos,
    "More info" links on blog posts, no "coming soon" wording in image descriptions. */
function migrate_to_5(): void
{
    $pdo = db();
    // Contact details exactly as supplied by the owner (these replace the old values on purpose)
    $contacts = [
        ['contact_email', 'kedretech@gmail.com', 'contact'],
        ['notify_email', 'kedretech@gmail.com', 'contact'],
        ['contact_telegram', 'kedres', 'contact'],
        ['contact_phone', '0982923434', 'contact'],
        ['contact_whatsapp', '251908195656', 'contact'],
        ['social_youtube', 'https://youtube.com/@kedres22', 'social'],
        ['social_facebook', 'https://facebook.com/akmel.seman', 'social'],
        ['social_linkedin', 'https://linkedin.com/in/kedre', 'social'],
        ['social_instagram_personal', 'https://instagram.com/kedre_seman', 'social'],
    ];
    foreach ($contacts as [$k, $v, $g]) save_setting($k, $v, $g);
    // Keep the business Instagram (@kedretech) if it is set; add it if it is empty
    setting_upgrade('social_instagram', [''], 'https://www.instagram.com/kedretech/', 'social');
    setting_upgrade('social_instagram_label', [], 'KEDRE TECH', 'social');
    setting_upgrade('social_instagram_personal_label', [], 'Kedre Seman', 'social');

    // ERP page address: /services/erp-systems → /services/erp-solutions (old address redirects)
    if (!val("SELECT 1 FROM services WHERE slug = 'erp-solutions'")) {
        q("UPDATE services SET slug = 'erp-solutions' WHERE slug = 'erp-systems'");
    }
    q("UPDATE blog_posts SET content = REPLACE(content, '/services/erp-systems', '/services/erp-solutions') WHERE content LIKE '%/services/erp-systems%'");
    q("UPDATE blog_posts SET content = REPLACE(content, 'service=erp-systems', 'service=erp-solutions') WHERE content LIKE '%service=erp-systems%'");

    // Image descriptions without "coming soon"
    q("UPDATE portfolio_images SET alt_text = REPLACE(alt_text, ' — real screenshots coming soon', '') WHERE alt_text LIKE '%coming soon%'");

    // "More info" links under blog posts
    if (!column_exists('blog_posts', 'links')) {
        $pdo->exec("ALTER TABLE `blog_posts` ADD COLUMN `links` TEXT NULL COMMENT 'one per line: Label | https://…' AFTER `content`");
    }
    // Client logos (\"Trusted by\" section)
    if (!table_exists('client_logos')) {
        $pdo->exec("CREATE TABLE `client_logos` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(140) NOT NULL,
            `logo_path` VARCHAR(255) NOT NULL,
            `website_url` VARCHAR(255) NULL,
            `is_published` TINYINT(1) NOT NULL DEFAULT 1,
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_cl_pub` (`is_published`, `sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
}

/** v6 (20 Dec 2026): portfolio grew to 16 projects (Aitopia, Applywork, AMJ, KEDRE TECH, CodeSuq added). */
function migrate_to_6(): void
{
    q("UPDATE website_settings SET setting_value = REPLACE(setting_value, '11|Projects in our portfolio', '16|Projects in our portfolio') WHERE setting_key = 'stats'");
}

/** v7 (31 Dec 2026): CodeSuq was renamed CodeMen (live at codemen.cv, 27 Dec 2026);
    the portfolio still showed the old name and a Stripe tech line. Slug stays 'codesuq'
    so the existing /portfolio/codesuq address and cover image keep working. */
function migrate_to_7(): void
{
    q("UPDATE portfolio SET
            title = 'CodeMen',
            summary = REPLACE(summary, 'CodeSuq', 'CodeMen'),
            description = REPLACE(description, 'CodeSuq', 'CodeMen'),
            technologies = 'JavaScript, Neon, Vercel',
            live_url = 'https://codemen.cv'
        WHERE slug = 'codesuq' AND title = 'CodeSuq'");
    q("UPDATE portfolio_images i JOIN portfolio p ON p.id = i.portfolio_id
        SET i.alt_text = REPLACE(i.alt_text, 'CodeSuq', 'CodeMen')
        WHERE p.slug = 'codesuq' AND i.alt_text LIKE '%CodeSuq%'");
}
