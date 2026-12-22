<?php
/** SEO warnings for the editor. Works on a page snapshot, so drafts can be checked before they go live. */
declare(strict_types=1);

/** @return list<array{level:string,text:string}> level = error | warn | ok */
function cms_seo_checks(array $snap, int $pageId): array
{
    $out = [];
    $add = static function (string $level, string $text) use (&$out): void {
        $out[] = ['level' => $level, 'text' => $text];
    };
    $html = cms_visible_html($snap['sections']);
    $title = trim($snap['meta_title']);
    $desc = trim($snap['meta_description']);
    $isError = $snap['type'] === 'error';

    $len = mb_strlen($title);
    if ($title === '') {
        $add('error', 'The SEO title is empty. The page name is used instead.');
    } elseif ($len > 60) {
        $add('warn', "The SEO title has $len characters. Google usually cuts it after about 60.");
    } elseif ($len < 25) {
        $add('warn', "The SEO title has only $len characters. There is room for a search phrase.");
    }
    $len = mb_strlen($desc);
    if ($desc === '') {
        $add('error', 'The meta description is empty.');
    } elseif ($len > 160) {
        $add('warn', "The meta description has $len characters. Google usually cuts it after about 155.");
    } elseif ($len < 70 && !$isError) {
        $add('warn', "The meta description has only $len characters.");
    }
    if (str_contains($snap['robots'], 'noindex') && !$isError) {
        $add('warn', 'This page is set to noindex, so search engines leave it out.');
    }
    if ($snap['canonical'] !== '' && $snap['canonical'] !== SITE_URL . $snap['path']) {
        $add('warn', 'The canonical URL points to another address, so this page will not rank itself.');
    }

    $h1 = [];
    $last = 1;
    $skips = [];
    $noAlt = 0;
    $ids = [];
    $links = [];
    $heading = null;
    foreach (cms_tokenize($html) as $tok) {
        if ($heading !== null) {
            if ($tok['t'] === 'close' && $tok['name'] === $heading[0]) {
                $text = cms_text($heading[1]);
                $level = (int) $heading[0][1];
                if ($level === 1) {
                    $h1[] = $text;
                } elseif ($level > $last + 1) {
                    $skips[] = $text;
                }
                $last = $level;
                $heading = null;
            } else {
                $heading[1] .= $tok['raw'];
            }
        }
        if ($tok['t'] !== 'open') {
            continue;
        }
        if ($heading === null && preg_match('/^h[1-6]$/', $tok['name'])) {
            $heading = [$tok['name'], ''];
        }
        if ($tok['name'] === 'img' && !array_key_exists('alt', $tok['attrs'])) {
            $noAlt++;
        }
        if (($tok['attrs']['id'] ?? '') !== '') {
            $ids[] = (string) $tok['attrs']['id'];
        }
        if ($tok['name'] === 'a') {
            $links[] = cms_decode((string) ($tok['attrs']['href'] ?? ''));
        }
    }
    if (count($h1) === 0 && !$isError) {
        $add('error', 'The page has no main heading (H1).');
    } elseif (count($h1) > 1) {
        $add('warn', 'The page has ' . count($h1) . ' main headings (H1). Keep one.');
    } elseif ($h1 && mb_strtolower($h1[0]) === mb_strtolower($title)) {
        $add('warn', 'The SEO title and the main heading are identical. Wording them differently covers more searches.');
    }
    if ($skips) {
        $add('warn', 'Heading levels jump before: "' . mb_strimwidth($skips[0], 0, 60, '…') . '"' . (count($skips) > 1 ? ' and ' . (count($skips) - 1) . ' more.' : '.'));
    }
    if ($noAlt > 0) {
        $add('warn', $noAlt . ($noAlt === 1 ? ' image has' : ' images have') . ' no alt text.');
    }
    if ($dupes = array_unique(array_diff_assoc($ids, array_unique($ids)))) {
        $add('warn', 'These anchor ids are used twice: ' . implode(', ', array_slice($dupes, 0, 4)) . '.');
    }

    $words = count(preg_split('/\s+/u', cms_text($html), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    if ($words < 300 && !$isError && !in_array($snap['type'], ['blog_index', 'portfolio'], true)) {
        $add('warn', "The page has about $words words. Thin pages rarely rank.");
    }

    foreach (['meta_title' => ['title', $title], 'meta_description' => ['description', $desc]] as $col => [$label, $value]) {
        if ($value === '') {
            continue;
        }
        $same = cms_run("SELECT title FROM cms_pages WHERE $col = ? AND id <> ? AND deleted_at IS NULL
            UNION SELECT title FROM portfolios WHERE $col = ? UNION SELECT title FROM blogs WHERE $col = ? LIMIT 1", [$value, $pageId, $value, $value])->fetchColumn();
        if ($same) {
            $add('error', "\"$same\" uses the same $label.");
        }
    }

    foreach (array_unique($links) as $href) {
        $problem = cms_check_link($href, $ids, $snap['path']);
        if ($problem !== null) {
            $add('error', $problem);
        }
    }
    $faqs = count(cms_extract_faqs($html));
    if ($faqs > 0) {
        $add('ok', "$faqs questions are added to the FAQ structured data automatically.");
    }

    return $out;
}

/** Problem with an internal link, or null. External links are not requested. */
function cms_check_link(string $href, array $ids, string $selfPath): ?string
{
    if ($href === '' || $href === '#') {
        return 'A link has no destination.';
    }
    if (str_starts_with($href, '#')) {
        return in_array(substr($href, 1), $ids, true) ? null : "Broken anchor link: $href";
    }
    $path = str_starts_with($href, '{{base}}') ? substr($href, 8) : (str_starts_with($href, SITE_URL . '/') ? substr($href, strlen(SITE_URL)) : null);
    if ($path === null) {
        return null;
    }
    $path = rawurldecode((string) (parse_url($path, PHP_URL_PATH) ?: '/'));
    if ($path === '/' || $path === $selfPath) {
        return null;
    }
    $page = cms_run('SELECT deleted_at, published_revision_id, settings_json FROM cms_pages WHERE path = ?', [$path])->fetch();
    if ($page) {
        $legacy = str_contains((string) $page['settings_json'], '"legacy_path"');

        return $page['deleted_at'] === null && ($legacy || $page['published_revision_id'] !== null) ? null : "Link to a page that is not live: $path";
    }
    if (cms_find_redirect($path) !== null) {
        return "Link goes through a redirect: $path";
    }
    $slug = basename($path);
    if (preg_match('#^/demo/[^/]+/?$#', $path)) {
        $ok = cms_run('SELECT 1 FROM portfolios WHERE slug = ?', [$slug])->fetchColumn();
    } elseif (preg_match('#^/blog/[^/]+/?$#', $path)) {
        $ok = isset(cms_static_blog_posts()[$slug]) || cms_run("SELECT 1 FROM blogs WHERE slug = ? AND status = 'published'", [$slug])->fetchColumn();
    } else {
        $file = dirname(__DIR__, 3) . '/' . trim($path, '/');
        $ok = !str_contains($path, '..') && (is_file($file) || is_file($file . '.php') || is_file($file . '/index.php'));
    }

    return $ok ? null : "Broken link: $path";
}
