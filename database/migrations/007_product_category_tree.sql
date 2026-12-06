-- 产品分类树：分类最多三级，产品只挂叶子分类（2026-12-05）
-- MySQL 8 幂等 ALTER：先查 information_schema，再 PREPARE 动态执行；禁止 MariaDB 专有 IF NOT EXISTS。

SET @sql = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE `yc_product_categories` ADD COLUMN `parent_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `id`') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yc_product_categories' AND COLUMN_NAME = 'parent_id');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE `yc_product_categories` ADD COLUMN `level` TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER `parent_id`') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yc_product_categories' AND COLUMN_NAME = 'level');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE `yc_product_categories` ADD COLUMN `path` VARCHAR(500) NOT NULL DEFAULT '''' AFTER `level`') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yc_product_categories' AND COLUMN_NAME = 'path');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE `yc_product_categories` ADD KEY `idx_product_categories_parent` (`parent_id`)') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yc_product_categories' AND INDEX_NAME = 'idx_product_categories_parent');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE `yc_products` ADD COLUMN `ancestor_ids` VARCHAR(500) NOT NULL DEFAULT '''' AFTER `category_id`') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yc_products' AND COLUMN_NAME = 'ancestor_ids');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE `yc_products` ADD KEY `idx_products_ancestors` (`ancestor_ids`)') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yc_products' AND INDEX_NAME = 'idx_products_ancestors');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE `yc_product_categories` SET `level` = 1 WHERE `deleted_at` IS NULL AND (`level` = 0 OR `level` IS NULL);
UPDATE `yc_product_categories` SET `path` = `name` WHERE `deleted_at` IS NULL AND (`path` IS NULL OR `path` = '');
