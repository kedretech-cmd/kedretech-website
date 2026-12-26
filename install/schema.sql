-- =====================================================================
--  KEDRE TECH — database schema (MySQL 5.7+ / MariaDB 10.3+)
--  Import into an EMPTY database with phpMyAdmin (Import tab) or:
--      mysql -u USER -p DATABASE < install/schema.sql
--  No administrator account is created here. After importing, open
--  https://your-site/setup and use the SETUP_TOKEN from app/config.php
--  (see docs/INSTALL.md). Passwords are never stored in this file.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+03:00';
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Access control
-- ---------------------------------------------------------------------
CREATE TABLE `roles` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(40)  NOT NULL COMMENT 'machine name, e.g. admin, support',
  `label`       VARCHAR(80)  NOT NULL,
  `description` VARCHAR(255) NULL,
  `is_staff`    TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = may open /admin',
  `is_system`   TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = cannot be deleted',
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(60)  NOT NULL COMMENT 'e.g. orders.manage',
  `label`       VARCHAR(120) NOT NULL,
  `group_name`  VARCHAR(40)  NOT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permissions_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_permissions` (
  `role_id`       INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  KEY `idx_rp_permission` (`permission_id`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id`        INT UNSIGNED NOT NULL,
  `name`           VARCHAR(120) NOT NULL,
  `email`          VARCHAR(180) NOT NULL,
  `phone`          VARCHAR(40)  NULL,
  `telegram`       VARCHAR(64)  NULL,
  `company`        VARCHAR(160) NULL,
  `password_hash`  VARCHAR(255) NOT NULL,
  `status`         ENUM('active','suspended') NOT NULL DEFAULT 'active',
  `last_login_at`  DATETIME     NULL,
  `last_login_ip`  VARCHAR(45)  NULL,
  `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role_id`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_created` (`created_at`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_resets` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `token_hash`  CHAR(64)     NOT NULL COMMENT 'sha256 of the emailed token; the token itself is never stored',
  `expires_at`  DATETIME     NOT NULL,
  `used_at`     DATETIME     NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pr_token` (`token_hash`),
  KEY `idx_pr_user` (`user_id`),
  CONSTRAINT `fk_pr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rate_limits` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bucket`      CHAR(64)        NOT NULL COMMENT 'sha256(action + client IP)',
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rl_bucket` (`bucket`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Services and orders
-- ---------------------------------------------------------------------
CREATE TABLE `services` (
  `id`                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `slug`              VARCHAR(140)  NOT NULL,
  `title`             VARCHAR(140)  NOT NULL,
  `icon`              VARCHAR(60)   NOT NULL DEFAULT 'bi-stars' COMMENT 'Bootstrap Icons class',
  `short_description` VARCHAR(300)  NOT NULL,
  `description`       TEXT          NOT NULL,
  `benefits`          TEXT          NULL COMMENT 'one per line',
  `features`          TEXT          NULL COMMENT 'one per line',
  `price_from`        DECIMAL(12,2) NULL COMMENT 'NULL = request a quote',
  `price_note`        VARCHAR(80)   NULL,
  `delivery_time`     VARCHAR(60)   NULL,
  `image_path`        VARCHAR(255)  NULL,
  `is_published`      TINYINT(1)    NOT NULL DEFAULT 1,
  `is_featured`       TINYINT(1)    NOT NULL DEFAULT 0,
  `sort_order`        INT           NOT NULL DEFAULT 0,
  `seo_title`         VARCHAR(160)  NULL,
  `seo_description`   VARCHAR(300)  NULL,
  `created_at`        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_services_slug` (`slug`),
  KEY `idx_services_pub` (`is_published`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orders` (
  `id`                      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number`            VARCHAR(20)  NOT NULL,
  `user_id`                 INT UNSIGNED NULL COMMENT 'NULL = guest order',
  `service_id`              INT UNSIGNED NULL,
  `service_name`            VARCHAR(140) NOT NULL COMMENT 'snapshot, kept if the service is later deleted',
  `customer_name`           VARCHAR(120) NOT NULL COMMENT 'contact snapshot (guests have no user row)',
  `customer_email`          VARCHAR(180) NOT NULL,
  `customer_phone`          VARCHAR(40)  NOT NULL,
  `customer_telegram`       VARCHAR(64)  NULL,
  `project_title`           VARCHAR(160) NOT NULL,
  `description`             TEXT         NOT NULL,
  `budget_range`            VARCHAR(60)  NOT NULL,
  `deadline`                DATE         NULL,
  `additional_requirements` TEXT         NULL,
  `status`                  ENUM('pending','under_review','accepted','in_progress','waiting_customer','completed','cancelled') NOT NULL DEFAULT 'pending',
  `progress`                TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0-100, shown to the customer',
  `access_token_hash`       CHAR(64)     NOT NULL COMMENT 'sha256 of the private tracking key',
  `access_token_enc`        VARCHAR(255) NULL COMMENT 'tracking key encrypted with app.key, so staff can re-share the link',
  `ip_hash`                 CHAR(64)     NULL,
  `accepted_at`             DATETIME     NULL,
  `completed_at`            DATETIME     NULL,
  `created_at`              DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`              DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_number` (`order_number`),
  KEY `idx_orders_user` (`user_id`, `created_at`),
  KEY `idx_orders_service` (`service_id`),
  KEY `idx_orders_status` (`status`, `created_at`),
  KEY `idx_orders_created` (`created_at`),
  KEY `idx_orders_email` (`customer_email`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_orders_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_attachments` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id`      INT UNSIGNED NOT NULL,
  `uploaded_by`   INT UNSIGNED NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `stored_path`   VARCHAR(255) NOT NULL COMMENT 'relative to storage/attachments (not web-accessible)',
  `mime_type`     VARCHAR(120) NOT NULL,
  `size_bytes`    INT UNSIGNED NOT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_oa_order` (`order_id`),
  KEY `idx_oa_user` (`uploaded_by`),
  CONSTRAINT `fk_oa_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oa_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_status_history` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id`    INT UNSIGNED NOT NULL,
  `old_status`  VARCHAR(30)  NULL,
  `new_status`  VARCHAR(30)  NOT NULL,
  `note`        VARCHAR(500) NULL COMMENT 'visible to the customer',
  `changed_by`  INT UNSIGNED NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_osh_order` (`order_id`, `created_at`),
  KEY `idx_osh_user` (`changed_by`),
  CONSTRAINT `fk_osh_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_osh_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_notes` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id`    INT UNSIGNED NOT NULL,
  `user_id`     INT UNSIGNED NULL,
  `note`        TEXT         NOT NULL COMMENT 'internal only, never shown to customers',
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_on_order` (`order_id`, `created_at`),
  KEY `idx_on_user` (`user_id`),
  CONSTRAINT `fk_on_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_on_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Messaging and notifications
-- ---------------------------------------------------------------------
CREATE TABLE `conversations` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id`        INT UNSIGNED NOT NULL COMMENT 'one thread per order',
  `last_message_at` DATETIME     NULL,
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_conv_order` (`order_id`),
  KEY `idx_conv_last` (`last_message_at`),
  CONSTRAINT `fk_conv_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `messages` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` INT UNSIGNED NOT NULL,
  `sender_id`       INT UNSIGNED NULL COMMENT 'NULL for guest customers and system messages',
  `sender_type`     ENUM('customer','staff','system') NOT NULL,
  `body`            TEXT         NOT NULL,
  `read_at`         DATETIME     NULL COMMENT 'when the other side read it',
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_msg_conv` (`conversation_id`, `id`),
  KEY `idx_msg_unread` (`conversation_id`, `sender_type`, `read_at`),
  KEY `idx_msg_sender` (`sender_id`),
  CONSTRAINT `fk_msg_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `message_attachments` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `message_id`    INT UNSIGNED NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `stored_path`   VARCHAR(255) NOT NULL,
  `mime_type`     VARCHAR(120) NOT NULL,
  `size_bytes`    INT UNSIGNED NOT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ma_message` (`message_id`),
  CONSTRAINT `fk_ma_message` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifications` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `type`        VARCHAR(40)  NOT NULL COMMENT 'order_new, order_status, message, inquiry …',
  `title`       VARCHAR(160) NOT NULL,
  `body`        VARCHAR(500) NULL,
  `link`        VARCHAR(255) NULL,
  `read_at`     DATETIME     NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`, `read_at`, `created_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Portfolio
-- ---------------------------------------------------------------------
CREATE TABLE `portfolio` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `service_id`    INT UNSIGNED NULL,
  `slug`          VARCHAR(140) NOT NULL,
  `title`         VARCHAR(140) NOT NULL,
  `category`      VARCHAR(80)  NOT NULL,
  `client_name`   VARCHAR(140) NULL,
  `summary`       VARCHAR(300) NOT NULL,
  `description`   TEXT         NOT NULL,
  `technologies`  VARCHAR(500) NULL COMMENT 'comma separated',
  `live_url`      VARCHAR(255) NULL,
  `accent_color`  CHAR(7)      NOT NULL DEFAULT '#1A7F9F',
  `completed_on`  DATE         NULL,
  `is_published`  TINYINT(1)   NOT NULL DEFAULT 1,
  `is_featured`   TINYINT(1)   NOT NULL DEFAULT 0,
  `sort_order`    INT          NOT NULL DEFAULT 0,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_portfolio_slug` (`slug`),
  KEY `idx_portfolio_pub` (`is_published`, `sort_order`),
  KEY `idx_portfolio_cat` (`category`),
  KEY `idx_portfolio_service` (`service_id`),
  CONSTRAINT `fk_portfolio_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `portfolio_images` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `portfolio_id`  INT UNSIGNED NOT NULL,
  `image_path`    VARCHAR(255) NOT NULL,
  `alt_text`      VARCHAR(255) NULL,
  `width`         SMALLINT UNSIGNED NULL,
  `height`        SMALLINT UNSIGNED NULL,
  `sort_order`    INT          NOT NULL DEFAULT 0 COMMENT 'lowest = cover image',
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pi_portfolio` (`portfolio_id`, `sort_order`),
  CONSTRAINT `fk_pi_portfolio` FOREIGN KEY (`portfolio_id`) REFERENCES `portfolio` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Blog
-- ---------------------------------------------------------------------
CREATE TABLE `blog_categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(100) NOT NULL,
  `slug`        VARCHAR(120) NOT NULL,
  `description` VARCHAR(300) NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bc_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blog_tags` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(60)  NOT NULL,
  `slug`        VARCHAR(80)  NOT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bt_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blog_posts` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`     INT UNSIGNED NULL,
  `author_id`       INT UNSIGNED NULL,
  `title`           VARCHAR(200) NOT NULL,
  `slug`            VARCHAR(200) NOT NULL,
  `excerpt`         VARCHAR(500) NOT NULL,
  `content`         MEDIUMTEXT   NOT NULL COMMENT 'Markdown subset, rendered safely',
  `links`           TEXT         NULL COMMENT 'More info links, one per line: Label | https://…',
  `featured_image`  VARCHAR(255) NULL,
  `image_alt`       VARCHAR(255) NULL,
  `status`          ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `published_at`    DATETIME     NULL,
  `read_minutes`    TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `views`           INT UNSIGNED NOT NULL DEFAULT 0,
  `is_featured`     TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'shown on the home page',
  `seo_title`       VARCHAR(160) NULL,
  `seo_description` VARCHAR(300) NULL,
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bp_slug` (`slug`),
  KEY `idx_bp_status` (`status`, `published_at`),
  KEY `idx_bp_featured` (`is_featured`, `status`, `published_at`),
  KEY `idx_bp_category` (`category_id`),
  KEY `idx_bp_author` (`author_id`),
  CONSTRAINT `fk_bp_category` FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_bp_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blog_post_tags` (
  `post_id`  INT UNSIGNED NOT NULL,
  `tag_id`   INT UNSIGNED NOT NULL,
  PRIMARY KEY (`post_id`, `tag_id`),
  KEY `idx_bpt_tag` (`tag_id`),
  CONSTRAINT `fk_bpt_post` FOREIGN KEY (`post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bpt_tag` FOREIGN KEY (`tag_id`) REFERENCES `blog_tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Site content
-- ---------------------------------------------------------------------
CREATE TABLE `testimonials` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(120) NOT NULL,
  `role_company`  VARCHAR(160) NULL,
  `quote`         TEXT         NOT NULL,
  `rating`        TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `is_published`  TINYINT(1)   NOT NULL DEFAULT 1,
  `sort_order`    INT          NOT NULL DEFAULT 0,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_testimonials_pub` (`is_published`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `client_logos` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(140) NOT NULL,
  `logo_path`     VARCHAR(255) NOT NULL,
  `website_url`   VARCHAR(255) NULL,
  `is_published`  TINYINT(1)   NOT NULL DEFAULT 1,
  `sort_order`    INT          NOT NULL DEFAULT 0,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cl_pub` (`is_published`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `faqs` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question`      VARCHAR(255) NOT NULL,
  `answer`        TEXT         NOT NULL,
  `is_published`  TINYINT(1)   NOT NULL DEFAULT 1,
  `sort_order`    INT          NOT NULL DEFAULT 0,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_faqs_pub` (`is_published`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `contact_messages` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`           INT UNSIGNED NULL COMMENT 'set when sent by a signed-in customer',
  `name`              VARCHAR(120) NOT NULL,
  `email`             VARCHAR(180) NOT NULL,
  `phone`             VARCHAR(40)  NULL,
  `subject`           VARCHAR(160) NOT NULL,
  `message`           TEXT         NOT NULL,
  `status`            ENUM('new','read','replied','archived') NOT NULL DEFAULT 'new',
  `access_token_hash` CHAR(64)     NULL COMMENT 'sha256 of the private reply-link key',
  `access_token_enc`  VARCHAR(255) NULL COMMENT 'reply-link key encrypted with app.key',
  `last_reply_at`     DATETIME     NULL,
  `ip_hash`           CHAR(64)     NULL,
  `created_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cm_status` (`status`, `created_at`),
  KEY `idx_cm_user` (`user_id`),
  CONSTRAINT `fk_cm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inquiry_messages` (
  `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contact_message_id` INT UNSIGNED NOT NULL,
  `sender_id`          INT UNSIGNED NULL,
  `sender_type`        ENUM('customer','staff') NOT NULL,
  `body`               TEXT         NOT NULL,
  `read_at`            DATETIME     NULL COMMENT 'when the other side read it',
  `created_at`         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_im_inquiry` (`contact_message_id`, `id`),
  KEY `idx_im_unread` (`contact_message_id`, `sender_type`, `read_at`),
  KEY `idx_im_sender` (`sender_id`),
  CONSTRAINT `fk_im_inquiry` FOREIGN KEY (`contact_message_id`) REFERENCES `contact_messages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_im_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `website_settings` (
  `setting_key`   VARCHAR(80)  NOT NULL,
  `setting_value` TEXT         NULL,
  `setting_group` VARCHAR(40)  NOT NULL DEFAULT 'general',
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`),
  KEY `idx_ws_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activity_logs` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED    NULL,
  `action`      VARCHAR(80)     NOT NULL,
  `entity_type` VARCHAR(60)     NULL,
  `entity_id`   INT UNSIGNED    NULL,
  `description` VARCHAR(500)    NULL,
  `ip_address`  VARCHAR(45)     NULL,
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_al_created` (`created_at`),
  KEY `idx_al_user` (`user_id`, `created_at`),
  KEY `idx_al_entity` (`entity_type`, `entity_id`),
  CONSTRAINT `fk_al_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
-- ---------------------------------------------------------------------
-- Starter data (safe to edit from the admin dashboard)
-- ---------------------------------------------------------------------
INSERT INTO `roles` (`id`,`name`,`label`,`description`,`is_staff`,`is_system`) VALUES
(1,'admin','Administrator','Full access to everything, including staff accounts and settings.',1,1),
(2,'manager','Manager','Runs orders, customers, content and reports. Cannot change staff or settings.',1,1),
(3,'support','Support','Handles orders, customer messages and inquiries.',1,1),
(4,'editor','Content editor','Manages services, portfolio, blog, testimonials and FAQs.',1,1),
(5,'customer','Customer','Customer portal only.',0,1);
INSERT INTO `permissions` (`id`,`name`,`label`,`group_name`) VALUES
(1,'dashboard.view','View dashboard','General'),
(2,'orders.view','View orders','Orders'),
(3,'orders.manage','Change order status, notes and files','Orders'),
(4,'orders.delete','Delete orders','Orders'),
(5,'messages.manage','Read and answer customer messages','Orders'),
(6,'customers.view','View customers','Customers'),
(7,'customers.manage','Edit, suspend and reset customers','Customers'),
(8,'services.manage','Manage services','Content'),
(9,'portfolio.manage','Manage portfolio','Content'),
(10,'blog.manage','Manage blog','Content'),
(11,'content.manage','Manage testimonials and FAQs','Content'),
(12,'inquiries.manage','Manage contact inquiries','Customers'),
(13,'reports.view','View reports and export CSV','Reports'),
(14,'activity.view','View the activity log','Reports'),
(15,'users.manage','Manage staff accounts and roles','System'),
(16,'settings.manage','Change website settings','System');
-- The admin role also bypasses permission checks in code; rows are listed for clarity.
INSERT INTO `role_permissions` (`role_id`,`permission_id`) VALUES (1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(1,9),(1,10),(1,11),(1,12),(1,13),(1,14),(1,15),(1,16),(2,1),(2,2),(2,3),(2,4),(2,5),(2,6),(2,7),(2,8),(2,9),(2,10),(2,11),(2,12),(2,13),(2,14),(3,1),(3,2),(3,3),(3,5),(3,6),(3,12),(4,1),(4,8),(4,9),(4,10),(4,11);
INSERT INTO `services` (`id`,`slug`,`title`,`icon`,`short_description`,`description`,`benefits`,`features`,`price_from`,`price_note`,`delivery_time`,`is_published`,`is_featured`,`sort_order`) VALUES
(1,'website-development','Website Development','bi-window-stack','Fast, mobile-first business websites that explain what you do and turn visitors into enquiries.','A website is often the first conversation a customer has with your business. We plan the pages around the questions your customers actually ask, write clear calls to action, and build on lightweight code that loads quickly on Ethiopian mobile networks.\n\nEvery site comes with an admin area so you can update text, images and news yourself, plus the SEO basics (titles, descriptions, sitemap, structured data) that help people find you on Google.','Loads quickly on slow mobile data\nYou update the content yourself\nFound on Google from day one\nOne clear path from visitor to enquiry','Responsive design for phones, tablets and desktops\nContent management area\nContact and quote forms saved to a dashboard\nSEO setup, sitemap and Google Maps\nSSL, backups and security hardening\nTraining session after launch',NULL,'Request a quote','2–4 weeks',1,1,10),
(2,'web-application-development','Web Application Development','bi-cpu','Custom portals, dashboards and booking or management systems that run in the browser.','When spreadsheets and paper forms start slowing your team down, a web application can take over. We map your process first, then build exactly the screens and roles your team needs — customer portals, booking systems, internal dashboards and approval workflows.\n\nApplications are built with secure logins, role-based permissions and clean databases so they can grow with you.','Replaces manual, repeated work\nEveryone sees the same live data\nAccess from any device, anywhere\nBuilt around your real workflow','Requirements workshop and clickable prototype\nUser accounts with roles and permissions\nDashboards, reports and CSV/Excel export\nIntegrations with SMS, email and payment APIs\nAudit logs and automated backups\nDocumentation and handover',NULL,'Request a quote','4–12 weeks',1,1,20),
(3,'e-commerce-development','E-Commerce Development','bi-bag-check','Online stores with product catalogues, carts, orders and local payment options.','Sell online with a store that is simple for your customers and simple for you to run. We set up your catalogue, delivery options and order management, and connect local payment methods where your provider supports it, such as telebirr and CBE Birr.\n\nYou get a clear back office to manage stock, orders and customers, and reports that show what sells.','Sell around the clock\nLocal and international payment options\nOrders and stock in one place\nCustomers can buy easily from their phones','Product catalogue with categories and variants\nCart, checkout and order tracking\nPayment gateway integration\nDiscount codes and delivery zones\nSales and stock reports\nOrder notifications by email or Telegram',NULL,'Request a quote','3–8 weeks',1,1,30),
(4,'erp-solutions','ERP Solutions','bi-diagram-3','Connected systems for inventory, sales, purchasing, HR and finance in one place.','An ERP connects the parts of your business that usually live in separate notebooks and spreadsheets. We start with the module that hurts the most — often inventory or sales — and add purchasing, HR, payroll and accounting step by step.\n\nThe result is one source of truth, accurate reports for management, and fewer mistakes from copying numbers between files.','One source of truth for the whole company\nAccurate stock and sales figures\nFaster month-end reporting\nModules added as you grow','Inventory, warehouses and stock movements\nSales, invoices and customer accounts\nPurchasing and supplier management\nHR, attendance and payroll modules\nRole-based access for each department\nManagement dashboards and exports',NULL,'Request a quote','8–20 weeks',1,0,40),
(5,'graphic-design','Graphic Design','bi-palette','Logos, brand identities, social media graphics and print materials that look consistent.','Good design makes a small business look established. We create logos and brand identities, then carry them through social media posts, flyers, banners, menus and business cards so everything looks like it comes from the same company.\n\nYou receive editable source files and a short brand guide so future designs stay consistent.','A recognisable, professional brand\nConsistent look across every channel\nPrint-ready and web-ready files\nSource files you own','Logo and brand identity design\nSocial media templates and posts\nFlyers, banners, brochures and menus\nBusiness cards and stationery\nBrand colour and typography guide\nEditable source files',NULL,'Request a quote','3–10 days',1,0,50),
(6,'video-editing','Video Editing','bi-camera-reels','Promotional videos, social reels and event highlights edited for each platform.','Video is the fastest way to show what you do. We edit raw footage into promotional videos, short social reels and event highlights, with titles, subtitles, music and colour correction.\n\nEach video is exported in the right format and size for the platform it will be posted on — TikTok, Instagram, YouTube or Telegram.','Content people stop scrolling for\nRight format for every platform\nSubtitles in English or Amharic\nQuick turnaround for campaigns','Promotional and product videos\nShort reels for TikTok, Instagram and YouTube\nEvent highlight edits\nSubtitles, titles and motion graphics\nColour correction and audio clean-up\nExports for every platform',NULL,'Request a quote','2–7 days',1,0,60),
(7,'software-installation','Software Installation','bi-hdd-network','Installation, configuration and setup of business software, operating systems and networks.','We install and configure the software your business depends on — operating systems, office suites, accounting and POS software, antivirus and backups — and make sure it is set up correctly from the start.\n\nWe can also set up small office networks and printers, and show your team how to use everything.','Software that works properly from day one\nLess downtime and fewer support calls\nSecure, backed-up computers\nYour team trained on the essentials','Operating system and driver installation\nOffice, accounting and POS software setup\nAntivirus, updates and backup configuration\nSmall office network and printer setup\nData migration from old computers\nOn-site or remote support',NULL,'Request a quote','1–3 days',1,0,70),
(8,'custom-software-solutions','Custom Software Solutions','bi-braces','Software built for problems off-the-shelf tools do not solve, from automation to mobile apps.','Some problems need software made just for them. We build custom tools, automations, integrations and mobile apps — from a script that saves your team hours each week to a complete platform for your customers.\n\nWe work in small, visible steps: you see progress every week and can change direction before it becomes expensive.','Solves your exact problem\nAutomates repeated, error-prone work\nIntegrates the tools you already use\nYou own the code','Discovery session and written scope\nMobile apps for Android and iOS\nAPI integrations and automations\nAI features such as assistants and document processing\nWeekly progress demos\nSupport and maintenance plans',NULL,'Request a quote','Scoped per project',1,1,80);
INSERT INTO `portfolio` (`slug`,`title`,`category`,`summary`,`description`,`technologies`,`live_url`,`accent_color`,`is_featured`,`service_id`,`sort_order`,`is_published`) VALUES
('silte-calendar','Silte Calendar','Mobile App','Cultural and agricultural calendar app for the Silte community in Ethiopia.','A specialised cultural and agricultural calendar designed for the Silte community in Ethiopia. It highlights local holidays, seasons and farming cycles, converts between the Ethiopian and Gregorian calendars, and works offline with local reminders.','React Native, TypeScript, Node.js, SQLite, MongoDB','https://yesilte.vercel.app','#1A7F9F',1,8,10,1),
('akiya','Akiya','Mobile App','Social network and messenger in one app.','Akiya combines a social feed and a private messenger: people share posts and stories, react and comment, and chat one-to-one with read receipts and typing indicators.','Mobile, Social feed, Real-time messaging','https://akmel.my.id','#2563EB',1,1,20,1),
('sojan','Sojan','Mobile App','Short-video app with a vertical feed, likes, comments and creators.','Sojan is a short-video app: swipe through a vertical feed, double-tap to like, follow creators, read and write comments, and discover sounds.','Mobile, Video streaming, Social',NULL,'#BE123C',0,8,30,1),
('k-note','K Note','Mobile App','Notes organiser with rich markdown, voice transcription and secure backups.','A clean notes organiser supporting rich markdown editing, voice transcription, dark themes and offline, AES-encrypted backups.','Flutter, Dart, Hive DB, Firebase',NULL,'#0F766E',0,8,40,1),
('tigagezot-charity','Tigagezot Charity','Mobile App','Crowdfunding and emergency aid network for verified NGOs.','An Ethiopian crowdfunding and emergency aid network that connects verified local NGOs with local payment gateways such as telebirr and CBE Birr, with SMS notifications and a KYC verification portal.','Flutter, Django REST Framework, PostgreSQL, telebirr API',NULL,'#B45309',1,8,50,1),
('learn-maths-game','Learn Maths Game','Mobile App','Arithmetic puzzles for school children with progressive levels.','Interactive arithmetic puzzles for school children featuring progressive levels, offline progress saving and live leaderboards.','Unity 3D, C#, Firebase',NULL,'#7C3AED',0,8,60,1),
('blogs-app','Blogs App','Mobile App','Mobile publishing with offline reading and a text-to-speech reader.','A mobile publishing app with offline reading, RSS feed syncing and a text-to-speech audio reader.','React Native, Expo, GraphQL, PostgreSQL',NULL,'#334155',0,8,70,1),
('task-tracker','Task Tracker','Web Application','Collaborative team board with visual reports and a pomodoro timer.','A minimal collaborative project board for teams with visual reports, an integrated pomodoro timer and calendar notifications, kept in sync in real time.','Vue.js, FastAPI, WebSockets, PostgreSQL',NULL,'#0E7490',1,2,80,1),
('habesha-bites-restaurant','Habesha Bites Restaurant','Website','Restaurant website with a menu, pickup orders and table booking.','A website concept for a restaurant or café: guests browse the menu by category, build a pickup order and book a table in a few taps.','PHP, MySQL, Bootstrap',NULL,'#B45309',1,1,90,1),
('addis-homes-real-estate','Addis Homes Real Estate','Website','Property listings with filters, favourites and visit booking.','A website concept for a real-estate agency: visitors filter homes to rent or buy by area, bedrooms and price, save favourites and request a visit.','PHP, MySQL, Bootstrap',NULL,'#0F766E',0,1,100,1),
('bright-future-academy','Bright Future Academy','Website','School website with announcements, a results lookup and online applications.','A website concept for a school: parents read announcements, students check results with their ID, and new families apply online.','PHP, MySQL, Bootstrap',NULL,'#6D28D9',0,1,110,1);
INSERT INTO `faqs` (`question`,`answer`,`sort_order`) VALUES
('How do I order a service?','Choose a service and press "Order this service", or use the Get started button. Describe your project, pick a budget range and deadline, and attach any reference files. You receive an order number and a private tracking link straight away.',10),
('Do I need an account to place an order?','No. You can order as a guest and follow your order with the private tracking link. Creating a free account lets you see all your orders and messages in one place.',20),
('How quickly will you reply?','We review new orders and messages every working day and usually reply within 24 hours. You will see our reply in your order conversation, and you can also reach us on Telegram or by phone.',30),
('How much does a project cost?','Prices depend on the scope. After you submit an order we review it and send a clear quote in your order conversation before any work starts.',40),
('Can I talk to you while the project is in progress?','Yes. Every order has its own conversation where you can send messages and files and see each status update as the work moves forward.',50),
('Do you work with clients outside Addis Ababa?','Yes. We work with clients across Ethiopia and abroad. Meetings, updates and file sharing all happen online.',60);
INSERT INTO `website_settings` (`setting_group`,`setting_key`,`setting_value`) VALUES
('general','site_name','KEDRE TECH'),
('general','site_tagline','Turning Ideas Into Digital Solutions'),
('general','logo_path','assets/img/logo-mark.webp'),
('general','currency','ETB'),
('contact','contact_phone','0982923434'),
('contact','contact_email','kedretech@gmail.com'),
('contact','contact_telegram','kedres'),
('contact','contact_whatsapp','251908195656'),
('contact','contact_street',''),
('contact','contact_address','Addis Ababa, Ethiopia'),
('contact','service_area','We serve clients in Addis Ababa, across Ethiopia and abroad — meetings and updates happen online.'),
('contact','contact_hours','Monday – Saturday, 8:30 – 18:00'),
('contact','map_query','Addis Ababa, Ethiopia'),
('contact','notify_email','kedretech@gmail.com'),
('social','social_facebook','https://facebook.com/akmel.seman'),
('social','social_instagram','https://www.instagram.com/kedretech/'),
('social','social_instagram_label','KEDRE TECH'),
('social','social_instagram_personal','https://instagram.com/kedre_seman'),
('social','social_instagram_personal_label','Kedre Seman'),
('social','social_linkedin','https://linkedin.com/in/kedre'),
('social','social_x',''),
('social','social_tiktok',''),
('social','social_youtube','https://youtube.com/@kedres22'),
('social','social_github',''),
('seo','seo_title','Website Development in Ethiopia | Web Design Addis Ababa — KEDRE TECH'),
('seo','seo_description','KEDRE TECH builds fast business websites, web apps, online stores and ERP in Addis Ababa, Ethiopia. Website design, graphic design, video editing and data entry — free quote, reply in 24h. የድረ-ገጽ አገልግሎት በኢትዮጵያ።'),
('seo','og_image','assets/img/og-image.jpg'),
('seo','google_verification',''),
('home','hero_title','Websites and software that move your business forward'),
('home','hero_text','KEDRE TECH designs and builds websites, web apps, online stores and ERP solutions for businesses in Ethiopia and beyond — and handles the design, video, data entry and setup around them.'),
('home','why_title','Why businesses choose KEDRE TECH'),
('home','why_items','Clear communication|Every order has its own conversation. You always know what is happening and who is working on it.\nBuilt for local conditions|Pages and apps are tuned for Ethiopian mobile networks, local payments and bilingual audiences.\nSecure by default|Hashed passwords, protected files, backups and role-based access come as standard.\nYou own the result|You receive the source code, files and documentation, with training after launch.'),
('home','process_items','Tell us about the project|Send an order with your goals, budget range, deadline and any reference files.\nReview and quote|We review it, ask questions in your order conversation and send a clear quote.\nDesign and build|You see progress at each stage and give feedback before anything is final.\nLaunch and support|We launch, train your team and stay available for updates and fixes.'),
('home','stats','9|Services under one roof\n11|Projects in our portfolio\n24h|Typical reply time\nAddis Ababa|Serving clients locally and abroad'),
('home','cta_title','Have a project in mind?'),
('home','cta_text','Tell us what you need. You will get an order number right away and a reply in your order conversation, usually within one working day.'),
('about','about_intro','KEDRE TECH is a digital solutions company based in Addis Ababa, Ethiopia. We design and build websites, web applications, online stores and ERP solutions, and we support them with graphic design, video editing, data entry and software installation — so a business can get everything it needs from one team.'),
('about','about_mission','To give Ethiopian businesses technology that is reliable, fast and easy to use, at a quality that competes internationally.'),
('about','about_vision','A future where every business in Ethiopia, large or small, can run and grow with well-built digital tools.'),
('about','about_values','Honesty|Clear quotes, realistic deadlines and straight answers.\nCraft|Clean code and careful design, checked on real devices.\nPartnership|We explain decisions and work with you, not around you.\nSecurity|Your data and your customers'' data are protected by design.'),
('about','about_skills','PHP & MySQL\nJavaScript, React & Vue\nFlutter & React Native\nUI/UX design & Figma\nERP & business process design\nAdobe Photoshop, Illustrator & Premiere\nServer setup & deployment\nSEO & performance'),
('about','about_approach','We start by listening. Before any design or code, we write down what success looks like for you and agree on the scope. Then we work in short stages, showing progress early so you can steer. After launch we train your team and stay available.'),
('footer','footer_text','Websites, software and design for growing businesses in Ethiopia and beyond.'),
('system','schema_version','2'),
('orders','budget_options','Under 10,000 ETB\n10,000 – 30,000 ETB\n30,000 – 75,000 ETB\n75,000 – 150,000 ETB\nAbove 150,000 ETB\nNot sure yet');
INSERT INTO `blog_categories` (`id`,`name`,`slug`) VALUES (1,'Web Development','web-development'),(2,'Mobile','mobile'),(3,'Design','design'),(4,'Engineering','engineering'),(5,'Integrations','integrations'),(6,'AI','ai');
INSERT INTO `blog_posts` (`id`,`category_id`,`title`,`slug`,`excerpt`,`content`,`featured_image`,`image_alt`,`status`,`published_at`,`read_minutes`) VALUES
(1,2,'Building Offline-First Mobile Apps with Flutter & Hive','offline-first-flutter-hive','A practical guide to designing Flutter applications that work seamlessly without internet connectivity using Hive local storage.','Offline-first design means your app stores and processes data locally before it ever talks to a server. The network becomes a way to sync, not a requirement to work.\n\nWith Flutter and the Hive package you get a fast key-value database written in pure Dart, with no native setup and very small reads and writes.\n\n## Why offline-first matters\nIn many parts of Ethiopia, mobile data drops in and out during the day. An app that shows a spinner every time the signal weakens feels broken, even when the code is fine. Offline-first apps keep working: users read, edit and save, and the app catches up later.\n\n## The core building blocks\n- Boxes: Hive stores data in boxes. Open the boxes you need at startup and keep them open.\n- Type adapters: register an adapter for each model so Hive can store real Dart objects, not loose maps.\n- Lazy boxes: for large collections, a lazy box loads values only when you read them, which keeps memory low.\n\n## Syncing safely\nGive every record an updatedAt timestamp and a syncState field (synced, pending or failed). When the user edits a note, save it locally with syncState set to pending. A background job watches connectivity and sends pending records to your REST API in small batches. When the server confirms, mark them as synced.\n\n## Handling conflicts\nDecide your rule before you write code. The simplest is "last write wins" using updatedAt. For shared data, keep both versions and let the user choose. Whatever you pick, never silently drop a user''s change.\n\nOffline-first takes a little more planning at the start, but it removes a whole class of complaints and makes the app feel instant everywhere.',NULL,NULL,'published','2025-11-10 09:00:00',6),
(2,5,'Integrating telebirr & CBE Birr Payments in Ethiopian Apps','telebirr-cbe-birr-payments','A walkthrough of accepting Ethiopian mobile payments in your app with telebirr and CBE Birr, from sandbox testing to safe confirmation.','Ethiopian fintech is moving fast. telebirr from Ethio Telecom and CBE Birr from the Commercial Bank of Ethiopia are the two mobile money platforms most of your customers already use.\n\nEach provider gives merchants its own documentation, credentials and sandbox. The details differ, but a safe integration follows the same shape.\n\n## 1. Get merchant access and a sandbox\nRegister as a merchant with the provider and request API access. You will receive credentials and keys for a test environment. Build and test everything there first.\n\n## 2. Keep secrets on the server\nNever put API keys or signing keys inside a mobile app or JavaScript file. Your app asks your own backend to start a payment; the backend signs the request and talks to the provider.\n\n## 3. Create an order before the payment\nSave an order in your database with a unique reference, the amount and the status pending. Send that reference to the provider. This gives you something to match when the result comes back.\n\n## 4. Trust the callback, not the app\nThe provider notifies your server when a payment succeeds or fails. Verify the signature on that callback using the method in the provider''s documentation, check that the amount and reference match your order, and only then mark it as paid. A screen in the app saying "success" is not proof.\n\n## 5. Handle the messy cases\n- Timeouts: if no callback arrives, query the payment status before telling the user it failed.\n- Duplicates: callbacks can arrive more than once. Make your handler idempotent so a second call changes nothing.\n- Reconciliation: once a day, compare your orders with the provider''s report.\n\nGet these steps right and mobile money becomes the smoothest checkout you can offer in Ethiopia.',NULL,NULL,'published','2025-12-05 09:00:00',8),
(3,1,'Hosting a Static Front End with a PHP API on InfinityFree','static-site-php-api-infinityfree','How to host a fast static website alongside a small PHP and MySQL API on a free InfinityFree hosting plan.','InfinityFree offers free PHP hosting with MySQL, which is enough for many small business sites and portfolios. It does not run Node.js, so the trick is to keep the front end static and put dynamic features in PHP.\n\n## Build the front end as static files\nIf you use a framework like Next.js, use its static export so the output is plain HTML, CSS and JavaScript. A hand-written HTML page works just as well. Upload these files to the htdocs folder with the File Manager or FTP.\n\n## Add a small PHP API\nCreate one PHP file per job, for example one to save orders and one to list blog posts. Each file reads JSON input, validates it, talks to MySQL with PDO prepared statements and returns JSON.\n\n## Connect to MySQL\nCreate a database in the InfinityFree panel, then copy the host name, user name, password and database name into a single config file. Import your tables through phpMyAdmin.\n\n## Protect what should stay private\n- Keep credentials in one config file and block direct access to it with .htaccess.\n- Never upload SQL dumps, backups or helper scripts to htdocs.\n- Hash admin passwords with password_hash and check them with password_verify.\n\n## Know the limits\nFree hosting has limits on CPU, daily hits and outgoing connections, and it shows a browser check to bots. Keep pages light, cache what you can, and move to paid hosting when traffic grows.',NULL,NULL,'published','2026-01-14 09:00:00',5),
(4,4,'Structured Logging in Serverless Node Microservices','structured-logging-node','Best practices for structured logging with Winston to speed up bug searches in cloud deployments.','When a serverless function fails at 2 a.m., your logs are the only witness. Plain text lines like "something went wrong" are hard to search. Structured logs, written as JSON with consistent fields, turn that search into a quick filter.\n\n## Log objects, not sentences\nWith Winston, configure the JSON format and log an object for every event: a short message plus fields such as userId, orderId, durationMs and status. Every log tool can filter on those fields.\n\n## Add a request ID everywhere\nCreate or read a request ID at the start of each invocation and attach it to every log line through a child logger. When one customer reports a problem, a single search shows the full story across services.\n\n## Use levels with discipline\n- error: something failed and needs attention.\n- warn: something unexpected that the system handled.\n- info: important business events, like an order created.\n- debug: detail for development, off in production.\n\n## Keep secrets out\nNever log passwords, tokens, full card numbers or personal documents. Add a small redaction step for known sensitive keys before anything is written.\n\n## Measure, then alert\nLog durations for slow operations, then set alerts on error rates and latency rather than on single lines. Good logs plus a few well-chosen alerts catch most problems before customers notice.',NULL,NULL,'published','2026-02-10 09:00:00',6),
(5,4,'PostgreSQL Indexes: Finding and Fixing Slow Queries','postgresql-indexes','Reading query execution plans to place indexes that speed up heavy multi-table joins on large tables.','Most slow pages are slow because of one or two queries. PostgreSQL tells you exactly why, if you ask it.\n\n## Find the slow queries\nTurn on the pg_stat_statements extension. It records how often each query runs and how long it takes in total. Sort by total time: the top few entries are where your effort pays off.\n\n## Read the plan\nRun the query with EXPLAIN ANALYZE. Look for a Seq Scan on a large table, a big gap between estimated and actual rows, and nested loops over many rows. Each one points to a missing index or outdated statistics.\n\n## Index what you filter and join on\n- Columns in WHERE clauses that remove most rows.\n- Foreign keys used in joins. PostgreSQL does not index them automatically.\n- Columns in ORDER BY when you also use LIMIT.\n\nA composite index on (customer_id, created_at) can serve both a filter on customer and a sort by date in one step. Column order matters: put the equality filter first.\n\n## Don''t overdo it\nEvery index slows down inserts and updates and takes disk space. Remove indexes that pg_stat_user_indexes shows are never used.\n\n## Keep statistics fresh\nAfter large data loads, run ANALYZE so the planner knows the real size of your tables. Then check the plan again: a good index usually turns seconds into milliseconds.',NULL,NULL,'published','2026-03-03 09:00:00',7),
(6,2,'Offline-First Mobile Apps: Caching Strategies in Flutter','offline-caching-flutter','Setting up Hive offline models so apps keep working in regions with unreliable data access.','Caching is not one technique but a set of choices about what to keep, for how long and when to refresh it.\n\n## Pick a strategy per screen\n- Cache first: show saved data instantly, refresh in the background. Best for feeds, catalogues and profiles.\n- Network first: try the server, fall back to the cache. Best for prices or balances that must be current.\n- Cache only: data the user created on the device, like drafts and notes.\n\n## Store models, not responses\nConvert API responses into your own model classes and save those in Hive. This keeps the app stable when the API changes and makes queries simple.\n\n## Expire data on purpose\nSave a fetchedAt time with each cached item. On screen load, show the cache, then refresh only if it is older than your limit, for example 10 minutes for a product list.\n\n## Tell the user what they are seeing\nA small "offline, last updated 9:40" label builds trust. Disable actions that truly need the network, like payment, and explain why.\n\n## Test the bad days\nUse airplane mode, slow network profiles and app restarts mid-sync. If the app behaves well there, it will behave well for your users.',NULL,NULL,'published','2026-03-24 09:00:00',5),
(7,4,'Automating Safe Blue-Green Deployments with GitHub Actions','blue-green-github-actions','Building pipelines that test and swap staging environments with zero downtime for users.','Blue-green deployment keeps two identical environments. Blue serves users today; green receives the new version. When green is healthy, traffic switches over in one step, and switching back is just as fast.\n\n## The pipeline\n- Build once: compile and package the app a single time and reuse that artifact for every stage.\n- Test: run unit and integration tests on every push.\n- Deploy to the idle environment: whichever of blue or green is not live.\n- Smoke test: hit health endpoints and a few key pages on the idle environment.\n- Switch traffic: update the load balancer or DNS alias.\n- Watch: keep the old environment running for a while in case you need to roll back.\n\n## In GitHub Actions\nUse separate jobs with needs so each stage waits for the previous one. Put the production switch behind a protected environment that requires approval. Store credentials as encrypted secrets, never in the workflow file.\n\n## Databases need care\nCode can switch instantly; data cannot. Make schema changes backward compatible: add columns first, deploy code that uses them, and remove old columns in a later release.\n\n## Roll back in seconds\nBecause the previous version is still running, a rollback is a traffic switch, not a rebuild. Practice it once so everyone knows the button exists.',NULL,NULL,'published','2026-04-15 09:00:00',6),
(8,3,'Design System Principles: Building Accessible Color Palettes','accessible-color-palettes','A practical guide to checking AA/AAA contrast ratios and setting focus rings for keyboard-navigable accessibility.','A beautiful palette that people cannot read is not a good palette. Accessibility starts with contrast.\n\n## Know the numbers\nWCAG measures contrast between text and its background as a ratio. Level AA needs at least 4.5 to 1 for normal text and 3 to 1 for large text. Level AAA raises that to 7 to 1 and 4.5 to 1.\n\n## Build scales, not single colours\nFor each brand colour, create a scale from very light to very dark. Then note which steps pass AA on white and which pass on your dark background. Designers pick from the passing steps; nobody has to guess.\n\n## Don''t rely on colour alone\nRed and green look similar to many people with colour blindness. Pair colour with an icon, a label or a pattern for errors, success and chart series.\n\n## Make focus visible\nKeyboard users need to see where they are. Give every interactive element a clear focus ring with enough contrast against both the element and the page, and never remove outlines without a replacement.\n\n## Check continuously\nAdd a contrast checker to your design tool and an automated accessibility test to your build. Small checks every week beat a big audit once a year.','uploads/blog/202611-cd330c1f3d3f840e.webp','Design System Principles: Building Accessible Color Palettes','published','2026-05-06 09:00:00',4),
(9,1,'Optimizing Next.js Core Web Vitals for Slow Connections','nextjs-core-web-vitals','How we reduced mobile loading times by 65% for e-commerce platforms using smart image caching and asset compression.','Core Web Vitals measure what users feel: how fast the main content appears (LCP), how quickly the page responds to taps (INP) and how stable the layout is (CLS). On slow mobile connections every extra kilobyte shows up in these numbers.\n\n## Images first\nImages are usually the heaviest part of a page. Use the Next.js Image component to serve modern formats at the right size for each screen, lazy-load images below the fold, and mark only the hero image as priority.\n\n## Ship less JavaScript\nCheck your bundle with the analyzer. Replace heavy libraries with lighter ones, load rarely used components dynamically, and keep work on the server where possible.\n\n## Cache aggressively\nGive static assets long cache lifetimes with content hashes in their names. Use static generation or incremental regeneration for pages that don''t change on every request, so users get HTML from a nearby cache.\n\n## Fonts without flashes\nSelf-host fonts, subset them to the characters you need, preload the main one and use font-display swap. For Amharic content, test the Ethiopic font size early: it is larger than Latin fonts.\n\n## Reserve space\nSet width and height on images and embeds, and reserve space for banners. This alone fixes most layout shift problems.\n\n## Measure real users\nLab tests are useful, but field data from real devices tells the truth. Track Web Vitals from your users and fix the pages with the worst scores first.','uploads/blog/202610-b669c0d65a897d64.webp','Optimizing Next.js Core Web Vitals for Slow Connections','published','2026-05-27 09:00:00',5),
(10,6,'Deploying Secure Local AI Models in East Africa','secure-local-ai-east-africa','A deep dive into hosting optimized Amharic character-parsing OCR frameworks using serverless Python setups. We break down GPU limits, latency reductions and edge deployment practices.','Running AI close to your users matters in East Africa. Round trips to distant data centres add latency, international bandwidth costs money, and some organisations need sensitive documents to stay in the country.\n\n## Choose the right model size\nStart with the smallest model that meets your accuracy target. For Amharic OCR, a specialised text-recognition model trained on Ethiopic script often beats a large general model, and it runs on far cheaper hardware.\n\n## Make it smaller still\n- Quantization: storing weights as 8-bit integers cuts memory roughly four times compared with 32-bit floats, usually with a small accuracy cost.\n- Export to an optimised runtime such as ONNX Runtime for faster CPU inference.\n- Batch requests when latency allows, to use the hardware fully.\n\n## Serverless or always on?\nServerless Python functions are great for spiky, low-volume workloads: you pay only when documents arrive. The cost is cold starts while the model loads. For steady traffic, a small always-on server with the model kept in memory gives lower and more predictable latency.\n\n## Working within GPU limits\nGPUs are scarce and expensive in the region. Profile on CPU first; many OCR and classification models are fast enough there after optimisation. Reserve GPUs for training and for models that truly need them.\n\n## Security by design\n- Encrypt documents in transit and at rest, and delete them after processing unless the user asks you to keep them.\n- Log what was processed and by whom, but never the document content itself.\n- Validate file types and sizes before they reach the model.\n\n## Measure what users feel\nTrack end-to-end time from upload to result, not just model time. In practice, image pre-processing and network transfer are often the biggest wins.','uploads/blog/202610-0fd0a24e3ce2f277.webp','Deploying Secure Local AI Models in East Africa','published','2026-06-20 09:00:00',8);
INSERT INTO `blog_tags` (`id`,`name`,`slug`) VALUES (1,'Flutter','flutter'),(2,'Offline-first','offline-first'),(3,'Payments','payments'),(4,'PHP','php'),(5,'Hosting','hosting'),(6,'Logging','logging'),(7,'PostgreSQL','postgresql'),(8,'Performance','performance'),(9,'Accessibility','accessibility'),(10,'DevOps','devops'),(11,'AI','ai'),(12,'Security','security');
INSERT INTO `blog_post_tags` (`post_id`,`tag_id`) VALUES (1,1),(1,2),(2,3),(2,12),(3,4),(3,5),(4,6),(5,7),(5,8),(6,1),(6,2),(7,10),(8,9),(9,8),(10,11),(10,12);

-- Feature the three illustrated articles on the home page
UPDATE `blog_posts` SET `is_featured` = 1 WHERE `featured_image` IS NOT NULL;
