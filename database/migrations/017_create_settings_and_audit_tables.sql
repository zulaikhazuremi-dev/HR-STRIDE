CREATE TABLE IF NOT EXISTS `audit_logs` (
    `log_id` INT NOT NULL AUTO_INCREMENT,
    `user_id` INT DEFAULT NULL,
    `affected_staff_id` INT DEFAULT NULL,
    `action` VARCHAR(50) NOT NULL,
    `table_name` VARCHAR(100) NOT NULL,
    `record_id` INT DEFAULT NULL,
    `old_values` LONGTEXT DEFAULT NULL,
    `new_values` LONGTEXT DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`log_id`),
    KEY `idx_audit_user_id` (`user_id`),
    KEY `idx_audit_staff_id` (`affected_staff_id`),
    KEY `idx_audit_action` (`action`),
    KEY `idx_audit_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `system_settings` (
    `setting_key` VARCHAR(100) NOT NULL,
    `setting_value` TEXT DEFAULT NULL,
    `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general',
    `description` VARCHAR(255) DEFAULT NULL,
    `updated_by` INT DEFAULT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`setting_key`),
    KEY `idx_system_settings_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `system_settings` (`setting_key`, `setting_value`, `setting_group`, `description`) VALUES
    ('organization_name', 'STRIDE — Institut Penyelidikan Sains & Teknologi Pertahanan', 'general', 'Nama penuh organisasi'),
    ('system_name', 'HR STRIDE', 'general', 'Nama paparan sistem'),
    ('contact_email', 'hr@stride.gov.my', 'general', 'E-mel rasmi bahagian sumber manusia'),
    ('contact_phone', '', 'general', 'Nombor telefon pejabat HR'),
    ('organization_address', '', 'general', 'Alamat pejabat utama'),
    ('default_retirement_age', '60', 'hr_policy', 'Umur persaraan wajib lalai (tahun)'),
    ('retirement_notice_months', '12', 'hr_policy', 'Tempoh peringatan awal bakal bersara (bulan)'),
    ('records_per_page', '15', 'system', 'Bilangan rekod setiap halaman jadual'),
    ('maintenance_mode', '0', 'system', 'Status mod penyelenggaraan sistem (0 = Tidak Aktif, 1 = Aktif)');
