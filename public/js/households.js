
document.addEventListener('DOMContentLoaded', () => {
    const filterForm = document.querySelector('#household-filter-form');

    if (filterForm) {
        const searchInput = filterForm.querySelector('input[name="search"]');
        const purokSelect = filterForm.querySelector('select[name="purok_id"]');

        let searchTimeout;

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                clearTimeout(searchTimeout);

                searchTimeout = setTimeout(() => {
                    filterForm.requestSubmit();
                }, 300);
            });
        }

        if (purokSelect) {
            purokSelect.addEventListener('change', () => {
                filterForm.requestSubmit();
            });
        }
    }

    document.querySelectorAll('[data-delete-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const confirmed = window.confirm(
                'Are you sure you want to delete this household?'
            );

            if (!confirmed) {
                event.preventDefault();
            }
        });
    });
});
