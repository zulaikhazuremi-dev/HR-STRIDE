CREATE TABLE IF NOT EXISTS ref_staff_change_types (
    change_type_id INT NOT NULL AUTO_INCREMENT,
    change_type_code VARCHAR(50) NOT NULL,
    change_type_name VARCHAR(150) NOT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (change_type_id),
    UNIQUE KEY uq_staff_change_type_code (change_type_code),
    UNIQUE KEY uq_staff_change_type_name (change_type_name),
    KEY idx_staff_change_type_status_order (status_aktif, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO ref_staff_change_types
    (change_type_code, change_type_name, status_aktif, sort_order)
VALUES
    ('TRANSFER', 'Pertukaran / Penempatan', 1, 10),
    ('PROMOTION', 'Kenaikan Pangkat', 1, 20),
    ('RESIGNATION', 'Letak Jawatan', 1, 30),
    ('DISCIPLINARY', 'Tindakan Tatatertib / Buang Kerja', 1, 40),
    ('DEATH', 'Meninggal Dunia Dalam Perkhidmatan', 1, 50),
    ('TRANSFER_CANCELLED', 'Pembatalan Pertukaran', 1, 60)
ON DUPLICATE KEY UPDATE
    change_type_name = VALUES(change_type_name),
    status_aktif = VALUES(status_aktif),
    sort_order = VALUES(sort_order);

CREATE TABLE IF NOT EXISTS staff_service_changes (
    change_id BIGINT NOT NULL AUTO_INCREMENT,
    staff_id INT NOT NULL,
    change_type_id INT NOT NULL,
    effective_date DATE DEFAULT NULL,
    destination VARCHAR(255) DEFAULT NULL,
    description TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (change_id),
    KEY idx_staff_service_changes_staff_date (staff_id, effective_date),
    KEY idx_staff_service_changes_type_date (change_type_id, effective_date),
    CONSTRAINT fk_staff_service_changes_staff
        FOREIGN KEY (staff_id) REFERENCES staff (staff_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_staff_service_changes_type
        FOREIGN KEY (change_type_id) REFERENCES ref_staff_change_types (change_type_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
