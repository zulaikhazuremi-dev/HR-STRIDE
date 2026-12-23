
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

$statusGredList = $pdo->query("
    SELECT status_gred_id, nama_status
    FROM status_gred
    WHERE status_aktif = 1
    ORDER BY status_gred_id ASC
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

$statusLantikanList = $pdo->query("
    SELECT status_lantikan_id, nama_status
    FROM status_lantikan
    WHERE status_aktif = 1
    ORDER BY status_lantikan_id ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Master data - Bulan Pergerakan Gaji
$bulanList = $pdo->query("
    SELECT id, nama_bulan
    FROM bulan
    ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);



// ========================================
// MASTER DATA - PENEMPATAN
// ========================================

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

// Rekod kontrak pegawai (rekod terkini dan sejarah)
$staffIdForContract = (int)($staff['staff_id'] ?? 0);
$staffContract = null;
$staffContractHistory = [];

if ($staffIdForContract > 0) {
    $stmtContract = $pdo->prepare("
        SELECT contract_id, tarikh_mula, tarikh_tamat, status_kontrak, catatan
        FROM staff_contract
        WHERE staff_id = :staff_id
        ORDER BY tarikh_mula DESC, contract_id DESC
    ");
    $stmtContract->execute([':staff_id' => $staffIdForContract]);
    $staffContractHistory = $stmtContract->fetchAll(PDO::FETCH_ASSOC);

    foreach ($staffContractHistory as $contractRow) {
        if ($contractRow['status_kontrak'] === 'Aktif') {
            $staffContract = $contractRow;
            break;
        }
    }

    if (!$staffContract && !empty($staffContractHistory)) {
        $staffContract = $staffContractHistory[0];
    }
}



// Rekod lantikan MySTEP, Protégé dan Latihan Industri
$staffAppointment = null;
$staffAppointmentHistory = [];

if ($staffIdForContract > 0) {
    $stmtAppointment = $pdo->prepare("
        SELECT appointment_id, nama_program, jawatan,
               tarikh_mula, tarikh_tamat, elaun,
               status_lantikan, catatan
        FROM staff_appointment
        WHERE staff_id = :staff_id
        ORDER BY tarikh_mula DESC, appointment_id DESC
    ");

    $stmtAppointment->execute([
        ':staff_id' => $staffIdForContract
    ]);

    $staffAppointmentHistory = $stmtAppointment->fetchAll(PDO::FETCH_ASSOC);

    foreach ($staffAppointmentHistory as $appointmentRow) {
        if ($appointmentRow['status_lantikan'] === 'Aktif') {
            $staffAppointment = $appointmentRow;
            break;
        }
    }

    if (!$staffAppointment && !empty($staffAppointmentHistory)) {
        $staffAppointment = $staffAppointmentHistory[0];
    }


}





// Maklumat Perkhidmatan Pegawai
$stmtService = $pdo->prepare("
    SELECT *
    FROM staff_service
    WHERE staff_id = :staff_id
      AND end_date IS NULL
    ORDER BY service_id DESC
    LIMIT 1
");

$stmtService->execute([':staff_id' => $staffIdForContract]);

$staffService = $stmtService->fetch(PDO::FETCH_ASSOC) ?: [];




// Bidang kepakaran sedia ada
$bidangKepakaran = $staff['bidang_kepakaran'] ?? '';
$bidangKepakaranList = array_filter(
    array_map('trim', explode(',', $bidangKepakaran))
);

if (empty($bidangKepakaranList)) {
    $bidangKepakaranList = [''];
}
?>

<!-- ========================================
     MAKLUMAT PENEMPATAN
========================================= -->

<div class="staff-section">

    <h5 class="fw-bold mb-4">
        <i class="bi bi-geo-alt me-2"></i>
        Maklumat Penempatan
    </h5>

    <div class="row g-3">

        <div class="col-md-4">
            <label class="form-label">Lokasi Penempatan</label>
            <select name="lokasi_penempatan_id" class="form-select">
                <option value="">Pilih Lokasi Penempatan</option>
                <?php foreach ($lokasiList as $item): ?>
                    <option value="<?= (int)$item['lokasi_penempatan_id'] ?>"
                        <?= (int)($staffPlacement['lokasi_penempatan_id'] ?? 0) === (int)$item['lokasi_penempatan_id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['nama_lokasi']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label">Bahagian</label>
            <select name="bahagian_id" class="form-select">
                <option value="">Pilih Bahagian</option>
                <?php foreach ($bahagianList as $item): ?>
                    <option value="<?= (int)$item['bahagian_id'] ?>"
                        <?= (int)($staffPlacement['bahagian_id'] ?? 0) === (int)$item['bahagian_id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['nama_bahagian']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label">Unit</label>
            <select name="unit_id" class="form-select">
                <option value="">Pilih Unit</option>
                <?php foreach ($unitList as $item): ?>
                    <option value="<?= (int)$item['unit_id'] ?>"
                        <?= (int)($staffPlacement['unit_id'] ?? 0) === (int)$item['unit_id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['nama_unit']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

    </div>
</div>

<hr class="my-4">

<!-- ========================================
     MAKLUMAT JAWATAN
========================================= -->
<div class="staff-section">
    <h5 class="fw-bold mb-4">
        <i class="bi bi-briefcase me-2"></i>
        Maklumat Jawatan
    </h5>
    <div class="row g-3">
        <!-- Jawatan SSPA -->
        <div class="col-md-4" id="jawatanSspaContainer">
            <label class="form-label">Jawatan SSPA <span class="text-danger">*</span></label>
            <select name="jawatan_sspa_id" class="form-select">
                <option value="">Pilih Jawatan SSPA</option>
                <?php foreach ($jawatanList as $item): ?>
                    <option value="<?= (int)$item['jawatan_sspa_id'] ?>"
                        <?= (int)($staff['jawatan_sspa_id'] ?? 0) === (int)$item['jawatan_sspa_id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['nama_jawatan']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Kategori Pegawai -->
        <div class="col-md-4">
            <label class="form-label">Kategori Pegawai <span class="text-danger">*</span></label>
            <select name="kategori_pegawai_id" class="form-select" required>
                <option value="">Pilih Kategori Pegawai</option>
                <?php foreach ($kategoriPegawaiList as $item): ?>
                    <option value="<?= (int)$item['kategori_pegawai_id'] ?>"
                        <?= (int)($staff['kategori_pegawai_id'] ?? 0) === (int)$item['kategori_pegawai_id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Skim Perjawatan -->
        <div class="col-md-4" id="skimPerjawatanContainer">
            <label class="form-label">Skim Perjawatan <span class="text-danger">*</span></label>
            <select name="kategori_perjawatan_id" class="form-select">
                <option value="">Pilih Skim Perjawatan</option>
                <?php foreach ($kategoriPerjawatanList as $item): ?>
                    <option value="<?= (int)$item['kategori_perjawatan_id'] ?>"
                        <?= (int)($staff['kategori_perjawatan_id'] ?? 0) === (int)$item['kategori_perjawatan_id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Status Lantikan -->
        <div class="col-md-4">
            <label class="form-label">Status Lantikan <span class="text-danger">*</span></label>
            <select name="status_lantikan_id" id="status_lantikan_id" class="form-select" required>
                <option value="">Pilih Status Lantikan</option>
                <?php foreach ($statusLantikanList as $item): ?>
                    <option value="<?= (int)$item['status_lantikan_id'] ?>"
                        <?= (int)($staff['status_lantikan_id'] ?? 0) === (int)$item['status_lantikan_id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['nama_status']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Jawatan -->
        <div class="col-md-6" id="jawatanContainer">
            <label class="form-label">Nama Jawatan Lama</label>
            <input type="text" name="jawatan" class="form-control"
                   maxlength="150"
                   value="<?= stride_escape($staff['jawatan'] ?? '') ?>">
        </div>

        <!-- Kategori Lantikan -->
        <div class="col-md-6" id="kategoriLantikanContainer">
            <label class="form-label">Kategori Lantikan</label>
            <select name="kategori_kumpulan_id" class="form-select">
                <option value="">Pilih Kategori Lantikan</option>
                <?php foreach ($kategoriKumpulanList as $item): ?>
                    <option value="<?= (int)$item['kategori_kumpulan_id'] ?>"
                        <?= (int)($staff['kategori_kumpulan_id'] ?? 0) === (int)$item['kategori_kumpulan_id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['nama_kumpulan']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

    </div>
</div>

<hr class="my-4">

<!-- ========================================
     MAKLUMAT GRED
========================================= -->
<div class="staff-section">
    <h5 class="fw-bold mb-4">
        <i class="bi bi-award me-2"></i>
        Maklumat Gred
    </h5>
    <div class="row g-3">
        <!-- Kategori Gred / Status Gred -->
        <div class="col-md-4" id="kategoriGredContainer">
            <label class="form-label">Kategori Gred <span class="text-danger">*</span></label>
            <select name="status_gred_id" id="status_gred_id"
                    class="form-select">
                <option value="">Pilih Kategori Gred</option>
                <?php foreach ($statusGredList as $item): ?>
                    <option value="<?= (int)$item['status_gred_id'] ?>"
                        <?= (int)($staffService['status_gred_id'] ?? 0) === (int)$item['status_gred_id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['nama_status']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Gred Semasa -->
        <div class="col-md-4" id="gredSemasaContainer">
            <label class="form-label">Gred Semasa <span class="text-danger">*</span></label>
            <select name="gred_hakiki_id" class="form-select">
                <option value="">Pilih Gred</option>
                <?php foreach ($gredList as $item): ?>
                    <option value="<?= (int)$item['gred_id'] ?>"
                        <?= (int)($staffService['gred_hakiki_id'] ?? 0) === (int)$item['gred_id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['gred_code']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Gred Pemangku -->
        <div class="col-md-4" id="gredPemangkuContainer" hidden>
            <label class="form-label">Gred Pemangku</label>
            <select name="gred_pemangku_id" class="form-select">
                <option value="">Pilih Gred Pemangku</option>
                <?php foreach ($gredList as $item): ?>
                    <option value="<?= (int)$item['gred_id'] ?>"
                        <?= (int)($staffService['gred_pemangku_id'] ?? 0) === (int)$item['gred_id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['gred_code']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

    </div>
</div>

<hr class="my-4">

<!-- ========================================
     MAKLUMAT TEMPOH PERKHIDMATAN
========================================= -->
<div class="staff-section">
    <h5 class="fw-bold mb-4">
        <i class="bi bi-calendar-check me-2"></i>
        Maklumat Tempoh Perkhidmatan
    </h5>
    <div class="row g-3">
        <div class="col-md-4" id="tarikhLantikanContainer">
            <label class="form-label">Tarikh Lantikan</label>
            <input type="date"
                name="tarikh_lantikan"
                class="form-control"
                value="<?= stride_escape($staffService['tarikh_lantikan'] ?? '') ?>">
        </div>

        <div class="col-md-4" id="tarikhPengesahanPerkhidmatanContainer">
            <label class="form-label">Tarikh Pengesahan Perkhidmatan</label>
            <input type="date"
                name="tarikh_pengesahan_perkhidmatan"
                class="form-control"
                value="<?= stride_escape($staffService['tarikh_pengesahan_perkhidmatan'] ?? '') ?>">
        </div>

        <div class="col-md-4" id="tarikhDisahkanContainer">
            <label class="form-label">Tarikh Disahkan Dalam Perkhidmatan</label>
            <input type="date"
                name="tarikh_disahkan_dalam_perkhidmatan"
                class="form-control"
                value="<?= stride_escape($staffService['tarikh_disahkan_dalam_perkhidmatan'] ?? '') ?>">
        </div>

        <div class="col-md-4" id="tarikhTukarLantikSkimContainer">
            <label class="form-label">Tarikh Tukar Lantik Skim</label>
            <input type="date"
                name="tarikh_tukar_lantik_skim"
                class="form-control"
                value="<?= stride_escape($staffService['tarikh_tukar_lantik_skim'] ?? '') ?>">
        </div>

        <div class="col-md-4" id="tarikhMasukStrideContainer">
            <label class="form-label">Tarikh Masuk STRIDE</label>
            <input type="date"
                name="tarikh_masuk_stride"
                class="form-control"
                value="<?= stride_escape($staffService['tarikh_masuk_stride'] ?? '') ?>">
        </div>

        <div class="col-md-4" id="bulanPergerakanGajiContainer">
            <label class="form-label">Bulan Pergerakan Gaji</label>
            <select name="bulan_pergerakan_gaji_id" class="form-select">
                <option value="">Pilih Bulan</option>
                <?php foreach ($bulanList as $item): ?>
                    <option value="<?= (int)$item['id'] ?>"
                        <?= (int)($staffService['bulan_pergerakan_gaji_id'] ?? 0) === (int)$item['id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['nama_bulan']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4" id="noGajiContainer">
            <label class="form-label">No. Gaji</label>
            <input type="text"
                name="no_gaji"
                class="form-control"
                maxlength="50"
                value="<?= stride_escape($staffService['no_gaji'] ?? '') ?>">
        </div>

    </div>
</div>

<hr class="my-4">

<!-- ========================================
     MAKLUMAT KONTRAK / LANTIKAN PROGRAM
========================================= -->
<div class="staff-section">
    <h5 class="fw-bold mb-4">
        <i class="bi bi-file-earmark-text me-2"></i>
        Maklumat Kontrak / Lantikan Program
    </h5>
    <div class="row g-3">
        <!-- MAKLUMAT KONTRAK: dipaparkan apabila Status Lantikan = Kontrak (ID 1) -->
        <div class="col-12 mt-4" id="maklumatKontrakContainer" hidden>
            <hr>
            <h5 class="fw-bold mb-3">
                <i class="bi bi-file-earmark-text me-2"></i>
                Maklumat Kontrak
            </h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Tarikh Mula Kontrak</label>
                    <input type="date" name="contract_tarikh_mula" id="contract_tarikh_mula"
                           class="form-control"
                           value="<?= stride_escape($staffContract['tarikh_mula'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tarikh Tamat Kontrak <span class="text-danger">*</span></label>
                    <input type="date" name="contract_tarikh_tamat" id="contract_tarikh_tamat"
                           class="form-control"
                           value="<?= stride_escape($staffContract['tarikh_tamat'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status Kontrak</label>
                    <input type="text" class="form-control" id="contract_status_display"
                           value="<?= stride_escape($staffContract['status_kontrak'] ?? 'Aktif') ?>" readonly>
                    <input type="hidden" name="contract_status" id="contract_status"
                           value="<?= stride_escape($staffContract['status_kontrak'] ?? 'Aktif') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Catatan Kontrak</label>
                    <textarea name="contract_catatan" class="form-control" rows="2"><?= stride_escape($staffContract['catatan'] ?? '') ?></textarea>
                </div>
            </div>

            <input type="hidden" name="contract_mode" id="contract_mode" value="update">
            <div class="mt-3 d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm" id="btnRenewContract">
                    <i class="bi bi-arrow-repeat me-1"></i> Tambah Pembaharuan Kontrak
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnCancelRenewal" hidden>
                    Batal Pembaharuan
                </button>
                <small class="text-muted" id="contractModeHint">Simpan untuk mengemas kini rekod kontrak semasa.</small>
            </div>

            <?php if (!empty($staffContractHistory)): ?>
                <div class="mt-4">
                    <h6 class="fw-semibold mb-2">Sejarah Kontrak</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Bil.</th>
                                    <th>Tarikh Mula</th>
                                    <th>Tarikh Tamat</th>
                                    <th>Status</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($staffContractHistory as $index => $history): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= !empty($history['tarikh_mula']) ? date('d/m/Y', strtotime($history['tarikh_mula'])) : '-' ?></td>
                                        <td><?= !empty($history['tarikh_tamat']) ? date('d/m/Y', strtotime($history['tarikh_tamat'])) : '-' ?></td>
                                        <td><?= stride_escape($history['status_kontrak']) ?></td>
                                        <td><?= stride_escape($history['catatan'] ?? '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <small class="text-muted">Setiap pembaharuan akan disimpan sebagai rekod baharu. Rekod kontrak terdahulu dikekalkan sebagai sejarah.</small>
                </div>
            <?php endif; ?>
        </div>

        <!-- MAKLUMAT LANTIKAN PROGRAM -->
        <div class="col-12 mt-4" id="maklumatAppointmentContainer" hidden>
            <hr>

            <h5 class="fw-bold mb-3">
                <i class="bi bi-person-badge me-2"></i>
                Maklumat Lantikan / Program
            </h5>

            <div class="row g-3">

                <div class="col-md-4">
                    <label class="form-label">Nama Program</label>
                    <input type="text"
                        name="appointment_nama_program"
                        id="appointment_nama_program"
                        class="form-control"
                        value="<?= stride_escape($staffAppointment['nama_program'] ?? '') ?>"
                        readonly>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Jawatan</label>
                    <input type="text"
                        name="appointment_jawatan"
                        id="appointment_jawatan"
                        class="form-control"
                        value="<?= stride_escape($staffAppointment['jawatan'] ?? '') ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Elaun (RM)</label>
                    <input type="number"
                        name="appointment_elaun"
                        id="appointment_elaun"
                        class="form-control"
                        min="0"
                        step="0.01"
                        value="<?= stride_escape($staffAppointment['elaun'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Tarikh Mula</label>
                    <input type="date"
                        name="appointment_tarikh_mula"
                        id="appointment_tarikh_mula"
                        class="form-control"
                        value="<?= stride_escape($staffAppointment['tarikh_mula'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Tarikh Tamat</label>
                    <input type="date"
                        name="appointment_tarikh_tamat"
                        id="appointment_tarikh_tamat"
                        class="form-control"
                        value="<?= stride_escape($staffAppointment['tarikh_tamat'] ?? '') ?>">
                </div>

                <div class="col-12">
                    <label class="form-label">Catatan</label>
                    <textarea name="appointment_catatan"
                            id="appointment_catatan"
                            class="form-control"
                            rows="2"><?= stride_escape($staffAppointment['catatan'] ?? '') ?></textarea>
                </div>

            </div>

            <input type="hidden"
                name="appointment_mode"
                id="appointment_mode"
                value="update">

            <div class="mt-3 d-flex flex-wrap align-items-center gap-2">

                <button type="button"
                        class="btn btn-outline-primary btn-sm"
                        id="btnRenewAppointment">
                    <i class="bi bi-arrow-repeat me-1"></i>
                    Tambah Sambungan / Pembaharuan
                </button>

                <button type="button"
                        class="btn btn-outline-secondary btn-sm"
                        id="btnCancelAppointmentRenewal"
                        hidden>
                    Batal
                </button>

                <small class="text-muted" id="appointmentModeHint">
                    Kemas kini rekod lantikan semasa.
                </small>

            </div>

            <?php if (!empty($staffAppointmentHistory)): ?>
                <div class="mt-4">
                    <h6 class="fw-semibold mb-2">Sejarah Lantikan / Sambungan</h6>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Bil.</th>
                                    <th>Program</th>
                                    <th>Tarikh Mula</th>
                                    <th>Tarikh Tamat</th>
                                    <th>Elaun (RM)</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($staffAppointmentHistory as $index => $history): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= stride_escape($history['nama_program']) ?></td>
                                        <td><?= !empty($history['tarikh_mula']) ? date('d/m/Y', strtotime($history['tarikh_mula'])) : '-' ?></td>
                                        <td><?= !empty($history['tarikh_tamat']) ? date('d/m/Y', strtotime($history['tarikh_tamat'])) : '-' ?></td>
                                        <td><?= $history['elaun'] !== null ? number_format((float)$history['elaun'], 2) : '-' ?></td>
                                        <td><?= stride_escape($history['status_lantikan']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <small class="text-muted">
                        Setiap sambungan akan disimpan sebagai rekod baharu.
                        Rekod terdahulu dikekalkan sebagai sejarah.
                    </small>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<hr class="my-4">

<!-- ========================================
     MAKLUMAT TAMBAHAN
========================================= -->
<div class="staff-section">
    <h5 class="fw-bold mb-4">
        <i class="bi bi-card-list me-2"></i>
        Maklumat Tambahan
    </h5>
    <div class="row g-3">
        <!-- Bidang Kepakaran -->
        <div class="col-md-12" id="bidangKepakaranSection">
            <label class="form-label">Bidang Kepakaran</label>

            <div id="bidangKepakaranContainer">
                <?php foreach ($bidangKepakaranList as $bidang): ?>
                    <div class="input-group mb-2 bidang-kepakaran-row">
                        <input type="text" name="bidang_kepakaran[]"
                               class="form-control"
                               maxlength="200"
                               placeholder="Masukkan bidang kepakaran"
                               value="<?= stride_escape($bidang) ?>">
                        <button type="button"
                                class="btn btn-outline-danger remove-bidang"
                                title="Buang bidang">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="button" class="btn btn-primary btn-sm"
                    id="addBidangKepakaran">
                <i class="bi bi-plus-lg me-1"></i>
                Tambah Bidang Kepakaran
            </button>
        </div>

    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const statusLantikan = document.getElementById('status_lantikan_id');
    const kontrakContainer = document.getElementById('maklumatKontrakContainer');
    const tarikhTamatKontrak = document.getElementById('contract_tarikh_tamat');

    function toggleMaklumatKontrak() {
        if (!statusLantikan || !kontrakContainer) return;

        const isKontrak = statusLantikan.value === '1';
        kontrakContainer.hidden = !isKontrak;

        if (tarikhTamatKontrak) {
            tarikhTamatKontrak.required = isKontrak;
            tarikhTamatKontrak.disabled = !isKontrak;
        }

        kontrakContainer.querySelectorAll('input, select, textarea').forEach(function (field) {
            if (field !== tarikhTamatKontrak) field.disabled = !isKontrak;
        });
    }

    if (statusLantikan) {
        statusLantikan.addEventListener('change', toggleMaklumatKontrak);
        toggleMaklumatKontrak();
    }

    // Mod pembaharuan kontrak
    const renewButton = document.getElementById('btnRenewContract');
    const cancelRenewButton = document.getElementById('btnCancelRenewal');
    const contractMode = document.getElementById('contract_mode');
    const contractStart = document.getElementById('contract_tarikh_mula');
    const contractEnd = document.getElementById('contract_tarikh_tamat');
    const contractStatus = document.getElementById('contract_status');
    const contractStatusDisplay = document.getElementById('contract_status_display');
    const contractNotes = document.querySelector('[name="contract_catatan"]');
    const modeHint = document.getElementById('contractModeHint');
    const originalContractValues = {
        start: contractStart ? contractStart.value : '',
        end: contractEnd ? contractEnd.value : '',
        status: contractStatus ? contractStatus.value : 'Aktif',
        statusDisplay: contractStatusDisplay ? contractStatusDisplay.value : 'Aktif',
        notes: contractNotes ? contractNotes.value : ''
    };

    function setRenewalMode(enabled) {
        if (!contractMode) return;
        contractMode.value = enabled ? 'renew' : 'update';

        if (enabled) {
            if (contractStart) contractStart.value = '';
            if (contractEnd) contractEnd.value = '';
            if (contractNotes) contractNotes.value = '';
            if (contractStatus) contractStatus.value = 'Aktif';
            if (contractStatusDisplay) contractStatusDisplay.value = 'Aktif (Rekod Baharu)';
            if (renewButton) renewButton.hidden = true;
            if (cancelRenewButton) cancelRenewButton.hidden = false;
            if (modeHint) modeHint.textContent = 'Isi tempoh kontrak baharu. Rekod aktif terdahulu akan ditandakan sebagai Diperbaharui.';
        } else {
            if (contractStart) contractStart.value = originalContractValues.start;
            if (contractEnd) contractEnd.value = originalContractValues.end;
            if (contractStatus) contractStatus.value = originalContractValues.status;
            if (contractStatusDisplay) contractStatusDisplay.value = originalContractValues.statusDisplay;
            if (contractNotes) contractNotes.value = originalContractValues.notes;
            if (renewButton) renewButton.hidden = false;
            if (cancelRenewButton) cancelRenewButton.hidden = true;
            if (modeHint) modeHint.textContent = 'Mod kemas kini rekod kontrak semasa.';
        }
    }

    if (renewButton) renewButton.addEventListener('click', function () {
        setRenewalMode(true);
    });

    if (cancelRenewButton) cancelRenewButton.addEventListener('click', function () {
        setRenewalMode(false);
    });


        // ========================================
    // MAKLUMAT LANTIKAN
    // MySTEP = 2, Protégé = 3, Latihan Industri = 7
    // ========================================

    const appointmentContainer = document.getElementById(
        'maklumatAppointmentContainer'
    );

            const appointmentNamaProgram = document.getElementById(
            'appointment_nama_program'
        );

        function updateNamaProgram() {

            if (!statusLantikan || !appointmentNamaProgram) return;

            const selectedOption = statusLantikan.options[
                statusLantikan.selectedIndex
            ];

            const appointmentStatuses = ['2', '3', '7'];

            if (appointmentStatuses.includes(statusLantikan.value)) {
                appointmentNamaProgram.value = selectedOption.text.trim();
            } else {
                appointmentNamaProgram.value = '';
            }
        }

    const appointmentStart = document.getElementById(
        'appointment_tarikh_mula'
    );

    const appointmentEnd = document.getElementById(
        'appointment_tarikh_tamat'
    );

    const appointmentMode = document.getElementById(
        'appointment_mode'
    );

    const appointmentRenewButton = document.getElementById(
        'btnRenewAppointment'
    );

    const appointmentCancelButton = document.getElementById(
        'btnCancelAppointmentRenewal'
    );

    

    const appointmentJawatan = document.getElementById(
        'appointment_jawatan'
    );

    const appointmentElaun = document.getElementById(
        'appointment_elaun'
    );

    const appointmentNotes = document.getElementById(
        'appointment_catatan'
    );

    const appointmentHint = document.getElementById(
        'appointmentModeHint'
    );

    const appointmentFields = {
        start: appointmentStart ? appointmentStart.value : '',
        end: appointmentEnd ? appointmentEnd.value : '',
        jawatan: appointmentJawatan ? appointmentJawatan.value : '',
        elaun: appointmentElaun ? appointmentElaun.value : '',
        notes: appointmentNotes ? appointmentNotes.value : ''
    };

    function toggleMaklumatAppointment() {

        if (!statusLantikan || !appointmentContainer) return;

        const appointmentStatuses = ['2', '3', '7'];

        const isAppointment = appointmentStatuses.includes(
            statusLantikan.value
        );

        appointmentContainer.hidden = !isAppointment;

        if (appointmentStart) {
            appointmentStart.required = isAppointment;
        }

        if (appointmentEnd) {
            appointmentEnd.required = isAppointment;
        }

        appointmentContainer.querySelectorAll(
            'input, select, textarea'
        ).forEach(function (field) {

            field.disabled = !isAppointment;

        });
    }


    // ========================================
        // KAWAL PAPARAN MENGIKUT STATUS LANTIKAN
        // MySTEP = 2, Protégé = 3, Latihan Industri = 7
        // ========================================

        const jawatanSspaContainer = document.getElementById('jawatanSspaContainer');
        const skimPerjawatanContainer = document.getElementById('skimPerjawatanContainer');
        const kategoriGredContainer = document.getElementById('kategoriGredContainer');
        const gredSemasaContainer = document.getElementById('gredSemasaContainer');
        const gredPemangkuContainer = document.getElementById('gredPemangkuContainer');
        const persaraanContainer = document.getElementById('maklumatPersaraanContainer');

        const jawatanContainer = document.getElementById('jawatanContainer');
        const kategoriLantikanContainer = document.getElementById('kategoriLantikanContainer');
        const bidangKepakaranSection = document.getElementById('bidangKepakaranSection');



        function toggleMaklumatGredPersaraan() {

            if (!statusLantikan) return;

            const isAppointment = ['2', '3', '7'].includes(statusLantikan.value);

            const sectionsToToggle = [
            jawatanSspaContainer,
            skimPerjawatanContainer,
            kategoriGredContainer,
            gredSemasaContainer,
            gredPemangkuContainer,
            persaraanContainer,

            // 7 medan tambahan perkhidmatan
            document.getElementById('tarikhLantikanContainer'),
            document.getElementById('tarikhPengesahanPerkhidmatanContainer'),
            document.getElementById('tarikhDisahkanContainer'),
            document.getElementById('tarikhTukarLantikSkimContainer'),
            document.getElementById('tarikhMasukStrideContainer'),
            document.getElementById('bulanPergerakanGajiContainer'),
            document.getElementById('noGajiContainer'),

            jawatanContainer,
            kategoriLantikanContainer,
            bidangKepakaranSection
        ];

            sectionsToToggle.forEach(function (section) {

                if (!section) return;

                section.hidden = isAppointment;

                section.querySelectorAll('input, select, textarea').forEach(function (field) {
                    field.disabled = isAppointment;

                    if (isAppointment) {
                        field.required = false;
                    }
                });
            });
        }



        if (statusLantikan) {

        statusLantikan.addEventListener('change', function () {
            toggleMaklumatKontrak();
            toggleMaklumatAppointment();
            toggleMaklumatGredPersaraan();
            updateNamaProgram();
        });

            toggleMaklumatKontrak();
            toggleMaklumatAppointment();
            toggleMaklumatGredPersaraan();
            updateNamaProgram();
        }



    function setAppointmentRenewalMode(enabled) {

        if (!appointmentMode) return;

        appointmentMode.value = enabled ? 'renew' : 'update';

        if (enabled) {

            if (appointmentStart) appointmentStart.value = '';
            if (appointmentEnd) appointmentEnd.value = '';
            if (appointmentJawatan) appointmentJawatan.value = '';
            if (appointmentElaun) appointmentElaun.value = '';
            if (appointmentNotes) appointmentNotes.value = '';

           

            if (appointmentRenewButton) {
                appointmentRenewButton.hidden = true;
            }

            if (appointmentCancelButton) {
                appointmentCancelButton.hidden = false;
            }

            if (appointmentHint) {
                appointmentHint.textContent =
                    'Isi tempoh lantikan baharu. Rekod terdahulu akan ditandakan sebagai Disambung.';
            }

        } else {

            if (appointmentStart) {
                appointmentStart.value = appointmentFields.start;
            }

            if (appointmentEnd) {
                appointmentEnd.value = appointmentFields.end;
            }

            if (appointmentJawatan) {
                appointmentJawatan.value = appointmentFields.jawatan;
            }

            if (appointmentElaun) {
                appointmentElaun.value = appointmentFields.elaun;
            }

            

            if (appointmentNotes) {
                appointmentNotes.value = appointmentFields.notes;
            }

            if (appointmentRenewButton) {
                appointmentRenewButton.hidden = false;
            }

            if (appointmentCancelButton) {
                appointmentCancelButton.hidden = true;
            }

            if (appointmentHint) {
                appointmentHint.textContent =
                    'Mod kemas kini rekod lantikan semasa.';
            }
        }
    }

    if (appointmentRenewButton) {
        appointmentRenewButton.addEventListener('click', function () {
            setAppointmentRenewalMode(true);
        });
    }

    if (appointmentCancelButton) {
        appointmentCancelButton.addEventListener('click', function () {
            setAppointmentRenewalMode(false);
        });
    }



});

</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('bidangKepakaranContainer');
    const addButton = document.getElementById('addBidangKepakaran');

    if (!container || !addButton) return;

    addButton.addEventListener('click', function () {
        const row = document.createElement('div');
        row.className = 'input-group mb-2 bidang-kepakaran-row';

        row.innerHTML = `
            <input type="text"
                   name="bidang_kepakaran[]"
                   class="form-control"
                   maxlength="200"
                   placeholder="Masukkan bidang kepakaran">
            <button type="button"
                    class="btn btn-outline-danger remove-bidang"
                    title="Buang bidang">
                <i class="bi bi-trash"></i>
            </button>
        `;

        container.appendChild(row);
    });

    container.addEventListener('click', function (event) {
        const button = event.target.closest('.remove-bidang');

        if (!button) return;

        const rows = container.querySelectorAll('.bidang-kepakaran-row');

        if (rows.length > 1) {
            button.closest('.bidang-kepakaran-row').remove();
        } else {
            rows[0].querySelector('input').value = '';
        }
    });
});
</script>
