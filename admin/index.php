<?php
require_once __DIR__ . '/layout/header.php';

// Fetch some basic stats
require_once __DIR__ . '/cms/lib/repository.php';
$pageCounts = cms_installed() ? cms_run('SELECT COUNT(*) total, SUM(published_revision_id IS NOT NULL) live, SUM(published_revision_id IS NOT NULL AND published_version <> draft_version) changed FROM cms_pages WHERE deleted_at IS NULL')->fetch() : null;
$stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?');
$stmt->execute([$_SESSION['admin_id'] ?? 0]);
$defaultPassword = password_verify('password', (string) $stmt->fetchColumn()); // the login shipped in database.sql
$blogsCount = $pdo->query('SELECT COUNT(*) FROM blogs')->fetchColumn();
$portfoliosCount = $pdo->query('SELECT COUNT(*) FROM portfolios')->fetchColumn();
?>

<div class="page-header">
    <h1>Dashboard</h1>
</div>

<?php if ($defaultPassword): ?>
<div class="alert alert-error">This account still uses the default password from <code>database.sql</code>. <a href="settings.php">Change it now</a>.</div>
<?php endif; ?>
<div class="card">
    <h2>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</h2>
    <p>Use the sidebar navigation to manage your website content.</p>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px;">
    <?php if ($pageCounts): ?>
    <div class="card">
        <h3>Pages</h3>
        <p style="font-size: 32px; font-weight: bold; color: var(--accent); margin: 10px 0;"><?php echo (int) $pageCounts['total']; ?></p>
        <p><?php echo (int) $pageCounts['live']; ?> served from the CMS, <?php echo (int) $pageCounts['changed']; ?> with unpublished changes.</p>
        <a href="pages.php" class="btn btn-secondary">Manage Pages</a>
    </div>
    <?php endif; ?>
    <div class="card">
        <h3>Blogs</h3>
        <p style="font-size: 32px; font-weight: bold; color: var(--accent); margin: 10px 0;"><?php echo $blogsCount; ?></p>
        <p>Total published and draft articles.</p>
        <a href="blogs.php" class="btn btn-secondary">Manage Blogs</a>
    </div>
    
    <div class="card">
        <h3>Portfolios & Demos</h3>
        <p style="font-size: 32px; font-weight: bold; color: var(--accent); margin: 10px 0;"><?php echo $portfoliosCount; ?></p>
        <p>Total portfolio items managed.</p>
        <a href="portfolios.php" class="btn btn-secondary">Manage Portfolios</a>
    </div>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
