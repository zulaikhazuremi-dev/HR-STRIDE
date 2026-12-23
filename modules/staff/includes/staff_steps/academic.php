
<?php

// =====================================
// 1. MASTER TABLE: TAHAP AKADEMIK
// =====================================

$stmtTahap = $pdo->query("
    SELECT tahap_akademik_id, nama_tahap
    FROM tahap_akademik
    WHERE status_aktif = 1
    ORDER BY susunan ASC
");

$tahapAkademik = $stmtTahap->fetchAll(PDO::FETCH_ASSOC);


// =====================================
// 2. MASTER TABLE: LOKASI PENGAJIAN
// =====================================

$stmtLokasi = $pdo->query("
    SELECT id, nama_lokasi
    FROM lokasi_pengajian
    WHERE status_aktif = 1
    ORDER BY id ASC
");

$lokasiPengajian = $stmtLokasi->fetchAll(PDO::FETCH_ASSOC);


// =====================================
// 3. MASTER TABLE: BIDANG AKADEMIK
// =====================================

$stmtBidang = $pdo->query("
    SELECT bidang_id, nama_bidang
    FROM bidang_akademik
    WHERE status_aktif = 1
    ORDER BY nama_bidang ASC
");

$bidangAkademik = $stmtBidang->fetchAll(PDO::FETCH_ASSOC);


// =====================================
// 4. SENARAI TAHUN
// =====================================

$tahunSemasa = (int) date('Y');


// =====================================
// 4. REKOD AKADEMIK SEDIA ADA
// =====================================

$educationRecords = $staffEducation ?? [];

// Jika belum ada rekod, paparkan satu borang kosong
if (empty($educationRecords)) {
    $educationRecords = [
        [
            'tahap_akademik_id' => '',
            'institusi' => '',
            'nama_ijazah' => '',
            'bidang_id' => '',
            'tahun_dianugerahkan' => '',
            'lokasi_pengajian_id' => ''
        ]
    ];
}

?>

<div class="staff-section">

    <div class="mb-4">
        <h5 class="fw-bold mb-1">Maklumat Akademik</h5>
        <p class="text-muted mb-0">
            Masukkan maklumat kelayakan akademik staf.
        </p>
    </div>

    <!-- AKADEMIK TERTINGGI -->

    <div class="card mb-4">

        <div class="card-body">

            <label class="form-label fw-semibold">
                Akademik Tertinggi
                <span class="text-danger">*</span>
            </label>

            <select name="akademik_tertinggi"
                    class="form-select"
                    required>

                <option value="">-- Pilih Akademik Tertinggi --</option>

                <?php foreach ($tahapAkademik as $tahap): ?>

                    <option value="<?= (int) $tahap['tahap_akademik_id'] ?>"
                        <?= (isset($staff['akademik_tertinggi']) &&
                             (int) $staff['akademik_tertinggi'] ===
                             (int) $tahap['tahap_akademik_id'])
                             ? 'selected' : '' ?>>

                        <?= stride_escape($tahap['nama_tahap']) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>

    </div>


    <!-- SENARAI REKOD AKADEMIK -->

    
<div id="academicContainer">

    <?php foreach ($educationRecords as $index => $education): ?>

        <div class="academic-item card mb-3">

            <div class="card-header bg-light d-flex justify-content-between align-items-center">

                <strong>
                    Rekod Akademik <?= $index + 1 ?>
                </strong>

                <?php if ($index > 0): ?>
                    <button type="button"
                            class="btn btn-sm btn-outline-danger removeAcademic">
                        <i class="bi bi-trash"></i> Buang
                    </button>
                <?php endif; ?>

            </div>

            <div class="card-body">

                <div class="row g-3">

                    <!-- TAHAP AKADEMIK -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Tahap Akademik
                            <span class="text-danger">*</span>
                        </label>

                        <select name="academic[<?= $index ?>][tahap_akademik_id]"
                                class="form-select"
                                required>

                            <option value="">
                                -- Pilih Tahap Akademik --
                            </option>

                            <?php foreach ($tahapAkademik as $tahap): ?>

                                <option value="<?= (int) $tahap['tahap_akademik_id'] ?>"
                                    <?= (int) ($education['tahap_akademik_id'] ?? 0) === (int) $tahap['tahap_akademik_id'] ? 'selected' : '' ?>>

                                    <?= stride_escape($tahap['nama_tahap']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- INSTITUSI -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Institusi
                        </label>

                        <input type="text"
                               name="academic[<?= $index ?>][institusi]"
                               class="form-control"
                               value="<?= stride_escape($education['institusi'] ?? '') ?>"
                               placeholder="Nama universiti / kolej">

                    </div>


                    <!-- NAMA SIJIL -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Nama Sijil Pengiktirafan
                        </label>

                        <input type="text"
                               name="academic[<?= $index ?>][nama_ijazah]"
                               class="form-control"
                               value="<?= stride_escape($education['nama_ijazah'] ?? '') ?>"
                               placeholder="Contoh: Bachelor of Computer Science">

                    </div>


                    <!-- NAMA BIDANG -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Nama Bidang
                        </label>

                        <select name="academic[<?= $index ?>][bidang_id]"
                                class="form-select">

                            <option value="">
                                -- Pilih Bidang --
                            </option>

                            <?php foreach ($bidangAkademik as $bidang): ?>

                                <option value="<?= (int) $bidang['bidang_id'] ?>"
                                    <?= (int) ($education['bidang_id'] ?? 0) === (int) $bidang['bidang_id'] ? 'selected' : '' ?>>

                                    <?= stride_escape($bidang['nama_bidang']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- TAHUN DIANUGERAHKAN -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Tahun Dianugerahkan
                        </label>

                        <select name="academic[<?= $index ?>][tahun_dianugerahkan]"
                                class="form-select">

                            <option value="">
                                -- Pilih Tahun --
                            </option>

                            <?php for ($tahun = $tahunSemasa; $tahun >= 1950; $tahun--): ?>

                                <option value="<?= $tahun ?>"
                                    <?= (int) ($education['tahun_dianugerahkan'] ?? 0) === $tahun ? 'selected' : '' ?>>

                                    <?= $tahun ?>

                                </option>

                            <?php endfor; ?>

                        </select>

                    </div>


                    <!-- LOKASI PENGAJIAN -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Dalam / Luar Negara
                            <span class="text-danger">*</span>
                        </label>

                        <select name="academic[<?= $index ?>][lokasi_pengajian_id]"
                                class="form-select"
                                required>

                            <option value="">
                                -- Pilih Lokasi --
                            </option>

                            <?php foreach ($lokasiPengajian as $lokasi): ?>

                                <option value="<?= (int) $lokasi['id'] ?>"
                                    <?= (int) ($education['lokasi_pengajian_id'] ?? 0) === (int) $lokasi['id'] ? 'selected' : '' ?>>

                                    <?= stride_escape($lokasi['nama_lokasi']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>

            </div>

        </div>

    <?php endforeach; ?>

</div>



    <!-- TAMBAH REKOD -->

    <button type="button"
            class="btn btn-outline-primary w-100"
            id="addAcademic">

        <i class="bi bi-plus-circle me-1"></i>
        Tambah Kelayakan Akademik

    </button>

</div>
