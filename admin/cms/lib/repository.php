<?php
/** Reads and writes CMS pages. Admin and importer only; visitors go through hook.php. */
declare(strict_types=1);

require_once __DIR__ . '/renderer.php';

/** A problem to show the person editing, as opposed to a bug. */
final class CmsError extends RuntimeException
{
}

const CMS_SEO_FIELDS = ['meta_title' => 255, 'meta_description' => 500, 'keywords' => 1000, 'canonical' => 255, 'robots' => 64,
    'og_title' => 255, 'og_description' => 500, 'og_image' => 500];

function cms_db(): PDO
{
    $pdo = cms_pdo();
    if ($pdo === null) {
        throw new CmsError('The database is not available.');
    }

    return $pdo;
}

function cms_run(string $sql, array $params = []): PDOStatement
{
    $stmt = cms_db()->prepare($sql);
    $stmt->execute($params);

    return $stmt;
}

function cms_installed(): bool
{
    try {
        cms_run('SELECT 1 FROM cms_pages LIMIT 1');

        return true;
    } catch (PDOException) {
        return false;
    }
}

function cms_has_column(string $table, string $column): bool
{
    return (bool) cms_run('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?', [$table, $column])->fetchColumn();
}

/** Run several writes as one; nested calls join the outer transaction. */
function cms_transaction(callable $fn): mixed
{
    $pdo = cms_db();
    if ($pdo->inTransaction()) {
        return $fn();
    }
    $pdo->beginTransaction();
    try {
        $result = $fn();
        $pdo->commit();

        return $result;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function cms_json(mixed $value): string
{
    return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

function cms_page(int $id): array
{
    $page = cms_run('SELECT * FROM cms_pages WHERE id = ?', [$id])->fetch();
    if (!$page) {
        throw new CmsError('That page no longer exists.');
    }

    return $page;
}

function cms_sections(int $pageId): array
{
    return cms_run('SELECT * FROM cms_sections WHERE page_id = ? ORDER BY sort_order, id', [$pageId])->fetchAll();
}

/** Everything needed to render the page, independent of later edits. */
function cms_snapshot(array $page, array $sections): array
{
    $snap = ['path' => $page['path'], 'title' => $page['title'], 'type' => $page['type']];
    foreach (array_keys(CMS_SEO_FIELDS) as $f) {
        $snap[$f] = (string) $page[$f];
    }
    $snap['schema'] = json_decode((string) $page['schema_json'], true) ?: [];
    $snap['page_css'] = (string) $page['page_css'];
    $snap['settings'] = json_decode((string) $page['settings_json'], true) ?: [];
    $snap['sections'] = array_map(static fn(array $s): array => [
        'name' => $s['name'], 'type' => $s['type'], 'zone' => $s['zone'], 'html' => $s['html'], 'is_hidden' => (int) $s['is_hidden'],
    ], $sections);

    return $snap;
}

/** Normalise a URL typed in admin; service-style paths keep their trailing slash. */
function cms_clean_path(string $path): string
{
    $path = strtolower(trim($path));
    $slash = str_ends_with($path, '/');
    $parts = array_filter(array_map(
        static fn(string $p): string => trim((string) preg_replace('/[^a-z0-9-]+/', '-', $p), '-'),
        explode('/', $path)
    ), static fn(string $p): bool => $p !== '');
    if ($parts === []) {
        throw new CmsError('Enter a URL such as /crm-for-clinics.');
    }
    $clean = '/' . implode('/', $parts) . ($slash ? '/' : '');
    if (strlen($clean) > 180) {
        throw new CmsError('That URL is too long.');
    }

    return $clean;
}

/** Refuse URLs that something else already answers. */
function cms_check_path_free(string $path, int $exceptId = 0): void
{
    $variants = [rtrim($path, '/'), rtrim($path, '/') . '/'];
    $taken = cms_run('SELECT title, deleted_at FROM cms_pages WHERE path IN (?, ?) AND id <> ?', [...$variants, $exceptId])->fetch();
    if ($taken) {
        throw new CmsError('"' . $taken['title'] . '" already uses that URL' . ($taken['deleted_at'] ? ' (it is in the trash).' : '.'));
    }
    $root = dirname(__DIR__, 3);
    $rel = trim($path, '/');
    $first = explode('/', $rel)[0];
    if (in_array($first, ['admin', 'assets', 'includes', 'scripts', 'storage', 'backups', 'marketing', 'graphify-out', 'dnd-p', 'demo'], true)
        || file_exists("$root/$rel") || is_file("$root/$rel.php")) {
        throw new CmsError('That URL is reserved by the site. Choose another.');
    }
    if ($first === 'blog' && cms_run('SELECT 1 FROM blogs WHERE slug = ?', [basename($rel)])->fetchColumn()) {
        throw new CmsError('A blog post already uses that URL.');
    }
}

/**
 * Save the draft: SEO fields, section order and changed sections.
 *
 * Sections arrive in display order. One without 'html' or 'texts' keeps its
 * stored markup byte for byte.
 *
 * @return array{version:int,ids:list<int>,removed:list<string>} ids follow the order sent
 */
function cms_save_draft(int $pageId, array $in): array
{
    return cms_transaction(static function () use ($pageId, $in): array {
        $page = cms_run('SELECT * FROM cms_pages WHERE id = ? FOR UPDATE', [$pageId])->fetch();
        if (!$page || $page['deleted_at'] !== null) {
            throw new CmsError('That page no longer exists.');
        }
        if ((int) ($in['version'] ?? 0) !== (int) $page['draft_version']) {
            throw new CmsError('This page was changed in another tab. Reload to get the latest version.');
        }
        $removed = [];
        $set = ['draft_version = draft_version + 1', 'is_touched = 1'];
        $params = [];

        foreach (CMS_SEO_FIELDS as $f => $max) {
            if (!isset($in['seo'][$f])) {
                continue;
            }
            $v = trim((string) $in['seo'][$f]);
            if (mb_strlen($v) > $max) {
                throw new CmsError(str_replace('_', ' ', $f) . " is longer than $max characters.");
            }
            if ($f === 'robots' && !in_array($v, ['index, follow', 'noindex, follow', 'noindex, nofollow', 'noindex'], true)) {
                throw new CmsError('Unknown robots setting.');
            }
            if ($f === 'canonical' && $v !== '' && !preg_match('#^https://[^\s"<>]+$#', $v)) {
                throw new CmsError('The canonical URL must start with https://.');
            }
            if ($f === 'og_image' && $v !== '') {
                if (!cms_url_is_safe($v)) {
                    throw new CmsError('The social image URL is not valid.');
                }
                $base = cms_base();
                $v = $base !== '' && str_starts_with($v, $base . '/') ? substr($v, strlen($base)) : $v;
            }
            $set[] = "$f = ?";
            $params[] = $v;
        }
        if (isset($in['title']) && trim((string) $in['title']) !== '') {
            $set[] = 'title = ?';
            $params[] = mb_substr(trim((string) $in['title']), 0, 255);
        }
        if (isset($in['page_css'])) {
            $css = trim((string) $in['page_css']);
            if (!cms_css_is_safe($css)) {
                throw new CmsError('Page CSS may not contain @import, script URLs, backslashes or "<".');
            }
            $set[] = 'page_css = ?';
            $params[] = $css;
        }
        if (isset($in['schema_json'])) {
            $schema = json_decode(trim((string) $in['schema_json']) ?: '[]', true);
            if (!is_array($schema) || !array_is_list($schema)) {
                throw new CmsError('Structured data must be a JSON list: [ { "@type": … } ].');
            }
            $set[] = 'schema_json = ?';
            $params[] = cms_json($schema);
        }
        if (isset($in['listing']) && is_array($in['listing']) && $page['type'] === 'article') {
            $settings = json_decode((string) $page['settings_json'], true) ?: [];
            foreach (['title', 'category', 'excerpt', 'created_at', 'updated_at', 'read_time'] as $k) {
                if (isset($in['listing'][$k])) {
                    $settings['listing'][$k] = mb_substr(trim((string) $in['listing'][$k]), 0, 500);
                }
            }
            $set[] = 'settings_json = ?';
            $params[] = cms_json($settings);
        }

        $ids = [];
        if (isset($in['sections']) && is_array($in['sections'])) {
            if ($in['sections'] === []) {
                throw new CmsError('A page needs at least one section. Undo, or add a section first.');
            }
            $stored = array_column(cms_sections($pageId), null, 'id');
            $keep = [];
            foreach (array_values($in['sections']) as $order => $s) {
                $id = (int) ($s['id'] ?? 0);
                $old = $stored[$id] ?? null;
                $name = mb_substr(trim((string) ($s['name'] ?? '')) ?: 'Section', 0, 190);
                $zone = ($s['zone'] ?? 'in') === 'out' ? 'out' : 'in';
                $hidden = empty($s['is_hidden']) ? 0 : 1;
                if ($old !== null && $old['type'] === 'locked') {
                    $html = cms_apply_locked_texts($old['html'], (array) ($s['texts'] ?? []));
                } elseif (isset($s['html'])) {
                    $notes = [];
                    $html = cms_renumber_faq_ids(cms_sanitize_html((string) $s['html'], $notes));
                    foreach ($notes as $n) {
                        $removed[] = "$name: $n";
                    }
                } elseif ($old !== null) {
                    $html = $old['html'];
                } else {
                    throw new CmsError('A section arrived without content.');
                }
                if ($old !== null) {
                    cms_run('UPDATE cms_sections SET sort_order = ?, name = ?, zone = ?, is_hidden = ?, html = ? WHERE id = ?', [$order, $name, $zone, $hidden, $html, $id]);
                } else {
                    cms_run("INSERT INTO cms_sections (page_id, sort_order, name, type, zone, is_hidden, html) VALUES (?, ?, ?, 'html', ?, ?, ?)", [$pageId, $order, $name, $zone, $hidden, $html]);
                    $id = (int) cms_db()->lastInsertId();
                }
                $ids[] = $id;
                $keep[$id] = true;
            }
            foreach ($stored as $id => $old) {
                if (isset($keep[$id])) {
                    continue;
                }
                if ($old['type'] === 'locked') {
                    throw new CmsError('"' . $old['name'] . '" is protected. Hide it instead of deleting it.');
                }
                cms_run('DELETE FROM cms_sections WHERE id = ?', [$id]);
            }
        }
        cms_run('UPDATE cms_pages SET ' . implode(', ', $set) . ' WHERE id = ?', [...$params, $pageId]);

        return ['version' => (int) $page['draft_version'] + 1, 'ids' => $ids, 'removed' => array_values(array_unique($removed))];
    });
}

function cms_publish(int $pageId, string $author, ?int $version = null): int
{
    return cms_transaction(static function () use ($pageId, $author, $version): int {
        // Locked first, so that two publishes of one page queue up instead of deadlocking.
        cms_run('SELECT id FROM cms_pages WHERE id = ? FOR UPDATE', [$pageId]);
        $page = cms_page($pageId);
        if ($version !== null && (int) $page['draft_version'] !== $version) {
            throw new CmsError('This page was changed in another tab. Reload to get the latest version.');
        }
        if ($page['deleted_at'] !== null) {
            throw new CmsError('Restore the page from the trash first.');
        }
        if ($page['published_revision_id'] !== null && (int) $page['published_version'] === (int) $page['draft_version']) {
            return (int) $page['published_revision_id']; // nothing new to publish
        }
        $sections = cms_sections($pageId);
        if (!array_filter($sections, static fn(array $s): bool => !$s['is_hidden'])) {
            throw new CmsError('Add at least one visible section before publishing.');
        }
        cms_run('INSERT INTO cms_revisions (page_id, snapshot, author) VALUES (?, ?, ?)', [$pageId, cms_json(cms_snapshot($page, $sections)), $author]);
        $rev = (int) cms_db()->lastInsertId();
        cms_run('UPDATE cms_pages SET published_revision_id = ?, published_version = draft_version, published_at = NOW() WHERE id = ?', [$rev, $pageId]);

        return $rev;
    });
}

/** Imported pages fall back to their PHP template; pages made in the CMS go offline. */
function cms_unpublish(int $pageId): void
{
    cms_run('UPDATE cms_pages SET published_revision_id = NULL, published_version = NULL, published_at = NULL WHERE id = ?', [$pageId]);
}

/** Copy a revision into the draft. The live page changes only on the next publish. */
function cms_restore_revision(int $pageId, int $revisionId): void
{
    cms_transaction(static function () use ($pageId, $revisionId): void {
        $json = cms_run('SELECT snapshot FROM cms_revisions WHERE id = ? AND page_id = ?', [$revisionId, $pageId])->fetchColumn();
        if (!$json) {
            throw new CmsError('That version no longer exists.');
        }
        $snap = json_decode($json, true);
        cms_run('DELETE FROM cms_sections WHERE page_id = ?', [$pageId]);
        foreach ($snap['sections'] as $i => $s) {
            cms_run('INSERT INTO cms_sections (page_id, sort_order, name, type, zone, html, is_hidden) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$pageId, $i, $s['name'], $s['type'], $s['zone'], $s['html'], $s['is_hidden']]);
        }
        $fields = array_keys(CMS_SEO_FIELDS);
        cms_run('UPDATE cms_pages SET ' . implode(', ', array_map(static fn(string $f): string => "$f = ?", $fields))
            . ', schema_json = ?, page_css = ?, settings_json = ?, draft_version = draft_version + 1, is_touched = 1 WHERE id = ?',
            [...array_map(static fn(string $f): string => (string) $snap[$f], $fields), cms_json($snap['schema']), $snap['page_css'], cms_json($snap['settings']), $pageId]);
    });
}

/** Starter content for new pages, built from classes the site already styles. */
function cms_templates(): array
{
    $hero = static fn(string $label): string => '<div class="svc-hero"><p class="page-label">' . $label . '</p><h1>{{title}}</h1><p class="lead">Say in one or two sentences what this is and who it is for.</p><div class="hero-actions"><a href="{{base}}/#ai-brief" class="btn btn-primary" data-track="cta" data-cta-location="page-hero">Scope Your Project</a><a href="{{base}}/#contact" class="btn btn-outline" data-track="cta" data-cta-location="page-hero">Talk to Our Team</a></div></div>';
    $cta = '<div class="svc-cta-strip"><h2>Ready to talk it through?</h2><p>Tell us about your workflow and we will respond within 48 hours.</p><div class="cta-actions"><a href="{{base}}/#contact" class="btn btn-primary" data-track="cta" data-cta-location="page-final">Talk to Our Team</a></div></div>';
    $cards = '<h2>What it covers</h2><div class="svc-feature-grid">' . str_repeat('<div class="svc-feature-card"><h3>Feature name</h3><p>One plain sentence about what it does for the customer.</p></div>', 3) . '</div>';
    $faq = '<h2>Frequently asked questions</h2><div class="faq-list"><div class="faq-item"><button type="button" class="faq-q" aria-expanded="false" id="faq-q-0" aria-controls="faq-a-0"><span>Write the question here?</span></button><div class="faq-a" id="faq-a-0" role="region" aria-labelledby="faq-q-0"><div class="faq-a-inner"><p>Write the answer here.</p></div></div></div></div>';

    return [
        'service' => ['label' => 'Service page', 'layout' => 'svc-page', 'nav' => 'services', 'sections' => [
            ['Hero', $hero('Services')], ['Intro', '<h2>When do you need this?</h2><p>Describe the problem in the customer\'s words.</p>'], ['Features', $cards], ['FAQ', $faq], ['Call to action', $cta]]],
        'landing' => ['label' => 'Landing page', 'layout' => 'svc-page', 'nav' => '', 'sections' => [['Hero', $hero('Dashandots')], ['Features', $cards], ['Call to action', $cta]]],
        'legal' => ['label' => 'Text / legal page', 'layout' => 'page-wrap', 'nav' => '', 'sections' => [['Text', '<p class="page-label">Legal</p><h1>{{title}}</h1><p>Start writing here.</p>']]],
        'blank' => ['label' => 'Blank page', 'layout' => 'svc-page', 'nav' => '', 'sections' => [['Heading', '<h1>{{title}}</h1><p>Start writing here.</p>']]],
    ];
}

function cms_create_page(string $title, string $path, string $template): int
{
    $title = trim($title);
    if ($title === '') {
        throw new CmsError('Give the page a name.');
    }
    $tpl = cms_templates()[$template] ?? throw new CmsError('Unknown page template.');
    $path = cms_clean_path($path !== '' ? $path : $title);
    cms_check_path_free($path);

    return cms_transaction(static function () use ($title, $path, $tpl): int {
        cms_run('INSERT INTO cms_pages (path, title, type, meta_title, settings_json, schema_json, is_touched) VALUES (?, ?, ?, ?, ?, ?, 1)', [
            $path, mb_substr($title, 0, 255), 'page', mb_substr($title . ' | Dashandots', 0, 255),
            cms_json(['layout' => $tpl['layout'], 'page_extra' => ['active_nav' => $tpl['nav']]]),
            cms_json([breadcrumb_schema_for($title)]),
        ]);
        $id = (int) cms_db()->lastInsertId();
        foreach ($tpl['sections'] as $i => [$name, $html]) {
            cms_run('INSERT INTO cms_sections (page_id, sort_order, name, html) VALUES (?, ?, ?, ?)', [$id, $i, $name, str_replace('{{title}}', cms_e($title), $html)]);
        }
        cms_run('DELETE FROM cms_redirects WHERE from_path = ?', [rtrim($path, '/')]);

        return $id;
    });
}

function breadcrumb_schema_for(string $title): array
{
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => SITE_URL . '/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $title, 'item' => '{{canonical}}'],
    ]];
}

function cms_duplicate_page(int $id): int
{
    return cms_transaction(static function () use ($id): int {
        $page = cms_page($id);
        if (in_array($page['type'], ['home', 'portfolio', 'blog_index', 'error'], true)) {
            throw new CmsError('This page is one of a kind and cannot be duplicated.');
        }
        $slash = str_ends_with($page['path'], '/') ? '/' : '';
        for ($n = 1; ; $n++) {
            $path = rtrim($page['path'], '/') . '-copy' . ($n > 1 ? "-$n" : '') . $slash;
            if (!cms_run('SELECT 1 FROM cms_pages WHERE path = ?', [$path])->fetchColumn()) {
                break;
            }
        }
        cms_check_path_free($path);
        $settings = json_decode((string) $page['settings_json'], true) ?: [];
        unset($settings['legacy_path']);
        // A copy starts as noindex so it cannot compete with the original by accident.
        cms_run('INSERT INTO cms_pages (path, title, type, meta_title, meta_description, keywords, robots, og_title, og_description, og_image, schema_json, page_css, settings_json, sitemap_priority, is_touched)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)', [$path, mb_substr($page['title'], 0, 245) . ' (copy)', $page['type'], $page['meta_title'], $page['meta_description'],
            $page['keywords'], 'noindex, follow', $page['og_title'], $page['og_description'], $page['og_image'], $page['schema_json'], $page['page_css'], cms_json($settings), $page['sitemap_priority']]);
        $new = (int) cms_db()->lastInsertId();
        cms_run('INSERT INTO cms_sections (page_id, sort_order, name, type, zone, html, is_hidden) SELECT ?, sort_order, name, type, zone, html, is_hidden FROM cms_sections WHERE page_id = ?', [$new, $id]);

        return $new;
    });
}

/** Move a page. Its old address keeps working through a 301. */
function cms_change_path(int $id, string $path): string
{
    $path = cms_clean_path($path);

    return cms_transaction(static function () use ($id, $path): string {
        $page = cms_page($id);
        if ($page['path'] === $path) {
            return $path;
        }
        if ($page['is_system']) {
            throw new CmsError('The URL of this page is fixed.');
        }
        $settings = json_decode((string) $page['settings_json'], true) ?: [];
        $legacy = $settings['legacy_path'] ?? null;
        if ($page['type'] === 'article' && !preg_match('#^/blog/[a-z0-9-]+$#', $path)) {
            throw new CmsError('Articles must stay under /blog/.');
        }
        if ($legacy !== null && $page['published_revision_id'] === null) {
            throw new CmsError('Publish this page before changing its URL.');
        }
        if ($path !== $legacy) { // moving back to the original address is always fine
            cms_check_path_free($path, $id);
        }
        cms_run('UPDATE cms_pages SET path = ?, draft_version = draft_version + 1, is_touched = 1 WHERE id = ?', [$path, $id]);
        cms_run('DELETE FROM cms_redirects WHERE from_path = ?', [rtrim($path, '/')]);
        if ($page['published_revision_id'] !== null) {
            // The live snapshot carries its own path for canonical tags.
            $snap = json_decode((string) cms_run('SELECT snapshot FROM cms_revisions WHERE id = ?', [$page['published_revision_id']])->fetchColumn(), true);
            $snap['path'] = $path;
            cms_run('UPDATE cms_revisions SET snapshot = ? WHERE id = ?', [cms_json($snap), $page['published_revision_id']]);
            // Point older redirects at the new address so chains never build up.
            cms_run('UPDATE cms_redirects SET to_path = ? WHERE to_path = ?', [$path, $page['path']]);
            cms_run('INSERT INTO cms_redirects (from_path, to_path) VALUES (?, ?) ON DUPLICATE KEY UPDATE to_path = VALUES(to_path)', [rtrim($page['path'], '/'), $path]);
        }

        return $path;
    });
}

function cms_trash(int $id): void
{
    if (cms_page($id)['is_system']) {
        throw new CmsError('This page is part of the site structure and cannot be deleted.');
    }
    cms_run('UPDATE cms_pages SET deleted_at = NOW() WHERE id = ?', [$id]);
}

/** Only for trashed pages made in the CMS; removing an imported one would bring its PHP template back. */
function cms_delete_forever(int $id): void
{
    $page = cms_page($id);
    if ($page['deleted_at'] === null) {
        throw new CmsError('Move the page to the trash first.');
    }
    if (isset((json_decode((string) $page['settings_json'], true) ?: [])['legacy_path'])) {
        throw new CmsError('This page replaced an original site page. Keep it in the trash so the old page stays offline.');
    }
    cms_run('DELETE FROM cms_pages WHERE id = ?', [$id]);
}

function cms_untrash(int $id): void
{
    cms_run('UPDATE cms_pages SET deleted_at = NULL WHERE id = ?', [$id]);
}

function cms_add_redirect(string $from, string $to): void
{
    $from = '/' . trim((string) preg_replace('#^' . preg_quote(SITE_URL, '#') . '#', '', trim($from)), '/');
    $to = trim((string) preg_replace('#^' . preg_quote(SITE_URL, '#') . '(?=/|$)#', '', trim($to))) ?: '/';
    if ($from === '/' || !preg_match('#^/[^\s?\#"<>]{1,180}$#u', $from)) {
        throw new CmsError('Enter the old address as a path, such as /old-page.');
    }
    if (!preg_match('#^(/(?!/)|https://)[^\s"<>\\\\]*$#u', $to) || strlen($to) > 500) {
        throw new CmsError('The new address must be a path such as /new-page, or a full https:// link.');
    }
    if (cms_run('SELECT 1 FROM cms_pages WHERE path IN (?, ?) AND deleted_at IS NULL', [$from, $from . '/'])->fetchColumn()) {
        throw new CmsError('A page still exists at the old address. Change its URL instead; the redirect is added for you.');
    }
    $next = $to;
    for ($hops = 0; $hops < 10 && $next !== null && str_starts_with($next, '/'); $hops++) {
        if (rtrim($next, '/') === $from) {
            throw new CmsError('That would send visitors in a circle.');
        }
        $next = cms_find_redirect($next);
    }
    cms_run('INSERT INTO cms_redirects (from_path, to_path) VALUES (?, ?) ON DUPLICATE KEY UPDATE to_path = VALUES(to_path)', [$from, $to]);
}

function cms_save_global(string $key, array $value): void
{
    cms_run('INSERT INTO cms_global_blocks (key_name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$key, cms_json($value)]);
}
