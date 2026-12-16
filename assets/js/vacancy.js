// ========================================
// JAVASCRIPT MODUL KEKOSONGAN JAWATAN
// ========================================
document.addEventListener("DOMContentLoaded", function () {
    const formDialog = document.getElementById("vacancyFormDialog");
    const vacancyForm = document.getElementById("vacancyForm");
    const deleteDialog = document.getElementById("vacancyDeleteDialog");
    let formToDelete = null;

    // Kira jumlah kekosongan secara automatik (Perjawatan - Isi)
    function updateVacantCount() {
        const total = Number(document.getElementById("vacancyTotal").value || 0);
        const filled = Number(document.getElementById("vacancyFilled").value || 0);
        document.getElementById("vacancyEmpty").value = Math.max(0, total - filled);
    }

    // Buka dialog borang untuk mod tambah ("create") atau sunting ("update")
    function openVacancyForm(mode, position) {
        const isEditing = mode === "update";
        const values = position || {};

        document.getElementById("vacancyFormTitle").textContent = isEditing
            ? "Sunting Jawatan"
            : "Tambah Jawatan";
        document.getElementById("vacancyAction").value = mode;
        document.getElementById("vacancyId").value = values.id || "";
        document.getElementById("vacancyName").value = values.name || "";
        document.getElementById("vacancyLocation").value = values.location || "";
        document.getElementById("vacancyTotal").value = values.total || "";
        document.getElementById("vacancyFilled").value = values.filled || "";
        document.getElementById("vacancyActionType").value = values.action || "";
        document.getElementById("vacancyNote").value = values.note || "";
        document.getElementById("vacancyFormError").hidden = true;

        // Simpan nilai asal supaya butang "Set Semula" memulihkan data semasa sunting
        vacancyForm.dataset.initialValues = JSON.stringify(values);
        updateVacantCount();
        formDialog.showModal();
        document.getElementById("vacancyName").focus();
    }

    // Pulihkan nilai borang kepada keadaan asal ketika dialog dibuka
    function resetVacancyForm(event) {
        event.preventDefault();

        const values = JSON.parse(vacancyForm.dataset.initialValues || "{}");
        document.getElementById("vacancyName").value = values.name || "";
        document.getElementById("vacancyLocation").value = values.location || "";
        document.getElementById("vacancyTotal").value = values.total || "";
        document.getElementById("vacancyFilled").value = values.filled || "";
        document.getElementById("vacancyActionType").value = values.action || "";
        document.getElementById("vacancyNote").value = values.note || "";
        document.getElementById("vacancyFormError").hidden = true;
        updateVacantCount();
    }

    // Halang penghantaran borang jika jumlah isi melebihi jumlah perjawatan
    function validateVacancyForm(event) {
        const total = Number(document.getElementById("vacancyTotal").value);
        const filled = Number(document.getElementById("vacancyFilled").value);

        if (filled > total) {
            event.preventDefault();
            document.getElementById("vacancyFormError").hidden = false;
        }
    }

    // Tahan penghantaran borang padam dan paparkan dialog pengesahan terlebih dahulu
    function confirmVacancyDelete(event) {
        if (this.dataset.confirmed === "true") {
            delete this.dataset.confirmed;
            return;
        }

        event.preventDefault();
        formToDelete = this;
        const deleteButton = this.querySelector("[data-delete-vacancy]");
        document.getElementById("vacancyDeleteName").textContent =
            deleteButton.dataset.deleteVacancy;
        deleteDialog.showModal();
    }

    document.querySelectorAll("[data-open-vacancy-form]").forEach(function (button) {
        button.addEventListener("click", function () {
            openVacancyForm("create");
        });
    });

    document.querySelectorAll("[data-edit-vacancy]").forEach(function (button) {
        button.addEventListener("click", function () {
            openVacancyForm("update", {
                id: button.dataset.id,
                name: button.dataset.name,
                location: button.dataset.location,
                total: button.dataset.total,
                filled: button.dataset.filled,
                action: button.dataset.action,
                note: button.dataset.note
            });
        });
    });

    document.querySelectorAll("[data-close-vacancy-form]").forEach(function (button) {
        button.addEventListener("click", function () {
            formDialog.close();
        });
    });

    document.getElementById("vacancyTotal").addEventListener("input", updateVacantCount);
    document.getElementById("vacancyFilled").addEventListener("input", updateVacantCount);
    document.getElementById("vacancyLocationFilter").addEventListener("change", function () {
        this.form.submit();
    });
    vacancyForm.addEventListener("reset", resetVacancyForm);
    vacancyForm.addEventListener("submit", validateVacancyForm);

    document.querySelectorAll("[data-delete-vacancy]").forEach(function (button) {
        button.closest("form").addEventListener("submit", confirmVacancyDelete);
    });

    document.querySelector("[data-cancel-vacancy-delete]").addEventListener("click", function () {
        deleteDialog.close();
        formToDelete = null;
    });

    document.getElementById("confirmVacancyDelete").addEventListener("click", function () {
        if (!formToDelete) {
            return;
        }

        formToDelete.dataset.confirmed = "true";
        if (typeof formToDelete.requestSubmit === "function") {
            formToDelete.requestSubmit();
        } else {
            formToDelete.submit();
        }
        formToDelete = null;
        deleteDialog.close();
    });

    deleteDialog.addEventListener("cancel", function () {
        formToDelete = null;
    });
});
