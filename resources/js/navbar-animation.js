
document.addEventListener("DOMContentLoaded", function () {
    const navbar = document.querySelector(".nexora-navbar");

    if (!navbar) return;

    function updateNavbar() {
        navbar.classList.toggle("scrolled", window.scrollY > 30);
    }

    updateNavbar();

    window.addEventListener("scroll", updateNavbar, {
        passive: true
    });
});
