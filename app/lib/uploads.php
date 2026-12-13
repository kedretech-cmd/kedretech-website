<?php
/* Secure file uploads.
   - Private attachments (orders, messages) go to storage/attachments, which the web server never serves.
     They are downloaded through /files/… after a permission check.
   - Public images (services, portfolio, blog, logo) go to uploads/, re-encoded with GD to strip metadata
     and anything hidden inside the file, and resized to a sensible maximum. */

const ATTACHMENT_TYPES = [
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
    'webp' => ['image/webp'],
    'gif'  => ['image/gif'],
    'avif' => ['image/avif'],
    'bmp'  => ['image/bmp', 'image/x-ms-bmp'],
    'heic' => ['image/heic', 'image/heif', 'application/octet-stream'],
    'heif' => ['image/heif', 'image/heic', 'application/octet-stream'],
    'tif'  => ['image/tiff'],
    'tiff' => ['image/tiff'],
    'pdf'  => ['application/pdf'],
    'txt'  => ['text/plain'],
    'csv'  => ['text/plain', 'text/csv', 'application/csv'],
    'doc'  => ['application/msword', 'application/x-ole-storage', 'application/CDFV2'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
    'xls'  => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2'],
    'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
    'ppt'  => ['application/vnd.ms-powerpoint', 'application/x-ole-storage', 'application/CDFV2'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
    'zip'  => ['application/zip', 'application/x-zip-compressed'],
];

/* Public images (services, portfolio, blog, logo). SVG is intentionally not allowed: it can carry scripts. */
const IMAGE_TYPES = [
    'jpg' => ['image/jpeg', 'image/pjpeg'], 'jpeg' => ['image/jpeg', 'image/pjpeg'], 'jfif' => ['image/jpeg'],
    'png' => ['image/png'], 'webp' => ['image/webp'], 'gif' => ['image/gif'],
    'avif' => ['image/avif'], 'bmp' => ['image/bmp', 'image/x-ms-bmp'],
];
/* MIME types used when an image is served through PHP (the /media fallback). */
const IMAGE_MIME_BY_EXT = [
    'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'jfif' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp',
    'gif' => 'image/gif', 'avif' => 'image/avif', 'bmp' => 'image/bmp', 'ico' => 'image/x-icon',
];

function image_accept(): string { return '.' . implode(',.', array_keys(IMAGE_TYPES)) . ',image/*'; }

function upload_max_bytes(): int { return (int)config('uploads.max_file_mb', 10) * 1048576; }
function upload_max_files(): int { return (int)config('uploads.max_files', 5); }
function attachment_accept(): string { return '.' . implode(',.', array_keys(ATTACHMENT_TYPES)); }

/** Normalises $_FILES['x'] (single or multiple) into a list of files actually sent. */
function uploaded_files(string $field): array
{
    if (empty($_FILES[$field])) return [];
    $f = $_FILES[$field];
    $list = [];
    if (is_array($f['name'])) {
        foreach ($f['name'] as $i => $name) {
            if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $list[] = ['name' => $name, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
    } elseif (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $list[] = $f;
    }
    return $list;
}

function detect_mime(string $path): string
{
    $fi = new finfo(FILEINFO_MIME_TYPE);
    return (string)$fi->file($path);
}

function safe_original_name(string $name): string
{
    $name = basename(str_replace('\\', '/', $name));
    $name = preg_replace('/[^\p{L}\p{N}._\- ]+/u', '_', $name);
    $name = trim((string)$name, ' .');
    return mb_substr($name !== '' ? $name : 'file', 0, 180);
}

/**
 * Validates a list of files for private attachments. Returns [files[], error|null].
 * Nothing is moved yet, so a failed form keeps nothing on disk.
 */
function validate_attachments(array $files): array
{
    if (count($files) > upload_max_files()) return [[], 'You can attach up to ' . upload_max_files() . ' files at a time.'];
    if (array_sum(array_map(fn($f) => (int)($f['size'] ?? 0), $files)) > 25 * 1048576) {
        return [[], 'Attachments together must be 25 MB or smaller.'];
    }
    $ok = [];
    foreach ($files as $f) {
        $name = safe_original_name((string)$f['name']);
        if ($f['error'] !== UPLOAD_ERR_OK) {
            return [[], $f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE
                ? "“{$name}” is larger than the upload limit." : "“{$name}” could not be uploaded. Please try again."];
        }
        if (!is_uploaded_file($f['tmp_name'])) return [[], 'Upload rejected.'];
        if ($f['size'] > upload_max_bytes()) return [[], "“{$name}” is larger than " . config('uploads.max_file_mb', 10) . ' MB.'];
        if ($f['size'] === 0) return [[], "“{$name}” is empty."];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!isset(ATTACHMENT_TYPES[$ext])) return [[], "“{$name}”: this file type isn’t accepted. Use images, PDF, Office documents, text or ZIP."];
        $mime = detect_mime($f['tmp_name']);
        if (!in_array($mime, ATTACHMENT_TYPES[$ext], true)) return [[], "“{$name}” doesn’t look like a real .{$ext} file."];
        $ok[] = ['name' => $name, 'tmp' => $f['tmp_name'], 'size' => (int)$f['size'], 'mime' => $mime, 'ext' => $ext];
    }
    return [$ok, null];
}

/** Moves a validated attachment into private storage. Returns the relative stored path. */
function store_attachment(array $file): string
{
    $dir = date('Y/m');
    $abs = STORAGE . '/attachments/' . $dir;
    if (!is_dir($abs) && !mkdir($abs, 0750, true) && !is_dir($abs)) throw new RuntimeException('Cannot create upload folder');
    $stored = $dir . '/' . bin2hex(random_bytes(16)) . '.' . $file['ext'];
    if (!move_uploaded_file($file['tmp'], STORAGE . '/attachments/' . $stored)) throw new RuntimeException('Cannot move upload');
    @chmod(STORAGE . '/attachments/' . $stored, 0640);
    return $stored;
}

function delete_attachment_file(?string $stored): void
{
    if (!$stored || str_contains($stored, '..')) return;
    $p = STORAGE . '/attachments/' . $stored;
    if (is_file($p)) @unlink($p);
}

/** Streams a private file to the browser. Images and PDFs open inline; everything else downloads. */
function send_private_file(string $stored, string $originalName, string $mime): never
{
    $path = realpath(STORAGE . '/attachments/' . $stored);
    $base = realpath(STORAGE . '/attachments');
    if (!$path || !$base || !str_starts_with($path, $base) || !is_file($path)) abort(404);
    $inline = in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'], true) && !isset($_GET['download']);
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . str_replace('"', '', preg_replace('/[^\x20-\x7E]/', '_', $originalName)) . '"; filename*=UTF-8\'\'' . rawurlencode($originalName));
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
    header('Cache-Control: private, max-age=0, no-store');
    readfile($path);
    exit;
}

/**
 * Saves a public image (service/portfolio/blog/logo) from $_FILES[$field].
 * Returns [relativePath|null, error|null, width, height]. No file sent → [null, null].
 */
function save_public_image(string $field, string $folder, int $maxWidth = 1600): array
{
    $files = uploaded_files($field);
    if (!$files) return [null, null, 0, 0];
    return save_public_image_file($files[0], $folder, $maxWidth);
}

/**
 * Stores a public image's bytes at its relative path (uploads/<folder>/<file>).
 * Writable filesystem (InfinityFree): writes the file, as before.
 * Read-only filesystem (Vercel): stores the bytes in the blog_images DB table
 * (same schema api/sync-blogs.php creates; api/media.php serves /uploads/*
 * from it), so the returned relative path renders unchanged everywhere.
 */
function store_public_image_bytes(string $rel, string $bytes, string $mime): bool
{
    if ($bytes === '') return false;
    $dir = ROOT . '/' . dirname($rel);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (is_dir($dir) && is_writable($dir)) {
        if (@file_put_contents(ROOT . '/' . $rel, $bytes) === strlen($bytes)) {
            @chmod(ROOT . '/' . $rel, 0644);
            return true;
        }
    }
    try {
        q("CREATE TABLE IF NOT EXISTS blog_images (
            path VARCHAR(255) PRIMARY KEY,
            mime VARCHAR(64) NOT NULL,
            data LONGBLOB NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        q('INSERT INTO blog_images (path, mime, data) VALUES (?, ?, ?)
           ON DUPLICATE KEY UPDATE mime = VALUES(mime), data = VALUES(data)',
          [$rel, $mime, $bytes]);
        return true;
    } catch (Throwable $e) {
        error_log('store_public_image_bytes DB fallback failed: ' . $e->getMessage());
        return false;
    }
}

function save_public_image_file(array $f, string $folder, int $maxWidth = 1600): array
{
    if (!preg_match('/^[a-z]+$/', $folder)) throw new InvalidArgumentException('bad folder');
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return [null, 'The image could not be uploaded.', 0, 0];
    if ($f['size'] > 8 * 1048576) return [null, 'Images must be 8 MB or smaller.', 0, 0];
    $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
    $mime = detect_mime($f['tmp_name']);
    // Trust the real file content: a .jpg that is really a PNG is fine, a renamed script is not
    $realExt = null;
    foreach (IMAGE_TYPES as $e => $mimes) if (in_array($mime, $mimes, true)) { $realExt = $e; break; }
    if ($realExt === null) return [null, 'Use an image file: JPG, PNG, WebP, GIF, AVIF or BMP. (HEIC photos from iPhones: export them as JPG first.)', 0, 0];
    if (!isset(IMAGE_TYPES[$ext])) $ext = $realExt;
    $info = @getimagesize($f['tmp_name']);
    if (!$info && $realExt !== 'avif') return [null, 'That file does not look like a valid image.', 0, 0];
    if ($info && ($info[0] < 16 || $info[1] < 16 || $info[0] > 12000 || $info[1] > 12000 || $info[0] * $info[1] > 40000000)) return [null, 'That image is too small or too large (16 – 12000 px, max 40 megapixels).', 0, 0];

    $name = date('Ym') . '-' . bin2hex(random_bytes(8));

    // Animated GIFs keep their animation (GD would flatten them), after a basic validity check.
    if ($realExt === 'gif' && $info) {
        $rel = "uploads/{$folder}/{$name}.gif";
        if (!store_public_image_bytes($rel, (string)file_get_contents($f['tmp_name']), 'image/gif')) return [null, 'The image could not be saved.', 0, 0];
        return [$rel, null, (int)$info[0], (int)$info[1]];
    }
    // Re-encode with GD when available: strips metadata/payloads, resizes, saves as WebP (or JPEG/PNG if WebP isn't supported).
    $src = function_exists('imagecreatefromstring') ? @imagecreatefromstring((string)file_get_contents($f['tmp_name'])) : false;
    if (!$src && function_exists('imagecreatefromavif') && $realExt === 'avif') $src = @imagecreatefromavif($f['tmp_name']);
    if (!$src && function_exists('imagecreatefrombmp') && $realExt === 'bmp') $src = @imagecreatefrombmp($f['tmp_name']);
    if ($src) {
        [$w, $h] = [imagesx($src), imagesy($src)];
        if ($w > $maxWidth) {
            $nh = (int)round($h * $maxWidth / $w);
            $dst = imagecreatetruecolor($maxWidth, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $maxWidth, $nh, $w, $h);
            imagedestroy($src);
            $src = $dst;
            [$w, $h] = [$maxWidth, $nh];
        } else {
            imagepalettetotruecolor($src);
            imagealphablending($src, false);
            imagesavealpha($src, true);
        }
        // Encode to bytes first so storage can fall back to the DB on read-only hosts (Vercel).
        $bytes = '';
        $rel = '';
        $outMime = '';
        if (function_exists('imagewebp')) {
            ob_start();
            $encoded = @imagewebp($src, null, 82);
            $bytes = (string)ob_get_clean();
            if ($encoded && $bytes !== '') {
                $rel = "uploads/{$folder}/{$name}.webp";
                $outMime = 'image/webp';
            } else {
                $bytes = '';
            }
        }
        if ($bytes === '') {
            // Fallback: PNG keeps transparency, JPEG for photos
            $alpha = in_array($realExt, ['png', 'webp', 'avif'], true); // these may be transparent
            ob_start();
            $encoded = $alpha ? @imagepng($src, null, 7) : @imagejpeg($src, null, 85);
            $bytes = (string)ob_get_clean();
            if ($encoded && $bytes !== '') {
                $rel = "uploads/{$folder}/{$name}." . ($alpha ? 'png' : 'jpg');
                $outMime = $alpha ? 'image/png' : 'image/jpeg';
            } else {
                $bytes = '';
            }
        }
        imagedestroy($src);
        if ($bytes === '' || !store_public_image_bytes($rel, $bytes, $outMime)) return [null, 'The image could not be saved.', 0, 0];
        return [$rel, null, $w, $h];
    }
    // No GD (or a format GD can't read, e.g. AVIF on older servers): keep the original file after the checks above
    $keepExt = ($realExt === 'jpeg' || $realExt === 'jfif' ? 'jpg' : $realExt);
    $rel = "uploads/{$folder}/{$name}." . $keepExt;
    if (!store_public_image_bytes($rel, (string)file_get_contents($f['tmp_name']), IMAGE_MIME_BY_EXT[$keepExt] ?? $mime)) return [null, 'The image could not be saved.', 0, 0];
    return [$rel, null, (int)($info[0] ?? 0), (int)($info[1] ?? 0)];
}

function delete_public_file(?string $rel): void
{
    if (!$rel || !str_starts_with($rel, 'uploads/') || str_contains($rel, '..')) return;
    $p = ROOT . '/' . $rel;
    if (is_file($p)) @unlink($p);
    // DB-stored copy (read-only hosts); table may not exist on file-based hosts.
    try {
        q('DELETE FROM blog_images WHERE path = ?', [$rel]);
    } catch (Throwable $e) { /* no blog_images table here — nothing stored in DB */ }
}
