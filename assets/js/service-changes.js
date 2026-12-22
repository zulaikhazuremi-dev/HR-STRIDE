// ========================================
// JAVASCRIPT MODUL PERUBAHAN PERKHIDMATAN
// ========================================
document.addEventListener("DOMContentLoaded", function () {
    const recordSearch = document.getElementById("serviceChangeRecordSearch");
    const typeFilter = document.getElementById("serviceChangeTypeFilter");
    const recordFilterForm = (recordSearch || typeFilter)
        ? (recordSearch || typeFilter).closest(".service-changes-filters")
        : null;

    if (typeFilter && recordFilterForm) {
        typeFilter.addEventListener("change", function () {
            if (typeof recordFilterForm.requestSubmit === "function") {
                recordFilterForm.requestSubmit();
            } else {
                recordFilterForm.submit();
            }
        });
    }

    if (recordSearch && recordFilterForm) {
        const searchFocusKey = "serviceChangesSearchFocus";
        let restoreSearchFocus = false;
        try {
            restoreSearchFocus = sessionStorage.getItem(searchFocusKey) === "true";
            sessionStorage.removeItem(searchFocusKey);
        } catch (error) {
            // Search still works when browser storage is unavailable.
        }

        if (restoreSearchFocus) {
            recordSearch.focus();
            recordSearch.setSelectionRange(recordSearch.value.length, recordSearch.value.length);
        }

        let searchTimer;
        recordSearch.addEventListener("input", function () {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(function () {
                try {
                    sessionStorage.setItem(searchFocusKey, "true");
                } catch (error) {
                    // Search still works when browser storage is unavailable.
                }
                if (typeof recordFilterForm.requestSubmit === "function") {
                    recordFilterForm.requestSubmit();
                } else {
                    recordFilterForm.submit();
                }
            }, 500);
        });
    }

    const modalElement = document.getElementById("serviceChangeModal");
    const form = document.getElementById("serviceChangeForm");
    const title = document.getElementById("serviceChangeModalTitle");
    const staffSearch = document.getElementById("serviceChangeStaffSearch");
    const staffId = document.getElementById("serviceChangeStaff");
    const staffOptions = document.querySelectorAll("#serviceChangeStaffOptions [data-staff-id]");
    const staffOptionList = document.getElementById("serviceChangeStaffOptions");

    const closeStaffOptions = function () {
        if (!staffOptionList || !staffSearch) return;
        staffOptionList.hidden = true;
        staffSearch.setAttribute("aria-expanded", "false");
        staffSearch.removeAttribute("aria-activedescendant");
    };

    const selectStaff = function (option) {
        if (!staffSearch || !staffId || !option) return;
        staffSearch.value = option.dataset.staffLabel;
        staffId.value = option.dataset.staffId;
        staffSearch.setCustomValidity("");
        staffOptions.forEach(function (staffOption) {
            staffOption.setAttribute("aria-selected", staffOption === option ? "true" : "false");
        });
        closeStaffOptions();
    };

    if (staffId && staffSearch && staffOptionList) {
        staffSearch.addEventListener("input", function () {
            staffId.value = "";
            staffOptions.forEach(function (option) {
                option.setAttribute("aria-selected", "false");
            });
            staffSearch.setCustomValidity(staffSearch.value.trim() ? "Sila pilih pekerja daripada senarai." : "");

            const query = staffSearch.value.trim().toLocaleLowerCase();
            let hasMatches = false;
            staffOptions.forEach(function (option) {
                const matches = query !== "" && option.dataset.staffLabel.toLocaleLowerCase().includes(query);
                option.hidden = !matches;
                hasMatches = hasMatches || matches;
            });
            staffOptionList.hidden = !hasMatches;
            staffSearch.setAttribute("aria-expanded", hasMatches ? "true" : "false");
            staffSearch.removeAttribute("aria-activedescendant");
        });

        staffOptionList.addEventListener("mousedown", function (event) {
            event.preventDefault();
        });
        staffOptionList.addEventListener("click", function (event) {
            const option = event.target.closest("[data-staff-id]");
            if (option) selectStaff(option);
        });

        staffSearch.addEventListener("keydown", function (event) {
            const visibleOptions = Array.from(staffOptions).filter(function (option) {
                return !option.hidden;
            });
            const activeId = staffSearch.getAttribute("aria-activedescendant");
            const activeIndex = visibleOptions.findIndex(function (option) {
                return option.id === activeId;
            });

            if (event.key === "ArrowDown" && visibleOptions.length) {
                event.preventDefault();
                const nextOption = visibleOptions[Math.min(activeIndex + 1, visibleOptions.length - 1)];
                staffOptionList.hidden = false;
                staffSearch.setAttribute("aria-expanded", "true");
                staffSearch.setAttribute("aria-activedescendant", nextOption.id);
            } else if (event.key === "ArrowUp" && visibleOptions.length) {
                event.preventDefault();
                const previousOption = visibleOptions[Math.max(activeIndex - 1, 0)];
                staffSearch.setAttribute("aria-activedescendant", previousOption.id);
            } else if (event.key === "Enter" && activeIndex >= 0) {
                event.preventDefault();
                selectStaff(visibleOptions[activeIndex]);
            } else if (event.key === "Escape") {
                closeStaffOptions();
            }
        });
    }

    if (modalElement && form && title) {
        // Sediakan modal untuk mod tambah rekod baharu
        document.querySelectorAll("[data-new-change]").forEach(function (button) {
            button.addEventListener("click", function () {
                form.reset();
                if (staffSearch && staffId) {
                    staffSearch.setCustomValidity("");
                    staffId.value = "";
                    staffOptions.forEach(function (option) {
                        option.hidden = false;
                        option.setAttribute("aria-selected", "false");
                    });
                    closeStaffOptions();
                }
                title.textContent = "Tambah Perubahan Perkhidmatan";
                document.getElementById("serviceChangeAction").value = "create";
                document.getElementById("serviceChangeId").value = "";
            });
        });

        // Isi borang modal dengan data sedia ada untuk mod sunting
        document.querySelectorAll("[data-edit-change]").forEach(function (button) {
            button.addEventListener("click", function () {
                title.textContent = "Sunting Perubahan Perkhidmatan";
                document.getElementById("serviceChangeAction").value = "update";
                document.getElementById("serviceChangeId").value = button.dataset.id;
                if (staffSearch && staffId) {
                    const selectedStaff = Array.from(staffOptions).find(function (option) {
                        return option.dataset.staffId === button.dataset.staffId;
                    });
                    if (selectedStaff) selectStaff(selectedStaff);
                    else {
                        staffSearch.value = "";
                        staffId.value = "";
                    }
                }
                document.getElementById("serviceChangeType").value = button.dataset.typeId;
                document.getElementById("serviceChangeDate").value = button.dataset.date;
                document.getElementById("serviceChangeDestination").value = button.dataset.destination;
                document.getElementById("serviceChangeDescription").value = button.dataset.description;
            });
        });
    }

    // Dialog pengesahan padam menggunakan komponen `.stride-notice-dialog` yang sama seperti modul lain
    const deleteDialog = document.getElementById("serviceChangeDeleteDialog");
    const confirmButton = document.getElementById("confirmServiceChangeDelete");
    let pendingForm = null;
    let pendingTrigger = null;

    if (deleteDialog && confirmButton) {
        document.querySelectorAll("[data-delete-trigger]").forEach(function (trigger) {
            const deleteForm = trigger.closest("form");
            if (!deleteForm) return;

            deleteForm.addEventListener("submit", function (event) {
                if (deleteForm.dataset.confirmed === "true") {
                    delete deleteForm.dataset.confirmed;
                    return;
                }

                event.preventDefault();
                pendingForm = deleteForm;
                pendingTrigger = event.submitter || trigger;

                ["name", "type", "date"].forEach(function (field) {
                    const detail = deleteDialog.querySelector('[data-delete-detail="' + field + '"]');
                    if (detail) {
                        detail.textContent = trigger.dataset[field] || "—";
                    }
                });

                if (typeof deleteDialog.showModal === "function") {
                    deleteDialog.showModal();
                } else if (window.confirm("Adakah anda pasti ingin memadam rekod perubahan perkhidmatan ini?")) {
                    deleteForm.dataset.confirmed = "true";
                    deleteForm.submit();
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

        confirmButton.addEventListener("click", function () {
            if (!pendingForm) return;

            const formToSubmit = pendingForm;
            const trigger = pendingTrigger;
            pendingForm = null;
            pendingTrigger = null;
            deleteDialog.close();
            formToSubmit.dataset.confirmed = "true";

            if (typeof formToSubmit.requestSubmit === "function" && trigger) {
                formToSubmit.requestSubmit(trigger);
            } else {
                formToSubmit.submit();
            }
        });
    }
});
