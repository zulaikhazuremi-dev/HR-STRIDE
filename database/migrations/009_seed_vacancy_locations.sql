UPDATE lokasi_penempatan
SET nama_lokasi = 'STRIDE Kajang', status_aktif = 1
WHERE nama_lokasi = 'STRIDE, Kajang';

UPDATE lokasi_penempatan
SET status_aktif = 0
WHERE nama_lokasi NOT IN (
    'STRIDE Kajang',
    'STRIDE Batu Arang',
    'STRIDE Lumut'
);

INSERT INTO lokasi_penempatan (nama_lokasi, status_aktif)
VALUES
    ('STRIDE Kajang', 1),
    ('STRIDE Batu Arang', 1),
    ('STRIDE Lumut', 1)
ON DUPLICATE KEY UPDATE status_aktif = 1;
