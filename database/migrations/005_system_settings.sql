-- 系统设置默认值：文件上传限制与运行维护（2026-12-03）
-- 用法：php think migrate；可重复执行。
INSERT IGNORE INTO `yc_settings` (`setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
('system.upload.global', '{"enabled":true,"max_file_size_mb":100,"max_files":5,"hash_dedupe":true}', NOW(), NOW()),
('system.upload.categories', '{"image":{"enabled":true,"formats":["jpg","jpeg","png","gif","webp"],"max_size_mb":5},"video":{"enabled":true,"formats":["mp4"],"max_size_mb":100},"audio":{"enabled":true,"formats":["mp3"],"max_size_mb":20},"document":{"enabled":true,"formats":["txt","docx","xlsx","pdf"],"max_size_mb":20}}', NOW(), NOW()),
('system.maintenance', '{"log_retention_days":180,"log_settings_changes":true}', NOW(), NOW());
