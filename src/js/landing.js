document.documentElement.classList.add("js-enabled");

const menuButton = document.querySelector(".menu-toggle");
const menu = document.querySelector(".nav-menu");
const page = document.querySelector(".landing-page");
const siteHeader = document.querySelector(".site-header");
const heroImage = document.querySelector(".hero__image");
const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

if (page) {
    requestAnimationFrame(function () {
        page.classList.add("landing-page--ready");

        if (heroImage && !prefersReducedMotion) {
            window.setTimeout(function () {
                heroImage.classList.add("hero-image--settled");
            }, 1200);
        }
    });
}

if (menuButton && menu) {
    menuButton.addEventListener("click", function () {
        const isOpen = menuButton.getAttribute("aria-expanded") === "true";
        menuButton.setAttribute("aria-expanded", String(!isOpen));
        menu.classList.toggle("nav-menu--open");
    });

    const menuLinks = menu.querySelectorAll("a");
    menuLinks.forEach(function (link) {
        link.addEventListener("click", function () {
            menuButton.setAttribute("aria-expanded", "false");
            menu.classList.remove("nav-menu--open");
        });
    });
}

const revealGroups = [
    document.querySelectorAll(".features .section-heading, .feature-card"),
    document.querySelectorAll(".process .section-heading, .steps li"),
    document.querySelectorAll(".about__visual, .about .section-heading"),
    document.querySelectorAll(".final-cta__inner"),
    document.querySelectorAll(".site-footer__inner")
];

revealGroups.forEach(function (group) {
    group.forEach(function (element, index) {
        element.classList.add("reveal");
        element.style.setProperty("--reveal-delay", `${Math.min(index, 3) * 85}ms`);
    });
});

const processHeading = document.querySelector(".process .section-heading");
const aboutVisual = document.querySelector(".about__visual");
const aboutHeading = document.querySelector(".about .section-heading");

processHeading?.classList.add("reveal--from-left");
aboutVisual?.classList.add("reveal--from-left");
aboutHeading?.classList.add("reveal--from-right");

const revealElements = document.querySelectorAll(".reveal");

if (prefersReducedMotion || !("IntersectionObserver" in window)) {
    revealElements.forEach(function (element) {
        element.classList.add("is-visible");
    });
} else {
    const revealObserver = new IntersectionObserver(function (entries, observer) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) {
                return;
            }

            entry.target.classList.add("is-visible");
            observer.unobserve(entry.target);
        });
    }, {
        threshold: 0.14,
        rootMargin: "0px 0px -8% 0px"
    });

    revealElements.forEach(function (element) {
        revealObserver.observe(element);
    });
}

const navigationLinks = document.querySelectorAll('.nav-links a[href^="#"]');
const observedSections = Array.from(navigationLinks)
    .map(function (link) {
        return document.querySelector(link.getAttribute("href"));
    })
    .filter(Boolean);

if ("IntersectionObserver" in window && observedSections.length) {
    const sectionObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) {
                return;
            }

            navigationLinks.forEach(function (link) {
                link.classList.toggle("is-active", link.getAttribute("href") === `#${entry.target.id}`);
            });
        });
    }, {
        rootMargin: "-30% 0px -60% 0px",
        threshold: 0
    });

    observedSections.forEach(function (section) {
        sectionObserver.observe(section);
    });
}

let scrollFramePending = false;

function updateScrollEffects() {
    const scrollTop = window.scrollY;

    siteHeader?.classList.toggle("site-header--scrolled", scrollTop > 12);

    if (heroImage && !prefersReducedMotion) {
        const heroHeight = heroImage.parentElement?.offsetHeight || window.innerHeight;
        const heroProgress = Math.min(scrollTop / heroHeight, 1);
        const shift = heroProgress * 38;
        const shoeDrift = heroProgress * -22;
        heroImage.style.setProperty("--hero-shift", `${shift}px`);
        heroImage.style.setProperty("--shoe-drift", `${shoeDrift}px`);
    }

    scrollFramePending = false;
}

window.addEventListener("scroll", function () {
    if (scrollFramePending) {
        return;
    }

    scrollFramePending = true;
    requestAnimationFrame(updateScrollEffects);
}, { passive: true });

updateScrollEffects();
