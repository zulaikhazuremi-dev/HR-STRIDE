
document.addEventListener("DOMContentLoaded", function () {

    const sidebar = document.getElementById("sidebar");
    const toggleButton = document.getElementById("sidebarToggle");

    if (!sidebar || !toggleButton) {
        return;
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

    toggleButton.addEventListener("click", function () {

        if (sidebar.classList.contains("sidebar-open")) {
            closeSidebar();
        } else {
            openSidebar();
        }

    });

    overlay.addEventListener("click", closeSidebar);

    // Close sidebar when a menu link is clicked on mobile
    sidebar.querySelectorAll(".sidebar-menu a").forEach(function (link) {
        link.addEventListener("click", function () {
            if (window.innerWidth <= 767.98) {
                closeSidebar();
            }
        });
    });

    // Reset sidebar when returning to desktop
    window.addEventListener("resize", function () {
        if (window.innerWidth > 767.98) {
            closeSidebar();
        }
    });

});
