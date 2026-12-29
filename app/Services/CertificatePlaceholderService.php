<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Illuminate\Validation\ValidationException;

class CertificatePlaceholderService
{
    public const AUTOMATIC_FIELDS = [
        'resident_name',
        'resident_code',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'birth_date',
        'birthplace',
        'citizenship',
        'civil_status',
        'sex',
        'occupation',
        'address',
        'household_code',
        'purok',
        'barangay_name',
        'municipality',
        'province',
        'control_number',
        'certificate_type',
        'certificate_code',
        'issued_at',
        'issued_at_iso',
    ];

    public const RESERVED_FIELDS = [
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
        'updated_at',
    ];

    private const PLACEHOLDER_PATTERN =
        '/\{\{[ \t\r\n]*([a-z][a-z0-9_]*)[ \t\r\n]*\}\}/';

    /**
     * @return list<string>
     */
    public function automaticFields(): array
    {
        return self::AUTOMATIC_FIELDS;
    }

    /**
     * @return list<string>
     */
    public function extractPlaceholders(string $html): array
    {
        $body = $this->parseHtml($html);

        $fields = [];

        $this->inspectNode($body, $fields);

        // Ensure every detected placeholder can also be
        // replaced by the existing certificate renderer.
        preg_match_all(
            self::PLACEHOLDER_PATTERN,
            $html,
            $matches
        );

        if ($fields !== ($matches[1])) {
            throw ValidationException::withMessages([
                'body_template' => 'Placeholders must use plain, uninterrupted text.',
            ]);
        }

        return array_values(array_unique($fields));
    }

    public function isProtected(string $field): bool
    {
        return in_array(
            $field,
            array_merge(
                self::AUTOMATIC_FIELDS,
                self::RESERVED_FIELDS
            ),
            true
        );
    }

    /**
     * @param  array<array-key, mixed>  $editableFields
     * @return array<array-key, mixed>
     */
    public function validate(
        string $html,
        array $editableFields
    ): array {
        $errors = [];

        if (! array_is_list($editableFields)) {
            throw ValidationException::withMessages([
                'editable_fields' => 'Editable fields must be provided as a list.',
            ]);
        }

        if (count($editableFields) > 30) {
            $errors['editable_fields'][] =
                'A template may contain up to 30 editable fields.';
        }

        $seen = [];

        foreach ($editableFields as $field) {
            if (
                ! is_string($field)
                || strlen($field) > 64
                || ! preg_match('/^[a-z][a-z0-9_]*$/D', $field)
            ) {
                $errors['editable_fields'][] =
                    'An editable field has an invalid name.';

                continue;
            }

            if (in_array($field, $seen, true)) {
                $errors['editable_fields'][] =
                    "The field {$field} is duplicated.";
            }

            $seen[] = $field;

            if ($this->isProtected($field)) {
                $errors['editable_fields'][] =
                    "The field {$field} is protected and cannot be editable.";
            }
        }

        $placeholders = $this->extractPlaceholders($html);

        $allowed = array_merge(
            self::AUTOMATIC_FIELDS,
            ['purpose'],
            $seen
        );

        foreach ($placeholders as $placeholder) {
            if (! in_array($placeholder, $allowed, true)) {
                $errors['body_template'][] =
                    "Unknown placeholder: {$placeholder}.";
            }
        }

        foreach ($seen as $field) {
            if (! in_array($field, $placeholders, true)) {
                $errors['editable_fields'][] =
                    "The editable field {$field} is not used in the certificate content.";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $placeholders;
    }

    private function parseHtml(string $html): DOMElement
    {
        if (strlen($html) > 400000) {
            throw ValidationException::withMessages([
                'body_template' => 'Certificate content is too large.',
            ]);
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        try {
            $loaded = $document->loadHTML(
                '<!DOCTYPE html><html><head>'
                .'<meta charset="UTF-8">'
                .'</head><body>'
                .$html
                .'</body></html>',
                LIBXML_NONET
            );

            $body = $document
                ->getElementsByTagName('body')
                ->item(0);

            if (! $loaded || ! $body instanceof DOMElement) {
                throw ValidationException::withMessages([
                    'body_template' => 'Invalid certificate HTML content.',
                ]);
            }

            return $body;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /**
     * @param  list<string>  $fields
     */
    private function inspectNode(
        DOMNode $node,
        array &$fields
    ): void {
        if ($node instanceof DOMText) {
            $text = $node->textContent;

            preg_match_all(
                self::PLACEHOLDER_PATTERN,
                $text,
                $matches
            );

            foreach ($matches[1] as $field) {
                $fields[] = $field;
            }

            $remaining = preg_replace(
                self::PLACEHOLDER_PATTERN,
                '',
                $text
            );

            if (
                $remaining === null
                || str_contains($remaining, '{')
                || str_contains($remaining, '}')
            ) {
                throw ValidationException::withMessages([
                    'body_template' => 'A placeholder is malformed or split across formatting elements.',
                ]);
            }

            return;
        }

        if ($node instanceof DOMElement) {
            foreach ($node->attributes as $attribute) {
                if (
                    str_contains($attribute->value, '{')
                    || str_contains($attribute->value, '}')
                ) {
                    throw ValidationException::withMessages([
                        'body_template' => 'Placeholders cannot appear inside HTML attributes.',
                    ]);
                }
            }
        }

        foreach ($node->childNodes as $child) {
            $this->inspectNode($child, $fields);
        }
    }
}
