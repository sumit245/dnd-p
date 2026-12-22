<?php
/** Draft of a page, exactly as it would look live. Signed-in admins only. */
require_once __DIR__ . '/../includes/security.php';
admin_session_start();
if (($_SESSION['admin_logged_in'] ?? false) !== true) {
    header('Location: login.php');
    exit;
}
session_write_close();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/cms/lib/repository.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
try {
    $id = (int) ($_GET['id'] ?? 0);
    cms_render_page(cms_snapshot(cms_page($id), cms_sections($id)), true);
} catch (CmsError $e) {
    http_response_code(404);
    echo htmlspecialchars($e->getMessage());
}
