document.addEventListener("DOMContentLoaded", function () {
    const sidebar = document.getElementById("sidebar");
    const toggle = document.getElementById("sidebarToggle");
    const overlay = document.getElementById("sidebarOverlay");
    if (!sidebar || !toggle || !overlay) {
        return;
    }
    toggle.addEventListener("click", function () {
        if (window.innerWidth <= 991) {
            sidebar.classList.toggle("show");
            overlay.classList.toggle("show");
        } else {
            document.body.classList.toggle(
                "sidebar-collapsed"
            );
        }
    });
    overlay.addEventListener("click", function () {
        sidebar.classList.remove("show");
        overlay.classList.remove("show");
    });
    window.addEventListener("resize", function () {
        if (window.innerWidth > 991) {
            sidebar.classList.remove("show");
            overlay.classList.remove("show");
        } else {
            document.body.classList.remove(
                "sidebar-collapsed"
            );
        }
    });
});
/* ==========================================
   Fixed Header - Shrink on Scroll
========================================== */
document.addEventListener('DOMContentLoaded', function () {
    const header = document.getElementById('appHeader');
    if (!header) return;
    const scrollThreshold = 40;
    let ticking = false;
    function updateHeader() {
        const scrollPosition =
            window.scrollY ||
            document.documentElement.scrollTop;
        header.classList.toggle(
            'is-scrolled',
            scrollPosition > scrollThreshold
        );
        ticking = false;
    }
    window.addEventListener('scroll', function () {
        if (!ticking) {
            window.requestAnimationFrame(updateHeader);
            ticking = true;
        }
    }, {
        passive: true
    });
    // Check initial scroll position
    updateHeader();
});
