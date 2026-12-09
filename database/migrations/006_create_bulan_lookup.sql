CREATE TABLE IF NOT EXISTS `bulan` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `nama_bulan` VARCHAR(200) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_bulan_nama_bulan` (`nama_bulan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `bulan` (`id`, `nama_bulan`) VALUES
    (1, 'Januari'),
    (2, 'Februari'),
    (3, 'Mac'),
    (4, 'April'),
    (5, 'Mei'),
    (6, 'Jun'),
    (7, 'Julai'),
    (8, 'Ogos'),
    (9, 'September'),
    (10, 'Oktober'),
    (11, 'November'),
    (12, 'Disember');
