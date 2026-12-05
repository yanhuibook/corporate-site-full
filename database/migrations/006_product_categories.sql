-- 产品分类：内容管理分组新增产品分类，产品改用 category_id 关联（2026-12-05）

CREATE TABLE IF NOT EXISTS `yc_product_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `sort` INT NOT NULL DEFAULT 0,
  `status` VARCHAR(20) NOT NULL DEFAULT 'enabled',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  `deleted_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_product_category_name` (`name`, `deleted_at`),
  KEY `idx_product_category_status` (`status`, `sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE `yc_products` ADD COLUMN `category_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `category`') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yc_products' AND COLUMN_NAME = 'category_id');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE `yc_products` ADD KEY `idx_products_category` (`category_id`)') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yc_products' AND INDEX_NAME = 'idx_products_category');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE `yc_products` p
  INNER JOIN `yc_product_categories` c ON c.`name` = p.`category` AND c.`deleted_at` IS NULL
SET p.`category_id` = c.`id`
WHERE p.`category_id` = 0 AND p.`category` IS NOT NULL AND p.`category` <> '';
