ALTER TABLE `vacancy_positions`
    ADD COLUMN `tindakan` VARCHAR(100) NOT NULL DEFAULT 'Permohonan Baharu' AFTER `jumlah_isi`,
    ADD COLUMN `catatan` TEXT DEFAULT NULL AFTER `tindakan`;
