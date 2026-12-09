CREATE TABLE IF NOT EXISTS `vacancy_positions` (
    `vacancy_position_id` INT NOT NULL AUTO_INCREMENT,
    `nama_jawatan` VARCHAR(150) NOT NULL,
    `jumlah_perjawatan` INT UNSIGNED NOT NULL DEFAULT 0,
    `jumlah_isi` INT UNSIGNED NOT NULL DEFAULT 0,
    `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`vacancy_position_id`),
    UNIQUE KEY `uq_vacancy_positions_nama` (`nama_jawatan`),
    KEY `idx_vacancy_positions_status` (`status_aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
