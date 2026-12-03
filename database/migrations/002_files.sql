-- 企业官网统一文件资源库：图片/视频/音频/文档（2026-12-03）
-- 用法：在实例根目录执行 php think migrate；可重复执行。
CREATE TABLE IF NOT EXISTS `yc_files` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category` VARCHAR(20) NOT NULL DEFAULT 'image' COMMENT 'image/video/audio/document',
  `original_name` VARCHAR(255) NOT NULL,
  `saved_name` VARCHAR(255) NOT NULL,
  `path` VARCHAR(500) NOT NULL,
  `url` VARCHAR(500) NOT NULL,
  `mime` VARCHAR(100) DEFAULT NULL,
  `ext` VARCHAR(20) DEFAULT NULL,
  `size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `width` INT NOT NULL DEFAULT 0,
  `height` INT NOT NULL DEFAULT 0,
  `hash` VARCHAR(64) NOT NULL,
  `uploader_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  `deleted_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_files_category` (`category`),
  KEY `idx_files_hash` (`hash`),
  KEY `idx_files_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='文件资源库';
