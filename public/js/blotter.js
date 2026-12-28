
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    /*
    |--------------------------------------------------------------------------
    | Delete Confirmation
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll(
        '[data-blotter-delete-form]'
    ).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(
                'Are you sure you want to delete this blotter record? '
                + 'This action cannot be undone.'
            )) {
                event.preventDefault();
            }
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Date Range Validation
    |--------------------------------------------------------------------------
    */

    const dateFrom = document.getElementById(
        'blotter-date-from'
    );

    const dateTo = document.getElementById(
        'blotter-date-to'
    );

    const filterForm = document.getElementById(
        'blotter-filter-form'
    );

    function validateDateRange() {
        if (!dateFrom || !dateTo) {
            return true;
        }

        dateTo.min = dateFrom.value || '';
        dateTo.setCustomValidity('');

        if (
            dateFrom.value
            && dateTo.value
            && dateTo.value < dateFrom.value
        ) {
            dateTo.setCustomValidity(
                'The ending date cannot be earlier than the starting date.'
            );

            return false;
        }

        return true;
    }

    if (dateFrom && dateTo) {
        dateFrom.addEventListener('change', validateDateRange);
        dateTo.addEventListener('change', validateDateRange);

        validateDateRange();
    }

    if (filterForm) {
        filterForm.addEventListener('submit', function (event) {
            if (!validateDateRange()) {
                event.preventDefault();
                dateTo.reportValidity();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Searchable Resident Selectors
    |--------------------------------------------------------------------------
    */

    const pickers = Array.from(
        document.querySelectorAll('[data-resident-picker]')
    ).map(function (container) {

        const select = container.querySelector(
            '[data-resident-select]'
        );

        return {
            container: container,
            select: select,
            search: container.querySelector(
                '[data-resident-search]'
            ),
            count: container.querySelector(
                '[data-resident-count]'
            ),
            summary: container.querySelector(
                '[data-resident-summary]'
            ),
            options: Array.from(select.options).map(
                function (option) {
                    return option.cloneNode(true);
                }
            )
        };
    });

    function normalize(value) {
        return String(value || '')
            .toLowerCase()
            .trim();
    }

    function updateSummary(picker) {
        const option = picker.select.selectedOptions[0];

        if (!option || !option.value) {
            picker.summary.hidden = true;
            return;
        }

        picker.summary.hidden = false;

        picker.summary.querySelector(
            '[data-summary-name]'
        ).textContent = option.dataset.name || '';

        picker.summary.querySelector(
            '[data-summary-code]'
        ).textContent = option.dataset.code || '';

        picker.summary.querySelector(
            '[data-summary-address]'
        ).textContent =
            (option.dataset.household || '')
            + ' | '
            + (option.dataset.purok || '');
    }

    function refreshPicker(picker) {
        const currentValue = picker.select.value;

        const otherPicker = pickers.find(function (item) {
            return item !== picker;
        });

        const excludedValue = otherPicker
            ? otherPicker.select.value
            : '';

        const terms = normalize(picker.search.value)
            .split(/\s+/)
            .filter(Boolean);

        let matchCount = 0;

        picker.select.replaceChildren();

        picker.options.forEach(function (original) {
            const option = original.cloneNode(true);

            if (!option.value) {
                picker.select.appendChild(option);
                return;
            }

            const searchText = normalize(
                option.dataset.search
                + ' '
                + option.textContent
            );

            const matches = terms.every(function (term) {
                return searchText.includes(term);
            });

            const excluded = option.value === excludedValue;

            if (matches && !excluded) {
                matchCount++;
            }

            if (
                option.value === currentValue
                || (matches && !excluded)
            ) {
                option.disabled = excluded;
                picker.select.appendChild(option);
            }
        });

        picker.select.value = currentValue;

        if (picker.select.value !== currentValue) {
            picker.select.value = '';
        }

        picker.count.textContent =
            matchCount
            + (matchCount === 1
                ? ' matching resident'
                : ' matching residents');

        updateSummary(picker);
    }

    function validateParties() {
        if (pickers.length !== 2) {
            return;
        }

        const complainant = pickers[0].select;
        const respondent = pickers[1].select;

        respondent.setCustomValidity('');

        if (
            complainant.value
            && respondent.value
            && complainant.value === respondent.value
        ) {
            respondent.setCustomValidity(
                'The complainant and respondent must be different residents.'
            );
        }
    }

    pickers.forEach(function (picker) {

        picker.search.addEventListener('input', function () {
            refreshPicker(picker);
            validateParties();
        });

        picker.search.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                picker.select.focus();
            }
        });

        picker.select.addEventListener('change', function () {
            pickers.forEach(refreshPicker);
            validateParties();
        });
    });

    pickers.forEach(refreshPicker);
    validateParties();

    /*
    |--------------------------------------------------------------------------
    | Case Action Validation
    |--------------------------------------------------------------------------
    */

    const status = document.getElementById(
        'blotter-case-status'
    );

    const actionTaken = document.getElementById(
        'blotter-action-taken'
    );

    function updateActionRequirement() {
        if (!status || !actionTaken) {
            return;
        }

        actionTaken.required = [
            'ongoing',
            'settled',
            'referred'
        ].includes(status.value);
    }

    if (status && actionTaken) {
        status.addEventListener(
            'change',
            updateActionRequirement
        );

        updateActionRequirement();
    }
});
