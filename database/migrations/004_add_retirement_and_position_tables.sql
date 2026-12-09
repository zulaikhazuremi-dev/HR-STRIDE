-- Supporting reference tables used by retirement and vacancy records.
CREATE TABLE IF NOT EXISTS jawatan_sspa (
    id INT NOT NULL AUTO_INCREMENT,
    nama_jawatan VARCHAR(200) NOT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_jawatan_sspa_nama (nama_jawatan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gred (
    gred_id INT NOT NULL AUTO_INCREMENT,
    gred_code VARCHAR(30) NOT NULL,
    gred_name VARCHAR(100) NOT NULL,
    gred_category VARCHAR(100) DEFAULT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (gred_id),
    UNIQUE KEY uq_gred_code (gred_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS schemes (
    scheme_id BIGINT NOT NULL AUTO_INCREMENT,
    scheme_code VARCHAR(30) DEFAULT NULL,
    scheme_name VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (scheme_id),
    UNIQUE KEY uq_schemes_code (scheme_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cawangan (
    cawangan_id INT NOT NULL AUTO_INCREMENT,
    nama_cawangan VARCHAR(150) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (cawangan_id),
    UNIQUE KEY uq_cawangan_nama (nama_cawangan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bahagian (
    bahagian_id INT NOT NULL AUTO_INCREMENT,
    nama_bahagian VARCHAR(150) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (bahagian_id),
    UNIQUE KEY uq_bahagian_nama (nama_bahagian)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS unit (
    unit_id INT NOT NULL AUTO_INCREMENT,
    nama_unit VARCHAR(150) NOT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (unit_id),
    UNIQUE KEY uq_unit_nama (nama_unit)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lokasi_penempatan (
    lokasi_penempatan_id INT NOT NULL AUTO_INCREMENT,
    nama_lokasi VARCHAR(150) NOT NULL,
    alamat VARCHAR(255) DEFAULT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (lokasi_penempatan_id),
    UNIQUE KEY uq_lokasi_penempatan_nama (nama_lokasi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_service (
    service_id INT NOT NULL AUTO_INCREMENT,
    staff_id INT NOT NULL,
    tarikh_lantikan DATE DEFAULT NULL,
    tarikh_pengesahan_perkhidmatan DATE DEFAULT NULL,
    tarikh_disahkan_dalam_perkhidmatan DATE DEFAULT NULL,
    tarikh_tukar_lantik_skim DATE DEFAULT NULL,
    tarikh_masuk_stride DATE DEFAULT NULL,
    bulan_pergerakan_gaji_id INT DEFAULT NULL,
    no_gaji VARCHAR(50) DEFAULT NULL,
    PRIMARY KEY (service_id),
    KEY idx_staff_service_staff (staff_id),
    CONSTRAINT fk_staff_service_staff
        FOREIGN KEY (staff_id) REFERENCES staff (staff_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_placement (
    placement_id INT NOT NULL AUTO_INCREMENT,
    staff_id INT NOT NULL,
    cawangan_id INT DEFAULT NULL,
    bahagian_id INT DEFAULT NULL,
    unit_id INT DEFAULT NULL,
    lokasi_penempatan_id INT DEFAULT NULL,
    start_date DATE DEFAULT NULL,
    end_date DATE DEFAULT NULL,
    PRIMARY KEY (placement_id),
    KEY idx_staff_placement_staff_dates (staff_id, start_date, end_date),
    KEY idx_staff_placement_cawangan (cawangan_id),
    KEY idx_staff_placement_bahagian (bahagian_id),
    KEY idx_staff_placement_unit (unit_id),
    KEY idx_staff_placement_lokasi (lokasi_penempatan_id),
    CONSTRAINT fk_staff_placement_staff
        FOREIGN KEY (staff_id) REFERENCES staff (staff_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_staff_placement_cawangan
        FOREIGN KEY (cawangan_id) REFERENCES cawangan (cawangan_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_staff_placement_bahagian
        FOREIGN KEY (bahagian_id) REFERENCES bahagian (bahagian_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_staff_placement_unit
        FOREIGN KEY (unit_id) REFERENCES unit (unit_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_staff_placement_lokasi
        FOREIGN KEY (lokasi_penempatan_id) REFERENCES lokasi_penempatan (lokasi_penempatan_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS positions (
    position_id BIGINT NOT NULL AUTO_INCREMENT,
    position_name VARCHAR(150) NOT NULL,
    sspa_position__name VARCHAR(150) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (position_id),
    UNIQUE KEY uq_positions_name (position_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS position_establishments (
    establishment_id BIGINT NOT NULL AUTO_INCREMENT,
    position_id BIGINT NOT NULL,
    grade_id INT DEFAULT NULL,
    scheme_id BIGINT DEFAULT NULL,
    department_id INT DEFAULT NULL,
    employment_category VARCHAR(100) DEFAULT NULL,
    approved_count INT UNSIGNED NOT NULL DEFAULT 0,
    filled_count INT UNSIGNED NOT NULL DEFAULT 0,
    effective_date DATE DEFAULT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'Aktif',
    tindakan VARCHAR(100) NOT NULL DEFAULT 'Permohonan Baharu',
    catatan TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (establishment_id),
    KEY idx_position_establishments_position (position_id),
    KEY idx_position_establishments_grade (grade_id),
    KEY idx_position_establishments_scheme (scheme_id),
    KEY idx_position_establishments_department (department_id),
    CONSTRAINT fk_position_establishments_position
        FOREIGN KEY (position_id) REFERENCES positions (position_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_position_establishments_grade
        FOREIGN KEY (grade_id) REFERENCES gred (gred_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_position_establishments_scheme
        FOREIGN KEY (scheme_id) REFERENCES schemes (scheme_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_position_establishments_department
        FOREIGN KEY (department_id) REFERENCES bahagian (bahagian_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Carry vacancy records forward from the first module version.
INSERT INTO positions (position_name, sspa_position__name, status_aktif)
SELECT old_position.nama_jawatan, old_position.nama_jawatan, old_position.status_aktif
FROM vacancy_positions AS old_position
WHERE NOT EXISTS (
    SELECT 1
    FROM positions
    WHERE position_name = old_position.nama_jawatan
);

INSERT INTO position_establishments
    (position_id, approved_count, filled_count, status, tindakan, catatan)
SELECT p.position_id,
       old_position.jumlah_perjawatan,
       old_position.jumlah_isi,
       IF(old_position.status_aktif = 1, 'Aktif', 'Tidak Aktif'),
       old_position.tindakan,
       old_position.catatan
FROM vacancy_positions AS old_position
INNER JOIN positions AS p
    ON p.position_name = old_position.nama_jawatan
WHERE NOT EXISTS (
    SELECT 1
    FROM position_establishments
    WHERE position_id = p.position_id
);
