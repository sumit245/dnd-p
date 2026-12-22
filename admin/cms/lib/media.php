<?php
/** Image uploads. Every file is re-encoded (to WebP where PHP supports it), so nothing uploaded is ever served as sent. */
declare(strict_types=1);

const CMS_MEDIA_MAX_BYTES = 10 * 1024 * 1024;
const CMS_MEDIA_MAX_WIDTH = 2000;

/** @return array{id:int,path:string,alt:string,width:int,height:int} */
function cms_media_store(array $file, string $alt = ''): array
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($file['size'] ?? 0) > CMS_MEDIA_MAX_BYTES) {
        throw new CmsError('That image is too large. The limit is ' . min(10, (int) ini_get('upload_max_filesize') ?: 10) . ' MB.');
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
        throw new CmsError('The upload did not finish. Try again.');
    }
    $tmp = (string) $file['tmp_name'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        throw new CmsError('Upload a JPG, PNG or WebP image.');
    }
    $size = @getimagesize($tmp);
    if (!$size || $size[0] < 1 || $size[0] * $size[1] > 40_000_000) {
        throw new CmsError('That image cannot be read or is larger than 40 megapixels.');
    }
    $img = @imagecreatefromstring((string) file_get_contents($tmp));
    if ($img === false) {
        throw new CmsError('That image cannot be read.');
    }
    imagepalettetotruecolor($img);
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $turn = [3 => 180, 6 => -90, 8 => 90][(@exif_read_data($tmp) ?: [])['Orientation'] ?? 0] ?? 0;
        $img = $turn ? imagerotate($img, $turn, 0) : $img;
    }
    if (imagesx($img) > CMS_MEDIA_MAX_WIDTH) {
        $img = imagescale($img, CMS_MEDIA_MAX_WIDTH, -1, IMG_BICUBIC);
    }
    imagealphablending($img, false);
    imagesavealpha($img, true);

    $original = (string) ($file['name'] ?? 'image');
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(pathinfo($original, PATHINFO_FILENAME))), '-');
    // Some PHP builds, XAMPP's among them, cannot write WebP.
    $ext = function_exists('imagewebp') ? 'webp' : ($mime === 'image/jpeg' ? 'jpg' : 'png');
    $path = '/storage/uploads/' . date('Y/m') . '/' . (substr($slug, 0, 60) ?: 'image') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
    $full = dirname(__DIR__, 3) . $path;
    if (!is_dir(dirname($full)) && !mkdir(dirname($full), 0755, true) && !is_dir(dirname($full))) {
        throw new CmsError('The uploads folder cannot be created. Check the permissions on storage/.');
    }
    $saved = match ($ext) {
        'webp' => imagewebp($img, $full, 82),
        'jpg' => imagejpeg($img, $full, 85),
        'png' => imagepng($img, $full, 9),
    };
    if (!$saved) {
        throw new CmsError('The image could not be saved.');
    }
    chmod($full, 0644);
    $alt = mb_substr(trim($alt), 0, 255);
    cms_run('INSERT INTO cms_media (path, original_name, alt, width, height, bytes) VALUES (?, ?, ?, ?, ?, ?)',
        [$path, mb_substr($original, 0, 255), $alt, imagesx($img), imagesy($img), (int) filesize($full)]);

    return ['id' => (int) cms_db()->lastInsertId(), 'path' => $path, 'alt' => $alt, 'width' => imagesx($img), 'height' => imagesy($img)];
}

/** Where an image is used, as names to show. Checks drafts, live versions, posts and portfolios. */
function cms_media_usage(string $path): array
{
    $like = '%' . addcslashes($path, '%_\\') . '%';

    return cms_run('SELECT title FROM cms_pages WHERE og_image LIKE ? OR page_css LIKE ?
        UNION SELECT p.title FROM cms_pages p JOIN cms_sections s ON s.page_id = p.id WHERE s.html LIKE ?
        UNION SELECT p.title FROM cms_pages p JOIN cms_revisions r ON r.id = p.published_revision_id WHERE r.snapshot LIKE ?
        UNION SELECT title FROM blogs WHERE content LIKE ? OR feature_image LIKE ?
        UNION SELECT title FROM portfolios WHERE detailed_description LIKE ? OR image_path LIKE ? OR gallery_images LIKE ? OR bridge_html LIKE ?',
        array_fill(0, 10, $like))->fetchAll(PDO::FETCH_COLUMN);
}

function cms_media_delete(int $id): void
{
    $path = (string) cms_run('SELECT path FROM cms_media WHERE id = ?', [$id])->fetchColumn();
    if ($path === '') {
        return;
    }
    if ($used = cms_media_usage($path)) {
        throw new CmsError('This image is still used on: ' . implode(', ', array_slice($used, 0, 5)) . '.');
    }
    cms_run('DELETE FROM cms_media WHERE id = ?', [$id]);
    if (preg_match('#^/storage/uploads/\d{4}/\d{2}/[a-z0-9-]+\.(webp|jpg|png)$#', $path)) {
        @unlink(dirname(__DIR__, 3) . $path);
    }
}
