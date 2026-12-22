<?php
/**
 * Import the PHP templates into the CMS as drafts.
 *
 *   php admin/cms/import.php            import everything not edited in admin yet
 *   php admin/cms/import.php --dry-run  show what would be imported
 *
 * Safe to re-run: a page that was edited or published in admin is skipped.
 * Visitors keep getting the PHP templates until a page is published.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 2);

// Child mode: render one template with tokens in place of live data.
if (($argv[1] ?? '') === '--render') {
    define('CMS_IMPORT', true);
    // Recognisable stand-ins, swapped for tokens once the HTML is captured.
    $_ENV['BASE_PATH'] = '/__CMSBASE__';
    $_ENV['SITE_PUBLIC_EMAIL'] = 'cmsemail@example.invalid';
    $_ENV['SITE_PHONE'] = '__CMSPHONE__';
    $_SERVER += ['REQUEST_URI' => '/', 'HTTP_HOST' => 'localhost', 'REQUEST_METHOD' => 'GET'];
    ob_start();
    require $root . '/' . $argv[2];
    $html = html_minify_output((string) ob_get_clean());
    echo json_encode(['page' => $page, 'html' => $html, 'logo' => SITE_LOGO_URL], JSON_THROW_ON_ERROR);
    exit;
}

require_once $root . '/includes/config.php';
require_once __DIR__ . '/lib/repository.php';

/** [template, path, admin name, type, layout, system page?, sitemap priority] */
const CMS_IMPORT_PAGES = [
    ['index.php', '/', 'Home', 'home', 'none', 1, 1.0],
    ['services/erp-development/index.php', '/services/erp-development/', 'ERP & CRM Development', 'service', 'svc-page', 0, 0.9],
    ['services/manufacturing-erp/index.php', '/services/manufacturing-erp/', 'Manufacturing ERP', 'service', 'svc-page', 0, 0.9],
    ['services/hospital-management-system/index.php', '/services/hospital-management-system/', 'Hospital Management System', 'service', 'svc-page', 0, 0.9],
    ['services/industry-systems/index.php', '/services/industry-systems/', 'Industry Systems', 'service', 'svc-page', 0, 0.9],
    ['services/ecommerce/index.php', '/services/ecommerce/', 'E-commerce & Portals', 'service', 'svc-page', 0, 0.9],
    ['services/data-analytics/index.php', '/services/data-analytics/', 'Data Analytics', 'service', 'svc-page', 0, 0.9],
    ['services/web-mobile-apps/index.php', '/services/web-mobile-apps/', 'Web & Mobile Apps', 'service', 'svc-page', 0, 0.9],
    ['services/iot-embedded/index.php', '/services/iot-embedded/', 'IoT & Embedded', 'service', 'svc-page', 0, 0.9],
    ['portfolio.php', '/portfolio', 'Portfolio', 'portfolio', 'pf', 1, 0.8],
    ['blog/index.php', '/blog/', 'Blog', 'blog_index', 'none', 1, 0.8],
    ['blog/future-of-custom-erp.php', '/blog/future-of-custom-erp', 'Article: Custom ERP vs Packaged ERP', 'article', 'article', 0, 0.7],
    ['blog/mobile-first-design-b2b.php', '/blog/mobile-first-design-b2b', 'Article: Mobile-First Design for B2B', 'article', 'article', 0, 0.7],
    ['privacy-policy.php', '/privacy-policy', 'Privacy Policy', 'legal', 'page-wrap', 0, 0.3],
    ['terms.php', '/terms', 'Terms of Service', 'legal', 'page-wrap', 0, 0.3],
    ['404.php', '/404', '404 Not Found', 'error', 'none', 1, 0.0],
];

/** Sections app.js or a form handler depends on: text can change, structure cannot. */
const CMS_LOCKED_IDS = ['ai-brief', 'contact'];

const CMS_SECTION_NAMES = [
    'home' => 'Hero', 'about' => 'About', 'services' => 'Services', 'industries' => 'Industries', 'portfolio' => 'Portfolio',
    'case-studies' => 'Case studies', 'resources' => 'Resources', 'why-us' => 'Why us', 'faq' => 'FAQ', 'ai-brief' => 'AI brief wizard',
    'contact' => 'Contact form', 'trust-bar' => 'Trust bar', 'contact-strip' => 'Contact strip', 'svc-hero' => 'Hero',
    'svc-cta-strip' => 'Call to action', 'service-faq-section' => 'FAQ', 'pf-wrap' => 'Portfolio grid', 'pf-notes' => 'Notes',
    'blog-header' => 'Header',
];

function import_section_name(array $el): string
{
    foreach (array_merge([$el['id']], preg_split('/\s+/', $el['class']) ?: []) as $key) {
        if (isset(CMS_SECTION_NAMES[$key])) {
            return CMS_SECTION_NAMES[$key];
        }
    }
    $heading = cms_text((string) (cms_inner($el['html'], 'h1') ?? cms_inner($el['html'], 'h2')));

    return $heading !== '' ? mb_substr($heading, 0, 80) : 'Content';
}

/** @return list<array{name:string,type:string,zone:string,html:string}> */
function import_sections(string $main, string $layout): array
{
    $sections = [];
    $add = static function (array $el, string $zone) use (&$sections): void {
        $sections[] = ['name' => import_section_name($el), 'zone' => $zone, 'html' => trim($el['html']),
            'type' => in_array($el['id'], CMS_LOCKED_IDS, true) || $el['class'] === 'pf-wrap' ? 'locked' : 'html'];
    };
    foreach (cms_top_level($main) as $el) {
        $wrapper = cms_tokenize(CMS_LAYOUTS[$layout][0])[0] ?? null;
        if ($wrapper === null || $el['name'] !== $wrapper['name'] || $el['class'] !== $wrapper['attrs']['class']) {
            $add($el, $layout === 'none' ? 'in' : 'out');
            continue;
        }
        // Flat page body: a new section starts at every hero, h2 or call to action.
        $group = null;
        foreach (cms_top_level((string) cms_inner($el['html'], $el['name'], $el['class'])) as $child) {
            $classes = preg_split('/\s+/', $child['class']) ?: [];
            $starts = in_array($child['name'], ['h2', 'section'], true) || array_intersect($classes, ['svc-hero', 'svc-cta-strip', 'pf-wrap']);
            if ($group !== null && !$starts) {
                $group['html'] .= $child['html'];
                continue;
            }
            if ($group !== null) {
                $add($group, 'in');
            }
            $group = $child;
        }
        if ($group !== null) {
            $add($group, 'in');
        }
    }

    return $sections;
}

function import_schema(string $html, array $page, string $type, string $logo): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    // Whole-value matches only, so page fields stay linked to the schema.
    $links = [$page['description'] => '{{description}}', $page['title'] => '{{title}}', $page['canonical'] => '{{canonical}}',
        'cmsemail@example.invalid' => '{{email}}', '__CMSPHONE__' => '{{phone}}', $logo => '{{logo}}'];
    $walk = static function (array $node) use (&$walk, $links): array {
        foreach ($node as $k => $v) {
            if (in_array($k, ['datePublished', 'dateModified'], true)) {
                $node[$k] = $k === 'datePublished' ? '{{published}}' : '{{modified}}'; // listing dates, edited in admin
                continue;
            }
            $node[$k] = is_array($v) ? $walk($v) : (is_string($v) && $v !== '' ? ($links[$v] ?? $v) : $v);
        }

        return $node;
    };
    $generated = static fn(array $n): bool => in_array($n['@type'] ?? '', ['FAQPage', 'WebPage'], true)
        || ($type === 'portfolio' && ($n['@type'] ?? '') === 'ItemList');
    $nodes = [];
    foreach ($m[1] as $json) {
        $node = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (isset($node['@graph'])) {
            $node['@graph'] = array_values(array_filter($node['@graph'], static fn(array $n): bool => !$generated($n)));
        } elseif ($generated($node)) {
            continue;
        }
        $nodes[] = $walk($node);
    }

    return $nodes;
}

function import_page(array $def, string $root, bool $dryRun): string
{
    [$template, $path, $name, $type, $layout, $system, $priority] = $def;
    $existing = cms_run('SELECT id, is_touched, published_revision_id FROM cms_pages WHERE path = ?', [$path])->fetch();
    if (!$existing) { // a moved page keeps its original address in settings
        foreach (cms_run('SELECT id, settings_json FROM cms_pages')->fetchAll() as $row) {
            if ((json_decode((string) $row['settings_json'], true)['legacy_path'] ?? null) === $path) {
                return 'skipped (moved in admin)';
            }
        }
    }
    if ($existing && ($existing['is_touched'] || $existing['published_revision_id'] !== null)) {
        return 'skipped (edited or published in admin)';
    }

    $proc = proc_open([PHP_BINARY, __FILE__, '--render', $template], [1 => ['pipe', 'w'], 2 => STDERR], $pipes, $root);
    if (!is_resource($proc)) {
        throw new RuntimeException('Cannot start PHP; proc_open may be disabled for the command line.');
    }
    $out = stream_get_contents($pipes[1]);
    if (proc_close($proc) !== 0) {
        throw new RuntimeException("Rendering $template failed: " . substr((string) $out, 0, 300));
    }
    $data = json_decode((string) $out, true, 512, JSON_THROW_ON_ERROR);
    $page = $data['page'];
    $html = str_replace('/__CMSBASE__', '{{base}}', $data['html']);

    $main = cms_inner($html, 'main');
    if ($main === null) {
        throw new RuntimeException("$template has no <main> element.");
    }
    if (str_contains($main, '__CMS') || str_contains($main, 'cmsemail@')) {
        throw new RuntimeException("$template prints contact details outside a block.");
    }
    $sections = import_sections($main, $layout);
    preg_match('/<main\b[^>]*>/', $html, $mainTag);

    $std = ['title', 'description', 'keywords', 'canonical', 'robots', 'og_title', 'og_desc', 'og_image', 'jsonld'];
    $settings = ['layout' => $layout, 'main_tabindex' => str_contains($mainTag[0], 'tabindex'), 'legacy_path' => $path,
        'page_extra' => array_filter(array_diff_key($page, array_flip($std)), static fn($v): bool => $v !== '' && $v !== [])];
    if ($type === 'article') {
        $post = (require $root . '/includes/static-blog-posts.php')[basename($path)] ?? [];
        $settings['listing'] = ['title' => $post['title'] ?? $name, 'category' => $post['category'] ?? '', 'excerpt' => $post['content'] ?? '',
            'created_at' => $post['created_at'] ?? '', 'updated_at' => $post['updated_at'] ?? '', 'read_time' => (string) ($post['read_time'] ?? '')];
    }
    if ($dryRun) {
        return count($sections) . ' sections: ' . implode(' | ', array_map(static fn(array $s): string => $s['name'] . ($s['type'] === 'locked' ? ' [protected]' : ''), $sections));
    }

    $fields = [
        'title' => $name, 'type' => $type, 'is_system' => $system, 'meta_title' => $page['title'], 'meta_description' => $page['description'],
        'keywords' => $page['keywords'] ?? '', 'canonical' => $page['canonical'] === SITE_URL . $path ? '' : $page['canonical'],
        'robots' => $page['robots'] ?? 'index, follow',
        'og_title' => $page['og_title'] === $page['title'] ? '' : $page['og_title'],
        'og_description' => $page['og_desc'] === $page['description'] ? '' : $page['og_desc'],
        'og_image' => $page['og_image'] === SITE_URL . '/assets/img/og-image.jpg' ? '' : $page['og_image'],
        'schema_json' => cms_json(import_schema($html, $page, $type, $data['logo'])), 'page_css' => '',
        'settings_json' => cms_json($settings), 'sitemap_priority' => $priority,
    ];
    cms_transaction(static function () use ($existing, $path, $fields, $sections): void {
        if ($existing) {
            $id = (int) $existing['id'];
            cms_run('UPDATE cms_pages SET ' . implode(', ', array_map(static fn(string $f): string => "$f = ?", array_keys($fields))) . ', draft_version = draft_version + 1 WHERE id = ?', [...array_values($fields), $id]);
            cms_run('DELETE FROM cms_sections WHERE page_id = ?', [$id]);
            cms_run('DELETE FROM cms_revisions WHERE page_id = ?', [$id]);
        } else {
            cms_run('INSERT INTO cms_pages (path, ' . implode(', ', array_keys($fields)) . ') VALUES (?' . str_repeat(', ?', count($fields)) . ')', [$path, ...array_values($fields)]);
            $id = (int) cms_db()->lastInsertId();
        }
        foreach ($sections as $i => $s) {
            cms_run('INSERT INTO cms_sections (page_id, sort_order, name, type, zone, html) VALUES (?, ?, ?, ?, ?, ?)', [$id, $i, $s['name'], $s['type'], $s['zone'], $s['html']]);
        }
        // Keep the original as a restore point.
        cms_run('INSERT INTO cms_revisions (page_id, snapshot, author) VALUES (?, ?, ?)', [$id, cms_json(cms_snapshot(cms_page($id), cms_sections($id))), 'original import']);
    });

    return count($sections) . ' sections imported';
}

/** Copy SEO defaults from code into empty columns, so admin shows what is live. */
function import_seo_defaults(string $root, bool $dryRun): void
{
    $jobs = [];
    foreach (require $root . '/includes/demo-seo.php' as $slug => $seo) {
        $jobs[] = ['portfolios', 'meta_title', $slug, $seo['title'] ?? ''];
        $jobs[] = ['portfolios', 'meta_description', $slug, $seo['description'] ?? ''];
    }
    foreach (require $root . '/includes/demo-faqs.php' as $slug => $faqs) {
        $jobs[] = ['portfolios', 'faqs', $slug, cms_json($faqs)];
    }
    foreach (require $root . '/includes/demo-bridges.php' as $slug => $html) {
        $jobs[] = ['portfolios', 'bridge_html', $slug, $html];
    }
    foreach (require $root . '/includes/blog-seo.php' as $slug => $seo) {
        $jobs[] = ['blogs', 'meta_title', $slug, $seo['title'] ?? ''];
        $jobs[] = ['blogs', 'meta_description', $slug, $seo['description'] ?? ''];
    }
    $n = 0;
    foreach ($jobs as [$table, $column, $slug, $value]) {
        if ($value !== '' && !$dryRun) {
            // NULL means "never set"; an emptied field ('') is an admin's choice.
            $n += cms_run("UPDATE $table SET $column = ?, updated_at = updated_at WHERE slug = ? AND $column IS NULL", [$value, $slug])->rowCount();
        }
    }
    echo "Demo and blog SEO defaults copied: $n\n";
}

$dryRun = in_array('--dry-run', $argv, true);
if (!cms_installed()) {
    fwrite(STDERR, "The CMS tables are missing. Run scripts/migrate-cms.sql first.\n");
    exit(1);
}
$failed = 0;
foreach (CMS_IMPORT_PAGES as $def) {
    try {
        echo str_pad($def[1], 42), import_page($def, $root, $dryRun), "\n";
    } catch (Throwable $e) {
        $failed++;
        echo str_pad($def[1], 42), 'FAILED: ', $e->getMessage(), "\n";
    }
}
import_seo_defaults($root, $dryRun);
exit($failed === 0 ? 0 : 1);
