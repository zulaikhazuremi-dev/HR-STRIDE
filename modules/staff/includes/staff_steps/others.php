
<div class="staff-section">

    <h5 class="fw-bold mb-4">
        Maklumat Lain-lain
    </h5>

    <!-- ================================= -->
    <!-- 1. MAKLUMAT KELUARGA -->
    <!-- ================================= -->

    <div class="card border mb-4">

        <div class="card-header bg-light">
            <h6 class="fw-bold mb-0">
                <i class="bi bi-people me-2"></i>
                Maklumat Keluarga
            </h6>
        </div>

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label">
                        Nama Pasangan / Waris
                    </label>
                    <input type="text"
                        name="nama_pasangan_waris"
                        class="form-control"
                        value="<?= stride_escape($staffFamily['nama_pasangan_waris'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">
                        No. Telefon Pasangan / Waris
                    </label>
                    <input type="text"
                           name="telefon_pasangan_waris"
                           value="<?= stride_escape($staffFamily['telefon_pasangan_waris'] ?? '') ?>"
                           class="form-control">
                </div>

                <div class="col-md-6">
                    <label class="form-label">
                        Pekerjaan Pasangan
                    </label>
                    <input type="text"
                           name="pekerjaan_pasangan"
                           class="form-control"
                           value="<?= stride_escape($staffFamily['pekerjaan_pasangan'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">
                        Nama Majikan Pasangan
                    </label>
                    <input type="text"
                           name="majikan_pasangan"
                           class="form-control"
                            value="<?= stride_escape($staffFamily['majikan_pasangan'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">
                        Bilangan Anak
                    </label>
                    <input type="number"
                           name="bilangan_anak"
                           class="form-control"
                           value="<?= stride_escape($staffFamily['bilangan_anak'] ?? '') ?>"
                           min="0">
                </div>

            </div>

        </div>
    </div>


    
      
<!-- ================================= -->
<!-- 2. ANUGERAH DAN PENGIKTIRAFAN -->
<!-- ================================= -->

<div class="card border mb-4">

    <div class="card-header bg-light d-flex justify-content-between align-items-center">

        <h6 class="fw-bold mb-0">
            <i class="bi bi-award me-2"></i>
            Anugerah dan Pengiktirafan
        </h6>

        <button type="button"
                class="btn btn-sm btn-outline-primary"
                id="addAward">
            <i class="bi bi-plus-circle me-1"></i>
            Tambah Anugerah
        </button>

    </div>

    <div class="card-body">

        <div id="awardContainer">

            <?php if (!empty($staffAwards)): ?>

                <?php foreach ($staffAwards as $award): ?>

                    <div class="award-item border rounded p-3 mb-3">

                        <div class="d-flex justify-content-between align-items-center mb-3">

                            <h6 class="fw-semibold mb-0">
                                Rekod Anugerah
                            </h6>

                            <button type="button"
                                    class="btn btn-sm btn-outline-danger removeAward">
                                <i class="bi bi-trash"></i>
                                Buang
                            </button>

                        </div>

                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label">
                                    Nama Anugerah / Darjah Kebesaran
                                </label>

                                <input type="text"
                                       name="nama_anugerah[]"
                                       class="form-control"
                                       value="<?= stride_escape($award['nama_anugerah'] ?? '') ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">
                                    Peringkat Anugerah
                                </label>

                                <input type="text"
                                       name="peringkat_anugerah[]"
                                       class="form-control"
                                       value="<?= stride_escape($award['jenis_anugerah'] ?? '') ?>">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">
                                    Tahun Penerimaan
                                </label>

                                <input type="number"
                                       name="tahun_anugerah[]"
                                       class="form-control"
                                       min="1900"
                                       max="2100"
                                       value="<?= stride_escape($award['year'] ?? '') ?>">
                            </div>

                            <div class="col-md-8">
                                <label class="form-label">
                                    Catatan
                                </label>

                                <textarea name="catatan_anugerah[]"
                                          class="form-control"
                                          rows="2"><?= stride_escape($award['catatan'] ?? '') ?></textarea>
                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

           
                <?php else: ?>

                <div class="award-item border rounded p-3 mb-3">

                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <h6 class="fw-semibold mb-0">Rekod Anugerah</h6>

                        <button type="button"
                                class="btn btn-sm btn-outline-danger removeAward">
                            <i class="bi bi-trash"></i>
                            Buang
                        </button>

                    </div>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label">Nama Anugerah / Darjah Kebesaran</label>
                            <input type="text"
                                name="nama_anugerah[]"
                                class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Peringkat Anugerah</label>
                            <input type="text"
                                name="peringkat_anugerah[]"
                                class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Tahun Penerimaan</label>
                            <input type="number"
                                name="tahun_anugerah[]"
                                class="form-control"
                                min="1900"
                                max="2100">
                        </div>

                        <div class="col-md-8">
                            <label class="form-label">Catatan</label>
                            <textarea name="catatan_anugerah[]"
                                    class="form-control"
                                    rows="2"></textarea>
                        </div>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>




    

<!-- ================================= -->
<!-- 3. MAKLUMAT TANGGUNGAN -->
<!-- ================================= -->

<div class="card border mb-4">

    <div class="card-header bg-light d-flex justify-content-between align-items-center">

        <h6 class="fw-bold mb-0">
            <i class="bi bi-person-lines-fill me-2"></i>
            Maklumat Tanggungan
        </h6>

        <button type="button"
                class="btn btn-sm btn-outline-primary"
                id="addDependent">
            <i class="bi bi-plus-circle me-1"></i>
            Tambah Tanggungan
        </button>

    </div>

    <div class="card-body">

        <div id="dependentContainer">

            <?php if (!empty($staffDependents)): ?>

                <?php foreach ($staffDependents as $dependent): ?>

                    <div class="dependent-item border rounded p-3 mb-3">

                        <div class="d-flex justify-content-between align-items-center mb-3">

                            <h6 class="fw-semibold mb-0">
                                Rekod Tanggungan
                            </h6>

                            <button type="button"
                                    class="btn btn-sm btn-outline-danger removeDependent">
                                <i class="bi bi-trash"></i>
                                Buang
                            </button>

                        </div>

                        <div class="row g-3">

                            <div class="col-md-6">

                                <label class="form-label">
                                    Nama Tanggungan
                                </label>

                                <input type="text"
                                       name="nama_tanggungan[]"
                                       class="form-control"
                                       value="<?= stride_escape($dependent['nama'] ?? '') ?>">

                            </div>

                            <div class="col-md-6">

                                <label class="form-label">
                                    Hubungan
                                </label>

                                <select name="hubungan_tanggungan[]"
                                        class="form-select">

                                    <option value="">-- Pilih Hubungan --</option>

                                    <option value="Anak" <?= ($dependent['hubungan'] ?? '') === 'Anak' ? 'selected' : '' ?>>Anak</option>

                                    <option value="Bapa" <?= ($dependent['hubungan'] ?? '') === 'Bapa' ? 'selected' : '' ?>>Bapa</option>

                                    <option value="Ibu" <?= ($dependent['hubungan'] ?? '') === 'Ibu' ? 'selected' : '' ?>>Ibu</option>

                                    <option value="Adik-beradik" <?= ($dependent['hubungan'] ?? '') === 'Adik-beradik' ? 'selected' : '' ?>>Adik-beradik</option>

                                    <option value="Lain-lain" <?= ($dependent['hubungan'] ?? '') === 'Lain-lain' ? 'selected' : '' ?>>Lain-lain</option>

                                </select>

                            </div>

                            <div class="col-md-6">

                                <label class="form-label">
                                    No. Kad Pengenalan
                                </label>

                                <input type="text"
                                       name="no_kp_tanggungan[]"
                                       class="form-control"
                                       maxlength="12"
                                       placeholder="Contoh: 900101101234"
                                       value="<?= stride_escape($dependent['no_kp'] ?? '') ?>">

                            </div>

                            <div class="col-md-3">

                                <label class="form-label">
                                    Tarikh Lahir
                                </label>

                                <input type="date"
                                       name="tarikh_lahir_tanggungan[]"
                                       class="form-control"
                                       value="<?= stride_escape($dependent['tarikh_lahir'] ?? '') ?>">

                            </div>

                            <div class="col-md-3">

                                <label class="form-label">
                                    Umur
                                </label>

                                <input type="number"
                                       name="umur_tanggungan[]"
                                       class="form-control"
                                       readonly
                                       placeholder="Auto"
                                       value="<?= !empty($dependent['tarikh_lahir']) ? (new DateTime($dependent['tarikh_lahir']))->diff(new DateTime())->y : '' ?>">

                            </div>

                            <div class="col-md-6">

                                <label class="form-label">
                                    Status Tanggungan
                                </label>

                                <select name="status_tanggungan[]"
                                        class="form-select">

                                    <option value="">-- Pilih Status --</option>

                                    <option value="Ditanggung" <?= ($dependent['status_tanggungan'] ?? '') === 'Ditanggung' ? 'selected' : '' ?>>Ditanggung</option>

                                    <option value="Tidak Ditanggung" <?= ($dependent['status_tanggungan'] ?? '') === 'Tidak Ditanggung' ? 'selected' : '' ?>>Tidak Ditanggung</option>

                                </select>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="dependent-item border rounded p-3 mb-3">

                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <h6 class="fw-semibold mb-0">
                            Rekod Tanggungan
                        </h6>

                        <button type="button"
                                class="btn btn-sm btn-outline-danger removeDependent">
                            <i class="bi bi-trash"></i>
                            Buang
                        </button>

                    </div>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label">Nama Tanggungan</label>
                            <input type="text" name="nama_tanggungan[]" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Hubungan</label>
                            <select name="hubungan_tanggungan[]" class="form-select">
                                <option value="">-- Pilih Hubungan --</option>
                                <option value="Anak">Anak</option>
                                <option value="Bapa">Bapa</option>
                                <option value="Ibu">Ibu</option>
                                <option value="Adik-beradik">Adik-beradik</option>
                                <option value="Lain-lain">Lain-lain</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">No. Kad Pengenalan</label>
                            <input type="text" name="no_kp_tanggungan[]" class="form-control" maxlength="12" placeholder="Contoh: 900101101234">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Tarikh Lahir</label>
                            <input type="date" name="tarikh_lahir_tanggungan[]" class="form-control">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Umur</label>
                            <input type="number" name="umur_tanggungan[]" class="form-control" readonly placeholder="Auto">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Status Tanggungan</label>
                            <select name="status_tanggungan[]" class="form-select">
                                <option value="">-- Pilih Status --</option>
                                <option value="Ditanggung">Ditanggung</option>
                                <option value="Tidak Ditanggung">Tidak Ditanggung</option>
                            </select>
                        </div>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>
            </div>




