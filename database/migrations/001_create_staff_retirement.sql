CREATE TABLE IF NOT EXISTS `ref_jenis_rekod_persaraan` (
    `jenis_rekod_id` INT NOT NULL AUTO_INCREMENT,
    `nama_jenis_rekod` VARCHAR(100) NOT NULL,
    `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`jenis_rekod_id`),
    KEY `idx_ref_jenis_rekod_persaraan_status` (`status_aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_jenis_rekod_persaraan` (`nama_jenis_rekod`, `status_aktif`)
SELECT 'Persaraan', 1
WHERE NOT EXISTS (
    SELECT 1 FROM `ref_jenis_rekod_persaraan` WHERE `nama_jenis_rekod` = 'Persaraan'
);

INSERT INTO `ref_jenis_rekod_persaraan` (`nama_jenis_rekod`, `status_aktif`)
SELECT 'Tamat Kontrak', 1
WHERE NOT EXISTS (
    SELECT 1 FROM `ref_jenis_rekod_persaraan` WHERE `nama_jenis_rekod` = 'Tamat Kontrak'
);

CREATE TABLE IF NOT EXISTS `staff_retirement` (
    `retirement_id` INT NOT NULL AUTO_INCREMENT,
    `staff_id` INT NOT NULL,
    `jenis_rekod_id` INT DEFAULT NULL,
    `umur_bersara` INT DEFAULT NULL,
    `tarikh_bersara_kontrak` DATE DEFAULT NULL,
    `jenis_bersara` VARCHAR(100) DEFAULT NULL,
    `status_pemantauan` VARCHAR(50) NOT NULL DEFAULT 'Perancangan',
    `catatan` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`retirement_id`),
    KEY `idx_staff_retirement_staff` (`staff_id`),
    KEY `idx_staff_retirement_jenis_rekod` (`jenis_rekod_id`),
    KEY `idx_staff_retirement_status` (`status_pemantauan`),
    CONSTRAINT `fk_staff_retirement_staff`
        FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_staff_retirement_jenis_rekod`
        FOREIGN KEY (`jenis_rekod_id`) REFERENCES `ref_jenis_rekod_persaraan` (`jenis_rekod_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
