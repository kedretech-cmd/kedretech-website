-- =====================================================================
--  KEDRE TECH — copy data from the PREVIOUS website's database
--
--  1. Import install/schema.sql into a NEW, empty database (the new site).
--  2. Replace every  old_db  below with the name of your OLD database
--     (e.g. if0_12345678_ked). Use your editor's "Replace all".
--  3. Select the NEW database in phpMyAdmin and run this file (SQL tab or Import).
--
--  Both databases must be on the same MySQL server and your MySQL user must be able
--  to read the old one (true on InfinityFree and most cPanel hosts).
--  Safe to run once. Nothing in the old database is changed.
-- =====================================================================
SET NAMES utf8mb4;
SET time_zone = '+03:00';

-- Customers (password hashes are compatible, so customers keep their passwords)
INSERT IGNORE INTO users (role_id, name, email, phone, password_hash, status, last_login_at, created_at)
SELECT (SELECT id FROM roles WHERE name = 'customer'), o.name, LOWER(o.email), o.phone, o.password_hash,
       IF(o.is_active = 1, 'active', 'suspended'), o.last_login_at, o.created_at
FROM old_db.users o;

-- Old administrator accounts are NOT copied: the previous site once shipped a default admin
-- password, so create a fresh administrator at /setup instead. To copy them anyway, remove the
-- leading "-- " from the three lines below.
-- INSERT IGNORE INTO users (role_id, name, email, password_hash, status, last_login_at, created_at)
-- SELECT (SELECT id FROM roles WHERE name = 'admin'), a.name, LOWER(a.email), a.password_hash, 'active', a.last_login_at, a.created_at
-- FROM old_db.admins a;

-- Orders. Old orders get numbers like KT-OLD-00042. They have no guest tracking key;
-- customers with an account (same e-mail) see them in their dashboard.
INSERT INTO orders (order_number, user_id, service_id, service_name, customer_name, customer_email, customer_phone,
                    project_title, description, budget_range, status, progress, access_token_hash, ip_hash,
                    completed_at, created_at, updated_at)
SELECT CONCAT('KT-OLD-', LPAD(o.id, 5, '0')),
       (SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id AND r.name = 'customer' WHERE u.email = LOWER(o.customer_email) LIMIT 1),
       CASE o.service_type
            WHEN 'Web Development' THEN (SELECT id FROM services WHERE slug = 'website-development')
            WHEN 'UI/UX Design' THEN (SELECT id FROM services WHERE slug = 'graphic-design')
            WHEN 'Mobile Applications' THEN (SELECT id FROM services WHERE slug = 'custom-software-solutions')
            WHEN 'AI Integrations' THEN (SELECT id FROM services WHERE slug = 'custom-software-solutions')
            ELSE NULL END,
       o.service_type, o.customer_name, LOWER(o.customer_email), COALESCE(o.customer_phone, ''),
       LEFT(REPLACE(REPLACE(o.details, '\r', ' '), '\n', ' '), 80), o.details, COALESCE(NULLIF(o.budget, ''), 'Not sure yet'),
       CASE o.status WHEN 'In Progress' THEN 'in_progress' WHEN 'Completed' THEN 'completed' WHEN 'Cancelled' THEN 'cancelled' ELSE 'pending' END,
       CASE o.status WHEN 'In Progress' THEN 50 WHEN 'Completed' THEN 100 WHEN 'Cancelled' THEN 0 ELSE 5 END,
       SHA2(CONCAT(UUID(), RAND()), 256), o.ip_hash,
       IF(o.status = 'Completed', o.updated_at, NULL), o.created_at, o.updated_at
FROM old_db.orders o
WHERE NOT EXISTS (SELECT 1 FROM orders n WHERE n.order_number = CONCAT('KT-OLD-', LPAD(o.id, 5, '0')));

-- One conversation and a history entry for every imported order
INSERT INTO conversations (order_id, last_message_at, created_at)
SELECT n.id, n.created_at, n.created_at FROM orders n
WHERE n.order_number LIKE 'KT-OLD-%' AND NOT EXISTS (SELECT 1 FROM conversations c WHERE c.order_id = n.id);

INSERT INTO order_status_history (order_id, old_status, new_status, note, created_at)
SELECT n.id, NULL, n.status, 'Imported from the previous website', n.created_at FROM orders n
WHERE n.order_number LIKE 'KT-OLD-%' AND NOT EXISTS (SELECT 1 FROM order_status_history h WHERE h.order_id = n.id);

-- Old admin notes become internal notes
INSERT INTO order_notes (order_id, note, created_at)
SELECT n.id, o.admin_notes, o.updated_at
FROM old_db.orders o JOIN orders n ON n.order_number = CONCAT('KT-OLD-', LPAD(o.id, 5, '0'))
WHERE o.admin_notes IS NOT NULL AND o.admin_notes <> ''
  AND NOT EXISTS (SELECT 1 FROM order_notes x WHERE x.order_id = n.id);

-- Contact form messages
INSERT INTO contact_messages (name, email, phone, subject, message, status, ip_hash, created_at)
SELECT m.name, m.email, m.phone, m.subject, m.message, IF(m.is_read = 1, 'read', 'new'), m.ip_hash, m.created_at
FROM old_db.messages m
WHERE NOT EXISTS (SELECT 1 FROM contact_messages c WHERE c.email = m.email AND c.created_at = m.created_at);

-- Testimonials (kept hidden or published exactly as before)
INSERT INTO testimonials (name, role_company, quote, rating, is_published, sort_order, created_at)
SELECT t.name, t.role, t.quote, t.rating, t.is_published, t.sort_order, t.created_at
FROM old_db.testimonials t
WHERE NOT EXISTS (SELECT 1 FROM testimonials x WHERE x.name = t.name AND x.quote = t.quote);

-- Blog articles that are not already included (the 10 starter articles are in schema.sql)
INSERT IGNORE INTO blog_posts (title, slug, excerpt, content, featured_image, image_alt, status, published_at, read_minutes, created_at)
SELECT b.title, b.slug, LEFT(b.excerpt, 500), b.content, b.image_path, b.image_alt,
       IF(b.is_published = 1, 'published', 'draft'), b.published_at, b.read_time, b.created_at
FROM old_db.blogs b;

SELECT (SELECT COUNT(*) FROM users) AS users_total,
       (SELECT COUNT(*) FROM orders WHERE order_number LIKE 'KT-OLD-%') AS imported_orders,
       (SELECT COUNT(*) FROM contact_messages) AS inquiries,
       (SELECT COUNT(*) FROM blog_posts) AS blog_posts;
