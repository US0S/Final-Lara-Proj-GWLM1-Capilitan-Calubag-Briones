(() => {
    const filterForm = document.querySelector("#staff-filter-form");
    const searchInput = document.querySelector("[data-staff-search]");
    let searchTimer;

    if (filterForm instanceof HTMLFormElement) {
        filterForm.querySelectorAll("[data-staff-filter]").forEach((filter) => {
            filter.addEventListener("change", () => filterForm.requestSubmit());
        });
    }

    if (searchInput instanceof HTMLInputElement && filterForm instanceof HTMLFormElement) {
        searchInput.addEventListener("input", () => {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(() => filterForm.requestSubmit(), 350);
        });
    }

    const dialog = document.querySelector("[data-delete-dialog]");
    const deleteForm = document.querySelector("[data-delete-form]");
    const deleteName = document.querySelector("[data-delete-name]");
    const cancelButton = document.querySelector("[data-delete-cancel]");

    if (
        !(dialog instanceof HTMLDialogElement) ||
        !(deleteForm instanceof HTMLFormElement) ||
        !(deleteName instanceof HTMLElement) ||
        !(cancelButton instanceof HTMLButtonElement)
    ) {
        return;
    }

    document.querySelectorAll("[data-delete-trigger]").forEach((trigger) => {
        trigger.addEventListener("click", () => {
            if (!(trigger instanceof HTMLButtonElement)) {
                return;
            }

            deleteForm.action = trigger.dataset.deleteUrl ?? "";
            deleteName.textContent = trigger.dataset.accountName ?? "this account";
            dialog.showModal();
        });
    });

    cancelButton.addEventListener("click", () => dialog.close());
    dialog.addEventListener("click", (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
})();
