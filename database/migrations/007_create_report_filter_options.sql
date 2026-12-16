CREATE TABLE IF NOT EXISTS report_filter_options (
    filter_key VARCHAR(50) NOT NULL,
    filter_label VARCHAR(150) NOT NULL,
    option_group VARCHAR(100) DEFAULT NULL,
    analysis_key VARCHAR(50) DEFAULT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (filter_key),
    KEY idx_report_filter_options_status_order (status_aktif, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELETE FROM report_filter_options
WHERE filter_key IN ('staff', 'retirement', 'vacancy');

INSERT INTO report_filter_options
    (filter_key, filter_label, option_group, analysis_key, status_aktif, sort_order)
VALUES
    ('all', 'Semua Analisis', NULL, NULL, 1, 0),
    ('staff', 'Semua Analisis Pekerja', 'Pekerja', NULL, 1, 10),
    ('staff_job', 'Pekerja Mengikut Jawatan', 'Pekerja', 'staff_job', 1, 11),
    ('staff_department', 'Pekerja Mengikut Jabatan', 'Pekerja', 'staff_department', 1, 12),
    ('staff_grade', 'Pekerja Mengikut Gred', 'Pekerja', 'staff_grade', 1, 13),
    ('staff_location', 'Pekerja Mengikut Lokasi Penempatan', 'Pekerja', 'staff_location', 1, 14),
    ('employment_category', 'Kategori Perjawatan', 'Pekerja', 'employment_category', 1, 15),
    ('retirement', 'Semua Analisis Persaraan', 'Persaraan', NULL, 1, 20),
    ('retirement_year', 'Persaraan Mengikut Tahun', 'Persaraan', 'retirement_year', 1, 21),
    ('vacancy', 'Semua Analisis Kekosongan', 'Kekosongan Jawatan', NULL, 1, 30),
    ('vacancy_filling', 'Pengisian Perjawatan', 'Kekosongan Jawatan', 'vacancy_filling', 1, 31),
    ('vacancy_grade', 'Kekosongan Mengikut Gred', 'Kekosongan Jawatan', 'vacancy_grade', 1, 32),
    ('vacancy_department', 'Kekosongan Mengikut Bahagian', 'Kekosongan Jawatan', 'vacancy_department', 1, 33),
    ('promotion', 'Kenaikan Pangkat (belum tersedia)', 'Kenaikan Pangkat', 'promotion', 1, 40)
ON DUPLICATE KEY UPDATE
    filter_label = VALUES(filter_label),
    option_group = VALUES(option_group),
    analysis_key = VALUES(analysis_key),
    status_aktif = VALUES(status_aktif),
    sort_order = VALUES(sort_order);
