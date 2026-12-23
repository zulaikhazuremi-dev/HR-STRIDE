
<?php
// =====================================================
// HELPER: PAPAR NILAI DAN TARIKH
// =====================================================

$reviewValue = function ($value) {
    return ($value !== null && trim((string)$value) !== '')
        ? stride_escape((string)$value)
        : '-';
};

$reviewDate = function ($value) {
    if (empty($value)) {
        return '-';
    }

    $timestamp = strtotime($value);

    return $timestamp ? date('d/m/Y', $timestamp) : '-';
};

$reviewLookup = function ($list, $id, $idKey, $nameKey) {
    foreach (($list ?? []) as $item) {
        if ((string)($item[$idKey] ?? '') === (string)$id) {
            return stride_escape($item[$nameKey] ?? '-');
        }
    }

    return '-';
};

$reviewField = function ($label, $value, $class = 'col-md-4') use ($reviewValue) {
    echo '<div class="' . $class . ' review-field">';
    echo '<small class="text-muted d-block mb-1">' . stride_escape($label) . '</small>';
    echo '<div class="fw-semibold review-field-value">' . $reviewValue($value) . '</div>';
    echo '</div>';
};

$reviewDateField = function ($label, $value, $class = 'col-md-4') use ($reviewDate) {
    echo '<div class="' . $class . ' review-field">';
    echo '<small class="text-muted d-block mb-1">' . stride_escape($label) . '</small>';
    echo '<div class="fw-semibold review-field-value">' . $reviewDate($value) . '</div>';
    echo '</div>';
};

$reviewMasterField = function ($label, $id, $list, $idKey, $nameKey, $class = 'col-md-4') use ($reviewLookup) {
    echo '<div class="' . $class . ' review-field">';
    echo '<small class="text-muted d-block mb-1">' . stride_escape($label) . '</small>';
    echo '<div class="fw-semibold review-field-value">' . $reviewLookup($list, $id, $idKey, $nameKey) . '</div>';
    echo '</div>';
};


// =====================================================
// DATA MASTER - MAKLUMAT ASAS
// =====================================================

$gelaranNames = [];

foreach (($gelaranList ?? []) as $item) {
    if (in_array((int)$item['gelaran_id'], array_map('intval', $selectedGelaranIds ?? []), true)) {
        $gelaranNames[] = $item['nama_gelaran'];
    }
}

$jantinaName = $reviewLookup($jantinaList ?? [], $staff['jantina_id'] ?? '', 'id', 'nama_jantina');
$bangsaName = $reviewLookup($bangsaList ?? [], $staff['bangsa_id'] ?? '', 'bangsa_id', 'nama_bangsa');
$agamaName = $reviewLookup($agamaList ?? [], $staff['agama_id'] ?? '', 'id', 'nama_agama');
$statusName = $reviewLookup($statusList ?? [], $staff['marital_status_id'] ?? '', 'status_perkahwinan_id', 'nama_status');


// =====================================================
// DATA MASTER - PERKHIDMATAN
// =====================================================

$jawatanName = $reviewLookup($jawatanList ?? [], $staff['jawatan_sspa_id'] ?? '', 'jawatan_sspa_id', 'nama_jawatan');
$kategoriPegawaiName = $reviewLookup($kategoriPegawaiList ?? [], $staff['kategori_pegawai_id'] ?? '', 'kategori_pegawai_id', 'nama_kategori');
$statusLantikanName = $reviewLookup($statusLantikanList ?? [], $staff['status_lantikan_id'] ?? '', 'status_lantikan_id', 'nama_status');
$skimName = $reviewLookup($kategoriPerjawatanList ?? [], $staff['kategori_perjawatan_id'] ?? '', 'kategori_perjawatan_id', 'nama_kategori');

$statusGredName = $reviewLookup($statusGredList ?? [], $staffService['status_gred_id'] ?? '', 'status_gred_id', 'nama_status');
$gredHakikiName = $reviewLookup($gredList ?? [], $staffService['gred_hakiki_id'] ?? '', 'gred_id', 'gred_code');
$gredPemangkuName = $reviewLookup($gredList ?? [], $staffService['gred_pemangku_id'] ?? '', 'gred_id', 'gred_code');

$kategoriKumpulanName = $reviewLookup($kategoriKumpulanList ?? [], $staff['kategori_kumpulan_id'] ?? '', 'kategori_kumpulan_id', 'nama_kumpulan');
$bulanGajiName = $reviewLookup($bulanList ?? [], $staffService['bulan_pergerakan_gaji_id'] ?? '', 'id', 'nama_bulan');

$lokasiPenempatanName = $reviewLookup($lokasiList ?? [], $staffPlacement['lokasi_penempatan_id'] ?? '', 'lokasi_penempatan_id', 'nama_lokasi');
$bahagianName = $reviewLookup($bahagianList ?? [], $staffPlacement['bahagian_id'] ?? '', 'bahagian_id', 'nama_bahagian');
$unitName = $reviewLookup($unitList ?? [], $staffPlacement['unit_id'] ?? '', 'unit_id', 'nama_unit');

?>

<style>
    /* Gaya khas halaman semakan */
    .staff-review-page .review-intro {
        padding: 1.25rem 1.4rem;
        border: 1px solid #e7ebf0;
        border-radius: 14px;
        background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%);
    }

    .staff-review-page .review-intro-icon {
        width: 46px;
        height: 46px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 46px;
        border-radius: 12px;
        background: #eaf1ff;
        color: #2457a6;
        font-size: 1.35rem;
    }

    .staff-review-page .review-summary {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: .75rem;
        margin-top: 1rem;
    }

    .staff-review-page .review-summary-item {
        display: flex;
        align-items: center;
        gap: .65rem;
        padding: .8rem .9rem;
        border: 1px solid #e9edf2;
        border-radius: 10px;
        background: #fff;
        color: #344054;
        font-size: .875rem;
        font-weight: 600;
    }

    .staff-review-page .review-summary-item i {
        color: #5274a5;
        font-size: 1.05rem;
    }

    .staff-review-page > .card {
        border: 1px solid #e3e8ef;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(16, 24, 40, .035);
    }

    .staff-review-page > .card > .card-header {
        min-height: 62px;
        padding: .8rem 1.25rem;
        border-bottom: 1px solid #e9edf2;
        background: #f8fafc !important;
    }

    .staff-review-page .review-section-title {
        display: flex;
        align-items: center;
        gap: .7rem;
        color: #263445;
        font-weight: 700;
    }

    .staff-review-page .review-section-number {
        width: 30px;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        background: #eaf1ff;
        color: #2457a6;
        font-size: .85rem;
        font-weight: 700;
    }

    .staff-review-page .review-edit-btn {
        border-radius: 8px;
        padding: .38rem .75rem;
        font-weight: 600;
    }

    .staff-review-page .card-body {
        padding: 1.35rem;
    }

    #reviewBasic .review-field,
    #reviewAcademic .review-field {
        min-width: 0;
        padding-top: 2px;
        padding-bottom: 2px;
    }

    #reviewBasic .review-field-value,
    #reviewAcademic .review-field-value {
        line-height: 1.5;
        overflow-wrap: anywhere;
        color: #263445;
    }

    #reviewBasic .row,
    #reviewAcademic .row {
        row-gap: 1.35rem !important;
    }

    #reviewAcademic .academic-record-card {
        padding: 1.1rem 1.15rem;
        border: 1px solid #e5eaf0 !important;
        border-radius: 11px;
        background: #fff;
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    #reviewAcademic .academic-record-heading {
        display: flex;
        align-items: center;
        gap: .65rem;
        margin-bottom: 1.15rem;
        color: #344054;
        font-weight: 700;
    }

    #reviewAcademic .academic-record-index {
        width: 28px;
        height: 28px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        background: #f0f4fa;
        color: #425b7c;
        font-size: .8rem;
    }

    #reviewAcademic .academic-record-card .row {
        row-gap: 1.15rem !important;
    }

    .staff-review-page .review-subtitle {
        display: flex;
        align-items: center;
        gap: .55rem;
        margin-bottom: 1rem;
        color: #344054;
        font-weight: 700;
    }

    .staff-review-page .review-subtitle i {
        color: #6682a8;
    }

    @media (max-width: 991.98px) {
        .staff-review-page .review-summary {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .staff-review-page .review-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .staff-review-page .review-intro {
            padding: 1rem;
        }

        .staff-review-page > .card > .card-header {
            padding: .75rem .9rem;
        }

        .staff-review-page .card-body {
            padding: 1rem;
        }
    }
</style>

<div class="staff-section staff-review-page">

    <div class="review-intro mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="review-intro-icon">
                <i class="bi bi-clipboard2-check"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-1">Semakan Maklumat Pegawai</h5>
                <p class="text-muted mb-0">
                    Sila pastikan semua maklumat adalah tepat sebelum menyimpan rekod pegawai.
                </p>
            </div>
        </div>

        <div class="review-summary">
            <div class="review-summary-item"><i class="bi bi-person-vcard"></i><span>Maklumat Asas</span></div>
            <div class="review-summary-item"><i class="bi bi-briefcase"></i><span>Perkhidmatan</span></div>
            <div class="review-summary-item"><i class="bi bi-mortarboard"></i><span>Akademik</span></div>
            <div class="review-summary-item"><i class="bi bi-heart-pulse"></i><span>Kesihatan</span></div>
            <div class="review-summary-item"><i class="bi bi-people"></i><span>Lain-lain</span></div>
        </div>
    </div>


    <!-- ================================================= -->
    <!-- 1. MAKLUMAT ASAS -->
    <!-- ================================================= -->

    <div class="card mb-4">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <div class="review-section-title"><span class="review-section-number">01</span><span>Maklumat Asas</span></div>
            <button type="button" class="btn btn-sm btn-outline-primary review-edit-btn" onclick="goToStep(1)">
                <i class="bi bi-pencil me-1"></i> Edit
            </button>
        </div>

        <div class="card-body" id="reviewBasic">
            <div class="row g-3">

                <?php
                $reviewField('Nama Mengikut Kad Pengenalan', $staff['full_name'] ?? '-');
                $reviewField('No. K/P Baru', $staff['ic_number'] ?? '');
                $reviewField('No. Jabatan', $staff['no_jabatan'] ?? '');
                $reviewField('Gelaran', !empty($gelaranNames) ? implode(', ', $gelaranNames) : '-');
                ?>

                <div class="col-md-4">
                    <small class="text-muted">Jantina</small>
                    <div class="fw-semibold"><?= $jantinaName ?></div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Bangsa</small>
                    <div class="fw-semibold"><?= $bangsaName ?></div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Agama</small>
                    <div class="fw-semibold"><?= $agamaName ?></div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Status Perkahwinan</small>
                    <div class="fw-semibold"><?= $statusName ?></div>
                </div>

                <?php
                $reviewDateField('Tarikh Lahir', $staff['tarikh_lahir'] ?? '');
                $reviewField('Umur', !empty($staff['umur']) ? $staff['umur'] . ' tahun' : '-');
                $reviewField('No. Telefon', $staff['phone_number'] ?? '');
                $reviewField('E-mel', $staff['email'] ?? '');
                $reviewField('Alamat', $staff['address'] ?? '', 'col-md-12');
                $reviewField('Poskod', $staff['postcode'] ?? '');
                $reviewField('Bandar', $staff['city'] ?? '');
                $reviewField('Negeri', $staff['state'] ?? '');
                ?>

            </div>
        </div>
    </div>


    <!-- ================================================= -->
    <!-- 2. MAKLUMAT PERKHIDMATAN -->
    <!-- ================================================= -->

    <div class="card mb-4">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <div class="review-section-title"><span class="review-section-number">02</span><span>Maklumat Perkhidmatan</span></div>
            <button type="button" class="btn btn-sm btn-outline-primary review-edit-btn" onclick="goToStep(2)">
                <i class="bi bi-pencil me-1"></i> Edit
            </button>
        </div>

        <div class="card-body" id="reviewService">

            <h6 class="review-subtitle"><i class="bi bi-geo-alt"></i><span>Maklumat Penempatan</span></h6>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <small class="text-muted">Lokasi Penempatan</small>
                    <div class="fw-semibold"><?= $lokasiPenempatanName ?></div>
                </div>
                <div class="col-md-4">
                    <small class="text-muted">Bahagian</small>
                    <div class="fw-semibold"><?= $bahagianName ?></div>
                </div>
                <div class="col-md-4">
                    <small class="text-muted">Unit</small>
                    <div class="fw-semibold"><?= $unitName ?></div>
                </div>
            </div>

            <hr>

            <h6 class="review-subtitle"><i class="bi bi-briefcase"></i><span>Maklumat Jawatan dan Perkhidmatan</span></h6>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <small class="text-muted">Jawatan SSPA</small>
                    <div class="fw-semibold"><?= $jawatanName ?></div>
                </div>
                <div class="col-md-4">
                    <small class="text-muted">Kategori Pegawai</small>
                    <div class="fw-semibold"><?= $kategoriPegawaiName ?></div>
                </div>
                <div class="col-md-4">
                    <small class="text-muted">Status Lantikan</small>
                    <div class="fw-semibold"><?= $statusLantikanName ?></div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Skim Perjawatan</small>
                    <div class="fw-semibold"><?= $skimName ?></div>
                </div>

                <?php
                $reviewField('Jawatan', $staff['jawatan'] ?? '');
                ?>

                <div class="col-md-4">
                    <small class="text-muted">Kategori Lantikan</small>
                    <div class="fw-semibold"><?= $kategoriKumpulanName ?></div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Kategori Gred</small>
                    <div class="fw-semibold"><?= $statusGredName ?></div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Gred Semasa</small>
                    <div class="fw-semibold"><?= $gredHakikiName ?></div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Gred Pemangku</small>
                    <div class="fw-semibold"><?= $gredPemangkuName ?></div>
                </div>

                <?php
                $reviewDateField('Tarikh Lantikan', $staffService['tarikh_lantikan'] ?? '');
                $reviewDateField('Tarikh Pengesahan Perkhidmatan', $staffService['tarikh_pengesahan_perkhidmatan'] ?? '');
                $reviewDateField('Tarikh Disahkan Dalam Perkhidmatan', $staffService['tarikh_disahkan_dalam_perkhidmatan'] ?? '');
                $reviewDateField('Tarikh Tukar Lantik Skim', $staffService['tarikh_tukar_lantik_skim'] ?? '');
                $reviewDateField('Tarikh Masuk STRIDE', $staffService['tarikh_masuk_stride'] ?? '');
                ?>

                <div class="col-md-4">
                    <small class="text-muted">Bulan Pergerakan Gaji</small>
                    <div class="fw-semibold"><?= $bulanGajiName ?></div>
                </div>

                <?php $reviewField('No. Gaji', $staffService['no_gaji'] ?? ''); ?>

                <div class="col-md-12">
                    <small class="text-muted">Bidang Kepakaran</small>
                    <div class="fw-semibold">
                        <?= !empty($bidangKepakaranList)
                            ? stride_escape(implode(', ', array_filter($bidangKepakaranList)))
                            : '-' ?>
                    </div>
                </div>
            </div>

            <hr>

            <h6 class="review-subtitle"><i class="bi bi-file-earmark-text"></i><span>Maklumat Kontrak</span></h6>
            <?php if (!empty($staffContract)): ?>
                <div class="row g-3 mb-4">
                    <?php
                    $reviewDateField('Tarikh Mula Kontrak', $staffContract['tarikh_mula'] ?? '');
                    $reviewDateField('Tarikh Tamat Kontrak', $staffContract['tarikh_tamat'] ?? '');
                    $reviewField('Status Kontrak', $staffContract['status_kontrak'] ?? '');
                    $reviewField('Catatan Kontrak', $staffContract['catatan'] ?? '', 'col-md-12');
                    ?>
                </div>
            <?php else: ?>
                <p class="text-muted mb-4">Tiada rekod kontrak.</p>
            <?php endif; ?>

            <hr>

            <h6 class="review-subtitle"><i class="bi bi-person-check"></i><span>Maklumat Lantikan / Program</span></h6>
            <?php if (!empty($staffAppointment)): ?>
                <div class="row g-3 mb-4">
                    <?php
                    $reviewField('Nama Program', $staffAppointment['nama_program'] ?? '');
                    $reviewField('Jawatan', $staffAppointment['jawatan'] ?? '');
                    $reviewField('Elaun (RM)', isset($staffAppointment['elaun']) && $staffAppointment['elaun'] !== null
                        ? number_format((float)$staffAppointment['elaun'], 2)
                        : '-');
                    $reviewDateField('Tarikh Mula', $staffAppointment['tarikh_mula'] ?? '');
                    $reviewDateField('Tarikh Tamat', $staffAppointment['tarikh_tamat'] ?? '');
                    $reviewField('Status Lantikan', $staffAppointment['status_lantikan'] ?? '');
                    $reviewField('Catatan', $staffAppointment['catatan'] ?? '', 'col-md-12');
                    ?>
                </div>
            <?php else: ?>
                <p class="text-muted mb-4">Tiada rekod lantikan / program.</p>
            <?php endif; ?>

            <hr>

            <h6 class="review-subtitle"><i class="bi bi-calendar2-check"></i><span>Maklumat Persaraan</span></h6>
            <div class="row g-3">
                <?php
                $reviewField('Umur Bersara', !empty($staffRetirement['umur_bersara'])
                    ? $staffRetirement['umur_bersara'] . ' tahun'
                    : '-');
                $reviewDateField('Tarikh Bersara', $staffRetirement['tarikh_bersara'] ?? '');
                $reviewField('Tahun Bersara', !empty($staffRetirement['tarikh_bersara'])
                    ? date('Y', strtotime($staffRetirement['tarikh_bersara']))
                    : '-');
                $reviewDateField('Tarikh Bersara Kontrak', $staffRetirement['tarikh_bersara_kontrak'] ?? '');
                ?>
            </div>

        </div>
    </div>


    <!-- ================================================= -->
    <!-- 3. MAKLUMAT AKADEMIK -->
    <!-- ================================================= -->

    <div class="card mb-4">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <div class="review-section-title"><span class="review-section-number">03</span><span>Maklumat Akademik</span></div>
            <button type="button" class="btn btn-sm btn-outline-primary review-edit-btn" onclick="goToStep(3)">
                <i class="bi bi-pencil me-1"></i> Edit
            </button>
        </div>

        <div class="card-body" id="reviewAcademic">

            <div class="row g-3 mb-4">
                <div class="col-md-6 review-field">
                    <small class="text-muted d-block mb-1">Akademik Tertinggi</small>
                    <div class="fw-semibold review-field-value">
                        <?= $reviewLookup(
                            $tahapAkademik ?? [],
                            $staff['akademik_tertinggi'] ?? '',
                            'tahap_akademik_id',
                            'nama_tahap'
                        ) ?>
                    </div>
                </div>
            </div>

            <hr>

            <h6 class="review-subtitle"><i class="bi bi-mortarboard"></i><span>Senarai Rekod Akademik</span></h6>

            <?php if (!empty($staffEducation)): ?>

                <?php foreach ($staffEducation as $index => $education): ?>
                    <div class="border rounded p-3 mb-3">

                        <h6 class="fw-semibold mb-3">
                            Rekod Akademik <?= $index + 1 ?>
                        </h6>

                        <div class="row g-3">
                            <div class="col-md-6 review-field">
                                <small class="text-muted d-block mb-1">Tahap Akademik</small>
                                <div class="fw-semibold review-field-value">
                                    <?= $reviewLookup(
                                        $tahapAkademik ?? [],
                                        $education['tahap_akademik_id'] ?? '',
                                        'tahap_akademik_id',
                                        'nama_tahap'
                                    ) ?>
                                </div>
                            </div>

                            <?php
                            $reviewField('Institusi', $education['institusi'] ?? '', 'col-md-6');
                            $reviewField('Nama Sijil Pengiktirafan', $education['nama_ijazah'] ?? '', 'col-md-6');
                            ?>

                            <div class="col-md-6 review-field">
                                <small class="text-muted d-block mb-1">Nama Bidang</small>
                                <div class="fw-semibold review-field-value">
                                    <?= $reviewLookup(
                                        $bidangAkademik ?? [],
                                        $education['bidang_id'] ?? '',
                                        'bidang_id',
                                        'nama_bidang'
                                    ) ?>
                                </div>
                            </div>

                            <?php $reviewField('Tahun Dianugerahkan', $education['tahun_dianugerahkan'] ?? '', 'col-md-6'); ?>

                            <div class="col-md-6 review-field">
                                <small class="text-muted d-block mb-1">Dalam / Luar Negara</small>
                                <div class="fw-semibold review-field-value">
                                    <?= $reviewLookup(
                                        $lokasiPengajian ?? [],
                                        $education['lokasi_pengajian_id'] ?? '',
                                        'id',
                                        'nama_lokasi'
                                    ) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>
                <p class="text-muted mb-0">Tiada rekod akademik.</p>
            <?php endif; ?>

        </div>
    </div>


    <!-- ================================================= -->
    <!-- 4. MAKLUMAT KESIHATAN -->
    <!-- ================================================= -->

    <div class="card mb-4">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <div class="review-section-title"><span class="review-section-number">04</span><span>Maklumat Kesihatan</span></div>
            <button type="button" class="btn btn-sm btn-outline-primary review-edit-btn" onclick="goToStep(4)">
                <i class="bi bi-pencil me-1"></i> Edit
            </button>
        </div>

        <div class="card-body" id="reviewHealth">

            <h6 class="review-subtitle"><i class="bi bi-heart-pulse"></i><span>Maklumat Kesihatan Pegawai</span></h6>

            <div class="row g-3 mb-4">
                <?php
                $reviewField('Status Kesihatan', $staffHealth['status_kesihatan'] ?? '');
                $reviewField('Status Merokok', $staff['smoking_status'] ?? '');
                $reviewField(
                    'Status OKU',
                    isset($staff['status_oku'])
                        ? ((string)$staff['status_oku'] === '1' ? 'Ya' : 'Tidak')
                        : '-'
                );
                ?>
            </div>

            <hr>

            <h6 class="review-subtitle"><i class="bi bi-clipboard2-pulse"></i><span>Rekod Penyakit Pegawai</span></h6>

            <?php if (!empty($staffHealthConditions)): ?>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width:60px;">Bil.</th>
                                <th>Nama Penyakit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($staffHealthConditions as $index => $condition): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= $reviewValue($condition['penyakit'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted mb-4">Tiada rekod penyakit.</p>
            <?php endif; ?>

            <hr>

            <h6 class="review-subtitle"><i class="bi bi-people"></i><span>Maklumat Ahli Keluarga Yang Sakit / OKU</span></h6>

            <?php if (!empty($staffFamilyHealth)): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width:60px;">Bil.</th>
                                <th>Hubungan</th>
                                <th>Nama Pesakit</th>
                                <th>Penyakit / OKU</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($staffFamilyHealth as $index => $familyHealth): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= $reviewValue($familyHealth['hubungan'] ?? '') ?></td>
                                    <td><?= $reviewValue($familyHealth['nama_pesakit'] ?? '') ?></td>
                                    <td><?= $reviewValue($familyHealth['penyakit'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">Tiada rekod ahli keluarga yang sakit / OKU.</p>
            <?php endif; ?>

        </div>
    </div>


    <!-- ================================================= -->
    <!-- 5. MAKLUMAT LAIN-LAIN -->
    <!-- ================================================= -->

    <div class="card mb-4">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <div class="review-section-title"><span class="review-section-number">05</span><span>Maklumat Lain-lain</span></div>
            <button type="button" class="btn btn-sm btn-outline-primary review-edit-btn" onclick="goToStep(5)">
                <i class="bi bi-pencil me-1"></i> Edit
            </button>
        </div>

        <div class="card-body" id="reviewOthers">

            <h6 class="review-subtitle"><i class="bi bi-house-heart"></i><span>Maklumat Keluarga</span></h6>

            <div class="row g-3 mb-4">
                <?php
                $reviewField('Nama Pasangan / Waris', $staffFamily['nama_pasangan_waris'] ?? '');
                $reviewField('No. Telefon Pasangan / Waris', $staffFamily['telefon_pasangan_waris'] ?? '');
                $reviewField('Pekerjaan Pasangan', $staffFamily['pekerjaan_pasangan'] ?? '');
                $reviewField('Nama Majikan Pasangan', $staffFamily['majikan_pasangan'] ?? '');
                $reviewField('Bilangan Anak', $staffFamily['bilangan_anak'] ?? '');
                ?>
            </div>

            <hr>

            <h6 class="review-subtitle"><i class="bi bi-award"></i><span>Anugerah dan Pengiktirafan</span></h6>

            <?php if (!empty($staffAwards)): ?>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Bil.</th>
                                <th>Nama Anugerah</th>
                                <th>Peringkat</th>
                                <th>Tahun</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($staffAwards as $index => $award): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= $reviewValue($award['nama_anugerah'] ?? '') ?></td>
                                    <td><?= $reviewValue($award['jenis_anugerah'] ?? '') ?></td>
                                    <td><?= $reviewValue($award['year'] ?? '') ?></td>
                                    <td><?= $reviewValue($award['catatan'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted mb-4">Tiada rekod anugerah.</p>
            <?php endif; ?>

            <hr>

            <h6 class="review-subtitle"><i class="bi bi-people-fill"></i><span>Maklumat Tanggungan</span></h6>

            <?php if (!empty($staffDependents)): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Bil.</th>
                                <th>Nama</th>
                                <th>Hubungan</th>
                                <th>No. Kad Pengenalan</th>
                                <th>Tarikh Lahir</th>
                                <th>Umur</th>
                                <th>Status Tanggungan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($staffDependents as $index => $dependent): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= $reviewValue($dependent['nama'] ?? '') ?></td>
                                    <td><?= $reviewValue($dependent['hubungan'] ?? '') ?></td>
                                    <td><?= $reviewValue($dependent['no_kp'] ?? '') ?></td>
                                    <td><?= $reviewDate($dependent['tarikh_lahir'] ?? '') ?></td>
                                    <td>
                                        <?php
                                        if (!empty($dependent['tarikh_lahir'])) {
                                            try {
                                                echo (new DateTime($dependent['tarikh_lahir']))
                                                    ->diff(new DateTime())->y . ' tahun';
                                            } catch (Exception $e) {
                                                echo '-';
                                            }
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </td>
                                    <td><?= $reviewValue($dependent['status_tanggungan'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">Tiada rekod tanggungan.</p>
            <?php endif; ?>

        </div>
    </div>

</div>
