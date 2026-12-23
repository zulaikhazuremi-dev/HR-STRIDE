<?php
// MASTER DATA - JENIS REKOD PERSARAAN
$jenisRekodPersaraanList = $pdo->query("
    SELECT jenis_rekod_id, nama_jenis_rekod
    FROM jenis_rekod_persaraan
    WHERE status_aktif = 1
    ORDER BY nama_jenis_rekod ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Rekod persaraan pegawai
$staffIdForRetirement = (int)($staff['staff_id'] ?? 0);

$stmtRetirement = $pdo->prepare("
    SELECT *
    FROM staff_retirement
    WHERE staff_id = :staff_id
    LIMIT 1
");

$stmtRetirement->execute([
    ':staff_id' => $staffIdForRetirement
]);

$staffRetirement = $stmtRetirement->fetch(PDO::FETCH_ASSOC) ?: [];
?>




<!-- MAKLUMAT PERSARAAN -->
        <div class="col-12 mt-4" id="maklumatPersaraanContainer">
            <hr>

            <h5 class="fw-bold mb-3">
                <i class="bi bi-calendar-check me-2"></i>
                Maklumat Persaraan
            </h5>

            <div class="row g-3">


                <div class="col-md-4">
                    <label class="form-label">Jenis Rekod Persaraan</label>

                    <select name="jenis_rekod_id" id="jenis_rekod_id" class="form-select">
                        <option value="">Pilih Jenis Rekod</option>

                        <?php foreach ($jenisRekodPersaraanList as $item): ?>
                            <option value="<?= (int)$item['jenis_rekod_id'] ?>"
                                <?= (int)($staffRetirement['jenis_rekod_id'] ?? 0) === (int)$item['jenis_rekod_id'] ? 'selected' : '' ?>>
                                <?= stride_escape($item['nama_jenis_rekod']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Umur Bersara</label>
                    <select name="umur_bersara" id="umur_bersara" class="form-select">
                        <option value="">Pilih Umur</option>
                        <?php foreach ([55, 56, 58, 60, 62, 65] as $umur): ?>
                            <option value="<?= $umur ?>"
                                <?= (int)($staffRetirement['umur_bersara'] ?? 0) === $umur ? 'selected' : '' ?>>
                                <?= $umur ?> Tahun
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Tarikh Bersara</label>
                    <input type="date"
                        name="tarikh_bersara"
                        id="tarikh_bersara"
                        class="form-control"
                        value="<?= stride_escape($staffRetirement['tarikh_bersara'] ?? '') ?>"
                        readonly>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Tahun Bersara</label>
                    <input type="text"
                        id="tahun_bersara"
                        class="form-control"
                        value="<?= !empty($staffRetirement['tarikh_bersara']) ? date('Y', strtotime($staffRetirement['tarikh_bersara'])) : '' ?>"
                        readonly>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Tarikh Bersara Kontrak</label>
                    <input type="date"
                        name="tarikh_bersara_kontrak"
                        class="form-control"
                        value="<?= stride_escape($staffRetirement['tarikh_bersara_kontrak'] ?? '') ?>">
                </div>

                <!-- Jenis Bersara -->
                <div class="col-md-4">
                    <label class="form-label">Jenis Bersara</label>
                    <select name="jenis_bersara" class="form-select">
                        <option value="">Pilih Jenis Bersara</option>
                        <option value="Wajib" <?= ($staffRetirement['jenis_bersara'] ?? '') === 'Wajib' ? 'selected' : '' ?>>Wajib</option>
                        <option value="Pilihan" <?= ($staffRetirement['jenis_bersara'] ?? '') === 'Pilihan' ? 'selected' : '' ?>>Pilihan</option>
                        <option value="Atas Sebab Kesihatan" <?= ($staffRetirement['jenis_bersara'] ?? '') === 'Atas Sebab Kesihatan' ? 'selected' : '' ?>>Atas Sebab Kesihatan</option>
                        <option value="Lain-lain" <?= ($staffRetirement['jenis_bersara'] ?? '') === 'Lain-lain' ? 'selected' : '' ?>>Lain-lain</option>
                    </select>
                </div>

                <!-- Status Pemantauan -->
                <div class="col-md-4">
                    <label class="form-label">Status Pemantauan</label>
                    <select name="status_pemantauan" class="form-select">
                        <option value="">Pilih Status</option>
                        <option value="Belum" <?= ($staffRetirement['status_pemantauan'] ?? '') === 'Belum' ? 'selected' : '' ?>>Belum</option>
                        <option value="Dalam Pemantauan" <?= ($staffRetirement['status_pemantauan'] ?? '') === 'Dalam Pemantauan' ? 'selected' : '' ?>>Dalam Pemantauan</option>
                        <option value="Selesai" <?= ($staffRetirement['status_pemantauan'] ?? '') === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                    </select>
                </div>

                <!-- Catatan -->
                <div class="col-12">
                    <label class="form-label">Catatan</label>
                    <textarea name="catatan" class="form-control" rows="3"><?= stride_escape($staffRetirement['catatan'] ?? '') ?></textarea>
                </div>




            </div>
        </div>