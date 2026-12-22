<?php
require_once __DIR__ . '/cms/screen.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_screen_post(static function (): string {
        if (($_POST['action'] ?? '') === 'delete') {
            cms_run('DELETE FROM cms_redirects WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
            return 'Redirect removed.';
        }
        cms_add_redirect((string) ($_POST['from'] ?? ''), (string) ($_POST['to'] ?? ''));
        return 'Redirect saved.';
    }, 'redirects.php');
}
$rows = cms_run('SELECT * FROM cms_redirects ORDER BY id DESC')->fetchAll();
require __DIR__ . '/layout/header.php';
?>
<div class="page-header"><h1>Redirects</h1></div>
<?php cms_flash(); ?>
<div class="card">
    <p class="muted">Sends visitors and search engines from an old address to a new one (301). Changing the address of a live page adds one for you.</p>
    <form method="post" class="inline-form">
        <?php csrf_field(); ?><input type="hidden" name="action" value="add">
        <div><label for="r-from">Old address</label><input class="form-control" id="r-from" name="from" placeholder="/old-page" required></div>
        <div><label for="r-to">New address</label><input class="form-control" id="r-to" name="to" placeholder="/new-page or https://…" required></div>
        <button class="btn btn-primary">Add redirect</button>
    </form>
</div>
<div class="card flush">
    <table class="table">
        <thead><tr><th>Old address</th><th>New address</th><th>Added</th><th class="end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><?= cms_e($r['from_path']) ?></td><td><?= cms_e($r['to_path']) ?></td><td><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
            <td class="end"><form method="post" onsubmit="return confirm('Remove this redirect? The old address will show a not found page.')"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-quiet-danger" name="action" value="delete">Remove</button></form></td></tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="4" class="empty">No redirects yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
