
document.addEventListener("DOMContentLoaded", function () {
    const toggle = document.getElementById("themeToggle");

    if (!toggle) return;

    const savedTheme = localStorage.getItem("nexora-theme");

    if (savedTheme === "dark") {
        document.body.classList.add("dark-mode");
        toggle.textContent = "☀️";
    }

    toggle.addEventListener("click", function () {
        document.body.classList.toggle("dark-mode");

        const dark = document.body.classList.contains("dark-mode");

        toggle.textContent = dark ? "☀️" : "🌙";

        localStorage.setItem(
            "nexora-theme",
            dark ? "dark" : "light"
        );
    });
});
