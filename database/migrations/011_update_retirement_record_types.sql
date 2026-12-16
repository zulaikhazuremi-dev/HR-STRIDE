INSERT INTO ref_jenis_rekod_persaraan (nama_jenis_rekod, status_aktif)
SELECT 'Persaraan Wajib', 1
WHERE NOT EXISTS (
    SELECT 1 FROM ref_jenis_rekod_persaraan WHERE nama_jenis_rekod = 'Persaraan Wajib'
);

INSERT INTO ref_jenis_rekod_persaraan (nama_jenis_rekod, status_aktif)
SELECT 'Persaraan Pilihan', 1
WHERE NOT EXISTS (
    SELECT 1 FROM ref_jenis_rekod_persaraan WHERE nama_jenis_rekod = 'Persaraan Pilihan'
);

INSERT INTO ref_jenis_rekod_persaraan (nama_jenis_rekod, status_aktif)
SELECT 'Tamat Kontrak', 1
WHERE NOT EXISTS (
    SELECT 1 FROM ref_jenis_rekod_persaraan WHERE nama_jenis_rekod = 'Tamat Kontrak'
);

UPDATE staff_retirement AS retirement
LEFT JOIN ref_jenis_rekod_persaraan AS current_type
    ON current_type.jenis_rekod_id = retirement.jenis_rekod_id
INNER JOIN ref_jenis_rekod_persaraan AS target_type
    ON target_type.nama_jenis_rekod = 'Persaraan Wajib'
SET retirement.jenis_rekod_id = target_type.jenis_rekod_id
WHERE (current_type.nama_jenis_rekod = 'Persaraan' OR current_type.jenis_rekod_id IS NULL)
  AND LOWER(TRIM(retirement.jenis_bersara)) = 'persaraan wajib';

UPDATE staff_retirement AS retirement
LEFT JOIN ref_jenis_rekod_persaraan AS current_type
    ON current_type.jenis_rekod_id = retirement.jenis_rekod_id
INNER JOIN ref_jenis_rekod_persaraan AS target_type
    ON target_type.nama_jenis_rekod = 'Persaraan Pilihan'
SET retirement.jenis_rekod_id = target_type.jenis_rekod_id
WHERE (current_type.nama_jenis_rekod = 'Persaraan' OR current_type.jenis_rekod_id IS NULL)
  AND LOWER(TRIM(retirement.jenis_bersara)) = 'persaraan pilihan';

UPDATE ref_jenis_rekod_persaraan
SET status_aktif = 0
WHERE nama_jenis_rekod = 'Persaraan';
