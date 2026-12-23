
<form id="staffForm" method="POST" action="process/store.php">

    <?php
    $csrfToken = stride_csrf_token();
    ?>

    <input type="hidden" name="csrf_token"
           value="<?= stride_escape($csrfToken) ?>">

    <input type="hidden" name="staff_id" id="staff_id"
       value="<?= (int) ($staff['staff_id'] ?? 0) ?>">

    <input type="hidden"
       name="form_mode"
       id="form_mode"
       value="<?= $isEditMode ? 'edit' : ($staffId > 0 ? 'draft' : 'create') ?>"> 

    <input type="hidden" name="current_step" id="current_step" value="1">

    <div class="card shadow-sm">
        <div class="card-body">

            <div id="staffStepContent">

                <div class="staff-step-content active" data-step="1">
                    <?php require __DIR__ . '/staff_steps/basic.php'; ?>
                </div>

                <div class="staff-step-content d-none" data-step="2">
                    <?php require __DIR__ . '/staff_steps/service.php'; ?>
                </div>

                <div class="staff-step-content d-none" data-step="3">
                    <?php require __DIR__ . '/staff_steps/academic.php'; ?>
                </div>

                <div class="staff-step-content d-none" data-step="4">
                    <?php require __DIR__ . '/staff_steps/health.php'; ?>
                </div>

                <div class="staff-step-content d-none" data-step="5">
                    <?php require __DIR__ . '/staff_steps/retirement.php'; ?>
                </div>

                <div class="staff-step-content d-none" data-step="6">
                    <?php require __DIR__ . '/staff_steps/others.php'; ?>
                </div>

                <div class="staff-step-content d-none" data-step="7">
                    <?php require __DIR__ . '/staff_steps/review.php'; ?>
                </div>

            </div>

            <hr>

            <div class="d-flex justify-content-between">

                <button type="button" id="previousStep"
                        class="btn btn-outline-secondary" disabled>
                    <i class="bi bi-arrow-left"></i> Sebelumnya
                </button>

                <div>
                    <button type="button" id="nextStep"
                            class="btn btn-primary">
                        Seterusnya <i class="bi bi-arrow-right"></i>
                    </button>

                    <button type="submit" id="saveStaff"
                            class="btn btn-success d-none">
                        <i class="bi bi-check-circle"></i> Simpan Rekod
                    </button>
                </div>

            </div>

        </div>
    </div>

</form>
