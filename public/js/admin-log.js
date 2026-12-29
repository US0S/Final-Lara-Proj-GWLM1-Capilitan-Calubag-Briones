document.addEventListener("DOMContentLoaded", () => {
    const search = document.querySelector("[data-log-search]");
    const rows = Array.from(document.querySelectorAll("[data-log-row]"));
    const emptyNotice = document.querySelector("[data-log-empty]");

    if (!(search instanceof HTMLInputElement) || !(emptyNotice instanceof HTMLElement)) {
        return;
    }

    const filterRows = () => {
        const term = search.value.trim().toLocaleLowerCase();
        let visibleCount = 0;

        rows.forEach((row) => {
            const visible = row.textContent.toLocaleLowerCase().includes(term);
            row.hidden = !visible;
            visibleCount += Number(visible);
        });

        emptyNotice.hidden = visibleCount > 0 || rows.length === 0;
    };

    search.addEventListener("input", filterRows);
});
