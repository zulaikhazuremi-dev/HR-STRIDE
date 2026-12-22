// ========================================
// 1. PENAPIS AUTOMATIK & DIALOG PADAM / NOTIFIKASI
// ========================================
document.addEventListener("DOMContentLoaded", function () {
    const filterForm = document.querySelector(".retirement-filters");
    if (filterForm) {
        const searchInput = filterForm.querySelector('input[name="search"]');
        const searchFocusKey = "retirementSearchFocus";

        const submitFilterForm = function () {
            if (typeof filterForm.requestSubmit === "function") {
                filterForm.requestSubmit();
            } else {
                filterForm.submit();
            }
        };

        // Tapis secara automatik apabila pengguna memilih sebarang dropdown penapis
        filterForm.querySelectorAll(".retirement-filter-select").forEach(function (select) {
            select.addEventListener("change", submitFilterForm);
        });

        // Tapis secara automatik semasa menaip dalam kotak carian dan kekalkan fokus
        if (searchInput) {
            let restoreSearchFocus = false;
            try {
                restoreSearchFocus = sessionStorage.getItem(searchFocusKey) === "true";
                sessionStorage.removeItem(searchFocusKey);
            } catch (error) {
                // Carian masih berfungsi walaupun sessionStorage tidak tersedia.
            }

            if (restoreSearchFocus) {
                searchInput.focus();
                searchInput.setSelectionRange(searchInput.value.length, searchInput.value.length);
            }

            let searchTimer;
            searchInput.addEventListener("input", function () {
                window.clearTimeout(searchTimer);
                searchTimer = window.setTimeout(function () {
                    try {
                        sessionStorage.setItem(searchFocusKey, "true");
                    } catch (error) {
                        // Carian masih berfungsi walaupun sessionStorage tidak tersedia.
                    }
                    submitFilterForm();
                }, 500);
            });
        }
    }

    // Penapis automatik untuk halaman Kalendar Persaraan
    const calendarFilterForm = document.querySelector(".retirement-calendar-filters");
    if (calendarFilterForm) {
        calendarFilterForm.querySelectorAll(".retirement-filter-select").forEach(function (select) {
            select.addEventListener("change", function () {
                if (typeof calendarFilterForm.requestSubmit === "function") {
                    calendarFilterForm.requestSubmit();
                } else {
                    calendarFilterForm.submit();
                }
            });
        });
    }

    const deleteDialog = document.getElementById("retirementDeleteDialog");
    const confirmButton = document.getElementById("confirmRetirementDelete");
    const successDialog = document.getElementById("retirementSuccessDialog");
    const flashMessage = document.getElementById("retirementFlash");
    let pendingForm = null;
    let pendingTrigger = null;

    if (deleteDialog && confirmButton) {
        // Tahan penghantaran borang padam dan isi butiran pegawai ke dalam dialog
        document.querySelectorAll("[data-delete-trigger]").forEach(function (trigger) {
            const form = trigger.closest("form");
            if (!form) return;

            form.addEventListener("submit", function (event) {
                if (form.dataset.confirmed === "true") {
                    delete form.dataset.confirmed;
                    return;
                }

                event.preventDefault();
                pendingForm = form;
                pendingTrigger = event.submitter || trigger;

                ["name", "position", "grade", "retirementDate"].forEach(function (field) {
                    const detail = deleteDialog.querySelector('[data-delete-detail="' + field + '"]');
                    if (detail) detail.textContent = trigger.dataset[field] || "—";
                });

                if (typeof deleteDialog.showModal === "function") {
                    deleteDialog.showModal();
                } else if (window.confirm("Adakah anda pasti ingin memadam rekod pegawai bersara ini?")) {
                    form.dataset.confirmed = "true";
                    form.submit();
                }
            });
        });

        deleteDialog.querySelectorAll("[data-delete-cancel]").forEach(function (button) {
            button.addEventListener("click", function () {
                deleteDialog.close();
                pendingForm = null;
                pendingTrigger = null;
            });
        });

        deleteDialog.addEventListener("cancel", function () {
            pendingForm = null;
            pendingTrigger = null;
        });

        // Hantar borang selepas pengguna mengesahkan padam
        confirmButton.addEventListener("click", function () {
            if (!pendingForm) return;

            const form = pendingForm;
            const trigger = pendingTrigger;
            pendingForm = null;
            pendingTrigger = null;
            deleteDialog.close();
            form.dataset.confirmed = "true";

            if (typeof form.requestSubmit === "function" && trigger) {
                form.requestSubmit(trigger);
            } else {
                form.submit();
            }
        });
    }

    // Papar dialog kejayaan jika wujud selepas padam rekod
    if (successDialog) {
        if (typeof successDialog.showModal === "function") {
            if (flashMessage) flashMessage.hidden = true;
            successDialog.showModal();
        } else if (flashMessage) {
            flashMessage.hidden = false;
        }
    }
});

// ========================================
// 2. PRATONTON TARIKH BERSARA (HALAMAN SUNTING)
// ========================================
document.addEventListener("DOMContentLoaded", function () {
    const birthDateInput = document.getElementById("tarikh_lahir");
    const retirementAgeInput = document.getElementById("umur_bersara");
    const contractDateInput = document.getElementById("tarikh_bersara_kontrak");
    const directRetirementDateInput = document.getElementById("tarikh_bersara");
    const previewDateInput = document.getElementById("tarikh_bersara_preview");
    const retirementDateLabel = document.getElementById("retirementDateLabel");
    const retirementCountdown = document.getElementById("retirementCountdown");

    if (!directRetirementDateInput && !previewDateInput) return;

    let monthNames = [];
    if (retirementDateLabel && retirementDateLabel.dataset.monthNames) {
        try {
            monthNames = JSON.parse(retirementDateLabel.dataset.monthNames);
        } catch (error) {
            monthNames = [];
        }
    }

    function parseLocalDate(value) {
        if (!value) return null;
        const parts = value.split("-").map(Number);
        if (parts.length !== 3 || parts.some(Number.isNaN)) return null;
        return new Date(parts[0], parts[1] - 1, parts[2]);
    }

    function formatInputDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, "0");
        const day = String(date.getDate()).padStart(2, "0");
        return year + "-" + month + "-" + day;
    }

    function updateRetirementPreview() {
        let retirementDate = directRetirementDateInput
            ? parseLocalDate(directRetirementDateInput.value)
            : parseLocalDate(contractDateInput ? contractDateInput.value : "");

        if (!retirementDate && !directRetirementDateInput) {
            const birthDate = birthDateInput ? parseLocalDate(birthDateInput.value) : null;
            const age = retirementAgeInput ? Number.parseInt(retirementAgeInput.value, 10) : NaN;
            if (birthDate && Number.isFinite(age)) {
                retirementDate = new Date(birthDate.getTime());
                retirementDate.setFullYear(retirementDate.getFullYear() + age);
            }
        }

        if (!retirementDate || Number.isNaN(retirementDate.getTime())) {
            if (previewDateInput) previewDateInput.value = "";
            if (retirementDateLabel) retirementDateLabel.textContent = "—";
            if (retirementCountdown) retirementCountdown.textContent = "Tarikh bersara belum ditetapkan";
            return;
        }

        if (previewDateInput) previewDateInput.value = formatInputDate(retirementDate);
        if (retirementDateLabel) {
            const monthName = monthNames[retirementDate.getMonth()]
                || new Intl.DateTimeFormat("ms-MY", { month: "long" }).format(retirementDate);
            retirementDateLabel.textContent = String(retirementDate.getDate()).padStart(2, "0") + " " + monthName + " " + retirementDate.getFullYear();
        }

        if (retirementCountdown) {
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const days = Math.round((retirementDate.getTime() - today.getTime()) / 86400000);
            retirementCountdown.textContent = days >= 0
                ? new Intl.NumberFormat("ms-MY").format(days) + " hari lagi"
                : "Telah berlalu " + new Intl.NumberFormat("ms-MY").format(Math.abs(days)) + " hari";
        }
    }

    if (directRetirementDateInput) {
        directRetirementDateInput.addEventListener("input", updateRetirementPreview);
    } else {
        if (retirementAgeInput) retirementAgeInput.addEventListener("input", updateRetirementPreview);
        if (contractDateInput) contractDateInput.addEventListener("input", updateRetirementPreview);
    }
    updateRetirementPreview();
});
