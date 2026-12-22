-- Visual CMS tables (admin/cms). Additive and safe to re-run on MariaDB.
-- Until pages are imported and published, the site keeps rendering its PHP templates.

CREATE TABLE IF NOT EXISTS `cms_pages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `path` varchar(190) NOT NULL COMMENT 'Site-relative, e.g. /services/ecommerce/',
  `title` varchar(255) NOT NULL COMMENT 'Name shown in admin',
  `type` varchar(32) NOT NULL DEFAULT 'page' COMMENT 'home | service | legal | article | portfolio | blog_index | error | page',
  `is_system` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = cannot be trashed or moved',
  `meta_title` varchar(255) NOT NULL DEFAULT '',
  `meta_description` varchar(500) NOT NULL DEFAULT '',
  `keywords` varchar(1000) NOT NULL DEFAULT '',
  `canonical` varchar(255) NOT NULL DEFAULT '' COMMENT 'Empty = derived from path',
  `robots` varchar(64) NOT NULL DEFAULT 'index, follow',
  `og_title` varchar(255) NOT NULL DEFAULT '',
  `og_description` varchar(500) NOT NULL DEFAULT '',
  `og_image` varchar(500) NOT NULL DEFAULT '',
  `schema_json` longtext DEFAULT NULL COMMENT 'JSON array of schema.org nodes; FAQPage is generated from the content',
  `page_css` mediumtext DEFAULT NULL,
  `settings_json` longtext DEFAULT NULL COMMENT 'Layout, assets and listing data',
  `sitemap_priority` decimal(2,1) NOT NULL DEFAULT 0.7,
  `draft_version` int(11) NOT NULL DEFAULT 1 COMMENT 'Optimistic lock for the editor',
  `is_touched` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = edited in admin, importer leaves it alone',
  `published_revision_id` int(11) DEFAULT NULL,
  `published_version` int(11) DEFAULT NULL COMMENT 'draft_version at the last publish',
  `published_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `path` (`path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_sections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `page_id` int(11) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `name` varchar(190) NOT NULL DEFAULT '',
  `type` varchar(16) NOT NULL DEFAULT 'html' COMMENT 'html = free editing | locked = text only',
  `zone` varchar(8) NOT NULL DEFAULT 'in' COMMENT 'in = inside the layout wrapper | out = full width',
  `html` longtext NOT NULL,
  `is_hidden` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `page_order` (`page_id`, `sort_order`),
  CONSTRAINT `fk_cms_sections_page` FOREIGN KEY (`page_id`) REFERENCES `cms_pages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_revisions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `page_id` int(11) NOT NULL,
  `snapshot` longtext NOT NULL,
  `author` varchar(50) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `page_id` (`page_id`),
  CONSTRAINT `fk_cms_revisions_page` FOREIGN KEY (`page_id`) REFERENCES `cms_pages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_global_blocks` (
  `key_name` varchar(64) NOT NULL COMMENT 'menus | consent | blog_cta | demo_cta | hms_walkthrough | saved:<name>',
  `value` longtext NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_media` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `path` varchar(255) NOT NULL COMMENT 'Site-relative, /storage/uploads/...',
  `original_name` varchar(255) NOT NULL DEFAULT '',
  `alt` varchar(255) NOT NULL DEFAULT '',
  `width` int(11) NOT NULL DEFAULT 0,
  `height` int(11) NOT NULL DEFAULT 0,
  `bytes` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `path` (`path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_redirects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `from_path` varchar(190) NOT NULL COMMENT 'Stored without a trailing slash',
  `to_path` varchar(500) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `from_path` (`from_path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `blogs`
  ADD COLUMN IF NOT EXISTS `meta_title` varchar(255) DEFAULT NULL COMMENT 'SEO <title> override; brand is NOT appended',
  ADD COLUMN IF NOT EXISTS `meta_description` varchar(500) DEFAULT NULL;

ALTER TABLE `portfolios`
  ADD COLUMN IF NOT EXISTS `faqs` longtext DEFAULT NULL COMMENT 'JSON [{q,a}]; NULL = includes/demo-faqs.php',
  ADD COLUMN IF NOT EXISTS `bridge_html` mediumtext DEFAULT NULL COMMENT 'Extra copy under the description; NULL = template default';
