const menuButton = document.querySelector(".menu-toggle");
const menu = document.querySelector(".nav-menu");
const siteHeader = document.querySelector(".site-header");
const heroImage = document.querySelector(".hero__image");
const heroEyebrow = document.querySelector(".hero .eyebrow");
const heroHeadlineLines = document.querySelectorAll(".hero__headline-line");
const heroIntro = document.querySelector(".hero__intro");
const heroButtons = document.querySelectorAll(".hero .button-row .button");
const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

if (window.gsap && heroImage) {
    if (window.ScrollTrigger) {
        gsap.registerPlugin(ScrollTrigger);
    }

    if (prefersReducedMotion) {
        gsap.set([heroEyebrow, heroHeadlineLines, heroIntro, heroButtons, heroImage], {
            clearProps: "all"
        });
    } else {
        const heroTimeline = gsap.timeline({ defaults: { overwrite: "auto" } });

        heroTimeline
            .fromTo(heroEyebrow,
                { y: 20, autoAlpha: 0 },
                { y: 0, autoAlpha: 1, duration: 0.6, ease: "power3.out" },
                0
            )
            .fromTo(heroHeadlineLines,
                { y: 20, autoAlpha: 0 },
                { y: 0, autoAlpha: 1, duration: 0.7, stagger: 0.12, ease: "power3.out" },
                0.12
            )
            .fromTo(heroIntro,
                { y: 14, autoAlpha: 0 },
                { y: 0, autoAlpha: 1, duration: 0.6, ease: "power2.out" },
                0.5
            )
            .fromTo(heroButtons,
                { scale: 0.95, autoAlpha: 0 },
                { scale: 1, autoAlpha: 1, duration: 0.5, stagger: 0.07, ease: "back.out(1.4)" },
                0.72
            )
            .fromTo(heroImage,
                { "--hero-enter-x": "40px", autoAlpha: 0 },
                { "--hero-enter-x": "0px", autoAlpha: 1, duration: 0.9, ease: "power3.out" },
                0.2
            );

        heroTimeline.eventCallback("onComplete", function () {
            gsap.to(heroImage, {
                "--hero-float-y": "-6px",
                duration: 3,
                repeat: -1,
                yoyo: true,
                ease: "sine.inOut"
            });
        });

        if (window.ScrollTrigger) {
            gsap.to(heroImage, {
                "--hero-scroll-y": "38px",
                "--shoe-drift": "-22px",
                ease: "none",
                scrollTrigger: {
                    trigger: ".hero",
                    start: "top top",
                    end: "bottom top",
                    scrub: true
                }
            });
        }

        heroButtons.forEach(function (button) {
            const restingShadow = getComputedStyle(button).boxShadow;
            const hoverShadow = button.classList.contains("button--dark")
                ? "0 12px 28px rgba(29, 29, 29, 0.24)"
                : "0 10px 24px rgba(29, 29, 29, 0.12)";

            button.addEventListener("mouseenter", function () {
                gsap.to(button, {
                    scale: 1.03,
                    boxShadow: hoverShadow,
                    duration: 0.25,
                    ease: "power2.out",
                    overwrite: "auto"
                });
            });

            button.addEventListener("mouseleave", function () {
                gsap.to(button, {
                    scale: 1,
                    boxShadow: restingShadow,
                    duration: 0.3,
                    ease: "power3.out",
                    overwrite: "auto"
                });
            });
        });
    }
}

if (menuButton && menu) {
    const menuButtonLabel = menuButton.querySelector(".sr-only");

    function closeMenu() {
        menuButton.setAttribute("aria-expanded", "false");
        menu.classList.remove("nav-menu--open");
        if (menuButtonLabel) {
            menuButtonLabel.textContent = "Open navigation menu";
        }
    }

    menuButton.addEventListener("click", function () {
        const isOpen = menuButton.getAttribute("aria-expanded") === "true";
        menuButton.setAttribute("aria-expanded", String(!isOpen));
        menu.classList.toggle("nav-menu--open");
        if (menuButtonLabel) {
            menuButtonLabel.textContent = isOpen ? "Open navigation menu" : "Close navigation menu";
        }
    });

    const menuLinks = menu.querySelectorAll("a");
    menuLinks.forEach(function (link) {
        link.addEventListener("click", function () {
            closeMenu();
        });
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && menu.classList.contains("nav-menu--open")) {
            closeMenu();
            menuButton.focus();
        }
    });

    document.addEventListener("click", function (event) {
        if (event.target instanceof Node
            && !menu.contains(event.target)
            && !menuButton.contains(event.target)) {
            closeMenu();
        }
    });

    window.addEventListener("resize", function () {
        if (window.innerWidth > 760) {
            closeMenu();
        }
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
