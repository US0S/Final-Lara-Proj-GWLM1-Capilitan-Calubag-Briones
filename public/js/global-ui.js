document.addEventListener("DOMContentLoaded", () => {
    const dismissAlert = (alert) => {
        alert.classList.add("is-dismissing");
        window.setTimeout(() => alert.remove(), 180);
    };

    document.querySelectorAll("[data-flash-alert]").forEach((alert) => {
        alert.querySelector("[data-flash-dismiss]")?.addEventListener("click", () => {
            dismissAlert(alert);
        });

        const delay = Number(alert.dataset.autoDismiss);
        if (Number.isFinite(delay) && delay > 0) {
            window.setTimeout(() => dismissAlert(alert), delay);
        }
    });

    const dialog = document.querySelector("[data-delete-dialog]");
    const modalForm = dialog?.querySelector("[data-delete-modal-form]");
    const recordLabel = dialog?.querySelector("[data-delete-label]");

    if (
        !(dialog instanceof HTMLDialogElement) ||
        !(modalForm instanceof HTMLFormElement) ||
        !(recordLabel instanceof HTMLElement)
    ) {
        return;
    }

    const openDeleteDialog = (action, label) => {
        if (!action) {
            return;
        }

        const target = new URL(action, window.location.href);
        if (target.origin !== window.location.origin) {
            return;
        }

        modalForm.action = target.href;
        recordLabel.textContent = label || "this record";
        dialog.showModal();
    };

    document.addEventListener("click", (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const trigger = event.target.closest("[data-delete-trigger]");
        if (trigger) {
            openDeleteDialog(
                trigger.dataset.deleteUrl,
                trigger.dataset.deleteLabel || trigger.dataset.accountName,
            );
        }

        if (event.target.closest("[data-delete-cancel]")) {
            dialog.close();
        }

        if (event.target === dialog) {
            dialog.close();
        }
    });

    document.addEventListener("submit", (event) => {
        if (
            !(event.target instanceof HTMLFormElement) ||
            !event.target.matches("[data-delete-confirm]")
        ) {
            return;
        }

        event.preventDefault();
        openDeleteDialog(event.target.action, event.target.dataset.deleteLabel);
    });
});
