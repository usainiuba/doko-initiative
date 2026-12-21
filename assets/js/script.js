/*=====================================
 DOKO INA MAFITA — Site JavaScript
======================================*/

document.addEventListener("DOMContentLoaded", function () {

    /* ---------- Mobile nav menu toggle (index.php) ---------- */
    const menuBtn = document.getElementById("menuBtn");
    const mobileMenu = document.getElementById("mobileMenu");

    if (menuBtn && mobileMenu) {
        menuBtn.addEventListener("click", function () {
            mobileMenu.classList.toggle("show");
        });

        // Close the menu after tapping a link
        mobileMenu.querySelectorAll("a").forEach(link => {
            link.addEventListener("click", () => mobileMenu.classList.remove("show"));
        });

        // Close the menu when tapping outside it
        document.addEventListener("click", function (e) {
            if (!mobileMenu.contains(e.target) && e.target !== menuBtn) {
                mobileMenu.classList.remove("show");
            }
        });
    }

    /* ---------- Auth tab switching (login.php) ---------- */
    document.querySelectorAll("[data-tab]").forEach(btn => {
        btn.addEventListener("click", function () {
            const targetId = this.getAttribute("data-tab");

            document.querySelectorAll(".form").forEach(f => f.classList.remove("active"));
            document.querySelectorAll(".tab").forEach(t => t.classList.remove("active"));

            document.getElementById(targetId).classList.add("active");
            this.classList.add("active");
        });
    });

    /* ---------- Smooth scroll for in-page anchors ---------- */
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener("click", function (e) {
            const targetId = this.getAttribute("href");
            const target = targetId.length > 1 ? document.querySelector(targetId) : null;
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: "smooth" });
            }
        });
    });

    /* ---------- Stat counters ---------- */
    document.querySelectorAll(".counter").forEach(counter => {
        const target = +counter.getAttribute("data-target") || 0;
        const increment = Math.max(target / 80, 1);
        let current = 0;

        const update = () => {
            current += increment;
            if (current < target) {
                counter.innerText = Math.ceil(current);
                setTimeout(update, 20);
            } else {
                counter.innerText = target;
            }
        };

        counter.innerText = "0";
        update();
    });

    /* ---------- Dark mode (public pages + dashboards) ---------- */
    function syncDarkModeIcons() {
        const isDark = document.body.classList.contains("dark-mode");
        document.querySelectorAll(".dark-mode-icon").forEach(icon => {
            icon.textContent = isDark ? "🌞" : "🌙";
        });
    }

    window.toggleDarkMode = function () {
        document.body.classList.toggle("dark-mode");
        try {
            localStorage.setItem("dokoDarkMode", document.body.classList.contains("dark-mode"));
        } catch (err) { /* storage unavailable (private mode): toggle still works for this page */ }
        syncDarkModeIcons();
    };

    try {
        if (localStorage.getItem("dokoDarkMode") === "true") {
            document.body.classList.add("dark-mode");
        }
    } catch (err) { /* ignore */ }
    syncDarkModeIcons();

});
