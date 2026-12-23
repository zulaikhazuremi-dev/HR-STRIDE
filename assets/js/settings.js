// ========================================
// JAVASCRIPT MODUL TETAPAN (PENGGUNA & PERANAN)
// ========================================
document.addEventListener("DOMContentLoaded", function () {
    // 1. Penapis automatik untuk jadual pengguna
    const filterForm = document.querySelector(".settings-filters");
    if (filterForm) {
        const searchInput = filterForm.querySelector('input[name="search"]');
        const searchFocusKey = "settingsSearchFocus";

        const submitFilters = function () {
            if (typeof filterForm.requestSubmit === "function") {
                filterForm.requestSubmit();
            } else {
                filterForm.submit();
            }
        };

        filterForm.querySelectorAll(".settings-select").forEach(function (select) {
            select.addEventListener("change", submitFilters);
        });

        if (searchInput) {
            let restoreFocus = false;
            try {
                restoreFocus = sessionStorage.getItem(searchFocusKey) === "true";
                sessionStorage.removeItem(searchFocusKey);
            } catch (error) {
                // Carian kekal berfungsi tanpa sessionStorage.
            }

            if (restoreFocus) {
                searchInput.focus();
                searchInput.setSelectionRange(searchInput.value.length, searchInput.value.length);
            }

            let timer;
            searchInput.addEventListener("input", function () {
                window.clearTimeout(timer);
                timer = window.setTimeout(function () {
                    try {
                        sessionStorage.setItem(searchFocusKey, "true");
                    } catch (error) {
                        // Carian kekal berfungsi tanpa sessionStorage.
                    }
                    submitFilters();
                }, 500);
            });
        }
    }

    // 2. Modal Pengurusan Pengguna (Tambah / Sunting)
    const userModal = document.getElementById("userAccountModal");
    const userForm = document.getElementById("userAccountForm");
    if (userModal && userForm) {
        const modalTitle = document.getElementById("userAccountModalTitle");
        const actionInput = document.getElementById("userAccountAction");
        const userIdInput = document.getElementById("userAccountId");
        const staffGroup = document.getElementById("userStaffSelectGroup");
        const staffSelect = document.getElementById("userStaffId");
        const staffReadonly = document.getElementById("userStaffReadonly");
        const usernameInput = document.getElementById("userUsername");
        const passwordInput = document.getElementById("userPassword");
        const passwordRequiredStar = document.getElementById("userPasswordRequired");
        const passwordHelp = document.getElementById("userPasswordHelp");
        const roleSelect = document.getElementById("userRoleId");
        const statusSelect = document.getElementById("userAccountStatus");

        document.querySelectorAll("[data-new-user]").forEach(function (button) {
            button.addEventListener("click", function () {
                userForm.reset();
                modalTitle.textContent = "Tambah Pengguna Sistem";
                actionInput.value = "create";
                userIdInput.value = "";
                staffGroup.hidden = false;
                staffSelect.required = true;
                staffReadonly.hidden = true;
                staffReadonly.value = "";
                passwordInput.required = true;
                passwordRequiredStar.hidden = false;
                passwordHelp.textContent = "Minimum 6 aksara untuk kata laluan akaun baharu.";
                statusSelect.value = "Active";
            });
        });

        document.querySelectorAll("[data-edit-user]").forEach(function (button) {
            button.addEventListener("click", function () {
                modalTitle.textContent = "Sunting Akaun Pengguna";
                actionInput.value = "update";
                userIdInput.value = button.dataset.userId || "";
                staffGroup.hidden = true;
                staffSelect.required = false;
                staffReadonly.hidden = false;
                staffReadonly.value = button.dataset.staffName || "—";
                usernameInput.value = button.dataset.username || "";
                passwordInput.value = "";
                passwordInput.required = false;
                passwordRequiredStar.hidden = true;
                passwordHelp.textContent = "Biarkan kosong jika tidak mahu menukar kata laluan.";
                roleSelect.value = button.dataset.roleId || "";
                statusSelect.value = button.dataset.status || "Active";
            });
        });
    }

    // 3. Modal Pengurusan Peranan & Kebenaran (Tambah / Sunting)
    const roleModal = document.getElementById("roleModal");
    const roleForm = document.getElementById("roleForm");
    if (roleModal && roleForm) {
        const roleTitle = document.getElementById("roleModalTitle");
        const roleAction = document.getElementById("roleAction");
        const roleIdInput = document.getElementById("roleId");
        const roleNameInput = document.getElementById("roleName");
        const roleDescInput = document.getElementById("roleDescription");
        const permissionCheckboxes = roleForm.querySelectorAll('input[name="permissions[]"]');

        document.querySelectorAll("[data-new-role]").forEach(function (button) {
            button.addEventListener("click", function () {
                roleForm.reset();
                roleTitle.textContent = "Tambah Peranan Baharu";
                roleAction.value = "create";
                roleIdInput.value = "";
                roleNameInput.readOnly = false;
                permissionCheckboxes.forEach(function (checkbox) {
                    checkbox.checked = false;
                });
            });
        });

        document.querySelectorAll("[data-edit-role]").forEach(function (button) {
            button.addEventListener("click", function () {
                roleTitle.textContent = "Sunting Peranan & Kebenaran";
                roleAction.value = "update";
                roleIdInput.value = button.dataset.roleId || "";
                roleNameInput.value = button.dataset.roleName || "";
                // Elak nama peranan utama Admin diubah secara tidak sengaja
                roleNameInput.readOnly = button.dataset.roleId === "1";
                roleDescInput.value = button.dataset.description || "";

                let selectedPermissions = [];
                try {
                    selectedPermissions = JSON.parse(button.dataset.permissions || "[]");
                } catch (error) {
                    selectedPermissions = [];
                }

                permissionCheckboxes.forEach(function (checkbox) {
                    checkbox.checked = selectedPermissions.includes(Number(checkbox.value));
                });
            });
        });
    }

    // 4. Modal Pengurusan Data Induk (Tambah / Sunting Rekod Rujukan)
    const masterModal = document.getElementById("masterDataModal");
    const masterForm = document.getElementById("masterDataForm");
    if (masterModal && masterForm) {
        const masterTitle = document.getElementById("masterDataModalTitle");
        const masterAction = document.getElementById("masterAction");
        const masterRecordId = document.getElementById("masterRecordId");
        const masterNameInput = document.getElementById("masterNameValue");
        const masterStatusSelect = document.getElementById("masterStatusAktif");
        const extraInputs = masterForm.querySelectorAll("[data-extra-field]");
        const entityLabel = masterTitle ? (masterTitle.dataset.label || "Rekod") : "Rekod";

        document.querySelectorAll("[data-new-master]").forEach(function (button) {
            button.addEventListener("click", function () {
                masterForm.reset();
                if (masterTitle) masterTitle.textContent = "Tambah " + entityLabel;
                masterAction.value = "create";
                masterRecordId.value = "";
                if (masterStatusSelect) masterStatusSelect.value = "1";
            });
        });

        document.querySelectorAll("[data-edit-master]").forEach(function (button) {
            button.addEventListener("click", function () {
                if (masterTitle) masterTitle.textContent = "Sunting " + entityLabel;
                masterAction.value = "update";
                masterRecordId.value = button.dataset.recordId || "";
                masterNameInput.value = button.dataset.nameValue || "";
                if (masterStatusSelect) {
                    masterStatusSelect.value = button.dataset.status || "1";
                }

                let extraValues = {};
                try {
                    extraValues = JSON.parse(button.dataset.extra || "{}");
                } catch (error) {
                    extraValues = {};
                }
                extraInputs.forEach(function (input) {
                    const key = input.dataset.extraField;
                    input.value = extraValues[key] !== undefined ? extraValues[key] : "";
                });
            });
        });
    }

    // 6. Dialog pengesahan padam (diguna bersama oleh users.php, roles.php dan master_data.php)
    const deleteDialog = document.getElementById("settingsDeleteDialog");
    const confirmDeleteButton = document.getElementById("confirmSettingsDelete");
    let pendingForm = null;
    let pendingTrigger = null;

    if (deleteDialog && confirmDeleteButton) {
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

                const labelField = deleteDialog.querySelector('[data-delete-detail="primary"]');
                const secondaryField = deleteDialog.querySelector('[data-delete-detail="secondary"]');
                if (labelField) labelField.textContent = trigger.dataset.primary || "—";
                if (secondaryField) secondaryField.textContent = trigger.dataset.secondary || "—";

                if (typeof deleteDialog.showModal === "function") {
                    deleteDialog.showModal();
                } else if (window.confirm("Adakah anda pasti ingin memadam rekod ini?")) {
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

        confirmDeleteButton.addEventListener("click", function () {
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
