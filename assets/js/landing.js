;(function () {
    "use strict";

    function initSectionNav() {
        const nav = document.getElementById("lpNavTabs");
        if (!nav) {
            return;
        }
        const links = Array.from(nav.querySelectorAll('a[href^="#"]'));
        const sections = links
            .map(function (link) {
                const id = link.getAttribute("href").slice(1);
                const el = document.getElementById(id);
                return el ? { link: link, el: el } : null;
            })
            .filter(Boolean);

        if (sections.length === 0) {
            return;
        }

        function updateActiveSection() {
            const scrollPos = window.scrollY + 120;
            let activeItem = null;
            for (let i = 0; i < sections.length; i++) {
                if (sections[i].el.offsetTop <= scrollPos) {
                    activeItem = sections[i];
                }
            }
            for (let i = 0; i < links.length; i++) {
                links[i].classList.toggle("tab-active", activeItem !== null && links[i] === activeItem.link);
            }
        }

        window.addEventListener("scroll", updateActiveSection, { passive: true });
        updateActiveSection();
    }

    document.addEventListener("DOMContentLoaded", function () {
        initSectionNav();
    });
})();
