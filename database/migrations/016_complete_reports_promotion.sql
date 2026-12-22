CREATE TABLE IF NOT EXISTS `kategori_perjawatan` (
    `kategori_perjawatan_id` INT NOT NULL AUTO_INCREMENT,
    `nama_kategori` VARCHAR(100) NOT NULL,
    `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`kategori_perjawatan_id`),
    UNIQUE KEY `uq_kategori_perjawatan_nama` (`nama_kategori`),
    KEY `idx_kategori_perjawatan_status` (`status_aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `staff_promotion_history` (
    `promotion_id` INT NOT NULL AUTO_INCREMENT,
    `staff_id` INT NOT NULL,
    `promotion_type` VARCHAR(50) DEFAULT NULL,
    `previous_grade_id` INT DEFAULT NULL,
    `new_grade_id` INT DEFAULT NULL,
    `promotion_scheme` VARCHAR(100) DEFAULT NULL,
    `effective_date` DATE DEFAULT NULL,
    `reference_number` VARCHAR(100) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `proses_status` VARCHAR(50) DEFAULT NULL,
    `review_date` DATE DEFAULT NULL,
    `approval_date` DATE DEFAULT NULL,
    `catatan` TEXT DEFAULT NULL,
    `approval_by` INT DEFAULT NULL,
    `is_archived` TINYINT(1) NOT NULL DEFAULT 0,
    `archived_at` DATETIME DEFAULT NULL,
    `archived_by` INT DEFAULT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`promotion_id`),
    KEY `idx_sph_staff_id` (`staff_id`),
    KEY `idx_sph_previous_grade_id` (`previous_grade_id`),
    KEY `idx_sph_new_grade_id` (`new_grade_id`),
    KEY `idx_sph_effective_date` (`effective_date`),
    KEY `idx_sph_archived` (`is_archived`),
    CONSTRAINT `fk_sph_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sph_previous_grade` FOREIGN KEY (`previous_grade_id`) REFERENCES `gred` (`gred_id`) ON DELETE SET NULL,
    CONSTRAINT `fk_sph_new_grade` FOREIGN KEY (`new_grade_id`) REFERENCES `gred` (`gred_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE `report_filter_options`
SET `filter_label` = 'Kenaikan Pangkat Mengikut Jenis'
WHERE `filter_key` = 'promotion';
