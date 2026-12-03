-- 企业官网后台日志管理：操作日志（2026-12-03）
-- 用法：在实例根目录执行 php think migrate；可重复执行。
CREATE TABLE IF NOT EXISTS `yc_operation_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '操作管理员ID',
  `action` VARCHAR(100) NOT NULL COMMENT '操作动作',
  `target_type` VARCHAR(50) DEFAULT NULL COMMENT '对象类型',
  `target_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '对象ID',
  `detail` TEXT COMMENT '操作摘要JSON',
  `ip` VARCHAR(64) DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  `deleted_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_operation_logs_admin` (`admin_id`),
  KEY `idx_operation_logs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台操作日志';
