;(function () {
    "use strict";

    let promoNumber = 0;
    let promoPaused = false;

    function showPromo(number) {
        const slides = document.querySelectorAll(".lp-promo-slide");
        const dots = document.querySelectorAll(".lp-promo-dot");
        if (slides.length === 0 || number < 0 || number >= slides.length) {
            return;
        }
        promoNumber = number;
        for (let i = 0; i < slides.length; i++) {
            slides[i].classList.toggle("lp-promo-active", i === number);
            if (dots[i]) {
                dots[i].classList.toggle("lp-promo-dot-active", i === number);
            }
        }
    }

    function nextPromo() {
        const total = document.querySelectorAll(".lp-promo-slide").length;
        if (promoPaused || total < 2) {
            return;
        }
        showPromo(promoNumber < total - 1 ? promoNumber + 1 : 0);
    }

    function initPromoSlider() {
        const promoBox = document.getElementById("lpPromoSlider");
        if (!promoBox) {
            return;
        }

        promoBox.addEventListener("mouseenter", function () {
            promoPaused = true;
        });
        promoBox.addEventListener("mouseleave", function () {
            promoPaused = false;
        });

        promoBox.addEventListener("click", function (event) {
            const dot = event.target.closest(".lp-promo-dot");
            if (!dot) {
                return;
            }
            const idx = Number(dot.dataset.promoIndex);
            if (!Number.isNaN(idx)) {
                showPromo(idx);
            }
        });

        setInterval(nextPromo, 5000);
    }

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
        initPromoSlider();
        initSectionNav();
    });
})();
