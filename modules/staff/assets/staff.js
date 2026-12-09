
document.addEventListener('DOMContentLoaded', function () {

    // =====================================
    // 1. PENGIRAAN UMUR AUTOMATIK
    // =====================================

    const tarikhLahir = document.getElementById('tarikh_lahir');
    const umur = document.getElementById('umur');

    if (tarikhLahir && umur) {

        tarikhLahir.addEventListener('change', function () {

            if (!this.value) {
                umur.value = '';
                return;
            }

            const birthDate = new Date(this.value + 'T00:00:00');
            const today = new Date();

            let age = today.getFullYear() - birthDate.getFullYear();

            const monthDifference = today.getMonth() - birthDate.getMonth();

            if (
                monthDifference < 0 ||
                (monthDifference === 0 &&
                 today.getDate() < birthDate.getDate())
            ) {
                age--;
            }

            umur.value = age >= 0 ? age : '';
        });
    }


    // =====================================
    // 2. STEPPER NAVIGATION
    // =====================================

    let currentStep = 1;
    const totalSteps = 6;

    const nextButton = document.getElementById('nextStep');
    const previousButton = document.getElementById('previousStep');
    const saveButton = document.getElementById('saveStaff');

    function showStep(step) {

        currentStep = step;

        document.querySelectorAll('.staff-step-content').forEach(function (content) {
            content.classList.add('d-none');
            content.classList.remove('active');
        });

        const activeContent = document.querySelector(
            `.staff-step-content[data-step="${step}"]`
        );

        if (activeContent) {
            activeContent.classList.remove('d-none');
            activeContent.classList.add('active');
        }

        document.querySelectorAll('.staff-step').forEach(function (item) {

            const itemStep = Number(item.dataset.step);

            item.classList.remove('active', 'completed');

            if (itemStep === step) {
                item.classList.add('active');
            } else if (itemStep < step) {
                item.classList.add('completed');
            }
        });

        previousButton.disabled = step === 1;

        if (step === totalSteps) {
            nextButton.classList.add('d-none');
            saveButton.classList.remove('d-none');
        } else {
            nextButton.classList.remove('d-none');
            saveButton.classList.add('d-none');
        }
    }

    nextButton.addEventListener('click', function () {
        if (currentStep < totalSteps) {
            showStep(currentStep + 1);
        }
    });

    previousButton.addEventListener('click', function () {
        if (currentStep > 1) {
            showStep(currentStep - 1);
        }
    });

    showStep(1);


    // =====================================
    // 3. TAMBAH / BUANG REKOD AKADEMIK
    // =====================================

    const academicContainer = document.getElementById('academicContainer');
    const addAcademicButton = document.getElementById('addAcademic');

    if (academicContainer && addAcademicButton) {

        let academicCount = 1;

        addAcademicButton.addEventListener('click', function () {

            const firstRecord = academicContainer.querySelector('.academic-item');

            if (!firstRecord) return;

            const newRecord = firstRecord.cloneNode(true);

            // Reset semua input dan dropdown
            newRecord.querySelectorAll('input, select').forEach(function (field) {
                field.value = '';
                field.removeAttribute('required');
            });

            // Tukar nombor rekod
            academicCount++;

            const heading = newRecord.querySelector('.card-header strong');
            heading.textContent = 'Rekod Akademik ' + academicCount;

            // Tukar index input kepada index baharu
            newRecord.querySelectorAll('[name]').forEach(function (field) {

                field.name = field.name.replace(
                    /academic\[\d+\]/,
                    'academic[' + (academicCount - 1) + ']'
                );
            });

            // Tambah butang buang
            const header = newRecord.querySelector('.card-header');

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'btn btn-sm btn-outline-danger';
            removeButton.innerHTML = '<i class="bi bi-trash"></i> Buang';

            removeButton.addEventListener('click', function () {
                newRecord.remove();
                renumberAcademicRecords();
            });

            header.appendChild(removeButton);

            academicContainer.appendChild(newRecord);
            renumberAcademicRecords();
        });

        // Susun semula nombor dan index input
        function renumberAcademicRecords() {

            const records = academicContainer.querySelectorAll('.academic-item');

            records.forEach(function (record, index) {

                const heading = record.querySelector('.card-header strong');

                heading.textContent = 'Rekod Akademik ' + (index + 1);

                record.querySelectorAll('[name]').forEach(function (field) {

                    field.name = field.name.replace(
                        /academic\[\d+\]/,
                        'academic[' + index + ']'
                    );
                });
            });

            academicCount = records.length;
        }
    }

});
