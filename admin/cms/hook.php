<?php
/**
 * Public side of the visual CMS. Loaded by includes/config.php on every page.
 *
 * Every function here must be harmless when the CMS is not installed: no
 * database, or no cms_* tables, means the PHP templates render as before.
 */
declare(strict_types=1);

require_once __DIR__ . '/shared-defaults.php';

const CMS_BLOCKS = [
    'contact-details'        => 'Contact details',
    'founder-card'           => 'Founder card',
    'home-portfolio-filters' => 'Portfolio filter buttons',
    'home-portfolio-grid'    => 'Portfolio cards',
    'portfolio-chips'        => 'Portfolio industry filters',
    'portfolio-tiles'        => 'Portfolio tiles',
    'portfolio-empty'        => 'Portfolio "no results" note',
    'blog-list'              => 'Blog post list',
    'legal-email-at'         => 'Email address',
    'legal-email-or'         => 'Email address',
    'legal-contact'          => 'Email and postal address',
];

/** The importer renders templates with tokens in place of live data. */
function cms_import_mode(): bool
{
    return defined('CMS_IMPORT') && CMS_IMPORT;
}

/** Shares includes/db.php's connection. That file dies on failure, which a static page must not. */
function cms_pdo(): ?PDO
{
    static $pdo = false;
    if (($GLOBALS['site_pdo'] ?? null) instanceof PDO) {
        return $GLOBALS['site_pdo'];
    }
    if ($pdo !== false) {
        return $pdo;
    }
    try {
        $GLOBALS['site_pdo'] = $pdo = new PDO(
            'mysql:host=' . site_env('DB_HOST', '127.0.0.1') . ';dbname=' . site_env('DB_NAME', 'dashandots_cms') . ';charset=utf8mb4',
            site_env('DB_USER', 'root'),
            site_env('DB_PASS', ''),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 3,
            ]
        );
    } catch (PDOException $e) {
        error_log('CMS: database unavailable: ' . $e->getMessage());
        $pdo = null;
    }

    return $pdo;
}

/** Query that answers [] instead of throwing when the CMS tables do not exist yet. */
function cms_query(string $sql, array $params = []): array
{
    $pdo = cms_pdo();
    if ($pdo === null) {
        return [];
    }
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    } catch (PDOException $e) {
        if ($e->getCode() !== '42S02') { // 42S02 = table not found: CMS not installed
            error_log('CMS: ' . $e->getMessage());
        }

        return [];
    }
}

/** Print a data-driven block, or its placeholder while importing. */
function cms_block(string $name, array $vars = []): void
{
    if (!isset(CMS_BLOCKS[$name])) {
        return;
    }
    if (cms_import_mode()) {
        echo '{{block:' . $name . '}}';

        return;
    }
    (static function (string $__file, array $__vars): void {
        extract($__vars, EXTR_SKIP);
        include $__file;
    })(__DIR__ . '/blocks/' . $name . '.php', $vars);
}

function cms_token_value(string $name): ?string
{
    return match ($name) {
        'base' => BASE_PATH,
        'email' => SITE_EMAIL,
        'phone' => SITE_PHONE,
        'address' => SITE_ADDRESS,
        'year' => date('Y'),
        'portfolio_count' => (string) count(cms_portfolio_rows()),
        'industry_count' => (string) count(array_unique(array_filter(array_column(cms_portfolio_rows(), 'industry')))),
        default => null,
    };
}

function cms_token(string $name): void
{
    echo cms_import_mode() ? '{{' . $name . '}}' : htmlspecialchars((string) cms_token_value($name), ENT_QUOTES, 'UTF-8');
}

function cms_portfolio_rows(): array
{
    static $rows = null;

    return $rows ??= cms_query('SELECT * FROM portfolios ORDER BY sort_order ASC, created_at ASC');
}

/** Articles that live outside the blogs table: published CMS pages, then the PHP files they replace. */
function cms_static_blog_posts(): array
{
    static $posts = null;
    if ($posts !== null) {
        return $posts;
    }
    $posts = require __DIR__ . '/../../includes/static-blog-posts.php';
    $rows = cms_query("SELECT p.path, p.deleted_at, p.published_at, p.settings_json, r.snapshot FROM cms_pages p
        LEFT JOIN cms_revisions r ON r.id = p.published_revision_id WHERE p.type = 'article'");
    foreach ($rows as $row) {
        $settings = json_decode((string) $row['settings_json'], true) ?: [];
        if ($row['snapshot'] === null && $row['deleted_at'] === null) {
            continue; // draft only: the PHP file still serves this URL
        }
        if (!empty($settings['legacy_path'])) {
            unset($posts[basename($settings['legacy_path'])]);
        }
        if ($row['deleted_at'] !== null) {
            continue;
        }
        $live = json_decode((string) $row['snapshot'], true) ?: [];
        $listing = $live['settings']['listing'] ?? [];
        $slug = basename($row['path']);
        $posts[$slug] = [
            'slug' => $slug,
            'title' => (string) ($listing['title'] ?? $live['title'] ?? $slug),
            'category' => (string) ($listing['category'] ?? ''),
            'content' => (string) ($listing['excerpt'] ?? $live['meta_description'] ?? ''),
            'feature_image' => (string) ($listing['image'] ?? ''),
            'created_at' => (string) ($listing['created_at'] ?? substr((string) $row['published_at'], 0, 10)),
            'updated_at' => (string) ($listing['updated_at'] ?? substr((string) $row['published_at'], 0, 10)),
            'read_time' => (int) ($listing['read_time'] ?? 0),
        ];
    }

    return $posts;
}

function cms_blog_rows(): array
{
    $bySlug = [];
    foreach (cms_query("SELECT * FROM blogs WHERE status = 'published' ORDER BY created_at DESC") as $blog) {
        $bySlug[$blog['slug']] = $blog;
    }
    // File-backed and CMS articles win their URL, so their listing data wins too.
    foreach (cms_static_blog_posts() as $slug => $post) {
        $bySlug[$slug] = array_replace($bySlug[$slug] ?? [], array_filter($post, static fn($v): bool => $v !== ''));
    }
    $blogs = array_values($bySlug);
    usort($blogs, static fn(array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));

    return $blogs;
}

function cms_read_time(array $blog): int
{
    if (!empty($blog['read_time'])) {
        return (int) $blog['read_time'];
    }

    return max(1, (int) ceil(str_word_count(strip_tags($blog['content'] ?? '')) / 200));
}

/** Site-wide content (menus, cookie banner…) laid over the defaults in the template. */
function cms_global(string $key, array $default): array
{
    static $all = null;
    if (cms_import_mode()) {
        return $default;
    }
    $all ??= array_column(cms_query('SELECT key_name, value FROM cms_global_blocks'), 'value', 'key_name');
    $saved = isset($all[$key]) ? json_decode($all[$key], true) : null;

    return is_array($saved) ? array_replace($default, $saved) : $default;
}

/** Href for a stored menu URL: site paths get the base path, everything else is used as is. */
function cms_href(string $url): string
{
    return htmlspecialchars(str_starts_with($url, '/') && !str_starts_with($url, '//') ? BASE_PATH . $url : $url, ENT_QUOTES, 'UTF-8');
}

function cms_find_redirect(string $path): ?string
{
    $row = cms_query('SELECT to_path FROM cms_redirects WHERE from_path = ?', [rtrim($path, '/')]);

    return $row[0]['to_path'] ?? null;
}

function cms_send_redirect(string $to): never
{
    header('Location: ' . (str_starts_with($to, '/') ? BASE_PATH . $to : $to), true, 301);
    exit;
}

/** Serve the published CMS version of a page and stop; return to let the PHP template render. */
function cms_try_render(string $path): void
{
    if (cms_import_mode() || PHP_SAPI === 'cli') {
        return;
    }
    $row = cms_query('SELECT p.id, p.deleted_at, r.snapshot FROM cms_pages p
        LEFT JOIN cms_revisions r ON r.id = p.published_revision_id WHERE p.path = ?', [$path])[0] ?? null;
    if ($row !== null && $row['deleted_at'] !== null) {
        cms_not_found();
    }
    $snapshot = $row !== null && $row['snapshot'] !== null ? json_decode($row['snapshot'], true) : null;
    if (is_array($snapshot)) {
        require_once __DIR__ . '/lib/renderer.php';
        cms_render_page($snapshot);
        exit;
    }
    if ($row === null && ($to = cms_find_redirect($path)) !== null) {
        cms_send_redirect($to);
    }
}

/** Send the CMS "not found" page. False when only the PHP template exists. */
function cms_render_404(): bool
{
    http_response_code(404);
    $row = cms_query("SELECT r.snapshot FROM cms_pages p JOIN cms_revisions r ON r.id = p.published_revision_id WHERE p.path = '/404'")[0] ?? null;
    $snapshot = $row !== null ? json_decode($row['snapshot'], true) : null;
    if (!is_array($snapshot)) {
        return false;
    }
    require_once __DIR__ . '/lib/renderer.php';
    cms_render_page($snapshot);

    return true;
}

/** For a trashed page whose own template is already running. */
function cms_not_found(): never
{
    if (!cms_render_404()) {
        define('CMS_SKIP_ROUTING', true);
        // 404.php runs inside this function, so hand it the page defaults.
        $page = $GLOBALS['page'];
        include __DIR__ . '/../../404.php';
    }
    exit;
}

/** Called where no PHP template matches the URL: find a CMS page or a redirect for it. */
function cms_route_request(bool $notFoundPage = true): void
{
    if (cms_import_mode() || PHP_SAPI === 'cli' || defined('CMS_SKIP_ROUTING')) {
        return;
    }
    $path = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
    if (BASE_PATH !== '' && str_starts_with($path, BASE_PATH . '/')) {
        $path = substr($path, strlen(BASE_PATH));
    }
    if ($path !== '/' && $path !== '/404' && mb_check_encoding($path, 'UTF-8')) {
        cms_try_render($path);
        // Same page under the other trailing-slash form: one URL per page.
        $other = str_ends_with($path, '/') ? rtrim($path, '/') : $path . '/';
        if (cms_query('SELECT id FROM cms_pages WHERE path = ? AND published_revision_id IS NOT NULL AND deleted_at IS NULL', [$other])) {
            cms_send_redirect($other);
        }
    }
    if ($notFoundPage && cms_render_404()) {
        exit;
    }
}
