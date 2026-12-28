<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Illuminate\Validation\ValidationException;

class CertificateTemplateSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i',
        'u', 's', 'strike', 'h1', 'h2', 'h3', 'h4',
        'ol', 'ul', 'li', 'blockquote', 'div', 'span',
    ];

    private const BLOCKED_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed',
        'svg', 'math', 'form', 'input', 'button',
        'textarea', 'select', 'link', 'meta', 'base',
        'template', 'noscript', 'img', 'video', 'audio',
    ];

    private const ALLOWED_CLASSES = [
        'ql-align-left',
        'ql-align-center',
        'ql-align-right',
        'ql-align-justify',
    ];

    public function sanitize(string $html): string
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
                . '<meta charset="UTF-8">'
                . '</head><body>'
                . $html
                . '</body></html>',
                LIBXML_NONET
            );

            if (! $loaded) {
                throw ValidationException::withMessages([
                    'body_template' => 'Invalid certificate HTML content.',
                ]);
            }

            $body = $document->getElementsByTagName('body')->item(0);

            if (! $body) {
                throw ValidationException::withMessages([
                    'body_template' => 'Certificate content could not be processed.',
                ]);
            }

            $this->validateAttributes($body);
            $this->normalizeLists($body);
            $this->sanitizeChildren($body);

            $cleanHtml = '';

            foreach ($body->childNodes as $child) {
                $cleanHtml .= $document->saveHTML($child);
            }

            $visibleText = preg_replace(
                '/[\s\x{00A0}\x{200B}\x{FEFF}]+/u',
                '',
                $body->textContent
            );

            if ($visibleText === null || $visibleText === '') {
                throw ValidationException::withMessages([
                    'body_template' => 'Certificate content cannot be empty.',
                ]);
            }

            return trim($cleanHtml);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function validateAttributes(DOMNode $parent): void
    {
        if ($parent instanceof DOMElement) {
            foreach ($parent->attributes as $attribute) {
                if (
                    str_contains($attribute->value, '{')
                    || str_contains($attribute->value, '}')
                ) {
                    throw ValidationException::withMessages([
                        'body_template' =>
                            'Placeholders cannot appear inside HTML attributes.',
                    ]);
                }
            }
        }

        foreach ($parent->childNodes as $child) {
            $this->validateAttributes($child);
        }
    }

    private function normalizeLists(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $this->normalizeLists($child);

            if (! in_array(strtolower($child->tagName), ['ol', 'ul'], true)) {
                continue;
            }

            $items = iterator_to_array($child->childNodes);

            $hasQuillItems = false;

            foreach ($items as $item) {
                if (
                    $item instanceof DOMElement
                    && strtolower($item->tagName) === 'li'
                    && $item->hasAttribute('data-list')
                ) {
                    $hasQuillItems = true;
                    break;
                }
            }

            if (! $hasQuillItems) {
                continue;
            }

            $currentList = null;
            $currentTag = null;

            foreach ($items as $item) {
                if (
                    $item instanceof DOMText
                    && trim($item->textContent) === ''
                ) {
                    continue;
                }

                if (
                    ! $item instanceof DOMElement
                    || strtolower($item->tagName) !== 'li'
                ) {
                    throw ValidationException::withMessages([
                        'body_template' => 'Invalid list structure.',
                    ]);
                }

                $listType = $item->getAttribute('data-list');

                $tag = match ($listType) {
                    'bullet' => 'ul',
                    'ordered' => 'ol',
                    '' => strtolower($child->tagName),
                    default => throw ValidationException::withMessages([
                        'body_template' => 'Unsupported list type.',
                    ]),
                };

                if ($currentList === null || $currentTag !== $tag) {
                    $currentList = $child->ownerDocument->createElement($tag);

                    if ($child->hasAttribute('class')) {
                        $currentList->setAttribute(
                            'class',
                            $child->getAttribute('class')
                        );
                    }

                    $parent->insertBefore($currentList, $child);
                    $currentTag = $tag;
                }

                $item->removeAttribute('data-list');
                $currentList->appendChild($item);
            }

            $parent->removeChild($child);
        }
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if ($child instanceof DOMText) {
                continue;
            }

            if (! $child instanceof DOMElement) {
                $parent->removeChild($child);
                continue;
            }

            $tag = strtolower($child->tagName);

            $classes = preg_split(
                '/\s+/',
                trim($child->getAttribute('class')),
                -1,
                PREG_SPLIT_NO_EMPTY
            ) ?: [];

            if (
                in_array($tag, self::BLOCKED_TAGS, true)
                || ($tag === 'span' && in_array('ql-ui', $classes, true))
            ) {
                $parent->removeChild($child);
                continue;
            }

            $this->sanitizeChildren($child);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild) {
                    $parent->insertBefore($child->firstChild, $child);
                }

                $parent->removeChild($child);
                continue;
            }

            $this->sanitizeAttributes($child);
        }
    }

    private function sanitizeAttributes(DOMElement $element): void
    {
        $classes = preg_split(
            '/\s+/',
            trim($element->getAttribute('class')),
            -1,
            PREG_SPLIT_NO_EMPTY
        ) ?: [];

        $allowedClasses = array_values(
            array_unique(
                array_intersect($classes, self::ALLOWED_CLASSES)
            )
        );

        while ($element->attributes->length > 0) {
            $element->removeAttributeNode(
                $element->attributes->item(0)
            );
        }

        if ($allowedClasses !== []) {
            $element->setAttribute(
                'class',
                implode(' ', $allowedClasses)
            );
        }
    }
}
