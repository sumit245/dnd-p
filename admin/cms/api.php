<?php
/** JSON endpoint for the visual editor. POST only, admin session and CSRF header required. */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/security.php';
admin_session_start();

function api_reply(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SESSION['admin_logged_in'] ?? false) !== true) {
    api_reply(['error' => 'You are signed out. Sign in again in another tab, then retry.'], 401);
}
$_POST['csrf_token'] = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    api_reply(['error' => 'Security check failed. Reload the page.'], 403);
}
$author = (string) ($_SESSION['admin_username'] ?? '');
session_write_close(); // saves must not wait for each other

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/lib/repository.php';
require_once __DIR__ . '/lib/seo-checks.php';
require_once __DIR__ . '/lib/media.php';

try {
    $in = str_starts_with((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data')
        ? $_POST
        : (json_decode((string) file_get_contents('php://input'), true) ?: []);
    $id = (int) ($in['page'] ?? 0);

    switch ($_GET['action'] ?? '') {
        case 'save':
            $result = cms_save_draft($id, $in);
            api_reply($result + ['checks' => cms_seo_checks(cms_snapshot(cms_page($id), cms_sections($id)), $id)]);

        case 'publish':
            if ((int) cms_page($id)['draft_version'] !== (int) ($in['version'] ?? 0)) {
                throw new CmsError('This page was changed in another tab. Reload to get the latest version.');
            }
            cms_publish($id, $author);
            api_reply(['ok' => true]);

        case 'unpublish':
            cms_unpublish($id);
            api_reply(['ok' => true]);

        case 'path':
            $path = cms_change_path($id, (string) ($in['path'] ?? ''));
            api_reply(['path' => $path, 'version' => (int) cms_page($id)['draft_version']]);

        case 'revisions':
            api_reply(['revisions' => cms_run('SELECT r.id, r.author, r.created_at, (r.id = p.published_revision_id) AS live FROM cms_revisions r
                JOIN cms_pages p ON p.id = r.page_id WHERE r.page_id = ? ORDER BY r.id DESC LIMIT 50', [$id])->fetchAll()]);

        case 'restore':
            cms_restore_revision($id, (int) ($in['revision'] ?? 0));
            api_reply(['ok' => true]);

        case 'locked_preview':
            $html = (string) cms_run("SELECT html FROM cms_sections WHERE id = ? AND page_id = ? AND type = 'locked'", [(int) ($in['section'] ?? 0), $id])->fetchColumn();
            api_reply(['html' => cms_strip_scripts(cms_expand(cms_apply_locked_texts($html, (array) ($in['texts'] ?? []))))]);

        case 'saved_block':
            $label = trim((string) ($in['label'] ?? ''));
            $key = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($label)), '-');
            if ($key === '') {
                throw new CmsError('Give the block a name.');
            }
            $key = 'saved:' . substr($key, 0, 50);
            cms_save_global($key, ['label' => mb_substr($label, 0, 80), 'html' => cms_sanitize_html((string) ($in['html'] ?? ''))]);
            api_reply(['key' => $key]);

        case 'saved_block_delete':
            cms_run("DELETE FROM cms_global_blocks WHERE key_name = ? AND key_name LIKE 'saved:%'", [(string) ($in['key'] ?? '')]);
            api_reply(['ok' => true]);

        case 'media':
            api_reply(['media' => cms_run('SELECT id, path, alt, width, height FROM cms_media ORDER BY id DESC LIMIT 200')->fetchAll()]);

        case 'upload':
            $item = cms_media_store($_FILES['file'] ?? [], (string) ($in['alt'] ?? ''));
            api_reply(['item' => $item, 'location' => BASE_PATH . $item['path']]); // "location" is what TinyMCE reads

        default:
            api_reply(['error' => 'Unknown action.'], 404);
    }
} catch (CmsError $e) {
    api_reply(['error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('CMS API: ' . $e);
    api_reply(['error' => 'Something went wrong on the server. Your changes on screen are not lost; try again.'], 500);
}
