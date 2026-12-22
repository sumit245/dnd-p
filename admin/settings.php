<?php
require_once __DIR__ . '/layout/header.php';

require_once __DIR__ . '/cms/lib/repository.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail();
    }
    if (isset($_POST['new_password'])) {
        $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->execute([$_SESSION['admin_id'] ?? 0]);
        $new = (string) $_POST['new_password'];
        $error = match (true) {
            !rate_limit_allow('admin_password', 10, 900) => 'Too many attempts. Wait 15 minutes, then try again.',
            !password_verify((string) ($_POST['current_password'] ?? ''), (string) $stmt->fetchColumn()) => 'The current password is not right.',
            strlen($new) < 12 => 'Use at least 12 characters for the new password.',
            strlen($new) > 72 => 'Use at most 72 characters for the new password.',
            $new !== (string) ($_POST['confirm_password'] ?? '') => 'The two new passwords do not match.',
            default => '',
        };
        if ($error === '') {
            $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin_id']]);
        }
        $message = $error === '' ? '<div class="alert alert-success">Password changed.</div>' : '<div class="alert alert-error">' . $error . '</div>';
    } else {
    $hero_title = $_POST['hero_title'] ?? '';
    $hero_description = $_POST['hero_description'] ?? '';
    $about_us_text = $_POST['about_us_text'] ?? '';

    try {
        $stmt = $pdo->prepare('UPDATE site_settings SET value = ? WHERE key_name = ?');
        $stmt->execute([$hero_title, 'hero_title']);
        $stmt->execute([$hero_description, 'hero_description']);
        $stmt->execute([$about_us_text, 'about_us_text']);
        
        $message = '<div class="alert alert-success">Settings updated successfully.</div>';
    } catch (PDOException $e) {
        $message = '<div class="alert alert-error">Error updating settings: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
    }
}

// Fetch current settings
$settings = [];
$stmt = $pdo->query('SELECT key_name, value FROM site_settings');
while ($row = $stmt->fetch()) {
    $settings[$row['key_name']] = $row['value'];
}
$home = cms_query("SELECT id, published_revision_id FROM cms_pages WHERE path = '/'")[0] ?? null;
?>

<div class="page-header">
    <h1>Settings</h1>
</div>

<?php echo $message; ?>

<?php if ($home !== null && $home['published_revision_id'] !== null): ?>
<div class="card">
    <h3>Home page text</h3>
    <p>The hero and about text are now part of the home page.</p>
    <a class="btn btn-primary" href="page-editor.php?id=<?php echo (int) $home['id']; ?>">Edit the home page</a>
</div>
<?php else: ?>
<div class="card">
    <form method="POST" action="">
        <?php csrf_field(); ?>
        <h3>Hero Section</h3>
        <div class="form-group">
            <label for="hero_title">Hero Title</label>
            <input type="text" id="hero_title" name="hero_title" class="form-control" value="<?php echo htmlspecialchars($settings['hero_title'] ?? ''); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="hero_description">Hero Description</label>
            <textarea id="hero_description" name="hero_description" class="form-control" rows="4" required><?php echo htmlspecialchars($settings['hero_description'] ?? ''); ?></textarea>
        </div>

        <hr style="border: 0; border-top: 1px solid var(--border); margin: 30px 0;">

        <h3>About Us Section</h3>
        <div class="form-group">
            <label for="about_us_text">About Us Text</label>
            <textarea id="about_us_text" name="about_us_text" class="form-control" rows="6" required><?php echo htmlspecialchars($settings['about_us_text'] ?? ''); ?></textarea>
        </div>
        
        <button type="submit" class="btn btn-primary">Save Settings</button>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h3>Change password</h3>
    <form method="POST" action="" style="max-width: 420px;">
        <?php csrf_field(); ?>
        <div class="form-group">
            <label for="current_password">Current password</label>
            <input type="password" id="current_password" name="current_password" class="form-control" autocomplete="current-password" required>
        </div>
        <div class="form-group">
            <label for="new_password">New password (12 characters or more)</label>
            <input type="password" id="new_password" name="new_password" class="form-control" autocomplete="new-password" minlength="12" maxlength="72" required>
        </div>
        <div class="form-group">
            <label for="confirm_password">New password again</label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" autocomplete="new-password" minlength="12" maxlength="72" required>
        </div>
        <button type="submit" class="btn btn-primary">Change password</button>
    </form>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
