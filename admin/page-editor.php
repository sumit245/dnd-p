<?php
/** Visual page editor. The interface lives in assets/editor.js; saving goes through cms/api.php. */
require_once __DIR__ . '/../includes/security.php';
admin_session_start();
if (($_SESSION['admin_logged_in'] ?? false) !== true) {
    header('Location: login.php');
    exit;
}
csrf_ensure_token();
$csrf = $_SESSION['csrf_token'];
session_write_close();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/assets.php';
require_once __DIR__ . '/cms/lib/repository.php';
require_once __DIR__ . '/cms/lib/seo-checks.php';
header('Cache-Control: no-store');

try {
    $row = cms_page((int) ($_GET['id'] ?? 0));
    if ($row['deleted_at'] !== null) {
        throw new CmsError('Restore this page from the trash before editing it.');
    }
} catch (CmsError $e) {
    http_response_code(404);
    exit(htmlspecialchars($e->getMessage()) . ' <a href="pages.php">Back to pages</a>');
}
$sections = cms_sections((int) $row['id']);
$snap = cms_snapshot($row, $sections);
$layout = (string) ($snap['settings']['layout'] ?? 'none');

$blocks = [];
foreach ($sections as $s) {
    if ($s['type'] === 'html' && preg_match_all('/\{\{block:([a-z0-9-]+)\}\}/', $s['html'], $m)) {
        foreach ($m[1] as $name) {
            $blocks[$name] ??= ['label' => CMS_BLOCKS[$name] ?? $name, 'html' => cms_strip_scripts(cms_expand('{{block:' . $name . '}}'))];
        }
    }
}
$links = array_merge(
    cms_run('SELECT path FROM cms_pages WHERE deleted_at IS NULL AND type <> \'error\' ORDER BY path')->fetchAll(PDO::FETCH_COLUMN),
    ['/#contact', '/#ai-brief'],
    array_map(static fn(string $s): string => '/demo/' . $s, cms_run('SELECT slug FROM portfolios ORDER BY slug')->fetchAll(PDO::FETCH_COLUMN)),
    array_map(static fn(string $s): string => '/blog/' . $s, cms_run("SELECT slug FROM blogs WHERE status = 'published'")->fetchAll(PDO::FETCH_COLUMN))
);
$ver = static fn(string $f): string => BASE_PATH . $f . '?v=' . filemtime(__DIR__ . '/..' . $f);
$css = [asset_css_href()];
foreach ($snap['settings']['page_extra']['extra_css'] ?? [] as $f) {
    $css[] = asset_prefer_min($f);
}
$css[] = $ver('/assets/css/cms-blocks.css');
$css[] = $ver('/admin/assets/editor-canvas.css');

$data = [
    'id' => (int) $row['id'], 'version' => (int) $row['draft_version'], 'title' => $row['title'], 'path' => $row['path'], 'type' => $row['type'],
    'isSystem' => (bool) $row['is_system'], 'isLegacy' => isset($snap['settings']['legacy_path']),
    'isLive' => $row['published_revision_id'] !== null, 'publishedVersion' => (int) $row['published_version'],
    'siteUrl' => SITE_URL, 'base' => BASE_PATH, 'csrf' => $csrf, 'css' => $css,
    'layoutClass' => (string) (cms_tokenize(CMS_LAYOUTS[$layout][0] ?? '')[0]['attrs']['class'] ?? ''),
    'seo' => array_intersect_key($snap, CMS_SEO_FIELDS), 'pageCss' => $snap['page_css'],
    'schema' => $snap['schema'] ? json_encode($snap['schema'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '',
    'listing' => $row['type'] === 'article' ? (object) ($snap['settings']['listing'] ?? []) : null,
    'checks' => cms_seo_checks($snap, (int) $row['id']), 'blocks' => (object) $blocks, 'links' => $links,
    'saved' => array_map(static fn(array $r): array => ['key' => $r['key_name']] + (json_decode($r['value'], true) ?: []),
        cms_run("SELECT key_name, value FROM cms_global_blocks WHERE key_name LIKE 'saved:%' ORDER BY key_name")->fetchAll()),
    'sections' => array_map(static fn(array $s): array => [
        'id' => (int) $s['id'], 'name' => $s['name'], 'type' => $s['type'], 'zone' => $layout === 'none' ? 'in' : $s['zone'], 'hidden' => (bool) $s['is_hidden'],
        'html' => $s['type'] === 'locked' ? cms_strip_scripts(cms_expand($s['html'])) : cms_html_for_editor($s['html']),
        'texts' => $s['type'] === 'locked' ? cms_locked_texts($s['html']) : [],
    ], $sections),
];
foreach ($data['saved'] as &$saved) {
    $saved['html'] = cms_html_for_editor((string) ($saved['html'] ?? ''));
}
unset($saved);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Edit: <?= htmlspecialchars($row['title']) ?></title>
<link rel="stylesheet" href="<?= $ver('/admin/assets/vendor/grapesjs/grapes.min.css') ?>">
<link rel="stylesheet" href="<?= $ver('/admin/assets/editor.css') ?>">
</head>
<body>
<div class="small-screen"><p>The visual editor needs a wider screen. Open it on a laptop or desktop.</p><a class="b" href="pages.php">Back to pages</a></div>
<div class="ed">
  <div class="bar">
    <a class="b" href="pages.php">Pages</a>
    <h1 id="title"></h1><span id="badge" class="badge"></span>
    <span class="grow"></span>
    <span class="group">
      <button class="b" id="undo" title="Undo (Ctrl+Z)">Undo</button><button class="b" id="redo" title="Redo (Ctrl+Shift+Z)">Redo</button>
    </span>
    <span class="group" id="devices" role="group" aria-label="Screen size">
      <button class="b on" data-device="desktop">Desktop</button><button class="b" data-device="tablet">Tablet</button><button class="b" data-device="mobile">Mobile</button>
    </span>
    <span class="grow"></span>
    <span id="state" role="status">Saved</span>
    <button class="b" id="save">Save draft</button>
    <button class="b" id="preview">Preview</button>
    <button class="b primary" id="publish">Publish</button>
  </div>
  <div class="side">
    <div class="tabs" role="tablist"><button role="tab" data-tab="sections" aria-selected="true">Sections</button><button role="tab" data-tab="add" aria-selected="false">Add</button></div>
    <div class="pane" id="tab-sections" role="tabpanel"></div>
    <div class="pane" id="tab-add" role="tabpanel" hidden><p class="hint">Drag onto the page, or click to add below the selected section.</p><div id="blocks"></div></div>
  </div>
  <div class="stage"><div id="canvas"></div></div>
  <div class="side right">
    <div class="tabs" role="tablist"><button role="tab" data-tab="edit" aria-selected="true">Edit</button><button role="tab" data-tab="seo" aria-selected="false">SEO</button><button role="tab" data-tab="page" aria-selected="false">Page</button><button role="tab" data-tab="history" aria-selected="false">History</button></div>
    <div class="pane" id="tab-edit" role="tabpanel"></div>
    <div class="pane" id="tab-seo" role="tabpanel" hidden></div>
    <div class="pane" id="tab-page" role="tabpanel" hidden></div>
    <div class="pane" id="tab-history" role="tabpanel" hidden></div>
  </div>
</div>
<datalist id="links"></datalist>
<dialog id="dialog"></dialog>
<div id="toast" role="alert" hidden></div>
<script type="application/json" id="page-data"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<script src="<?= $ver('/admin/assets/vendor/grapesjs/grapes.min.js') ?>"></script>
<script src="<?= $ver('/admin/assets/editor-blocks.js') ?>"></script>
<script src="<?= $ver('/admin/assets/editor.js') ?>"></script>
</body>
</html>
