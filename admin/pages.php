<?php
require_once __DIR__ . '/cms/screen.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'create' || $action === 'duplicate') {
        try {
            $new = $action === 'create'
                ? cms_create_page((string) ($_POST['title'] ?? ''), trim((string) ($_POST['path'] ?? '')), (string) ($_POST['template'] ?? ''))
                : cms_duplicate_page($id);
            header('Location: page-editor.php?id=' . $new);
            exit;
        } catch (CmsError $e) {
            $_SESSION['cms_flash'] = ['error', $e->getMessage()];
            header('Location: pages.php');
            exit;
        }
    }
    cms_screen_post(static function () use ($action, $id): string {
        switch ($action) {
            case 'publish':
                $ids = array_unique(array_map('intval', (array) ($_POST['ids'] ?? [])));
                if (!$ids) {
                    throw new CmsError('Select at least one page to publish.');
                }
                foreach ($ids as $one) {
                    cms_publish($one, (string) ($_SESSION['admin_username'] ?? ''));
                }
                return count($ids) === 1 ? 'Page published.' : count($ids) . ' pages published.';
            case 'trash':
                cms_trash($id);
                return 'Page moved to the trash. Visitors now get "not found" at its address.';
            case 'untrash':
                cms_untrash($id);
                return 'Page restored.';
            case 'delete':
                cms_delete_forever($id);
                return 'Page deleted for good.';
        }
        throw new CmsError('Unknown action.');
    }, 'pages.php' . ($action === 'untrash' || $action === 'delete' ? '?show=trash' : ''));
}

$trash = ($_GET['show'] ?? '') === 'trash';
$q = trim((string) ($_GET['q'] ?? ''));
$like = '%' . addcslashes($q, '%_\\') . '%';
$pages = cms_run('SELECT id, path, title, type, is_system, is_touched, meta_title, robots, settings_json, draft_version, published_version, published_revision_id, updated_at
    FROM cms_pages WHERE deleted_at IS ' . ($trash ? 'NOT NULL' : 'NULL') . ' AND (title LIKE ? OR path LIKE ? OR meta_title LIKE ?)
    ORDER BY type = \'home\' DESC, path', [$like, $like, $like])->fetchAll();
$trashCount = (int) cms_run('SELECT COUNT(*) FROM cms_pages WHERE deleted_at IS NOT NULL')->fetchColumn();
$single = ['home', 'portfolio', 'blog_index', 'error'];

/** @return array{0:string,1:string,2:string} badge class, label, explanation */
$status = static function (array $p): array {
    if ($p['published_revision_id'] !== null) {
        return (int) $p['published_version'] === (int) $p['draft_version'] ? ['live', 'Live', ''] : ['changed', 'Live', 'Has unpublished changes'];
    }
    if (isset((json_decode((string) $p['settings_json'], true) ?: [])['legacy_path'])) {
        return ['legacy', 'Original page', $p['is_touched'] ? 'Your draft is not published yet' : 'Publish to serve it from the CMS'];
    }
    return ['draft', 'Draft', 'Not public'];
};

require __DIR__ . '/layout/header.php';
?>
<div class="page-header">
    <h1><?= $trash ? 'Trash' : 'Pages' ?></h1>
    <?php if (!$trash): ?><button type="button" class="btn btn-primary" onclick="document.getElementById('new-page').showModal()">Add page</button><?php endif; ?>
</div>
<?php cms_flash(); ?>

<div class="toolbar">
    <nav class="tabs-nav" aria-label="Page lists">
        <a href="pages.php" <?= $trash ? '' : 'aria-current="page"' ?>>All pages</a>
        <a href="pages.php?show=trash" <?= $trash ? 'aria-current="page"' : '' ?>>Trash (<?= $trashCount ?>)</a>
    </nav>
    <form method="get" role="search">
        <?php if ($trash): ?><input type="hidden" name="show" value="trash"><?php endif; ?>
        <input type="search" name="q" value="<?= cms_e($q) ?>" class="form-control" placeholder="Search name, address or SEO title" aria-label="Search pages">
    </form>
</div>

<form method="post" id="bulk"><?php csrf_field(); ?><input type="hidden" name="action" value="publish"></form>
<div class="card flush">
    <table class="table">
        <thead><tr>
            <?php if (!$trash): ?><th class="tick"><input type="checkbox" aria-label="Select all pages" onclick="document.querySelectorAll('[name=\'ids[]\']').forEach(c => c.checked = this.checked)"></th><?php endif; ?>
            <th>Page</th><th>Status</th><th>Last edited</th><th class="end">Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($pages as $p): [$class, $label, $note] = $status($p); $legacy = isset((json_decode((string) $p['settings_json'], true) ?: [])['legacy_path']); ?>
            <tr>
                <?php if (!$trash): ?><td class="tick"><input type="checkbox" form="bulk" name="ids[]" value="<?= (int) $p['id'] ?>" aria-label="Select <?= cms_e($p['title']) ?>"></td><?php endif; ?>
                <td>
                    <?php if ($trash): ?><strong><?= cms_e($p['title']) ?></strong><?php else: ?><a class="row-title" href="page-editor.php?id=<?= (int) $p['id'] ?>"><?= cms_e($p['title']) ?></a><?php endif; ?>
                    <small><?= cms_e($p['path']) ?><?= str_starts_with($p['robots'], 'noindex') && $p['type'] !== 'error' ? ' · hidden from search engines' : '' ?></small>
                </td>
                <td><span class="status <?= $class ?>"><?= $label ?></span><?php if ($note !== '' && !$trash): ?><small><?= $note ?></small><?php endif; ?></td>
                <td><?= date('M j, Y', strtotime($p['updated_at'])) ?></td>
                <td class="end"><div class="flex-actions">
                    <?php if ($trash): ?>
                        <form method="post"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn-secondary" name="action" value="untrash">Restore</button></form>
                        <?php if ($legacy): ?><span class="muted">Kept so the original page stays offline</span>
                        <?php else: ?><form method="post" onsubmit="return confirm('Delete this page and all its versions for good? This cannot be undone.')"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn-danger" name="action" value="delete">Delete for good</button></form><?php endif; ?>
                    <?php else: ?>
                        <a class="btn btn-primary" href="page-editor.php?id=<?= (int) $p['id'] ?>">Edit</a>
                        <?php if ($class === 'draft'): ?><a class="btn btn-secondary" target="_blank" rel="noopener" href="page-preview.php?id=<?= (int) $p['id'] ?>">Preview</a>
                        <?php else: ?><a class="btn btn-secondary" target="_blank" rel="noopener" href="<?= cms_href($p['path']) ?>">View</a><?php endif; ?>
                        <?php if (!in_array($p['type'], $single, true)): ?><form method="post"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn-secondary" name="action" value="duplicate">Duplicate</button></form><?php endif; ?>
                        <?php if (!$p['is_system']): ?><form method="post" onsubmit="return confirm('Move this page to the trash? Visitors will get a not found page straight away.')"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn-quiet-danger" name="action" value="trash">Trash</button></form><?php endif; ?>
                    <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$pages): ?><tr><td colspan="5" class="empty"><?= $q !== '' ? 'No pages match your search.' : ($trash ? 'The trash is empty.' : 'No pages yet. Run php admin/cms/import.php to bring in the existing site.') ?></td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php if (!$trash && $pages): ?><button class="btn btn-secondary" form="bulk" onclick="return confirm('Publish the selected pages? The live site updates straight away.')">Publish selected</button><?php endif; ?>

<dialog id="new-page" class="admin-dialog">
    <form method="post">
        <?php csrf_field(); ?><input type="hidden" name="action" value="create">
        <h2>Add page</h2>
        <div class="form-group"><label for="np-title">Page name</label><input class="form-control" id="np-title" name="title" maxlength="180" required></div>
        <div class="form-group"><label for="np-path">Address</label><input class="form-control" id="np-path" name="path" maxlength="180" placeholder="/services/new-service/"><small class="muted">Leave empty to make one from the name.</small></div>
        <div class="form-group"><label for="np-tpl">Start from</label><select class="form-control" id="np-tpl" name="template"><?php foreach (cms_templates() as $key => $t): ?><option value="<?= $key ?>"><?= cms_e($t['label']) ?></option><?php endforeach; ?></select></div>
        <div class="flex-actions"><button type="button" class="btn btn-secondary" onclick="this.closest('dialog').close()">Cancel</button><button class="btn btn-primary">Create page</button></div>
    </form>
</dialog>
<?php require __DIR__ . '/layout/footer.php'; ?>
