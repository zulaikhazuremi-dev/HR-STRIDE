
document.addEventListener("DOMContentLoaded", function () {

    const sidebar = document.getElementById("sidebar");
    const toggleButton = document.getElementById("sidebarToggle");
    const collapseStorageKey = "strideSidebarCollapsed";

    if (!sidebar || !toggleButton) {
        return;
    }

    function isMobileViewport() {
        return window.innerWidth <= 767.98;
    }

    // Create sidebar overlay
    const overlay = document.createElement("div");
    overlay.classList.add("sidebar-overlay");

    document.body.appendChild(overlay);

    function openSidebar() {
        sidebar.classList.add("sidebar-open");
        overlay.classList.add("active");
        toggleButton.setAttribute("aria-expanded", "true");
    }

    function closeSidebar() {
        sidebar.classList.remove("sidebar-open");
        overlay.classList.remove("active");
        toggleButton.setAttribute("aria-expanded", "false");
    }

    function applyDesktopState(collapsed) {
        sidebar.classList.toggle("sidebar-collapsed", collapsed);
        toggleButton.setAttribute("aria-expanded", collapsed ? "false" : "true");
    }

    // Pulihkan keadaan sidebar desktop daripada pelayar
    if (!isMobileViewport()) {
        let savedCollapsed = false;
        try {
            savedCollapsed = localStorage.getItem(collapseStorageKey) === "true";
        } catch (error) {
            savedCollapsed = false;
        }
        applyDesktopState(savedCollapsed);
    }

    toggleButton.addEventListener("click", function () {
        if (isMobileViewport()) {
            if (sidebar.classList.contains("sidebar-open")) {
                closeSidebar();
            } else {
                openSidebar();
            }
            return;
        }

        const nextCollapsed = !sidebar.classList.contains("sidebar-collapsed");
        applyDesktopState(nextCollapsed);
        try {
            localStorage.setItem(collapseStorageKey, nextCollapsed ? "true" : "false");
        } catch (error) {
            // Abaikan jika storan pelayar disekat
        }
    });

    overlay.addEventListener("click", closeSidebar);

    // Close sidebar when a menu link is clicked on mobile
    sidebar.querySelectorAll(".sidebar-menu a").forEach(function (link) {
        link.addEventListener("click", function () {
            if (isMobileViewport()) {
                closeSidebar();
            }
        });
    });

    // Reset mobile overlay when returning to desktop
    window.addEventListener("resize", function () {
        if (!isMobileViewport()) {
            closeSidebar();
            let savedCollapsed = false;
            try {
                savedCollapsed = localStorage.getItem(collapseStorageKey) === "true";
            } catch (error) {
                savedCollapsed = false;
            }
            applyDesktopState(savedCollapsed);
        }
    });

    // Notifikasi navbar (sembunyikan lencana selepas ditanda dibaca sehingga ada perubahan baharu)
    const notifWrapper = document.querySelector(".navbar-notifications");
    const notifBadge = document.getElementById("navbarNotifBadge");
    const markReadButton = document.getElementById("markNotificationsRead");
    const notifStorageKey = "strideNotifReadSignature";

    if (notifWrapper && notifBadge) {
        const currentSignature = notifWrapper.dataset.notifSignature || "";
        try {
            if (currentSignature !== "" && localStorage.getItem(notifStorageKey) === currentSignature) {
                notifBadge.hidden = true;
            }
        } catch (error) {
            // Abaikan jika storan pelayar disekat
        }

        if (markReadButton) {
            markReadButton.addEventListener("click", function () {
                notifBadge.hidden = true;
                try {
                    localStorage.setItem(notifStorageKey, currentSignature);
                } catch (error) {
                    // Abaikan jika storan pelayar disekat
                }
                markReadButton.textContent = "Telah dibaca";
                markReadButton.disabled = true;
            });
        }
    }

});
