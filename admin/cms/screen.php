<?php
/** Shared start of the CMS admin screens: login, CSRF on POST, libraries, one-time messages. */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/security.php';
admin_session_start();
if (($_SESSION['admin_logged_in'] ?? false) !== true) {
    header('Location: login.php');
    exit;
}
csrf_ensure_token();
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/lib/repository.php';
require_once __DIR__ . '/lib/media.php';

if (!cms_installed()) {
    require __DIR__ . '/../layout/header.php';
    echo '<div class="alert alert-error">The CMS tables are missing. Run <code>scripts/migrate-cms.sql</code> on the database, then <code>php admin/cms/import.php</code>.</div>';
    require __DIR__ . '/../layout/footer.php';
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify()) {
    csrf_fail();
}

/** Run a POST action, keep its message for the next page load, then redirect so a refresh does not repeat it. */
function cms_screen_post(callable $action, string $back): never
{
    try {
        $_SESSION['cms_flash'] = ['success', (string) $action()];
    } catch (CmsError $e) {
        $_SESSION['cms_flash'] = ['error', $e->getMessage()];
    } catch (Throwable $e) {
        error_log('CMS admin: ' . $e);
        $_SESSION['cms_flash'] = ['error', 'Something went wrong. Nothing was changed.'];
    }
    header('Location: ' . $back);
    exit;
}

function cms_flash(): void
{
    if (isset($_SESSION['cms_flash'])) {
        [$kind, $text] = $_SESSION['cms_flash'];
        unset($_SESSION['cms_flash']);
        echo '<div class="alert alert-' . $kind . '" role="status">' . cms_e($text) . '</div>';
    }
}
