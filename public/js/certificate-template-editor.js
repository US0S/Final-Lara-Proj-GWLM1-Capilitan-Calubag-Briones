
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('certificate-template-form');
    const body = document.getElementById('body_template');
    const fieldList = document.getElementById('custom-fields-list');
    const addButton = document.getElementById('add-custom-field');
    const changeStatus = document.getElementById('editor-change-status');
    const publishForm = document.getElementById('publish-template-form');
    const publishButton = document.getElementById('publish-template-button');
    const discardForm = document.getElementById('discard-template-form');

    if (!form || !body || !fieldList || !addButton) {
        return;
    }

    const blocked = form.querySelector('fieldset')?.disabled === true;
    const publishInitiallyDisabled = publishButton?.disabled === true;

    let dirty = false;
    let submitting = false;

    const protectedFields = new Set([
        ...Array.from(
            document.querySelectorAll('[data-placeholder]')
        ).map(button => button.dataset.placeholder)
            .filter(field => field !== 'purpose'),

        'id',
        'resident_id',
        'certificate_type_id',
        'certificate_request_id',
        'certificate_number',
        'template_code',
        'template_version',
        'issued_by',
        'pdf_path',
        'required_fee',
        'status',
        'created_at',
        'updated_at'
    ]);

    function markDirty() {
        if (blocked) {
            return;
        }

        dirty = true;

        if (changeStatus) {
            changeStatus.textContent = 'Unsaved changes - save your draft first';
            changeStatus.classList.add('is-dirty');
        }

        if (publishButton) {
            publishButton.disabled = true;
        }
    }

    let quill = null;
    let lastSelection = null;

    const editorHost = document.getElementById('quill-editor');

    if (editorHost && typeof Quill !== 'undefined') {
        try {
            quill = new Quill(editorHost, {
                theme: 'snow',
                modules: {
                    toolbar: [
                        [{ header: [1, 2, 3, 4, false] }],
                        ['bold', 'italic', 'underline', 'strike'],
                        [{ align: [] }],
                        [{ list: 'ordered' }, { list: 'bullet' }],
                        ['blockquote'],
                        ['clean']
                    ]
                },
                formats: [
                    'header', 'bold', 'italic', 'underline',
                    'strike', 'align', 'list', 'blockquote'
                ]
            });

            const initialContent = quill.clipboard.convert({
                html: body.value
            });

            quill.setContents(initialContent, 'silent');

            editorHost.hidden = false;
            body.hidden = true;
            body.required = false;

            quill.enable(!blocked);

            quill.on('selection-change', range => {
                if (range) {
                    lastSelection = range;
                }
            });

            quill.on('text-change', () => {
                body.value = quill.getSemanticHTML();
                markDirty();
            });

            form.addEventListener('submit', event => {
                if (!quill.getText().trim()) {
                    event.preventDefault();
                    submitting = false;
                    alert('Certificate content is required.');
                    quill.focus();
                    return;
                }

                if (body.value.length > 100000) {
                    event.preventDefault();
                    submitting = false;
                    alert('Certificate content is too long.');
                }
            });

        } catch (error) {
            console.error('Quill initialization failed:', error);
            quill = null;
            editorHost.hidden = true;
            body.hidden = false;
            body.required = true;

            const toolbar = editorHost.previousElementSibling;
            if (toolbar?.classList.contains('ql-toolbar')) {
                toolbar.hidden = true;
            }
        }
    }

    function insertPlaceholder(field) {
        if (blocked || !/^[a-z][a-z0-9_]*$/.test(field)) {
            return;
        }

        const placeholder = `{{ ${field} }}`;

        if (quill) {
            const range = quill.getSelection() ||
                lastSelection ||
                { index: quill.getLength() - 1, length: 0 };

            const index = Math.min(
                range.index,
                quill.getLength() - 1
            );

            const length = Math.min(
                range.length,
                quill.getLength() - 1 - index
            );

            if (length > 0) {
                quill.deleteText(index, length, 'user');
            }

            quill.insertText(index, placeholder, 'user');
            quill.setSelection(index + placeholder.length, 0, 'silent');

            lastSelection = {
                index: index + placeholder.length,
                length: 0
            };

            body.value = quill.getSemanticHTML();
            markDirty();
            quill.focus();
            return;
        }

        const start = body.selectionStart;
        const end = body.selectionEnd;

        body.setRangeText(
            placeholder,
            start,
            end,
            'end'
        );

        body.focus();
        markDirty();
    }

    function validateField(input) {
        const field = input.value.trim();

        input.setCustomValidity('');

        if (!/^[a-z][a-z0-9_]{0,63}$/.test(field)) {
            input.setCustomValidity(
                'Use lowercase letters, numbers and underscores. Start with a letter.'
            );

            return false;
        }

        if (protectedFields.has(field)) {
            input.setCustomValidity(
                'This field is protected and cannot be customized.'
            );

            return false;
        }

        const duplicates = Array.from(
            fieldList.querySelectorAll('input[name="editable_fields[]"]')
        ).filter(other =>
            other !== input && other.value.trim() === field
        );

        if (duplicates.length > 0) {
            input.setCustomValidity(
                'This custom field already exists.'
            );

            return false;
        }

        return true;
    }

    function validateAllFields() {
        let valid = true;

        fieldList.querySelectorAll(
            'input[name="editable_fields[]"]'
        ).forEach(input => {
            if (!validateField(input)) {
                valid = false;
            }
        });

        return valid;
    }

    function updateAddButton() {
        addButton.disabled = blocked ||
            fieldList.querySelectorAll('.editor-custom-field').length >= 30;
    }

    function createCustomField() {
        if (blocked) {
            return;
        }

        if (fieldList.querySelectorAll('.editor-custom-field').length >= 30) {
            alert('A template may contain up to 30 custom fields.');
            return;
        }

        const row = document.createElement('div');
        row.className = 'editor-custom-field';

        const input = document.createElement('input');
        input.type = 'text';
        input.name = 'editable_fields[]';
        input.maxLength = 64;
        input.pattern = '[a-z][a-z0-9_]*';
        input.placeholder = 'example: additional_remarks';
        input.required = true;

        const insertButton = document.createElement('button');
        insertButton.type = 'button';
        insertButton.className = 'editor-insert-custom';
        insertButton.textContent = 'Insert';

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'editor-remove-field';
        removeButton.textContent = 'Remove';

        row.append(input, insertButton, removeButton);
        fieldList.appendChild(row);

        input.focus();

        updateAddButton();
        markDirty();
    }

    document.querySelectorAll('[data-placeholder]').forEach(button => {
        button.addEventListener('click', () => {
            insertPlaceholder(button.dataset.placeholder);
        });
    });

    addButton.addEventListener('click', createCustomField);

    fieldList.addEventListener('click', event => {
        if (blocked) {
            return;
        }

        const button = event.target.closest('button');

        if (!button) {
            return;
        }

        const row = button.closest('.editor-custom-field');

        if (!row) {
            return;
        }

        const input = row.querySelector('input');

        if (button.classList.contains('editor-insert-custom')) {
            if (validateField(input)) {
                insertPlaceholder(input.value.trim());
            } else {
                input.reportValidity();
            }
        }

        if (button.classList.contains('editor-remove-field')) {
            const field = input.value.trim();

            if (field && !confirm(
                `Remove "${field}" from custom fields? Remember to remove its placeholder from the certificate body.`
            )) {
                return;
            }

            row.remove();

            validateAllFields();
            updateAddButton();
            markDirty();
        }
    });

    fieldList.addEventListener('input', validateAllFields);

    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);

    form.addEventListener('submit', event => {
        if (blocked || !validateAllFields()) {
            event.preventDefault();
            form.reportValidity();
            return;
        }

        submitting = true;
    });

    publishForm?.addEventListener('submit', event => {
        if (dirty || blocked || publishInitiallyDisabled) {
            event.preventDefault();
            alert('Save your changes and reload the current draft before publishing.');
            return;
        }

        if (!confirm(
            'Publish this saved draft as a new certificate template version?'
        )) {
            event.preventDefault();
            return;
        }

        submitting = true;
    });

    discardForm?.addEventListener('submit', event => {
        if (discardForm.querySelector('button[type="submit"]')?.disabled) {
            event.preventDefault();
            return;
        }

        if (!confirm(
            'Discard the saved draft? All unpublished changes will be lost.'
        )) {
            event.preventDefault();
            return;
        }

        submitting = true;
    });

    window.addEventListener('beforeunload', event => {
        if (dirty && !submitting) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    updateAddButton();

    // Validation redirects may contain unsaved form values.
    if (document.querySelector('.editor-alert-error') && !blocked) {
        markDirty();
    }
});


// Certificate asset live previews
document.addEventListener('DOMContentLoaded', function () {
    ['logo', 'seal'].forEach(function (asset) {
        const input = document.getElementById(asset + '_image');
        const preview = document.getElementById(asset + '-preview');
        const empty = document.getElementById(asset + '-empty');
        const remove = document.getElementById('remove_' + asset);

        if (!input || !preview || !empty || !remove) {
            return;
        }

        const savedImage = preview.getAttribute('src') || '';
        let objectUrl = null;

        function showImage(source) {
            preview.hidden = !source;
            empty.hidden = !!source;

            if (source) {
                preview.src = source;
            } else {
                preview.removeAttribute('src');
            }
        }

        function releasePreview() {
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = null;
            }
        }

        input.addEventListener('change', function () {
            releasePreview();

            const file = input.files[0];

            if (!file) {
                showImage(remove.checked ? '' : savedImage);
                return;
            }

            if (!['image/jpeg', 'image/png'].includes(file.type)) {
                alert('Please select a JPG or PNG image.');
                input.value = '';
                showImage(remove.checked ? '' : savedImage);
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                alert('The image must not exceed 2 MB.');
                input.value = '';
                showImage(remove.checked ? '' : savedImage);
                return;
            }

            remove.checked = false;
            objectUrl = URL.createObjectURL(file);
            showImage(objectUrl);
        });

        remove.addEventListener('change', function () {
            if (remove.checked) {
                input.value = '';
                releasePreview();
                showImage('');
            } else {
                showImage(savedImage);
            }
        });

        window.addEventListener('pagehide', releasePreview);
    });
});