
<form method="POST" action="process/store.php">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
    >

    <!-- Section 1: Maklumat Pegawai -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <h5 class="fw-bold mb-4">
                <i class="bi bi-person-badge me-2"></i>
                1. Maklumat Pegawai
            </h5>

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label fw-semibold">
                        Nama Pegawai <span class="text-danger">*</span>
                    </label>

                    <select name="staff_id" class="form-select" required>
                        <option value="">-- Pilih Pegawai --</option>

                        <?php foreach ($staffList as $staff): ?>
                            <option value="<?= (int) $staff['staff_id'] ?>">
                                <?= htmlspecialchars($staff['full_name'], ENT_QUOTES, 'UTF-8') ?>
                               
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

            </div>

        </div>
    </div>


    <!-- Section 2: Maklumat Kenaikan Pangkat -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <h5 class="fw-bold mb-4">
                <i class="bi bi-graph-up-arrow me-2"></i>
                2. Maklumat Kenaikan Pangkat
            </h5>

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label fw-semibold">
                        Jenis Kenaikan Pangkat
                    </label>

                    <select name="promotion_type" class="form-select">
                        <option value="">-- Pilih Jenis --</option>
                        <option value="Hakiki">Hakiki</option>
                        <option value="Pemangkuan">Pemangkuan</option>
                        <option value="Time-Based">Time-Based</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">
                        Skim Kenaikan Pangkat
                    </label>

                    <input
                        type="text"
                        name="promotion_scheme"
                        class="form-control"
                        placeholder="Contoh: Skim Perkhidmatan Bersepadu"
                    >
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">
                        Gred Terdahulu
                    </label>

                    <select name="previous_grade_id" class="form-select">
                        <option value="">-- Pilih Gred Terdahulu --</option>

                        <?php foreach ($gradeList as $grade): ?>
                            <option value="<?= (int) $grade['gred_id'] ?>">
                                <?= htmlspecialchars($grade['gred_code'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">
                        Gred Baharu
                    </label>

                    <select name="new_grade_id" class="form-select">
                        <option value="">-- Pilih Gred Baharu --</option>

                        <?php foreach ($gradeList as $grade): ?>
                            <option value="<?= (int) $grade['gred_id'] ?>">
                                <?= htmlspecialchars($grade['gred_code'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">
                        Tarikh Kuat Kuasa
                    </label>

                    <input
                        type="date"
                        name="effective_date"
                        class="form-control"
                    >
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">
                        Nombor Rujukan
                    </label>

                    <input
                        type="text"
                        name="reference_number"
                        class="form-control"
                        placeholder="Masukkan nombor rujukan"
                    >
                </div>

            </div>

        </div>
    </div>


    <!-- Section 3: Maklumat Semakan dan Catatan -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <h5 class="fw-bold mb-4">
                <i class="bi bi-clipboard-check me-2"></i>
                3. Maklumat Semakan dan Catatan
            </h5>

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label fw-semibold">
                        Tarikh Semakan
                    </label>

                    <input
                        type="date"
                        name="review_date"
                        class="form-control"
                    >
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">
                        Catatan
                    </label>

                    <textarea
                        name="catatan"
                        class="form-control"
                        rows="4"
                        placeholder="Masukkan catatan jika ada..."
                    ></textarea>
                </div>

            </div>

        </div>
    </div>


    <!-- Form Actions -->
    <div class="d-flex justify-content-end gap-2 mb-4">

        <a href="index.php" class="btn btn-outline-secondary">
            <i class="bi bi-x-lg me-1"></i>
            Batal
        </a>

        <button type="submit" class="btn btn-primary">
            <i class="bi bi-save me-1"></i>
            Simpan Rekod
        </button>

    </div>

</form>
