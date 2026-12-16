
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

        <!-- Nama -->
        <div class="col-md-6">
            <label class="form-label">
                Nama Mengikut Kad Pengenalan <span class="text-danger">*</span>
            </label>
            <input type="text" name="full_name"
                   class="form-control" required>
        </div>

        <!-- No KP -->
        <div class="col-md-3">
            <label class="form-label">
                No. K/P Baru <span class="text-danger">*</span>
            </label>
            <input type="text" name="ic_number"
                   class="form-control" maxlength="20" required>
        </div>

        <!-- No Jabatan -->
        <div class="col-md-3">
            <label class="form-label">
                No. Jabatan <span class="text-danger">*</span>
            </label>
            <input type="text" name="no_jabatan"
                   class="form-control" maxlength="30" required>
        </div>

        <!-- Gelaran -->
        <div class="col-md-3">
            <label class="form-label">Gelaran</label>
            <select name="gelaran_id" class="form-select">
                <option value="">Pilih Gelaran</option>
                <?php foreach ($gelaranList as $item): ?>
                    <option value="<?= (int)$item['gelaran_id'] ?>">
                        <?= stride_escape($item['nama_gelaran']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Jantina -->
        <div class="col-md-3">
            <label class="form-label">
                Jantina <span class="text-danger">*</span>
            </label>
            <select name="jantina_id" class="form-select" required>
                <option value="">Pilih Jantina</option>
                <?php foreach ($jantinaList as $item): ?>
                    <option value="<?= (int)$item['id'] ?>">
                        <?= stride_escape($item['nama_jantina']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Bangsa -->
        <div class="col-md-3">
            <label class="form-label">
                Bangsa <span class="text-danger">*</span>
            </label>
            <select name="bangsa_id" class="form-select" required>
                <option value="">Pilih Bangsa</option>
                <?php foreach ($bangsaList as $item): ?>
                    <option value="<?= (int)$item['bangsa_id'] ?>">
                        <?= stride_escape($item['nama_bangsa']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Agama -->
        <div class="col-md-3">
            <label class="form-label">
                Agama <span class="text-danger">*</span>
            </label>
            <select name="agama_id" class="form-select" required>
                <option value="">Pilih Agama</option>
                <?php foreach ($agamaList as $item): ?>
                    <option value="<?= (int)$item['id'] ?>">
                        <?= stride_escape($item['nama_agama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Status Perkahwinan -->
        <div class="col-md-3">
            <label class="form-label">Status Perkahwinan</label>
            <select name="marital_status_id" class="form-select">
                <option value="">Pilih Status</option>
                <?php foreach ($statusList as $item): ?>
                    <option value="<?= (int)$item['status_perkahwinan_id'] ?>">
                        <?= stride_escape($item['nama_status']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Tarikh Lahir -->
        <div class="col-md-3">
            <label class="form-label">
                Tarikh Lahir <span class="text-danger">*</span>
            </label>
            <input type="date" name="tarikh_lahir"
                   id="tarikh_lahir" class="form-control" required>
        </div>

        <!-- Umur -->
        <div class="col-md-3">
            <label class="form-label">Umur</label>
            <input type="number" name="umur" id="umur"
                   class="form-control" readonly>
        </div>

        <!-- Umur Bersara -->
        <div class="col-md-3">
            <label class="form-label">Umur Bersara</label>
            <input type="number" name="umur_bersara"
                   class="form-control">
        </div>

        <!-- Tarikh Bersara -->
        <div class="col-md-3">
            <label class="form-label">Tarikh Bersara / Kontrak</label>
            <input type="date" name="tarikh_bersara"
                   class="form-control">
        </div>

        <!-- Tahun Bersara -->
        <div class="col-md-3">
            <label class="form-label">Tahun Bersara</label>
            <input type="number" name="tahun_bersara"
                   class="form-control" min="1900" max="2200">
        </div>


        <!-- Pembahagi Maklumat Peribadi -->
        <div class="col-12">
            <hr class="my-3">
            <h6 class="fw-bold mb-3">
                <i class="bi bi-house-door me-2"></i>
                Maklumat Peribadi
            </h6>
        </div>

        <!-- Alamat -->
        <div class="col-12">
            <label class="form-label">Alamat</label>
            <textarea name="address"
                    class="form-control"
                    rows="3"
                    placeholder="Masukkan alamat tempat tinggal"></textarea>
        </div>

        <!-- Bandar -->
        <div class="col-md-6">
            <label class="form-label">Bandar</label>
            <input type="text"
                name="city"
                class="form-control"
                placeholder="Masukkan bandar">
        </div>

        <!-- Negeri -->
        <div class="col-md-6">
            <label class="form-label">Negeri</label>
            <input type="text"
                name="state"
                class="form-control"
                placeholder="Masukkan negeri">
        </div>

        <!-- Poskod -->
        <div class="col-md-6">
            <label class="form-label">Poskod</label>
            <input type="text"
                name="postcode"
                class="form-control"
                maxlength="10"
                placeholder="Contoh: 43000">
        </div>

        <!-- No Telefon -->
        <div class="col-md-6">
            <label class="form-label">No. Telefon</label>
            <input type="text"
                name="phone_number"
                class="form-control"
                placeholder="Contoh: 0123456789">
        </div>


    </div>
</div>
