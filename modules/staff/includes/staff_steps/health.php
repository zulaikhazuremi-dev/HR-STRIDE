

<?php
// =====================================
// 1. DATA SEDIA ADA
// =====================================

$health = $staffHealth ?? [];

$statusKesihatan = $health['status_kesihatan'] ?? '';

$smokingStatus = $staff['smoking_status'] ?? '';

$statusOku = isset($staff['status_oku'])
    ? (string) $staff['status_oku']
    : '';

$healthConditions = $staffHealthConditions ?? [];

$familyHealthRecords = $staffFamilyHealth ?? [];


// Jika belum ada rekod penyakit, sediakan satu ruangan kosong
if (empty($healthConditions)) {
    $healthConditions = [
        ['penyakit' => '']
    ];
}

// Jika belum ada rekod keluarga, sediakan satu ruangan kosong
if (empty($familyHealthRecords)) {
    $familyHealthRecords = [
        [
            'hubungan' => '',
            'nama_pesakit' => '',
            'penyakit' => ''
        ]
    ];
}


// =====================================
// 2. SENARAI HUBUNGAN KELUARGA
// =====================================

$hubunganKeluarga = [
    'Suami',
    'Isteri',
    'Anak',
    'Bapa',
    'Ibu',
    'Abang',
    'Kakak',
    'Adik',
    'Datuk',
    'Nenek',
    'Lain-lain'
];
?>


<div class="staff-section">

    <!-- TAJUK -->

    <div class="mb-4">

        <h5 class="fw-bold mb-1">
            Maklumat Kesihatan
        </h5>

        <p class="text-muted mb-0">
            Masukkan maklumat kesihatan pekerja dan ahli keluarga.
        </p>

    </div>


    <!-- =====================================
         A. MAKLUMAT KESIHATAN
    ====================================== -->

    <div class="card mb-4">

        <div class="card-header bg-light">

            <strong>
                <i class="bi bi-heart-pulse me-2"></i>
                Maklumat Kesihatan
            </strong>

        </div>

        <div class="card-body">

            <div class="row g-3">

                <!-- STATUS KESIHATAN -->

                <div class="col-md-4">

                    <label class="form-label fw-semibold">
                        Status Kesihatan
                        <span class="text-danger">*</span>
                    </label>

                    <select name="status_kesihatan"
                            id="statusKesihatan"
                            class="form-select"
                            required>

                        <option value="">
                            -- Pilih --
                        </option>

                        <option value="Ya"
                            <?= $statusKesihatan === 'Ya' ? 'selected' : '' ?>>
                            Ya
                        </option>

                        <option value="Tidak"
                            <?= $statusKesihatan === 'Tidak' ? 'selected' : '' ?>>
                            Tidak
                        </option>

                    </select>

                </div>


                <!-- STATUS MEROKOK -->

                <div class="col-md-4">

                    <label class="form-label fw-semibold">
                        Status Merokok
                        <span class="text-danger">*</span>
                    </label>

                    <select name="smoking_status"
                            class="form-select"
                            required>

                        <option value="">
                            -- Pilih --
                        </option>

                        <option value="Ya"
                            <?= $smokingStatus === 'Ya' ? 'selected' : '' ?>>
                            Ya
                        </option>

                        <option value="Tidak"
                            <?= $smokingStatus === 'Tidak' ? 'selected' : '' ?>>
                            Tidak
                        </option>

                    </select>

                </div>


                <!-- STATUS OKU -->

                <div class="col-md-4">

                    <label class="form-label fw-semibold">
                        Status OKU
                        <span class="text-danger">*</span>
                    </label>

                    <select name="status_oku"
                            class="form-select"
                            required>

                        <option value="">
                            -- Pilih --
                        </option>

                        <option value="1"
                            <?= $statusOku === '1' ? 'selected' : '' ?>>
                            Ya
                        </option>

                        <option value="0"
                            <?= $statusOku === '0' ? 'selected' : '' ?>>
                            Tidak
                        </option>

                    </select>

                </div>

            </div>


            <!-- =====================================
                 SENARAI PENYAKIT
            ====================================== -->

            <div id="diseaseSection"
                 class="mt-4"
                 style="<?= $statusKesihatan === 'Ya' ? '' : 'display:none;' ?>">

                <hr>

                <label class="form-label fw-semibold">
                    Nama Penyakit
                </label>

                
                <div id="diseaseContainer">

                    <?php foreach ($healthConditions as $index => $condition): ?>

                        <div class="disease-item mb-2">

                            <div class="input-group">

                                <input type="text"
                                    name="penyakit[]"
                                    class="form-control"
                                    placeholder="Masukkan nama penyakit"
                                    value="<?= stride_escape($condition['penyakit'] ?? '') ?>">

                                <button type="button"
                                        class="btn btn-outline-danger removeDisease"
                                        <?= $index === 0 ? 'disabled' : '' ?>>

                                    <i class="bi bi-trash"></i>

                                </button>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>



                <button type="button"
                        class="btn btn-primary w-100 mt-2"
                        id="addDisease">

                    <i class="bi bi-plus-circle me-1"></i>
                    Tambah Penyakit

                </button>

            </div>

        </div>

    </div>


    <!-- =====================================
         B. MAKLUMAT AHLI KELUARGA
    ====================================== -->

    <div class="card mb-4">

        <div class="card-header bg-light">

            <strong>
                <i class="bi bi-people me-2"></i>
                Maklumat Ahli Keluarga Yang Sakit/OKU
            </strong>

        </div>

        <div class="card-body">

            <!-- JUMLAH AHLI KELUARGA -->

            <div class="mb-4">

                <label class="form-label fw-semibold">
                    Jumlah Ahli Keluarga Yang Sakit/OKU
                </label>

                <input type="number"
                       id="totalFamilyHealth"
                       class="form-control"
                       value="<?= count(array_filter($familyHealthRecords, function ($family) {
                            return !empty($family['hubungan'])
                                || !empty($family['nama_pesakit'])
                                || !empty($family['penyakit']);
                        })) ?>"
                       readonly
                       style="max-width:150px; background-color: #f1f3f5; color: #495057; cursor: not-allowed;">
                <small class="text-muted">
                    Jumlah dikira secara automatik. Tidak perlu diisi.
                </small>

            </div>


            <!-- SENARAI AHLI KELUARGA -->

            
            <div id="familyHealthContainer">

                <?php foreach ($familyHealthRecords as $index => $family): ?>

                    <div class="family-health-item border rounded p-3 mb-3">

                        <div class="d-flex justify-content-between align-items-center mb-3">

                            <strong class="family-title">
                                Ahli Keluarga <?= $index + 1 ?>
                            </strong>

                            <button type="button"
                                    class="btn btn-sm btn-outline-danger removeFamilyHealth"
                                    <?= $index === 0 ? 'disabled' : '' ?>>

                                <i class="bi bi-trash"></i>
                                Buang

                            </button>

                        </div>

                        <div class="row g-3">

                            <!-- HUBUNGAN -->
                            <div class="col-md-4">

                                <label class="form-label">
                                    Hubungan Dengan Ahli Keluarga
                                    <span class="text-danger">*</span>
                                </label>

                                <select name="family_health[<?= $index ?>][hubungan]"
                                        class="form-select">

                                    <option value="">-- Pilih Hubungan --</option>

                                    <?php foreach ($hubunganKeluarga as $hubungan): ?>

                                        <option value="<?= stride_escape($hubungan) ?>"
                                            <?= ($family['hubungan'] ?? '') === $hubungan ? 'selected' : '' ?>>

                                            <?= stride_escape($hubungan) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <!-- NAMA PESAKIT -->
                            <div class="col-md-4">

                                <label class="form-label">
                                    Nama Pesakit
                                    <span class="text-danger">*</span>
                                </label>

                                <input type="text"
                                    name="family_health[<?= $index ?>][nama_pesakit]"
                                    class="form-control"
                                    placeholder="Nama ahli keluarga"
                                    value="<?= stride_escape($family['nama_pesakit'] ?? '') ?>">

                            </div>

                            <!-- PENYAKIT -->
                            <div class="col-md-4">

                                <label class="form-label">
                                    Nama Penyakit
                                    <span class="text-danger">*</span>
                                </label>

                                <input type="text"
                                    name="family_health[<?= $index ?>][penyakit]"
                                    class="form-control"
                                    placeholder="Nama penyakit / OKU"
                                    value="<?= stride_escape($family['penyakit'] ?? '') ?>">

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>



            <!-- TAMBAH AHLI KELUARGA -->

            <button type="button"
                    class="btn btn-primary w-100"
                    id="addFamilyHealth">

                <i class="bi bi-plus-circle me-1"></i>
                Tambah Maklumat Ahli Keluarga Yang Sakit

            </button>

        </div>

    </div>

</div>
