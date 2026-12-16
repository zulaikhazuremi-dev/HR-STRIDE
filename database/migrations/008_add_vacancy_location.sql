ALTER TABLE position_establishments
    ADD COLUMN lokasi_penempatan_id INT DEFAULT NULL AFTER department_id,
    ADD KEY idx_position_establishments_lokasi (lokasi_penempatan_id),
    ADD CONSTRAINT fk_position_establishments_lokasi
        FOREIGN KEY (lokasi_penempatan_id) REFERENCES lokasi_penempatan (lokasi_penempatan_id)
        ON DELETE SET NULL ON UPDATE CASCADE;
