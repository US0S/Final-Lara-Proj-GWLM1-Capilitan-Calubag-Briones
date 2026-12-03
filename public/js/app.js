document.addEventListener("DOMContentLoaded", () => {
    const navigation = document.getElementById("primary-navigation");
    const toggle = document.querySelector(".navigation-toggle");

    if (!navigation || !toggle) {
        return;
    }

    toggle.addEventListener("click", () => {
        const isOpen = navigation.classList.toggle("is-open");
        toggle.setAttribute("aria-expanded", String(isOpen));
    });

    navigation.addEventListener("click", (event) => {
        if (event.target.closest(".navigation-link")) {
            navigation.classList.remove("is-open");
            toggle.setAttribute("aria-expanded", "false");
        }
    });
});
