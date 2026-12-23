
<?php
// Ambil data daripada master table
$gelaranList = $pdo->query("
    SELECT gelaran_id, nama_gelaran
    FROM gelaran
    ORDER BY nama_gelaran ASC
")->fetchAll();

$jantinaList = $pdo->query("
    SELECT id, nama_jantina
    FROM jantina
    ORDER BY nama_jantina ASC
")->fetchAll();

$bangsaList = $pdo->query("
    SELECT bangsa_id, nama_bangsa
    FROM bangsa
    ORDER BY nama_bangsa ASC
")->fetchAll();

$agamaList = $pdo->query("
    SELECT id, nama_agama
    FROM agama
    ORDER BY nama_agama ASC
")->fetchAll();

$statusList = $pdo->query("
    SELECT status_perkahwinan_id, nama_status
    FROM status_perkahwinan
    ORDER BY nama_status ASC
")->fetchAll();
?>

<div class="staff-section">

    <h5 class="fw-bold mb-4">
        <i class="bi bi-person-circle me-2"></i>
        Maklumat Asas
    </h5>

    <div class="row g-3">

        <!-- A. Maklumat Identiti -->
        <div class="col-12">
            <h6 class="fw-bold mb-2">A. Maklumat Identiti</h6>
            <hr class="mt-0">
        </div>

        <div class="col-md-6">
            <label class="form-label">
                Nama Mengikut Kad Pengenalan <span class="text-danger">*</span>
            </label>
            <input type="text" name="full_name" id="full_name" value="<?= stride_escape($staff['full_name'] ?? '') ?>"
                   class="form-control" required>
        </div>

        <div class="col-md-3">
            <label class="form-label">
                No. K/P Baru <span class="text-danger">*</span>
            </label>
            <input type="text" name="ic_number"
                   class="form-control"  value="<?= stride_escape($staff['ic_number'] ?? '') ?>" maxlength="20" required>
        </div>

        <div class="col-md-3">
            <label class="form-label">
                No. Jabatan <span class="text-danger">*</span>
            </label>
            <input type="text" name="no_jabatan" value="<?= stride_escape($staff['no_jabatan'] ?? '') ?>"
                   class="form-control" maxlength="30" required>
        </div>

        <!-- <div class="col-md-3">
            <label class="form-label">Gelaran</label>
            <select name="gelaran_id" class="form-select">
                <option value="">Pilih Gelaran</option>
                <?php foreach ($gelaranList as $item): ?>
                    <option value="<?= (int)$item['gelaran_id'] ?>">
                        <?= stride_escape($item['nama_gelaran']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div> -->


        <!-- Gelaran -->
        <div class="col-md-6">
            <label class="form-label">
                Gelaran
                <small class="text-muted">(Boleh pilih lebih daripada satu)</small>
            </label>

            <div class="border rounded p-3">
                <div class="row g-2">
                    <?php
                        $selectedGelaranIds = array_map('intval', $selectedGelaranIds ?? []);
                        ?>
                    <?php foreach ($gelaranList as $item): ?>
                        <div class="col-md-4 col-6">
                            <div class="form-check">
                                <input
                                    type="checkbox"
                                    class="form-check-input"
                                    name="gelaran_ids[]"
                                    id="gelaran_<?= (int)$item['gelaran_id'] ?>"
                                    value="<?= (int) $item['gelaran_id'] ?>"
       <?= in_array((int) $item['gelaran_id'], $selectedGelaranIds, true) ? 'checked' : '' ?>
                                >

                                <label
                                    class="form-check-label"
                                    for="gelaran_<?= (int)$item['gelaran_id'] ?>"
                                >
                                    <?= stride_escape($item['nama_gelaran']) ?>
                                </label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>



        <!-- B. Maklumat Peribadi -->
        <div class="col-12 mt-4">
            <h6 class="fw-bold mb-2">B. Maklumat Peribadi</h6>
            <hr class="mt-0">
        </div>

        <div class="col-md-3">
            <label class="form-label">
                Jantina <span class="text-danger">*</span>
            </label>
            <select name="jantina_id" class="form-select" required>
                <option value="">Pilih Jantina</option>
                <?php foreach ($jantinaList as $item): ?>
                    <option value="<?= (int) $item['id'] ?>"
                        <?= (int) ($staff['jantina_id'] ?? 0) === (int) $item['id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['nama_jantina']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">
                Bangsa <span class="text-danger">*</span>
            </label>
            <select name="bangsa_id" class="form-select" required>
                <option value="">Pilih Bangsa</option>
                <?php foreach ($bangsaList as $item): ?>
                    <option value="<?= (int) $item['bangsa_id'] ?>"
                        <?= (int) ($staff['bangsa_id'] ?? 0) === (int) $item['bangsa_id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['nama_bangsa']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">
                Agama <span class="text-danger">*</span>
            </label>
            <select name="agama_id" class="form-select" required>
                <option value="">Pilih Agama</option>
                <?php foreach ($agamaList as $item): ?>
                    <option value="<?= (int) $item['id'] ?>"
                        <?= (int) ($staff['agama_id'] ?? 0) === (int) $item['id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['nama_agama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">Status Perkahwinan</label>
            <select name="marital_status_id" class="form-select">
                <option value="">Pilih Status</option>
                <?php foreach ($statusList as $item): ?>
                    <option value="<?= (int) $item['status_perkahwinan_id'] ?>"
                        <?= (int) ($staff['marital_status_id'] ?? 0) === (int) $item['status_perkahwinan_id'] ? 'selected' : '' ?>>
                        <?= stride_escape($item['nama_status']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">
                Tarikh Lahir <span class="text-danger">*</span>
            </label>
            <input type="date"
            name="tarikh_lahir"
            id="tarikh_lahir"
            class="form-control"
            value="<?= stride_escape($staff['tarikh_lahir'] ?? '') ?>">
        </div>

        <div class="col-md-3">
            <label class="form-label">Umur</label>
            <input type="number"
                name="umur"
                id="umur"
                class="form-control"
                readonly>
        </div>


        <!-- C. Maklumat Perhubungan -->
        <div class="col-12 mt-4">
            <h6 class="fw-bold mb-2">C. Maklumat Perhubungan</h6>
            <hr class="mt-0">
        </div>

        <div class="col-md-6">
            <label class="form-label">
                No. Telefon <span class="text-danger">*</span>
            </label>
            <input type="tel" name="phone_number" value="<?= stride_escape($staff['phone_number'] ?? '') ?>"
                   class="form-control" required>
        </div>

        <div class="col-md-6">
            <label class="form-label">
                E-mel <span class="text-danger">*</span>
            </label>
            <input type="email" name="email"
                   class="form-control" value="<?= stride_escape($staff['email'] ?? '') ?>" required>
        </div>

        <div class="col-12">
            <label class="form-label">
                Alamat <span class="text-danger">*</span>
            </label>
            <textarea name="address" class="form-control" id="address"
                      rows="3" required
                      placeholder="Masukkan alamat tempat tinggal"><?= stride_escape($staff['address'] ?? '') ?></textarea>
        </div>

        <div class="col-md-4">
            <label class="form-label">
                Poskod <span class="text-danger">*</span>
            </label>
            <input type="text" name="postcode" id="postcode"
                   class="form-control" maxlength="10" value="<?= stride_escape($staff['postcode'] ?? '') ?>" required>
        </div>

        <div class="col-md-4">
            <label class="form-label">
                Bandar <span class="text-danger">*</span>
            </label>
            <input type="text" name="city" id="city"
                   class="form-control" value="<?= stride_escape($staff['city'] ?? '') ?>" required>
        </div>

        <div class="col-md-4">
            <label class="form-label">
                Negeri <span class="text-danger">*</span>
            </label>
            <input type="text" name="state" id="state"
                   class="form-control"  value="<?= stride_escape($staff['state'] ?? '') ?>" required>
        </div>

    </div>
</div>
