<?php
require_once __DIR__ . '/cms/screen.php';

/** Plain text groups: key => [title, note, fields: name => [label, long?]] */
$groups = [
    'consent' => ['Cookie banner', '', ['title' => ['Title', false], 'text' => ['Text', true], 'reject' => ['Decline button', false], 'accept' => ['Accept button', false]]],
    'blog_cta' => ['Box under blog posts', '', ['heading' => ['Heading', false], 'text' => ['Text', true], 'button1' => ['First button', false], 'url1' => ['First button link', false], 'button2' => ['Second button', false], 'url2' => ['Second button link', false]]],
    'demo_cta' => ['Box on demo pages', 'A new line in the heading starts a new line on the page.', ['heading' => ['Heading', true], 'text' => ['Text', true], 'button' => ['Button', false], 'button_hms' => ['Button on the hospital demo', false], 'note' => ['Small print', false]]],
    'hms_walkthrough' => ['Hospital walkthrough form', '', ['heading' => ['Heading', false], 'text' => ['Text', true], 'button' => ['Button', false]]],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $key = (string) ($_POST['key'] ?? '');
    cms_screen_post(static function () use ($key, $groups): string {
        if (!isset(CMS_SHARED_DEFAULTS[$key])) {
            throw new CmsError('Unknown section.');
        }
        if (isset($_POST['reset'])) {
            cms_run('DELETE FROM cms_global_blocks WHERE key_name = ?', [$key]);
            return 'Back to the original text.';
        }
        $text = static function (mixed $v, string $label, int $max = 500): string {
            $v = trim(str_replace("\r", '', is_string($v) ? $v : ''));
            if ($v === '' || mb_strlen($v) > $max) {
                throw new CmsError($label . ($v === '' ? ' cannot be empty.' : " is longer than $max characters."));
            }
            return $v;
        };
        $url = static function (mixed $v, string $label) use ($text): string {
            $v = $text($v, $label);
            if (!cms_url_is_safe($v) || !preg_match('#^(/(?!/)|https?://|mailto:|tel:|\#)#', $v)) {
                throw new CmsError($label . ' must start with / for a page on this site, or https:// for another site.');
            }
            return $v;
        };
        if ($key !== 'menus') {
            $value = [];
            foreach ($groups[$key][2] as $name => [$label]) {
                $value[$name] = str_starts_with($name, 'url') ? $url($_POST[$name] ?? '', $label) : $text($_POST[$name] ?? '', $label, 1000);
            }
            cms_save_global($key, $value);
            return $groups[$key][0] . ' saved.';
        }

        $in = json_decode((string) ($_POST['menus'] ?? ''), true);
        $links = static function (mixed $items, string $where, bool $withKey = false) use ($text, $url): array {
            $out = [];
            foreach (is_array($items) ? array_slice(array_values($items), 0, 40) : [] as $i) {
                $label = $text($i['label'] ?? '', "A label in $where", 80);
                $link = ['label' => $label, 'url' => $url($i['url'] ?? '', "The link for \"$label\"")];
                // The key marks the current page in the header: /#services and /services/ both give "services".
                $out[] = $link + ($withKey ? ['key' => trim((string) preg_replace('/[^a-z0-9-]+/', '-', strtolower(ltrim($link['url'], '/#'))), '-')] : []);
            }
            if (!$out) {
                throw new CmsError(ucfirst($where) . ' needs at least one link.');
            }
            return $out;
        };
        $value = [
            'header' => $links($in['header'] ?? null, 'the header menu', true),
            'mobile' => $links($in['mobile'] ?? null, 'the phone menu'),
            'footer' => array_map(static fn($c): array => [
                'title' => $text($c['title'] ?? '', 'A footer column title', 60),
                'links' => $links($c['links'] ?? null, 'the footer column "' . ($c['title'] ?? '') . '"'),
            ], array_slice(is_array($in['footer'] ?? null) ? array_values($in['footer']) : [], 0, 5)),
            'cta_label' => $text($_POST['cta_label'] ?? '', 'The menu button', 60),
            'cta_url' => $url($_POST['cta_url'] ?? '', 'The menu button link'),
            'footer_text' => $text($_POST['footer_text'] ?? '', 'The footer text'),
            'footer_tagline' => $text($_POST['footer_tagline'] ?? '', 'The footer tagline', 160),
        ];
        if (!$value['footer']) {
            throw new CmsError('The footer needs at least one column.');
        }
        cms_save_global('menus', $value);
        return 'Menus saved. The live site is updated.';
    }, 'menus.php#' . $key);
}

$saved = cms_run("SELECT key_name FROM cms_global_blocks WHERE key_name NOT LIKE 'saved:%'")->fetchAll(PDO::FETCH_COLUMN);
$menus = cms_global('menus', CMS_SHARED_DEFAULTS['menus']);
$links = array_merge(cms_run("SELECT path FROM cms_pages WHERE deleted_at IS NULL AND type <> 'error' ORDER BY path")->fetchAll(PDO::FETCH_COLUMN), ['/#about', '/#services', '/#case-studies', '/#faq', '/#ai-brief', '/#contact']);
$buttons = static function (string $key) use ($saved): void {
    echo '<div class="flex-actions"><button class="btn btn-primary">Save</button>'
        . (in_array($key, $saved, true) ? '<button class="btn btn-secondary" name="reset" value="1" formnovalidate onclick="return confirm(\'Replace your changes with the original text?\')">Use the original text</button>' : '') . '</div>';
};
require __DIR__ . '/layout/header.php';
?>
<div class="page-header"><h1>Menus &amp; shared text</h1></div>
<?php cms_flash(); ?>
<p class="muted">These appear on every page, so changes go live as soon as you save. Phone, email and address come from the server settings.</p>

<form method="post" class="card" id="menus">
    <?php csrf_field(); ?><input type="hidden" name="key" value="menus"><input type="hidden" name="menus">
    <h2>Menus</h2>
    <p class="muted">Drag rows to sort them, or use the arrows.</p>
    <div id="menu-editor" class="menu-editor"></div>
    <div class="two-cols">
        <div class="form-group"><label for="cta_label">Menu button</label><input class="form-control" id="cta_label" name="cta_label" value="<?= cms_e($menus['cta_label']) ?>" required></div>
        <div class="form-group"><label for="cta_url">Menu button link</label><input class="form-control" id="cta_url" name="cta_url" list="site-links" value="<?= cms_e($menus['cta_url']) ?>" required></div>
    </div>
    <div class="form-group"><label for="footer_text">Footer text</label><textarea class="form-control" id="footer_text" name="footer_text" rows="2" required><?= cms_e($menus['footer_text']) ?></textarea></div>
    <div class="form-group"><label for="footer_tagline">Footer tagline</label><input class="form-control" id="footer_tagline" name="footer_tagline" value="<?= cms_e($menus['footer_tagline']) ?>" required></div>
    <?php $buttons('menus'); ?>
</form>
<datalist id="site-links"><?php foreach ($links as $l): ?><option value="<?= cms_e($l) ?>"></option><?php endforeach; ?></datalist>

<?php foreach ($groups as $key => [$title, $note, $fields]): $value = cms_global($key, CMS_SHARED_DEFAULTS[$key]); ?>
<form method="post" class="card" id="<?= $key ?>">
    <?php csrf_field(); ?><input type="hidden" name="key" value="<?= $key ?>">
    <h2><?= cms_e($title) ?></h2>
    <?php if ($note !== ''): ?><p class="muted"><?= cms_e($note) ?></p><?php endif; ?>
    <?php foreach ($fields as $name => [$label, $long]): $fid = "$key-$name"; ?>
        <div class="form-group"><label for="<?= $fid ?>"><?= cms_e($label) ?></label>
        <?php if ($long): ?><textarea class="form-control" id="<?= $fid ?>" name="<?= $name ?>" rows="2" required><?= cms_e($value[$name]) ?></textarea>
        <?php else: ?><input class="form-control" id="<?= $fid ?>" name="<?= $name ?>" value="<?= cms_e($value[$name]) ?>" <?= str_starts_with($name, 'url') ? 'list="site-links"' : '' ?> required><?php endif; ?></div>
    <?php endforeach; ?>
    <?php $buttons($key); ?>
</form>
<?php endforeach; ?>
<script type="application/json" id="menu-data"><?= json_encode(array_intersect_key($menus, ['header' => 1, 'mobile' => 1, 'footer' => 1]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="assets/menus.js?v=<?= filemtime(__DIR__ . '/assets/menus.js') ?>"></script>
<?php require __DIR__ . '/layout/footer.php'; ?>
