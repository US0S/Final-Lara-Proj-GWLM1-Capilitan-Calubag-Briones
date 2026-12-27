document.addEventListener("DOMContentLoaded", () => {
    const form = document.querySelector("[data-report-filter]");
    const dateFrom = form?.querySelector("[data-date-from]");
    const dateTo = form?.querySelector("[data-date-to]");
    const dateError = form?.querySelector("[data-date-error]");

    const validateDates = () => {
        if (
            !(dateFrom instanceof HTMLInputElement) ||
            !(dateTo instanceof HTMLInputElement) ||
            !(dateError instanceof HTMLElement)
        ) {
            return true;
        }

        dateTo.min = dateFrom.value;
        dateFrom.max = dateTo.value;
        const invalid = Boolean(dateFrom.value && dateTo.value && dateTo.value < dateFrom.value);
        dateTo.setCustomValidity(invalid ? "The end date cannot be before the start date." : "");
        dateError.textContent = invalid ? "The end date cannot be before the start date." : "";
        dateError.hidden = !invalid;
        return !invalid;
    };

    dateFrom?.addEventListener("change", validateDates);
    dateTo?.addEventListener("change", validateDates);
    form?.addEventListener("submit", (event) => {
        if (!validateDates()) {
            event.preventDefault();
            dateTo?.reportValidity();
        }
    });

    const printButton = document.querySelector("[data-report-print]");
    const printError = document.querySelector("[data-print-error]");
    printButton?.addEventListener("click", async () => {
        if (!(printButton instanceof HTMLButtonElement)) {
            return;
        }

        printButton.disabled = true;
        if (printError instanceof HTMLElement) {
            printError.hidden = true;
        }

        try {
            const response = await fetch(printButton.dataset.printUrl, {
                method: "POST",
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN":
                        document.querySelector('meta[name="csrf-token"]')?.content ?? "",
                },
            });
            if (!response.ok) {
                throw new Error(`Print logging failed with status ${response.status}.`);
            }
            window.print();
        } catch (error) {
            console.error(error);
            if (printError instanceof HTMLElement) {
                printError.textContent =
                    "The print action could not be recorded. Please try again.";
                printError.hidden = false;
            }
        } finally {
            printButton.disabled = false;
        }
    });
});
