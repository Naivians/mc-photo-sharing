<?php
/*
 * Serves a gallery tile copy, making it first if needed (thumbs.php).
 * After the first view the copy is a plain file in thumbs/ and this
 * script is no longer used for it. Approved photos (uploads/) only.
 */
require __DIR__ . '/thumbs.php';

$w = (int) ($_GET['w'] ?? 0);
$name = basename((string) ($_GET['f'] ?? ''));
$base = realpath(__DIR__ . '/uploads');
$src = ($name !== '' && $name[0] !== '.' && $base) ? realpath($base . DIRECTORY_SEPARATOR . $name) : false;

if (!in_array($w, THUMB_SIZES, true) || !$src || strpos($src, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($src)) {
    http_response_code(404);
    exit;
}

thumbs_make($src);
$file = thumb_file($src, $w);
if (!is_file($file)) {
    // Not a photo GD can read (e.g. HEIC): fall back to the original
    header('Location: uploads/' . rawurlencode($name), true, 302);
    exit;
}

header('Content-Type: image/webp');
header('Content-Length: ' . filesize($file));
header('Cache-Control: public, max-age=31536000, immutable');
readfile($file);
