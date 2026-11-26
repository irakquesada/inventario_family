<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Validation\ValidationException;

class FormattedText
{
    private const TAGS = ['p', 'div', 'br', 'strong', 'b', 'em', 'i', 'u', 'h2', 'h3', 'ul', 'ol', 'li', 'blockquote'];

    public static function clean(string $html, ?string $field = null): string
    {
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $body = $document->getElementsByTagName('body')->item(0);
        $clean = $body ? self::children($body) : '';
        $plain = html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (trim(str_replace("\u{00A0}", ' ', $plain)) === '') {
            if ($field === null) {
                return '';
            }
            throw ValidationException::withMessages([$field => 'Escribe contenido en este campo.']);
        }

        return $clean;
    }

    private static function children(DOMNode $parent): string
    {
        $html = '';
        foreach ($parent->childNodes as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                $html .= e($node->nodeValue);
            } elseif ($node instanceof DOMElement) {
                $tag = $node->tagName;
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'template'], true)) {
                    continue;
                }
                $content = self::children($node);
                $html .= match (true) {
                    $tag === 'br' => '<br>',
                    in_array($tag, self::TAGS, true) => "<{$tag}>{$content}</{$tag}>",
                    default => $content,
                };
            }
        }

        return $html;
    }
}
