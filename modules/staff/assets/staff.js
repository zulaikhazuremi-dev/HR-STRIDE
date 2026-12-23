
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

        // Kira umur apabila halaman dibuka
        tarikhLahir.dispatchEvent(new Event('change'));

    }


     
    // =====================================
    // 2. STEPPER NAVIGATION + AUTO SAVE
    // =====================================

    let currentStep = 1;
    const totalSteps = 7;

    const nextButton = document.getElementById('nextStep');
    const previousButton = document.getElementById('previousStep');
    const saveButton = document.getElementById('saveStaff');

    const staffForm = document.getElementById('staffForm');
    const staffIdInput = document.getElementById('staff_id');
    const currentStepInput = document.getElementById('current_step');

    let isSaving = false;

    function showStep(step) {
        currentStep = step;
        currentStepInput.value = step;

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


    // Fungsi untuk kembali ke step tertentu dari halaman Semakan
    window.goToStep = function (step) {
        showStep(step);
    }; 






    function validateCurrentStep() {
        const activeContent = document.querySelector(
            `.staff-step-content[data-step="${currentStep}"]`
        );

        if (!activeContent) return false;

        const fields = activeContent.querySelectorAll(
            'input, select, textarea'
        );

        for (const field of fields) {
            if (!field.checkValidity()) {
                field.reportValidity();
                field.focus();
                return false;
            }
        }

        return true;
    }

    async function saveFirstStep() {
        if (isSaving || !validateCurrentStep()) return false;

        isSaving = true;
        nextButton.disabled = true;
        nextButton.innerHTML = 'Menyimpan...';

        try {
            const formData = new FormData(staffForm);

            console.log('Semakan FormData:');

            [
                'phone_number',
                'email',
                'address',
                'postcode',
                'city',
                'state'
            ].forEach(function (field) {
                console.log(
                    field,
                    formData.has(field),
                    formData.get(field) ? 'ADA DATA' : 'KOSONG'
                );
            });

            const response = await fetch(staffForm.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Gagal menyimpan rekod.');
            }

            staffIdInput.value = result.staff_id;
            const formModeInput = document.getElementById('form_mode');

            if (formModeInput && formModeInput.value === 'create') {
                formModeInput.value = 'draft';
            }
            alert(result.message);
            showStep(2);

            return true;

        } catch (error) {
            alert(error.message);
            return false;

        } finally {
            isSaving = false;
            nextButton.disabled = false;
            nextButton.innerHTML =
                'Seterusnya <i class="bi bi-arrow-right"></i>';
        }
    }


async function saveServiceStep() {

    if (isSaving || !validateCurrentStep()) {
        return false;
    }

    isSaving = true;
    nextButton.disabled = true;
    nextButton.innerHTML = 'Menyimpan...';

    try {
        const formData = new FormData(staffForm);

        const response = await fetch('process/service_process.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || 'Gagal menyimpan maklumat perkhidmatan.'
            );
        }

        staffIdInput.value = result.staff_id;

        alert(result.message);

        return true;

    } catch (error) {
        console.error(error);
        alert(error.message);

        return false;

    } finally {
        isSaving = false;
        nextButton.disabled = false;
        nextButton.innerHTML =
            'Seterusnya <i class="bi bi-arrow-right"></i>';
    }
}



// =====================================
// SIMPAN STEPPER 3 - AKADEMIK
// =====================================

async function saveAcademicStep() {

    if (isSaving || !validateCurrentStep()) {
        return false;
    }

    isSaving = true;
    nextButton.disabled = true;
    nextButton.innerHTML = 'Menyimpan...';

    try {

        const formData = new FormData(staffForm);

        const response = await fetch('process/academic_process.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || 'Gagal menyimpan maklumat akademik.'
            );
        }

        staffIdInput.value = result.staff_id;

        alert(
            result.message +
            '\nJumlah rekod akademik: ' + result.total_records
        );

        return true;

    } catch (error) {

        console.error(error);
        alert(error.message);

        return false;

    } finally {

        isSaving = false;
        nextButton.disabled = false;
        nextButton.innerHTML =
            'Seterusnya <i class="bi bi-arrow-right"></i>';

    }
}



// =====================================
// SIMPAN STEPPER 4 - KESIHATAN
// =====================================

async function saveHealthStep() {

    if (isSaving || !validateCurrentStep()) {
        return false;
    }

    isSaving = true;
    nextButton.disabled = true;
    nextButton.innerHTML = 'Menyimpan...';

    try {

        const formData = new FormData(staffForm);

        const response = await fetch('process/health_process.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || 'Gagal menyimpan maklumat kesihatan.'
            );
        }

        staffIdInput.value = result.staff_id;

        alert(
            result.message +
            '\nJumlah penyakit: ' + result.total_diseases +
            '\nJumlah ahli keluarga: ' + result.total_family
        );

        return true;

    } catch (error) {

        console.error(error);
        alert(error.message);

        return false;

    } finally {

        isSaving = false;
        nextButton.disabled = false;
        nextButton.innerHTML =
            'Seterusnya <i class="bi bi-arrow-right"></i>';

    }
}







// =====================================
// SIMPAN STEPPER 5 - PERSARAAN
// =====================================

async function saveRetirementStep() {

    if (isSaving || !validateCurrentStep()) {
        return false;
    }

    isSaving = true;
    nextButton.disabled = true;
    nextButton.innerHTML = 'Menyimpan...';

    try {

        const formData = new FormData(staffForm);

        const response = await fetch('process/retirement_process.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || 'Gagal menyimpan maklumat persaraan.'
            );
        }

        staffIdInput.value = result.staff_id;

        alert(result.message);

        return true;

    } catch (error) {

        console.error(error);
        alert(error.message);

        return false;

    } finally {

        isSaving = false;
        nextButton.disabled = false;
        nextButton.innerHTML =
            'Seterusnya <i class="bi bi-arrow-right"></i>';

    }
}



// =====================================
// SIMPAN STEPPER 5 - LAIN-LAIN
// =====================================

async function saveOthersStep() {

    if (isSaving || !validateCurrentStep()) {
        return false;
    }

    isSaving = true;
    nextButton.disabled = true;
    nextButton.innerHTML = 'Menyimpan...';

    try {

        const formData = new FormData(staffForm);

        const response = await fetch('process/others_process.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || 'Gagal menyimpan maklumat lain-lain.'
            );
        }

        staffIdInput.value = result.staff_id;

        alert(
            result.message +
            '\nJumlah anugerah: ' + result.total_awards +
            '\nJumlah tanggungan: ' + result.total_dependents
        );

        return true;

    } catch (error) {

        console.error(error);
        alert(error.message);

        return false;

    } finally {

        isSaving = false;
        nextButton.disabled = false;
        nextButton.innerHTML =
            'Seterusnya <i class="bi bi-arrow-right"></i>';

    }
}













    
    nextButton.addEventListener('click', async function () {

        
            if (currentStep === 1) {

                await saveFirstStep();

            } else if (currentStep === 2) {

                const saved = await saveServiceStep();

                if (saved) showStep(3);

            } else if (currentStep === 3) {

                const saved = await saveAcademicStep();

                if (saved) showStep(4);

            } else if (currentStep === 4) {

                const saved = await saveHealthStep();

                if (saved) showStep(5);

            } else if (currentStep === 5) {

                const saved = await saveRetirementStep();

                if (saved) showStep(6);

            } else if (currentStep === 6) {

                const saved = await saveOthersStep();

                if (saved) showStep(7);

            }

    });




        // =====================================
        // SIMPAN AKHIR - STEP 6
        // =====================================

        saveButton.addEventListener('click', async function (event) {

            event.preventDefault();

            if (isSaving || !staffIdInput.value) {
                if (!staffIdInput.value) {
                    alert('Staff ID tidak dijumpai. Sila semak semula rekod.');
                }
                return;
            }

            const confirmed = confirm(
                'Adakah anda pasti semua maklumat pegawai telah disemak dan ingin menyimpan rekod ini?'
            );

            if (!confirmed) {
                return;
            }

            isSaving = true;
            saveButton.disabled = true;
            saveButton.innerHTML =
                '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';

            try {

                const formData = new FormData(staffForm);

                const response = await fetch('process/finalize.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(
                        result.message || 'Gagal menyimpan rekod pegawai.'
                    );
                }

                alert(result.message);

                window.location.href = 'index.php';

            } catch (error) {

                console.error(error);
                alert(error.message);

            } finally {

                isSaving = false;
                saveButton.disabled = false;
                saveButton.innerHTML =
                    '<i class="bi bi-check-circle me-1"></i> Simpan';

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

    // =====================================
    // 4. STATUS GRED - HAKIKI / MEMANGKU
    // =====================================

    const statusGred = document.getElementById('status_gred_id');
    const gredPemangkuContainer = document.getElementById('gredPemangkuContainer');
    const gredPemangkuSelect = gredPemangkuContainer?.querySelector('select');

    if (statusGred && gredPemangkuContainer) {

        function toggleGredPemangku() {

            const selectedText = statusGred.options[
                statusGred.selectedIndex
            ].text.trim().toLowerCase();

            const isMemangku = selectedText === 'memangku';

            gredPemangkuContainer.hidden = !isMemangku;

            if (!isMemangku && gredPemangkuSelect) {
                gredPemangkuSelect.value = '';
            }
        }

        statusGred.addEventListener('change', toggleGredPemangku);

        toggleGredPemangku();
    }



    // =====================================
    // 5. PENGIRAAN TARIKH PERSARAAN
    // =====================================

    const dobInput = document.getElementById('tarikh_lahir');
    const ageInput = document.getElementById('umur_bersara');
    const retirementInput = document.getElementById('tarikh_bersara');
    const yearInput = document.getElementById('tahun_bersara');

    function calculateRetirementDate() {
        if (!dobInput || !ageInput || !retirementInput || !yearInput) {
            return;
        }

        const dob = dobInput.value;
        const retirementAge = parseInt(ageInput.value, 10);

        if (!dob || !retirementAge || retirementAge <= 0) {
            retirementInput.value = '';
            yearInput.value = '';
            return;
        }

        const [year, month, day] = dob.split('-').map(Number);

        const targetYear = year + retirementAge;

        // Mengendalikan tarikh lahir 29 Februari
        const lastDay = new Date(targetYear, month, 0).getDate();
        const targetDay = Math.min(day, lastDay);

        const retirementDate =
            `${targetYear}-${String(month).padStart(2, '0')}-${String(targetDay).padStart(2, '0')}`;

        retirementInput.value = retirementDate;
        yearInput.value = targetYear;
    }

    if (dobInput) {
        dobInput.addEventListener('change', calculateRetirementDate);
    }

    if (ageInput) {
        ageInput.addEventListener('change', calculateRetirementDate);
    }

    calculateRetirementDate();


    
    // =====================================
    // 6. STEPPER 4 - STATUS KESIHATAN
    // =====================================

    const statusKesihatan = document.getElementById('statusKesihatan');
    const diseaseSection = document.getElementById('diseaseSection');
    const diseaseContainer = document.getElementById('diseaseContainer');
    const addDiseaseButton = document.getElementById('addDisease');

    if (
        statusKesihatan &&
        diseaseSection &&
        diseaseContainer &&
        addDiseaseButton
    ) {

        // PAPAR / SEMBUNYIKAN SENARAI PENYAKIT
        function toggleDiseaseSection(clearData = false) {

            const hasDisease = statusKesihatan.value === 'Ya';

            diseaseSection.style.display = hasDisease ? '' : 'none';

            diseaseContainer.querySelectorAll('input').forEach(function (input) {

                input.disabled = !hasDisease;

                if (!hasDisease && clearData) {
                    input.value = '';
                }

            });

        }

        // Apabila pengguna menukar pilihan
        statusKesihatan.addEventListener('change', function () {
            toggleDiseaseSection(true);
        });

        // Semasa halaman dibuka, kekalkan data sedia ada
        toggleDiseaseSection(false);


        // TAMBAH PENYAKIT
        addDiseaseButton.addEventListener('click', function () {

            const firstDisease = diseaseContainer.querySelector('.disease-item');

            if (!firstDisease) return;

            const newDisease = firstDisease.cloneNode(true);

            const input = newDisease.querySelector('input');

            if (input) {
                input.value = '';
                input.disabled = false;
            }

            diseaseContainer.appendChild(newDisease);

            updateDiseaseButtons();

        });


        // KAWAL BUTANG BUANG PENYAKIT
        
        // KAWAL BUTANG BUANG PENYAKIT
        diseaseContainer.addEventListener('click', function (event) {

            const removeButton = event.target.closest('.removeDisease');

            if (!removeButton) return;

            const record = removeButton.closest('.disease-item');

            if (record) {
                record.remove();
                updateDiseaseButtons();
            }

        });



        
            function updateDiseaseButtons() {

                const records = diseaseContainer.querySelectorAll('.disease-item');

                records.forEach(function (record) {

                    const removeButton = record.querySelector('.removeDisease');

                    if (removeButton) {
                        removeButton.disabled = false;
                    }

                });

            }


        updateDiseaseButtons();

    }
    
    // =====================================
    // 7. STEPPER 4 - AHLI KELUARGA SAKIT
    // =====================================

    const familyHealthContainer = document.getElementById('familyHealthContainer');
    const addFamilyHealthButton = document.getElementById('addFamilyHealth');
    const totalFamilyHealth = document.getElementById('totalFamilyHealth');

    if (
        familyHealthContainer &&
        addFamilyHealthButton &&
        totalFamilyHealth
    ) {

        // KEMAS KINI NOMBOR, INDEX DAN JUMLAH REKOD
        function updateFamilyHealthRecords() {

            const records = familyHealthContainer.querySelectorAll(
                '.family-health-item'
            );

            let totalFilled = 0;

            records.forEach(function (record, index) {

                const title = record.querySelector('.family-title');

                if (title) {
                    title.textContent = 'Ahli Keluarga ' + (index + 1);
                }

                // Pastikan setiap rekod mempunyai index berbeza
                record.querySelectorAll('[name]').forEach(function (field) {

                    field.name = field.name.replace(
                        /family_health\[\d+\]/,
                        'family_health[' + index + ']'
                    );

                });

                // Kira rekod yang mempunyai maklumat
                const fields = record.querySelectorAll('select, input');

                const hasData = Array.from(fields).some(function (field) {
                    return field.value.trim() !== '';
                });

                if (hasData) {
                    totalFilled++;
                }

                // Butang buang tidak aktif jika hanya satu rekod
                const removeButton = record.querySelector(
                    '.removeFamilyHealth'
                );

                if (removeButton) {
                    removeButton.disabled = records.length === 1;
                }

            });

            totalFamilyHealth.value = totalFilled;
        }


        // TAMBAH AHLI KELUARGA
        addFamilyHealthButton.addEventListener('click', function () {

            const firstRecord = familyHealthContainer.querySelector(
                '.family-health-item'
            );

            if (!firstRecord) return;

            const newRecord = firstRecord.cloneNode(true);

            // Kosongkan semua input dan dropdown
            newRecord.querySelectorAll('input, select').forEach(function (field) {
                field.value = '';
            });

            familyHealthContainer.appendChild(newRecord);

            updateFamilyHealthRecords();

        });


        // EVENT BUANG REKOD (UNTUK SEMUA REKOD)
        familyHealthContainer.addEventListener('click', function (event) {

            const removeButton = event.target.closest('.removeFamilyHealth');

            if (!removeButton) return;

            const records = familyHealthContainer.querySelectorAll(
                '.family-health-item'
            );

            if (records.length <= 1) return;

            const record = removeButton.closest('.family-health-item');

            if (record) {
                record.remove();
                updateFamilyHealthRecords();
            }

        });


        // KEMAS KINI JUMLAH APABILA INPUT BERUBAH
        familyHealthContainer.addEventListener('input', function () {
            updateFamilyHealthRecords();
        });

        familyHealthContainer.addEventListener('change', function () {
            updateFamilyHealthRecords();
        });


        // KIRA SEMASA HALAMAN DIBUKA
        updateFamilyHealthRecords();

    }






    // =====================================
    // 8. STEPPER 5 - ANUGERAH DAN PENGIKTIRAFAN
    // =====================================

    const awardContainer = document.getElementById('awardContainer');
    const addAwardButton = document.getElementById('addAward');

    if (awardContainer && addAwardButton) {

        // KEMAS KINI NOMBOR REKOD
        function updateAwardRecords() {

            const records = awardContainer.querySelectorAll('.award-item');

            records.forEach(function (record, index) {

                const heading = record.querySelector('h6');

                if (heading) {
                    heading.textContent = 'Rekod Anugerah ' + (index + 1);
                }

            });

        }


        // TAMBAH ANUGERAH
        addAwardButton.addEventListener('click', function () {

            const firstRecord = awardContainer.querySelector('.award-item');

            if (!firstRecord) return;

            const newRecord = firstRecord.cloneNode(true);

            // Kosongkan semua input dan textarea
            newRecord.querySelectorAll('input, textarea, select').forEach(function (field) {
                field.value = '';
            });

            awardContainer.appendChild(newRecord);

            updateAwardRecords();

        });

    }


        // BUANG ANUGERAH
            awardContainer.addEventListener('click', function (event) {

                const removeButton = event.target.closest('.removeAward');

                if (!removeButton) return;

                const record = removeButton.closest('.award-item');

                if (!record) return;

                const records = awardContainer.querySelectorAll('.award-item');

                if (records.length === 1) {

                    // Jika tinggal satu rekod, kosongkan sahaja
                    record.querySelectorAll('input, textarea, select').forEach(function (field) {
                        field.value = '';
                    });

                } else {

                    // Jika lebih daripada satu, buang rekod
                    record.remove();

                }

                updateAwardRecords();

            });





    // =====================================
    // 9. STEPPER 5 - MAKLUMAT TANGGUNGAN
    // =====================================

    const dependentContainer = document.getElementById('dependentContainer');
    const addDependentButton = document.getElementById('addDependent');

    if (dependentContainer && addDependentButton) {

        // KEMAS KINI NOMBOR REKOD
        function updateDependentRecords() {

            const records = dependentContainer.querySelectorAll('.dependent-item');

            records.forEach(function (record, index) {

                const heading = record.querySelector('h6');

                if (heading) {
                    heading.textContent = 'Rekod Tanggungan ' + (index + 1);
                }

            });

        }


        // KIRA UMUR TANGGUNGAN
        function calculateDependentAge(record) {

            const dobInput = record.querySelector(
                'input[name="tarikh_lahir_tanggungan[]"]'
            );

            const ageInput = record.querySelector(
                'input[name="umur_tanggungan[]"]'
            );

            if (!dobInput || !ageInput) return;

            if (!dobInput.value) {
                ageInput.value = '';
                return;
            }

            const birthDate = new Date(dobInput.value + 'T00:00:00');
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

            ageInput.value = age >= 0 ? age : '';

        }


        // TAMBAH TANGGUNGAN
        addDependentButton.addEventListener('click', function () {

            const firstRecord = dependentContainer.querySelector('.dependent-item');

            if (!firstRecord) return;

            const newRecord = firstRecord.cloneNode(true);

            // Kosongkan semua input dan dropdown
            newRecord.querySelectorAll('input, select').forEach(function (field) {
                field.value = '';
            });

            dependentContainer.appendChild(newRecord);

            updateDependentRecords();

        });


        // BUANG TANGGUNGAN
        dependentContainer.addEventListener('click', function (event) {

            const removeButton = event.target.closest('.removeDependent');

            if (!removeButton) return;

            const record = removeButton.closest('.dependent-item');

            if (!record) return;

            const records = dependentContainer.querySelectorAll('.dependent-item');

            if (records.length === 1) {

                // Jika tinggal satu rekod, kosongkan sahaja
                record.querySelectorAll('input, select').forEach(function (field) {
                    field.value = '';
                });

            } else {

                // Jika lebih daripada satu, buang rekod
                record.remove();

            }

            updateDependentRecords();

        });


        // KIRA UMUR APABILA TARIKH LAHIR BERUBAH
        dependentContainer.addEventListener('change', function (event) {

            if (event.target.matches(
                'input[name="tarikh_lahir_tanggungan[]"]'
            )) {

                const record = event.target.closest('.dependent-item');

                if (record) {
                    calculateDependentAge(record);
                }

            }

        });


        // KEMAS KINI SEMASA HALAMAN DIBUKA
        updateDependentRecords();

        dependentContainer.querySelectorAll('.dependent-item').forEach(function (record) {
            calculateDependentAge(record);
        });

    }





});






