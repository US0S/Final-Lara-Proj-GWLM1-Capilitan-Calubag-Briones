document.addEventListener("DOMContentLoaded", () => {
    const navigation = document.getElementById("primary-navigation");
    const toggle = document.querySelector(".navigation-toggle");
    const backdrop = document.querySelector("[data-navigation-backdrop]");

    if (!navigation || !toggle) {
        return;
    }

    const closeNavigation = () => {
        navigation.classList.remove("is-open");
        toggle.setAttribute("aria-expanded", "false");
        if (backdrop instanceof HTMLButtonElement) {
            backdrop.hidden = true;
        }
    };

    toggle.addEventListener("click", () => {
        const isOpen = navigation.classList.toggle("is-open");
        toggle.setAttribute("aria-expanded", String(isOpen));
        if (backdrop instanceof HTMLButtonElement) {
            backdrop.hidden = !isOpen;
        }
    });

    navigation.addEventListener("click", (event) => {
        if (event.target instanceof Element && event.target.closest(".navigation-link")) {
            closeNavigation();
        }
    });

    backdrop?.addEventListener("click", closeNavigation);
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            closeNavigation();
        }
    });

    window.addEventListener("resize", () => {
        if (window.matchMedia("(min-width: 761px)").matches) {
            closeNavigation();
        }
    });
});
