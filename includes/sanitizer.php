<?php
declare(strict_types=1);

/**
 * Lista de tags HTML permitidas na renderização de livros.
 *
 * @return string[]
 */
function allowed_book_html_tags(): array
{
    return [
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'p', 'br', 'hr', 'div', 'span',
        'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins', 'mark', 'small', 'sub', 'sup',
        'blockquote', 'q', 'cite', 'abbr', 'address', 'time',
        'pre', 'code', 'kbd', 'samp', 'var',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col',
        'figure', 'figcaption', 'img', 'a',
        'section', 'article', 'header', 'footer', 'aside', 'details', 'summary',
    ];
}

/**
 * Sanitiza HTML proveniente de arquivos .txt de livros, preservando todas as tags
 * padrão de formatação/estrutura e removendo scripts, iframes e atributos inseguros.
 */
function sanitize_book_html(string $rawHtml): string
{
    $rawHtml = trim($rawHtml);
    if ($rawHtml === '') {
        return '';
    }

    $allowedTags = allowed_book_html_tags();

    if (!class_exists('DOMDocument')) {
        $tagList = '<' . implode('><', $allowedTags) . '>';
        $cleaned = strip_tags($rawHtml, $tagList);
        $cleaned = preg_replace('/\s+on\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1=$2#$2', $cleaned) ?? $cleaned;
        return $cleaned;
    }

    $previousErrors = libxml_use_internal_errors(true);

    $dom = new DOMDocument('1.0', 'UTF-8');
    $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $rawHtml . '</body></html>';
    $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

    $dangerousTags = ['script', 'style', 'iframe', 'object', 'embed', 'applet', 'form', 'input', 'button', 'textarea', 'select', 'meta', 'link', 'base', 'svg', 'math'];
    foreach ($dangerousTags as $tagName) {
        $nodes = $dom->getElementsByTagName($tagName);
        for ($i = $nodes->length - 1; $i >= 0; $i--) {
            $node = $nodes->item($i);
            if ($node !== null && $node->parentNode !== null) {
                $node->parentNode->removeChild($node);
            }
        }
    }

    $allowedMap = array_flip($allowedTags);
    $allowedAttrs = [
        'class', 'id', 'title', 'lang', 'dir', 'align',
        'href', 'target', 'rel',
        'src', 'alt', 'width', 'height', 'loading',
        'colspan', 'rowspan', 'scope',
        'start', 'type', 'reversed', 'open', 'datetime',
    ];
    $allowedAttrMap = array_flip($allowedAttrs);

    $xpath = new DOMXPath($dom);
    $allElements = $xpath->query('//*');
    if ($allElements !== false) {
        $elementsList = [];
        foreach ($allElements as $el) {
            $elementsList[] = $el;
        }

        foreach (array_reverse($elementsList) as $el) {
            if (!($el instanceof DOMElement)) {
                continue;
            }
            $tag = strtolower($el->tagName);
            if (in_array($tag, ['html', 'head', 'body'], true)) {
                continue;
            }

            if (!isset($allowedMap[$tag])) {
                // Desembrulha a tag não permitida mantendo o texto/filhos seguros
                $parent = $el->parentNode;
                if ($parent !== null) {
                    while ($el->firstChild !== null) {
                        $parent->insertBefore($el->firstChild, $el);
                    }
                    $parent->removeChild($el);
                }
                continue;
            }

            if ($el->hasAttributes()) {
                $attrsToRemove = [];
                foreach ($el->attributes as $attr) {
                    $attrName = strtolower($attr->name);
                    $attrVal = trim($attr->value);

                    if (str_starts_with($attrName, 'on') || !isset($allowedAttrMap[$attrName])) {
                        $attrsToRemove[] = $attr->name;
                        continue;
                    }

                    if ($attrName === 'href' || $attrName === 'src') {
                        if (!is_safe_url($attrVal, $attrName === 'href')) {
                            $attrsToRemove[] = $attr->name;
                        }
                    }
                }
                foreach ($attrsToRemove as $removeName) {
                    $el->removeAttribute($removeName);
                }
            }

            if ($tag === 'a' && $el->hasAttribute('href')) {
                $href = $el->getAttribute('href');
                if (!str_starts_with($href, '#')) {
                    $el->setAttribute('rel', 'noopener noreferrer nofollow');
                    $el->setAttribute('target', '_blank');
                }
            }
        }
    }

    $body = $dom->getElementsByTagName('body')->item(0);
    $output = '';
    if ($body !== null) {
        foreach ($body->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }
    }

    libxml_clear_errors();
    libxml_use_internal_errors($previousErrors);

    return trim($output);
}

/**
 * Verifica se a URL é segura (http, https, mailto ou âncora #).
 */
function is_safe_url(string $url, bool $allowAnchorAndMailto = true): bool
{
    $url = trim($url);
    if ($url === '') {
        return false;
    }

    if ($allowAnchorAndMailto && str_starts_with($url, '#')) {
        return true;
    }

    $parsed = parse_url($url);
    if ($parsed === false) {
        return false;
    }

    if (!isset($parsed['scheme'])) {
        return str_starts_with($url, '/') && !str_starts_with($url, '//');
    }

    $scheme = strtolower($parsed['scheme']);
    if ($allowAnchorAndMailto) {
        return in_array($scheme, ['http', 'https', 'mailto'], true);
    }

    return in_array($scheme, ['http', 'https'], true);
}
