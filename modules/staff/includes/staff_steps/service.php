
<?php

// ========================================
// MASTER DATA - MAKLUMAT PERKHIDMATAN
// ========================================

$jawatanList = $pdo->query("
    SELECT jawatan_sspa_id, nama_jawatan
    FROM jawatan_sspa
    WHERE status_aktif = 1
    ORDER BY nama_jawatan ASC
")->fetchAll(PDO::FETCH_ASSOC);

$gredList = $pdo->query("
    SELECT gred_id, gred_code, gred_name
    FROM gred
    WHERE status_aktif = 1
    ORDER BY gred_code ASC
")->fetchAll(PDO::FETCH_ASSOC);

$kategoriPerjawatanList = $pdo->query("
    SELECT kategori_perjawatan_id, nama_kategori
    FROM kategori_perjawatan
    WHERE status_aktif = 1
    ORDER BY nama_kategori ASC
")->fetchAll(PDO::FETCH_ASSOC);

$kategoriPegawaiList = $pdo->query("
    SELECT kategori_pegawai_id, nama_kategori
    FROM kategori_pegawai
    WHERE status_aktif = 1
    ORDER BY nama_kategori ASC
")->fetchAll(PDO::FETCH_ASSOC);

$kategoriKumpulanList = $pdo->query("
    SELECT kategori_kumpulan_id, nama_kumpulan
    FROM kategori_kumpulan
    WHERE status_aktif = 1
    ORDER BY kategori_kumpulan_id ASC
")->fetchAll(PDO::FETCH_ASSOC);


// ========================================
// MASTER DATA - PENEMPATAN
// ========================================

$cawanganList = $pdo->query("
    SELECT cawangan_id, nama_cawangan
    FROM cawangan
    ORDER BY nama_cawangan ASC
")->fetchAll(PDO::FETCH_ASSOC);

$bahagianList = $pdo->query("
    SELECT bahagian_id, nama_bahagian
    FROM bahagian
    ORDER BY nama_bahagian ASC
")->fetchAll(PDO::FETCH_ASSOC);

$unitList = $pdo->query("
    SELECT unit_id, nama_unit
    FROM unit
    WHERE status_aktif = 1
    ORDER BY nama_unit ASC
")->fetchAll(PDO::FETCH_ASSOC);

$lokasiList = $pdo->query("
    SELECT lokasi_penempatan_id, nama_lokasi
    FROM lokasi_penempatan
    WHERE status_aktif = 1
    ORDER BY nama_lokasi ASC
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- ========================================
     MAKLUMAT JAWATAN & PERKHIDMATAN
========================================= -->

<div class="staff-section">

    <h5 class="fw-bold mb-4">
        <i class="bi bi-briefcase me-2"></i>
        Maklumat Jawatan & Perkhidmatan
    </h5>

    <div class="row g-3">

        <!-- Jawatan SSPA -->
        <div class="col-md-4">
            <label class="form-label">
                Jawatan SSPA <span class="text-danger">*</span>
            </label>

            <select name="jawatan_sspa_id" class="form-select" required>
                <option value="">Pilih Jawatan SSPA</option>

                <?php foreach ($jawatanList as $item): ?>
                    <option value="<?= (int)$item['jawatan_sspa_id'] ?>">
                        <?= stride_escape($item['nama_jawatan']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <!-- Gred -->
        <div class="col-md-4">
            <label class="form-label">
                Gred <span class="text-danger">*</span>
            </label>

            <select name="gred_id" class="form-select" required>
                <option value="">Pilih Gred</option>

                <?php foreach ($gredList as $item): ?>
                    <option value="<?= (int)$item['gred_id'] ?>">
                        <?= stride_escape($item['gred_code']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <!-- Jawatan -->
        <div class="col-md-4">
            <label class="form-label">
                Jawatan <span class="text-danger">*</span>
            </label>

            <input type="text"
                   name="jawatan"
                   class="form-control"
                   maxlength="150"
                   required>
        </div>

        <!-- Kategori Perjawatan -->
        <div class="col-md-4">
            <label class="form-label">
                Kategori Perjawatan <span class="text-danger">*</span>
            </label>

            <select name="kategori_perjawatan_id"
                    class="form-select"
                    required>

                <option value="">Pilih Kategori Perjawatan</option>

                <?php foreach ($kategoriPerjawatanList as $item): ?>
                    <option value="<?= (int)$item['kategori_perjawatan_id'] ?>">
                        <?= stride_escape($item['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <!-- Kategori Pegawai -->
        <div class="col-md-4">
            <label class="form-label">
                Kategori Pegawai <span class="text-danger">*</span>
            </label>

            <select name="kategori_pegawai_id"
                    class="form-select"
                    required>

                <option value="">Pilih Kategori Pegawai</option>

                <?php foreach ($kategoriPegawaiList as $item): ?>
                    <option value="<?= (int)$item['kategori_pegawai_id'] ?>">
                        <?= stride_escape($item['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <!-- JUSA / Pegawai / Perlaksana -->
        <div class="col-md-4">
            <label class="form-label">
                JUSA / Pegawai / Perlaksana
            </label>

            <select name="kategori_kumpulan_id" class="form-select">
                <option value="">Pilih Kategori</option>

                <?php foreach ($kategoriKumpulanList as $item): ?>
                    <option value="<?= (int)$item['kategori_kumpulan_id'] ?>">
                        <?= stride_escape($item['nama_kumpulan']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

    </div>

</div>

<hr class="my-4">

<!-- ========================================
     MAKLUMAT PENEMPATAN
========================================= -->

<div class="staff-section">

    <h5 class="fw-bold mb-4">
        <i class="bi bi-geo-alt me-2"></i>
        Maklumat Penempatan
    </h5>

    <div class="row g-3">

        <!-- Cawangan -->
        <div class="col-md-3">
            <label class="form-label">Cawangan</label>

            <select name="cawangan_id" class="form-select">
                <option value="">Pilih Cawangan</option>

                <?php foreach ($cawanganList as $item): ?>
                    <option value="<?= (int)$item['cawangan_id'] ?>">
                        <?= stride_escape($item['nama_cawangan']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <!-- Bahagian -->
        <div class="col-md-3">
            <label class="form-label">Bahagian</label>

            <select name="bahagian_id" class="form-select">
                <option value="">Pilih Bahagian</option>

                <?php foreach ($bahagianList as $item): ?>
                    <option value="<?= (int)$item['bahagian_id'] ?>">
                        <?= stride_escape($item['nama_bahagian']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <!-- Unit -->
        <div class="col-md-3">
            <label class="form-label">Unit</label>

            <select name="unit_id" class="form-select">
                <option value="">Pilih Unit</option>

                <?php foreach ($unitList as $item): ?>
                    <option value="<?= (int)$item['unit_id'] ?>">
                        <?= stride_escape($item['nama_unit']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <!-- Lokasi Penempatan -->
        <div class="col-md-3">
            <label class="form-label">Lokasi Penempatan</label>

            <select name="lokasi_penempatan_id" class="form-select">
                <option value="">Pilih Lokasi Penempatan</option>

                <?php foreach ($lokasiList as $item): ?>
                    <option value="<?= (int)$item['lokasi_penempatan_id'] ?>">
                        <?= stride_escape($item['nama_lokasi']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

    </div>

</div>
