document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll("[data-password-toggle]").forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        button.addEventListener("click", () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            if (!(input instanceof HTMLInputElement)) {
                return;
            }

            const showing = input.type === "text";
            input.type = showing ? "password" : "text";
            button.textContent = showing ? "Show" : "Hide";
            button.setAttribute(
                "aria-label",
                `${showing ? "Show" : "Hide"} ${input.name.replaceAll("_", " ")}`,
            );
        });
    });

    const password = document.getElementById("account-password");
    const confirmation = document.getElementById("account-password_confirmation");
    const matchMessage = document.querySelector("[data-password-match]");
    const form = document.querySelector("[data-password-form]");

    const checkMatch = () => {
        if (
            !(password instanceof HTMLInputElement) ||
            !(confirmation instanceof HTMLInputElement) ||
            !(matchMessage instanceof HTMLElement)
        ) {
            return true;
        }

        const hasConfirmation = confirmation.value.length > 0;
        const matches = password.value === confirmation.value;
        matchMessage.textContent = !hasConfirmation
            ? ""
            : matches
              ? "New passwords match."
              : "New passwords do not match.";
        matchMessage.classList.toggle("is-match", hasConfirmation && matches);
        matchMessage.classList.toggle("is-mismatch", hasConfirmation && !matches);
        confirmation.setCustomValidity(
            hasConfirmation && !matches ? "The new passwords do not match." : "",
        );
        return !hasConfirmation || matches;
    };

    password?.addEventListener("input", checkMatch);
    confirmation?.addEventListener("input", checkMatch);
    form?.addEventListener("submit", (event) => {
        if (!checkMatch()) {
            event.preventDefault();
            confirmation?.reportValidity();
        }
    });
});
