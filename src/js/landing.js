const menuButton = document.querySelector(".menu-toggle");
const menu = document.querySelector(".nav-menu");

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
