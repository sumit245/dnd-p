<?php
/** Turns a page snapshot (published revision or current draft) into a full HTML response. */
declare(strict_types=1);

require_once __DIR__ . '/html.php';

/** Element that surrounds "in" sections, by layout. */
const CMS_LAYOUTS = [
    'none'      => ['', ''],
    'svc-page'  => ['<div class="svc-page">', '</div>'],
    'page-wrap' => ['<div class="page-wrap">', '</div>'],
    'article'   => ['<article class="page-wrap">', '</article>'],
    'pf'        => ['<div class="pf">', '</div>'],
];

/** Replace tokens once, so text coming out of a block is never expanded again. */
function cms_expand(string $html): string
{
    return (string) preg_replace_callback('/\{\{(block:)?([a-z0-9_-]+)\}\}/', static function (array $m): string {
        if ($m[1] !== '') {
            ob_start();
            cms_block($m[2]);

            return (string) ob_get_clean();
        }
        $value = cms_token_value($m[2]);

        return $value === null ? $m[0] : htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }, $html);
}

/** Group consecutive "in" sections inside the layout wrapper. */
function cms_render_sections(array $sections, string $layout): string
{
    [$open, $close] = CMS_LAYOUTS[$layout] ?? CMS_LAYOUTS['none'];
    $out = '';
    $inside = false;
    foreach ($sections as $s) {
        if (!empty($s['is_hidden'])) {
            continue;
        }
        $in = ($s['zone'] ?? 'in') === 'in' && $open !== '';
        if ($in !== $inside) {
            $out .= $in ? $open . "\n" : $close . "\n";
            $inside = $in;
        }
        $out .= cms_expand((string) $s['html']) . "\n";
    }

    return $out . ($inside ? $close . "\n" : '');
}

function cms_visible_html(array $sections): string
{
    return implode("\n", array_column(array_filter($sections, static fn(array $s): bool => empty($s['is_hidden'])), 'html'));
}

/** Schema nodes with page values filled in, business details refreshed and FAQs built from the visible accordion. */
function cms_schema_nodes(array $snap, string $canonical): array
{
    $replace = ['{{title}}' => $snap['meta_title'], '{{description}}' => $snap['meta_description'], '{{canonical}}' => $canonical,
        '{{published}}' => cms_listing_date($snap, 'created_at'), '{{modified}}' => cms_listing_date($snap, 'updated_at'),
        '{{email}}' => SITE_EMAIL, '{{phone}}' => SITE_PHONE, '{{logo}}' => SITE_LOGO_URL];
    $walk = static function (array $node) use (&$walk, $replace): array {
        foreach ($node as $k => $v) {
            if (is_array($v)) {
                // .env stays the only place for contact details.
                $node[$k] = ($v['@type'] ?? '') === 'PostalAddress' ? site_postal_address_schema() : $walk($v);
            } elseif (is_string($v)) {
                $node[$k] = strtr($v, $replace);
                if ($node[$k] === '' && $v !== '') {
                    unset($node[$k]); // contact detail that is not configured
                }
            }
        }

        return $node;
    };
    $nodes = array_map($walk, array_values(array_filter($snap['schema'] ?? [], 'is_array')));

    if ($snap['type'] === 'portfolio') {
        $nodes[] = cms_portfolio_item_list();
    }
    $faqs = cms_extract_faqs(cms_visible_html($snap['sections']));
    if ($faqs !== []) {
        $nodes[] = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn(array $f): array => [
                '@type' => 'Question',
                'name' => $f['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
            ], $faqs),
        ];
    }

    return $nodes;
}

/** Article date as ISO 8601, from the listing fields edited in admin. */
function cms_listing_date(array $snap, string $field): string
{
    $stamp = strtotime((string) ($snap['settings']['listing'][$field] ?? ''));

    return $stamp ? date('c', $stamp) : '';
}

function cms_portfolio_item_list(): array
{
    require_once __DIR__ . '/../../../includes/portfolio-taxonomy.php';
    $items = [];
    foreach (cms_portfolio_rows() as $r) {
        $link = portfolio_card_link($r);
        if ($link) {
            $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'name' => $r['title'],
                'url' => $link['external'] ? $link['href'] : SITE_URL . '/demo/' . rawurlencode($r['slug'])];
        }
    }

    return ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Dashandots portfolio', 'itemListElement' => $items];
}

function cms_page_canonical(array $snap): string
{
    return $snap['canonical'] !== '' ? $snap['canonical'] : SITE_URL . $snap['path'];
}

/** @param bool $preview Draft preview from admin: never indexable. */
function cms_render_page(array $snap, bool $preview = false): void
{
    $settings = $snap['settings'] ?? [];
    $canonical = cms_page_canonical($snap);
    $body = cms_render_sections($snap['sections'], (string) ($settings['layout'] ?? 'none'));

    $page = array_replace($settings['page_extra'] ?? [], [
        'title' => $snap['meta_title'] !== '' ? $snap['meta_title'] : $snap['title'] . ' | ' . SITE_NAME,
        'description' => $snap['meta_description'],
        'keywords' => $snap['keywords'],
        'canonical' => $canonical,
        'robots' => $preview ? 'noindex, nofollow' : $snap['robots'],
        'og_title' => $snap['og_title'] !== '' ? $snap['og_title'] : $snap['meta_title'],
        'og_desc' => $snap['og_description'] !== '' ? $snap['og_description'] : $snap['meta_description'],
        'og_image' => $snap['og_image'] !== '' ? absolute_public_url($snap['og_image']) : SITE_URL . '/assets/img/og-image.jpg',
        'jsonld' => array_map('schema_jsonld', cms_schema_nodes($snap, $canonical)),
    ]);
    if (str_contains($body, 'cms-')) {
        $page['extra_css'][] = '/assets/css/cms-blocks.css';
    }
    $includes = __DIR__ . '/../../../includes';
    ?>
<!DOCTYPE html>
<html lang="en">

<head>
<?php include $includes . '/head.php'; ?>
<?php if ($snap['type'] === 'blog_index' && !empty(($first = cms_blog_rows()[0] ?? [])['feature_image'])): ?>
<link rel="preload" as="image" href="<?= cms_e(absolute_public_url($first['feature_image'])) ?>">
<?php endif; ?>
<?php if (trim((string) ($snap['page_css'] ?? '')) !== ''): ?>
<style><?= $snap['page_css'] ?></style>
<?php endif; ?>
</head>

<body>
<?php include $includes . '/header.php'; ?>
<main id="main-content"<?= !empty($settings['main_tabindex']) ? ' tabindex="-1"' : '' ?>>
<?= $body ?>
</main>
<?php include $includes . '/footer.php'; ?>
<?php include $includes . '/scripts.php'; ?>
</body>

</html>
<?php
}
