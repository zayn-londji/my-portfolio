<?php

namespace App\Services\Security;

use DOMAttr;
use DOMDocument;
use DOMElement;
use DOMNode;
use InvalidArgumentException;

class SvgSanitizerService
{
    private const MAX_BYTES = 5242880; // 5 Mo

    /** @var list<string> */
    private const DANGEROUS_TAGS = [
        'script',
        'foreignobject',
        'iframe',
        'object',
        'embed',
        'applet',
        'handler',
        'meta',
        'link',
        'base',
        'set',
        'animate',
        'animatetransform',
        'animatemotion',
    ];

    /** @var list<string> */
    private const ALLOWED_TAGS = [
        'svg',
        'g',
        'defs',
        'symbol',
        'use',
        'title',
        'desc',
        'metadata',
        'path',
        'circle',
        'ellipse',
        'rect',
        'line',
        'polyline',
        'polygon',
        'text',
        'tspan',
        'textpath',
        'lineargradient',
        'radialgradient',
        'stop',
        'clippath',
        'mask',
        'pattern',
        'filter',
        'fegaussianblur',
        'feoffset',
        'feblend',
        'fecolormatrix',
        'fecomponenttransfer',
        'fefuncr',
        'fefuncg',
        'fefuncb',
        'fefunca',
        'fecomposite',
        'fedropshadow',
        'feflood',
        'femerge',
        'femergenode',
        'femorphology',
        'feturbulence',
        'image',
        'style',
        'a',
        'switch',
        'view',
    ];

    /** @var list<string> */
    private const URL_ATTRIBUTES = [
        'href',
        'src',
        'action',
        'formaction',
    ];

    public function sanitize(string $rawSvg): string
    {
        if (trim($rawSvg) === '' || strlen($rawSvg) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Ce fichier SVG est vide ou dépasse la taille maximale autorisée (5 Mo).');
        }

        if (preg_match('/(<!DOCTYPE\b|<!ENTITY\b|<\?php\b)/i', $rawSvg) === 1) {
            throw new InvalidArgumentException('Ce fichier SVG contient des directives XML non autorisées et a été refusé.');
        }

        $previousErrors = libxml_use_internal_errors(true);
        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $dom->preserveWhiteSpace = true;
            $dom->formatOutput = false;

            $loaded = $dom->loadXML($rawSvg, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            if (! $loaded || ! $dom->documentElement instanceof DOMElement) {
                throw new InvalidArgumentException('Ce fichier SVG est invalide ou malformé.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }

        if (strtolower((string) $dom->documentElement->localName) !== 'svg') {
            throw new InvalidArgumentException('Ce fichier SVG est invalide (racine <svg> manquante).');
        }

        // Remove processing instructions (e.g. xml-stylesheet) and comments across document
        $this->removeDisallowedNodes($dom);

        // Validate and clean all elements & attributes
        $this->sanitizeElementTree($dom->documentElement);

        $sanitized = $dom->saveXML($dom->documentElement);
        if (! is_string($sanitized) || trim($sanitized) === '') {
            throw new InvalidArgumentException('Impossible d’assainir ce fichier SVG.');
        }

        return $sanitized;
    }

    private function removeDisallowedNodes(DOMNode $parent): void
    {
        $toRemove = [];

        foreach ($parent->childNodes as $child) {
            if (in_array($child->nodeType, [XML_PI_NODE, XML_COMMENT_NODE, XML_DOCUMENT_TYPE_NODE], true)) {
                $toRemove[] = $child;
                continue;
            }

            if ($child->hasChildNodes()) {
                $this->removeDisallowedNodes($child);
            }
        }

        foreach ($toRemove as $node) {
            $node->parentNode?->removeChild($node);
        }
    }

    private function sanitizeElementTree(DOMElement $element): void
    {
        $tag = strtolower((string) $element->localName);

        if (in_array($tag, self::DANGEROUS_TAGS, true)) {
            throw new InvalidArgumentException('Ce fichier SVG contient du code potentiellement dangereux et a été refusé.');
        }

        if (! in_array($tag, self::ALLOWED_TAGS, true)) {
            $element->parentNode?->removeChild($element);

            return;
        }

        if ($tag === 'style') {
            $this->assertSafeStyleContent($element->textContent);
        }

        $this->sanitizeAttributes($element, $tag);

        // Collect children first because recursion may remove editor-only nodes
        $children = [];
        foreach ($element->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $children[] = $child;
            }
        }

        foreach ($children as $childElement) {
            $this->sanitizeElementTree($childElement);
        }
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        if (! $element->hasAttributes()) {
            return;
        }

        /** @var list<DOMAttr> $attrs */
        $attrs = [];
        foreach ($element->attributes as $attr) {
            $attrs[] = $attr;
        }

        foreach ($attrs as $attr) {
            $localName = strtolower((string) $attr->localName);
            $value = (string) $attr->value;

            if (str_starts_with($localName, 'on')) {
                throw new InvalidArgumentException('Ce fichier SVG contient des gestionnaires d’événements non autorisés et a été refusé.');
            }

            if ($localName === 'style') {
                $this->assertSafeStyleContent($value);
                continue;
            }

            if (in_array($localName, self::URL_ATTRIBUTES, true)) {
                $normalized = strtolower((string) preg_replace('/[\x00-\x20\x7f]+/', '', $value));

                if (
                    str_starts_with($normalized, 'javascript:')
                    || str_starts_with($normalized, 'vbscript:')
                    || str_starts_with($normalized, 'data:text/html')
                    || str_starts_with($normalized, 'data:image/svg+xml')
                ) {
                    throw new InvalidArgumentException('Ce fichier SVG contient une URL dangereuse et a été refusé.');
                }

                if ($tag === 'use') {
                    if ($normalized === '' || ! str_starts_with($normalized, '#')) {
                        if (str_starts_with($normalized, 'http://') || str_starts_with($normalized, 'https://') || str_starts_with($normalized, '//')) {
                            throw new InvalidArgumentException('Ce fichier SVG contient une référence externe <use> non autorisée.');
                        }
                        $element->removeAttributeNode($attr);
                    }
                    continue;
                }

                if ($tag === 'image') {
                    $isSafeRasterDataUri = preg_match('/^data:image\/(?:png|jpeg|jpg|webp|gif);base64,/i', $normalized) === 1;
                    if (! $isSafeRasterDataUri) {
                        $element->removeAttributeNode($attr);
                    }
                    continue;
                }
            }
        }
    }

    private function assertSafeStyleContent(string $css): void
    {
        $normalized = strtolower((string) preg_replace('/[\x00-\x20\x7f]+/', '', $css));

        if (
            str_contains($normalized, 'javascript:')
            || str_contains($normalized, 'vbscript:')
            || str_contains($normalized, 'expression(')
            || str_contains($normalized, '@import')
            || str_contains($normalized, 'behavior:')
        ) {
            throw new InvalidArgumentException('Ce fichier SVG contient des règles CSS potentiellement dangereuses et a été refusé.');
        }

        if (preg_match('/url\((?:"|\')?(?:https?:|\/\/|data:text\/html|data:image\/svg\+xml)/i', $normalized) === 1) {
            throw new InvalidArgumentException('Ce fichier SVG contient une ressource CSS externe non autorisée et a été refusé.');
        }
    }
}
