document.addEventListener("DOMContentLoaded", () => {
    const filterForm = document.querySelector("#resident-filter-form");
    const searchInput = filterForm?.querySelector('input[name="search"]');
    let searchTimeout;

    searchInput?.addEventListener("input", () => {
        window.clearTimeout(searchTimeout);
        searchTimeout = window.setTimeout(() => filterForm.requestSubmit(), 300);
    });

    filterForm?.querySelectorAll("select").forEach((select) => {
        select.addEventListener("change", () => filterForm.requestSubmit());
    });

    const photoInput = document.querySelector("#resident-photo-input");
    const photoPreview = document.querySelector("#resident-photo-preview");

    photoInput?.addEventListener("change", () => {
        const [file] = photoInput.files ?? [];
        if (file && photoPreview) {
            photoPreview.src = URL.createObjectURL(file);
        }
    });

    document.querySelectorAll("[data-delete-form]").forEach((form) => {
        form.addEventListener("submit", (event) => {
            if (!window.confirm("Delete this resident record? This action cannot be undone.")) {
                event.preventDefault();
            }
        });
    });
});
