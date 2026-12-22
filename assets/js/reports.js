// ========================================
// JAVASCRIPT MODUL LAPORAN
// ========================================
document.addEventListener("DOMContentLoaded", function () {
    const filterForm = document.querySelector(".reports-filters");
    if (!filterForm) {
        return;
    }

    const searchInput = filterForm.querySelector('input[name="search"]');
    const searchFocusKey = "reportsSearchFocus";

    const submitFilterForm = function () {
        if (typeof filterForm.requestSubmit === "function") {
            filterForm.requestSubmit();
        } else {
            filterForm.submit();
        }
    };

    // Tapis secara automatik apabila pengguna memilih dropdown atau menukar tarikh
    filterForm.querySelectorAll(".reports-filter-control").forEach(function (control) {
        control.addEventListener("change", submitFilterForm);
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
});
