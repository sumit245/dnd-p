<?php
require_once __DIR__ . '/cms/screen.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_screen_post(static function (): string {
        $id = (int) ($_POST['id'] ?? 0);
        switch ($_POST['action'] ?? '') {
            case 'upload':
                cms_media_store($_FILES['file'] ?? [], (string) ($_POST['alt'] ?? ''));
                return 'Image uploaded.';
            case 'alt':
                cms_run('UPDATE cms_media SET alt = ? WHERE id = ?', [mb_substr(trim((string) ($_POST['alt'] ?? '')), 0, 255), $id]);
                return 'Alt text saved. It is used the next time you place this image.';
            case 'delete':
                cms_media_delete($id);
                return 'Image deleted.';
        }
        throw new CmsError('The upload was not received. The file may be larger than the server allows.');
    }, 'media.php');
}
$items = cms_run('SELECT * FROM cms_media ORDER BY id DESC')->fetchAll();
require __DIR__ . '/layout/header.php';
?>
<div class="page-header"><h1>Media</h1></div>
<?php cms_flash(); ?>
<div class="card">
    <form method="post" enctype="multipart/form-data" class="inline-form">
        <?php csrf_field(); ?><input type="hidden" name="action" value="upload">
        <div><label for="m-file">Image (JPG, PNG or WebP)</label><input class="form-control" type="file" id="m-file" name="file" accept="image/jpeg,image/png,image/webp" required></div>
        <div><label for="m-alt">Alt text</label><input class="form-control" id="m-alt" name="alt" maxlength="255" placeholder="What the image shows"></div>
        <button class="btn btn-primary">Upload</button>
    </form>
    <p class="muted">Images are converted to WebP where the server supports it, and scaled down to 2000 px wide at most.</p>
</div>
<?php if (!$items): ?><div class="card empty">No images yet.</div><?php endif; ?>
<div class="media-grid">
<?php foreach ($items as $m): ?>
    <div class="card">
        <img src="<?= cms_href($m['path']) ?>" alt="<?= cms_e($m['alt']) ?>" loading="lazy" width="<?= (int) $m['width'] ?>" height="<?= (int) $m['height'] ?>">
        <small><?= cms_e($m['original_name']) ?><br><?= (int) $m['width'] ?> × <?= (int) $m['height'] ?>, <?= max(1, (int) round($m['bytes'] / 1024)) ?> KB</small>
        <form method="post"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
            <input class="form-control" name="alt" value="<?= cms_e($m['alt']) ?>" maxlength="255" aria-label="Alt text for <?= cms_e($m['original_name']) ?>" placeholder="Alt text">
            <div class="flex-actions"><button class="btn btn-secondary" name="action" value="alt">Save</button><button class="btn btn-quiet-danger" name="action" value="delete" onclick="return confirm('Delete this image file? This cannot be undone.')">Delete</button></div>
        </form>
    </div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
