<?php
/*
 * Shows a file that is waiting for approval (pending/ is blocked from the
 * web). Admin only. Supports byte ranges so videos can be previewed.
 */
require_once __DIR__ . '/admin-auth.php';
if (!admin_is_signed_in()) {
    http_response_code(401);
    exit('Please sign in to the admin page.');
}
session_write_close(); // don't hold the session lock while streaming

$name = basename((string) ($_GET['name'] ?? ''));
$base = realpath(__DIR__ . '/pending');
$path = ($name !== '' && $name[0] !== '.' && $base) ? realpath($base . DIRECTORY_SEPARATOR . $name) : false;
if (!$path || strpos($path, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
    http_response_code(404);
    exit('Not found');
}

$size = filesize($path);
$start = 0;
$end = $size - 1;
header('Content-Type: ' . (mime_content_type($path) ?: 'application/octet-stream'));
header('Accept-Ranges: bytes');
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
if (isset($_GET['download'])) header('Content-Disposition: attachment; filename="' . $name . '"');

if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
    if ($m[1] === '' && $m[2] !== '') {
        $start = max(0, $size - (int) $m[2]);
    } else {
        $start = (int) $m[1];
        if ($m[2] !== '') $end = min($end, (int) $m[2]);
    }
    if ($start > $end || $start >= $size) {
        http_response_code(416);
        header("Content-Range: bytes */$size");
        exit;
    }
    http_response_code(206);
    header("Content-Range: bytes $start-$end/$size");
}
header('Content-Length: ' . ($end - $start + 1));

$fh = fopen($path, 'rb');
fseek($fh, $start);
$left = $end - $start + 1;
while ($left > 0 && !feof($fh)) {
    $chunk = fread($fh, min(262144, $left));
    echo $chunk;
    $left -= strlen($chunk);
    flush();
}
fclose($fh);
