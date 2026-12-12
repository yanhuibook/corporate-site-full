-- 单页内容模型：关于我们 / 联系我们 + 可选章节（2026-12-12）
-- 根页 about/contact 固定不可删；子内容默认 view_mode=section，内容变长时可改 page。

CREATE TABLE IF NOT EXISTS `yc_pages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '父页面 id，根页为 0',
  `code` VARCHAR(100) NOT NULL COMMENT '标识：about/contact 或子页 code',
  `title` VARCHAR(100) NOT NULL COMMENT '页面标题',
  `subtitle` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '副标题',
  `summary` VARCHAR(500) NOT NULL DEFAULT '' COMMENT '摘要，页内章节卡片使用',
  `content` TEXT NULL COMMENT '正文，可含简单 HTML',
  `view_mode` VARCHAR(20) NOT NULL DEFAULT 'section' COMMENT 'section 页内章节 / page 独立子页',
  `status` VARCHAR(20) NOT NULL DEFAULT 'published' COMMENT 'published/draft',
  `sort` INT NOT NULL DEFAULT 0,
  `seo_title` VARCHAR(255) NOT NULL DEFAULT '',
  `seo_description` VARCHAR(500) NOT NULL DEFAULT '',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  `deleted_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pages_parent_code` (`parent_id`, `code`),
  KEY `idx_pages_parent` (`parent_id`),
  KEY `idx_pages_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='单页内容';

INSERT INTO `yc_pages`
  (`parent_id`, `code`, `title`, `subtitle`, `summary`, `content`, `view_mode`, `status`, `sort`, `seo_title`, `seo_description`, `created_at`, `updated_at`)
SELECT 0, 'about', '关于我们', '', '', COALESCE((
  SELECT `setting_value` FROM `yc_settings`
  WHERE `setting_key` = 'company_intro' AND `deleted_at` IS NULL LIMIT 1
), ''), 'page', 'published', 10, '', '', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `yc_pages` WHERE `parent_id` = 0 AND `code` = 'about');

INSERT INTO `yc_pages`
  (`parent_id`, `code`, `title`, `subtitle`, `summary`, `content`, `view_mode`, `status`, `sort`, `seo_title`, `seo_description`, `created_at`, `updated_at`)
SELECT 0, 'contact', '联系我们', '', '', '', 'page', 'published', 20, '', '', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `yc_pages` WHERE `parent_id` = 0 AND `code` = 'contact');
