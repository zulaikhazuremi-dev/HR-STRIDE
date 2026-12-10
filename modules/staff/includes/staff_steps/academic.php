
<?php
// Dapatkan senarai tahap akademik
$stmtTahap = $pdo->query("
    SELECT tahap_akademik_id, nama_tahap
    FROM tahap_akademik
    WHERE status_aktif = 1
    ORDER BY susunan ASC
");
$tahapAkademik = $stmtTahap->fetchAll(PDO::FETCH_ASSOC);

// Dapatkan senarai lokasi pengajian
$stmtLokasi = $pdo->query("
    SELECT id, nama_lokasi
    FROM lokasi_pengajian
    WHERE status_aktif = 1
    ORDER BY nama_lokasi ASC
");
$lokasiPengajian = $stmtLokasi->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="staff-section">

    <div class="mb-4">
        <h5 class="fw-bold mb-1">Maklumat Akademik</h5>
        <p class="text-muted mb-0">
            Masukkan maklumat kelayakan akademik staf.
        </p>
    </div>

    <div id="academicContainer">

        <div class="academic-item card mb-3">

            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <strong>Rekod Akademik 1</strong>
            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">
                            Tahap Akademik <span class="text-danger">*</span>
                        </label>

                        <select name="academic[0][tahap_akademik_id]"
                                class="form-select" required>

                            <option value="">-- Pilih Tahap Akademik --</option>

                            <?php foreach ($tahapAkademik as $tahap): ?>
                                <option value="<?= (int) $tahap['tahap_akademik_id'] ?>">
                                    <?= stride_escape($tahap['nama_tahap']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            Nama Kelayakan / Ijazah
                        </label>

                        <input type="text"
                               name="academic[0][nama_ijazah]"
                               class="form-control"
                               placeholder="Contoh: Bachelor of Computer Science">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            Institusi Pengajian
                        </label>

                        <input type="text"
                               name="academic[0][institusi]"
                               class="form-control"
                               placeholder="Nama universiti / kolej">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">
                            Tahun Dianugerahkan
                        </label>

                        <input type="number"
                               name="academic[0][tahun_dianugerahkan]"
                               class="form-control"
                               min="1950"
                               max="<?= date('Y') ?>"
                               placeholder="Contoh: 2018">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">
                            Lokasi Pengajian
                        </label>

                        <select name="academic[0][lokasi_pengajian_id]"
                                class="form-select">

                            <option value="">-- Pilih Lokasi --</option>

                            <?php foreach ($lokasiPengajian as $lokasi): ?>
                                <option value="<?= (int) $lokasi['id'] ?>">
                                    <?= stride_escape($lokasi['nama_lokasi']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

            </div>
        </div>

    </div>

    <button type="button"
            class="btn btn-outline-primary"
            id="addAcademic">

        <i class="bi bi-plus-circle me-1"></i>
        Tambah Rekod Akademik

    </button>

</div>
