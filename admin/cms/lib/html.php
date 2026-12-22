<?php
/**
 * HTML helpers for the CMS: a small tokenizer and everything built on it.
 *
 * DOMDocument is deliberately not used for anything that gets saved: libxml
 * rewrites markup (SVG case, void tags, whitespace), and stored sections must
 * come back exactly as they went in.
 */
declare(strict_types=1);

const CMS_VOID_TAGS = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];
const CMS_RAWTEXT_TAGS = ['script', 'style', 'textarea', 'title', 'xmp', 'iframe', 'noembed', 'noframes'];

/** Tags an editable section may contain. Forms and scripts only exist in locked sections. */
const CMS_ALLOWED_TAGS = [
    'a', 'abbr', 'address', 'article', 'aside', 'b', 'blockquote', 'br', 'button', 'caption', 'cite', 'code', 'col', 'colgroup',
    'dd', 'del', 'details', 'dfn', 'div', 'dl', 'dt', 'em', 'figcaption', 'figure', 'footer', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
    'header', 'hr', 'i', 'img', 'ins', 'kbd', 'li', 'mark', 'nav', 'ol', 'p', 'picture', 'pre', 'q', 's', 'samp', 'section', 'small',
    'source', 'span', 'strong', 'sub', 'summary', 'sup', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'time', 'tr', 'u', 'ul',
    'var', 'video', 'wbr',
    'svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'text', 'tspan', 'defs', 'lineargradient',
    'radialgradient', 'stop', 'clippath',
];
/** Removed together with everything inside them. */
const CMS_DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template', 'math', 'textarea', 'select', 'title', 'xmp', 'noembed', 'noframes', 'foreignobject'];
const CMS_URL_ATTRS = ['href', 'src', 'action', 'poster', 'xlink:href', 'cite'];

function cms_e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cms_decode(string $v): string
{
    return html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Split HTML into tokens. Concatenating every token's 'raw' gives the input back.
 *
 * @return list<array{t:string,raw:string,name?:string,attrs?:array<string,?string>,self?:bool}>
 *         t = text | open | close | other (comment, doctype) | raw (body of a raw-text element)
 */
function cms_tokenize(string $html): array
{
    $out = [];
    $len = strlen($html);
    $i = 0;
    while ($i < $len) {
        $lt = strpos($html, '<', $i);
        if ($lt === false) {
            $out[] = ['t' => 'text', 'raw' => substr($html, $i)];
            break;
        }
        $next = $html[$lt + 1] ?? '';
        $isClose = $next === '/' && ctype_alpha($html[$lt + 2] ?? '');
        if (!ctype_alpha($next) && !$isClose && $next !== '!' && $next !== '?') {
            // A bare "<" is text, not markup.
            $out[] = ['t' => 'text', 'raw' => substr($html, $i, $lt + 1 - $i)];
            $i = $lt + 1;
            continue;
        }
        if ($lt > $i) {
            $out[] = ['t' => 'text', 'raw' => substr($html, $i, $lt - $i)];
        }
        if ($next === '!' || $next === '?') {
            $end = substr($html, $lt, 4) === '<!--' ? strpos($html, '-->', $lt + 4) : strpos($html, '>', $lt);
            $stop = $end === false ? $len : $end + (substr($html, $lt, 4) === '<!--' ? 3 : 1);
            $out[] = ['t' => 'other', 'raw' => substr($html, $lt, $stop - $lt)];
            $i = $stop;
            continue;
        }

        $p = $lt + ($isClose ? 2 : 1);
        $n = strcspn($html, " \t\r\n\f/>", $p);
        $name = strtolower(substr($html, $p, $n));
        $p += $n;
        $attrs = [];
        $self = false;
        while ($p < $len && $html[$p] !== '>') {
            if (strpos(" \t\r\n\f", $html[$p]) !== false) {
                $p++;
                continue;
            }
            if ($html[$p] === '/') {
                $self = ($html[$p + 1] ?? '') === '>';
                $p++;
                continue;
            }
            $n = strcspn($html, " \t\r\n\f/>=", $p + 1) + 1; // a leading "=" belongs to the name
            $an = substr($html, $p, $n);
            $p += $n;
            $q = $p + strspn($html, " \t\r\n\f", $p);
            $value = null;
            if (($html[$q] ?? '') === '=') {
                $q++;
                $q += strspn($html, " \t\r\n\f", $q);
                $quote = $html[$q] ?? '';
                if ($quote === '"' || $quote === "'") {
                    $end = strpos($html, $quote, $q + 1);
                    $end = $end === false ? $len : $end;
                    $value = substr($html, $q + 1, $end - $q - 1);
                    $p = min($len, $end + 1);
                } else {
                    $n = strcspn($html, " \t\r\n\f>", $q);
                    $value = substr($html, $q, $n);
                    $p = $q + $n;
                }
            }
            // HTML keeps the first of two duplicate attributes. SVG names are case-sensitive.
            if (!array_key_exists($an, $attrs)) {
                $attrs[$an] = $value;
            }
        }
        $stop = min($len, $p + 1);
        $raw = substr($html, $lt, $stop - $lt);
        $i = $stop;
        if ($isClose) {
            $out[] = ['t' => 'close', 'raw' => $raw, 'name' => $name];
            continue;
        }
        $out[] = ['t' => 'open', 'raw' => $raw, 'name' => $name, 'attrs' => $attrs, 'self' => $self];
        if (!$self && in_array($name, CMS_RAWTEXT_TAGS, true)) {
            $end = stripos($html, '</' . $name, $i);
            $end = $end === false ? $len : $end;
            if ($end > $i) {
                $out[] = ['t' => 'raw', 'raw' => substr($html, $i, $end - $i)];
            }
            $i = $end;
        }
    }

    return $out;
}

/** Prefix used for links on this host ('' in production, '/dashandots' locally). */
function cms_base(): string
{
    return defined('BASE_PATH') ? (string) BASE_PATH : '';
}

/** "/dashandots/portfolio" or "/portfolio" becomes "{{base}}/portfolio"; anything else is unchanged. */
function cms_url_to_token(string $url): string
{
    $base = cms_base();
    if ($base !== '' && ($url === $base || str_starts_with($url, $base . '/'))) {
        return '{{base}}' . substr($url, strlen($base));
    }
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
        return '{{base}}' . $url;
    }

    return $url;
}

function cms_srcset_to_token(string $srcset): string
{
    return implode(', ', array_map(static fn(string $c): string => cms_url_to_token(trim($c)), explode(',', $srcset)));
}

/** Sanitised HTML for the blog and portfolio tables, which are printed without token expansion. */
function cms_clean_post_html(string $html, array &$removed = []): string
{
    return str_replace('{{base}}', cms_base(), cms_sanitize_html($html, $removed));
}

/** True when a decoded URL is relative or uses a harmless scheme. */
function cms_url_is_safe(string $url, bool $isImage = false): bool
{
    $u = strtolower((string) preg_replace('/[\x00-\x20\x7f]+/', '', cms_decode($url)));
    if (!preg_match('/^([a-z][a-z0-9+.-]*):/', $u, $m)) {
        return true;
    }
    if (in_array($m[1], ['http', 'https', 'mailto', 'tel'], true)) {
        return true;
    }

    return $isImage && preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#', $u) === 1;
}

/** Shared check for style attributes and page CSS. */
function cms_css_is_safe(string $css): bool
{
    // Comments and backslash escapes can hide a keyword, so look at the CSS without them.
    $c = strtolower(cms_decode($css));
    $c = (string) preg_replace('#/\*.*?\*/#s', '', $c);
    if (str_contains($c, '\\') || str_contains($c, '<') || preg_match('/expression\s*\(|javascript:|vbscript:|@import|behavior\s*:|-moz-binding/', $c)) {
        return false;
    }
    if (preg_match_all('/url\(\s*["\']?([^"\')]*)/', $c, $m)) {
        foreach ($m[1] as $u) {
            if (!cms_url_is_safe($u, true)) {
                return false;
            }
        }
    }

    return true;
}

/**
 * Allowlist sanitizer for editable sections.
 *
 * Output is rebuilt from parsed tokens and always balanced, so a section can
 * neither run script nor close the page wrapper around it. Root-relative URLs
 * become {{base}} tokens and editor block placeholders become {{block:name}}.
 *
 * @param list<string> $removed Human-readable notes about anything taken out.
 */
function cms_sanitize_html(string $html, array &$removed = []): string
{
    $out = '';
    $stack = [];
    $skip = null;      // element being dropped with its content
    $skipDepth = 0;
    foreach (cms_tokenize($html) as $tok) {
        $name = $tok['name'] ?? '';
        if ($skip !== null) {
            if ($tok['t'] === 'open' && $name === $skip && empty($tok['self'])) {
                $skipDepth++;
            } elseif ($tok['t'] === 'close' && $name === $skip && --$skipDepth === 0) {
                $skip = null;
            }
            continue;
        }
        if ($tok['t'] === 'text') {
            $out .= str_replace(['<', '>'], ['&lt;', '&gt;'], $tok['raw']);
            continue;
        }
        if ($tok['t'] === 'close') {
            $at = array_search($name, array_reverse($stack, true), true);
            if ($at !== false) {
                while (count($stack) > $at) {
                    $out .= '</' . cms_svg_case(array_pop($stack)) . '>';
                }
            }
            continue;
        }
        if ($tok['t'] !== 'open') {
            continue; // comments
        }

        $attrs = $tok['attrs'];
        $isVoid = in_array($name, CMS_VOID_TAGS, true);
        if (isset($attrs['data-cms-block']) || isset($attrs['data-cms-token'])) {
            // Live content shown in the editor goes back to its placeholder.
            $live = isset($attrs['data-cms-block']) ? 'block:' . $attrs['data-cms-block'] : (string) $attrs['data-cms-token'];
            if (preg_match('/^(block:)?[a-z0-9_-]+$/', $live)) {
                $out .= '{{' . $live . '}}';
            }
            if (!$isVoid && empty($tok['self'])) {
                $skip = $name;
                $skipDepth = 1;
            }
            continue;
        }
        if (in_array($name, CMS_DROP_WITH_CONTENT, true)) {
            $removed[] = "<$name>";
            if (!$isVoid && empty($tok['self'])) {
                $skip = $name;
                $skipDepth = 1;
            }
            continue;
        }
        if (!in_array($name, CMS_ALLOWED_TAGS, true)) {
            $removed[] = "<$name>";
            continue;
        }

        $tag = '<' . cms_svg_case($name);
        foreach ($attrs as $an => $av) {
            $an = (string) $an;
            $lower = strtolower($an);
            $value = $av === null ? null : cms_decode($av);
            if (!preg_match('/^[a-z][a-z0-9:_.-]*$/i', $an) || str_starts_with($lower, 'on')
                || in_array($lower, ['srcdoc', 'formaction', 'ping', 'nonce'], true) || str_starts_with($lower, 'data-gjs')) {
                if (!str_starts_with($lower, 'data-gjs')) {
                    $removed[] = "$lower attribute on <$name>";
                }
                continue;
            }
            if ($lower === 'draggable' || $lower === 'contenteditable') {
                continue; // editor leftovers
            }
            if ($value !== null && in_array($lower, CMS_URL_ATTRS, true)) {
                if (!cms_url_is_safe($value, in_array($name, ['img', 'source', 'video'], true))) {
                    $removed[] = "unsafe $lower on <$name>";
                    continue;
                }
                $value = cms_url_to_token($value);
            } elseif ($value !== null && $lower === 'srcset') {
                foreach (explode(',', $value) as $candidate) {
                    if (!cms_url_is_safe(trim($candidate))) {
                        $removed[] = "unsafe srcset on <$name>";
                        continue 2;
                    }
                }
                $value = cms_srcset_to_token($value);
            } elseif ($value !== null && $lower === 'style' && !cms_css_is_safe($value)) {
                $removed[] = "unsafe style on <$name>";
                continue;
            }
            $tag .= ' ' . $an . ($value === null ? '' : '="' . cms_e($value) . '"');
        }
        if (!empty($tok['self']) && !$isVoid) {
            $out .= $tag . '/>';
            // Outside SVG, browsers ignore the slash, so close the element for real.
            if (!in_array('svg', $stack, true) && $name !== 'svg') {
                $out = substr($out, 0, -2) . '></' . $name . '>';
            }
            continue;
        }
        $out .= $tag . '>';
        if (!$isVoid) {
            $stack[] = $name;
        }
    }
    while ($stack) {
        $out .= '</' . cms_svg_case(array_pop($stack)) . '>';
    }

    $removed = array_values(array_unique($removed));

    return $out;
}

function cms_svg_case(string $name): string
{
    return ['lineargradient' => 'linearGradient', 'radialgradient' => 'radialGradient', 'clippath' => 'clipPath'][$name] ?? $name;
}

/**
 * Editable strings of a locked section, keyed by token position.
 * Option labels are left out: contact-handler.php and app.js match on them.
 *
 * @return list<array{key:string,label:string,value:string}>
 */
function cms_locked_texts(string $html): array
{
    $fields = [];
    $stack = [];
    $names = ['h1' => 'Main heading', 'h2' => 'Heading', 'h3' => 'Subheading', 'p' => 'Text', 'button' => 'Button', 'a' => 'Link',
        'label' => 'Field label', 'li' => 'List item', 'small' => 'Help text'];
    foreach (cms_tokenize($html) as $i => $tok) {
        if ($tok['t'] === 'open') {
            foreach (['placeholder' => 'Placeholder', 'alt' => 'Image alt text'] as $attr => $label) {
                if (isset($tok['attrs'][$attr]) && trim((string) $tok['attrs'][$attr]) !== '') {
                    $fields[] = ['key' => "$i:$attr", 'label' => $label, 'value' => cms_decode((string) $tok['attrs'][$attr])];
                }
            }
            if (empty($tok['self']) && !in_array($tok['name'], CMS_VOID_TAGS, true)) {
                $stack[] = $tok['name'];
            }
        } elseif ($tok['t'] === 'close') {
            $at = array_search($tok['name'], array_reverse($stack, true), true);
            if ($at !== false) {
                $stack = array_slice($stack, 0, $at);
            }
        } elseif ($tok['t'] === 'text' && !array_intersect($stack, ['option', 'script', 'style'])) {
            $value = trim(cms_decode($tok['raw']));
            if (!preg_match('/\pL/u', $value) || preg_match('/^\{\{block:[a-z0-9-]+\}\}$/', $value)) {
                continue;
            }
            $label = 'Text';
            foreach (array_reverse($stack) as $s) {
                if (isset($names[$s])) {
                    $label = $names[$s];
                    break;
                }
            }
            $fields[] = ['key' => (string) $i, 'label' => $label, 'value' => (string) preg_replace('/\s+/u', ' ', $value)];
        }
    }

    return $fields;
}

/** Write edited strings back into a locked section. Tags and attributes cannot change. */
function cms_apply_locked_texts(string $html, array $texts): string
{
    $allowed = [];
    foreach (cms_locked_texts($html) as $f) {
        $allowed[$f['key']] = $f['value'];
    }
    $tokens = cms_tokenize($html);
    foreach ($texts as $key => $value) {
        $key = (string) $key;
        if (!isset($allowed[$key]) || !is_string($value) || $allowed[$key] === $value) {
            continue; // unknown or unchanged: keep the stored bytes
        }
        [$i, $attr] = array_pad(explode(':', $key, 2), 2, null);
        $i = (int) $i;
        $value = (string) preg_replace('/\{\{block:[^}]*\}\}/', '', $value);
        if ($attr === null) {
            preg_match('/^(\s*).*?(\s*)$/s', $tokens[$i]['raw'], $m);
            $tokens[$i]['raw'] = ($m[1] ?? '') . cms_e(trim($value)) . ($m[2] ?? '');
        } else {
            $old = (string) $tokens[$i]['attrs'][$attr];
            foreach (['"', "'"] as $q) {
                $needle = $attr . '=' . $q . $old . $q;
                $pos = strpos($tokens[$i]['raw'], $needle);
                if ($pos !== false) {
                    $tokens[$i]['raw'] = substr_replace($tokens[$i]['raw'], $attr . '="' . cms_e(trim($value)) . '"', $pos, strlen($needle));
                    break;
                }
            }
        }
    }

    return implode('', array_column($tokens, 'raw'));
}

/**
 * Cut HTML into its top-level elements; text between them stays with the
 * element before it, so joining the pieces returns the input.
 *
 * @return list<array{html:string,name:string,class:string,id:string,attrs:array}>
 */
function cms_top_level(string $html): array
{
    $parts = [];
    $depth = 0;
    $lead = '';
    foreach (cms_tokenize($html) as $tok) {
        $opens = $tok['t'] === 'open';
        if ($opens && $depth === 0) {
            $parts[] = ['html' => $lead, 'name' => $tok['name'], 'class' => (string) ($tok['attrs']['class'] ?? ''),
                'id' => (string) ($tok['attrs']['id'] ?? ''), 'attrs' => $tok['attrs']];
            $lead = '';
        }
        if (!$parts) {
            $lead .= $tok['raw'];
            continue;
        }
        $parts[count($parts) - 1]['html'] .= $tok['raw'];
        if ($opens && empty($tok['self']) && !in_array($tok['name'], CMS_VOID_TAGS, true)) {
            $depth++;
        } elseif ($tok['t'] === 'close' && $depth > 0) {
            $depth--;
        }
    }

    return $parts;
}

/** Inner HTML of the first element matching a tag and, optionally, a class. */
function cms_inner(string $html, string $tag, string $class = ''): ?string
{
    $all = cms_inner_all($html, $tag, $class, 1);

    return $all[0] ?? null;
}

/** @return list<string> Inner HTML of every matching element, outermost first. */
function cms_inner_all(string $html, string $tag, string $class = '', int $limit = PHP_INT_MAX): array
{
    $found = [];
    $depth = 0;
    $buf = null;
    foreach (cms_tokenize($html) as $tok) {
        if ($buf === null) {
            if ($tok['t'] === 'open' && $tok['name'] === $tag
                && ($class === '' || in_array($class, preg_split('/\s+/', (string) ($tok['attrs']['class'] ?? '')) ?: [], true))) {
                $buf = '';
                $depth = 1;
            }
            continue;
        }
        if ($tok['t'] === 'open' && $tok['name'] === $tag && empty($tok['self'])) {
            $depth++;
        } elseif ($tok['t'] === 'close' && $tok['name'] === $tag && --$depth === 0) {
            $found[] = $buf;
            $buf = null;
            if (count($found) >= $limit) {
                break;
            }
            continue;
        }
        $buf .= $tok['raw'];
    }

    return $found;
}

/** Readable text of an HTML fragment. */
function cms_text(string $html): string
{
    $s = '';
    foreach (cms_tokenize($html) as $tok) {
        if ($tok['t'] === 'text') {
            $s .= $tok['raw'];
        } elseif (in_array($tok['name'] ?? '', ['p', 'div', 'li', 'br', 'h1', 'h2', 'h3', 'h4', 'td', 'th', 'ul', 'ol', 'section'], true)) {
            $s .= ' ';
        }
    }

    return trim((string) preg_replace('/\s+/u', ' ', cms_decode((string) preg_replace('/\{\{block:[^}]*\}\}/', '', $s))));
}

/** @return list<array{q:string,a:string}> Questions from any .faq-item accordion. */
function cms_extract_faqs(string $html): array
{
    $faqs = [];
    foreach (cms_inner_all($html, 'div', 'faq-item') as $item) {
        $q = cms_text((string) cms_inner($item, 'button', 'faq-q'));
        $a = cms_text((string) cms_inner($item, 'div', 'faq-a-inner'));
        if ($q !== '' && $a !== '') {
            $faqs[] = ['q' => $q, 'a' => $a];
        }
    }

    return $faqs;
}

/** Duplicated questions would share ids; renumber each accordion so labels keep pointing at their own answer. */
function cms_renumber_faq_ids(string $html): string
{
    $n = -1;
    $out = '';
    foreach (cms_tokenize($html) as $tok) {
        if ($tok['t'] === 'open') {
            $classes = preg_split('/\s+/', (string) ($tok['attrs']['class'] ?? '')) ?: [];
            if (in_array('faq-item', $classes, true)) {
                $n++;
            }
            if (in_array('faq-q', $classes, true) || in_array('faq-a', $classes, true)) {
                $tok['raw'] = (string) preg_replace('/\b(id|aria-controls|aria-labelledby)="((?:service-)?faq-[qa]-)[^"]*"/', '$1="${2}' . max(0, $n) . '"', $tok['raw']);
            }
        }
        $out .= $tok['raw'];
    }

    return $out;
}

/**
 * Stored section HTML as the editor needs it: working URLs, and elements in
 * place of {{block:name}} and {{token}}. cms_sanitize_html() reverses this.
 */
function cms_html_for_editor(string $html): string
{
    $out = '';
    foreach (cms_tokenize($html) as $tok) {
        if ($tok['t'] === 'text') {
            $tok['raw'] = preg_replace_callback('/\{\{(block:)?([a-z0-9_-]+)\}\}/', static function (array $m): string {
                if ($m[1] !== '') {
                    $tag = str_starts_with($m[2], 'legal-') ? 'span' : 'div'; // legal blocks sit inside paragraphs

                    return isset(CMS_BLOCKS[$m[2]]) ? "<$tag data-cms-block=\"{$m[2]}\"></$tag>" : '';
                }
                $value = cms_token_value($m[2]);

                return $value === null ? $m[0] : "<span data-cms-token=\"{$m[2]}\">" . cms_e($value) . '</span>';
            }, $tok['raw']);
        }
        $out .= str_replace('{{base}}', cms_base(), $tok['raw']);
    }

    return $out;
}

/** Previews are inserted into the editor, where scripts have no business running. */
function cms_strip_scripts(string $html): string
{
    $out = '';
    $skip = false;
    foreach (cms_tokenize($html) as $tok) {
        if (($tok['name'] ?? '') === 'script') {
            $skip = $tok['t'] === 'open';
            continue;
        }
        if (!$skip) {
            $out .= $tok['t'] === 'open' ? preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $tok['raw']) : $tok['raw'];
        }
    }

    return $out;
}
