<?php
/*
 * Makes the gallery tile copies for every approved photo that lacks them.
 * Run from a terminal in this folder:   php make-thumbs.php
 * (New photos get their copies automatically when approved; this is for
 * photos that were already in uploads/.)
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/thumbs.php';

$dir = __DIR__ . '/uploads/';
$made = $files = $skipped = 0;
$before = $after = 0;
foreach (scandir($dir) as $name) {
    $src = $dir . $name;
    if ($name[0] === '.' || !is_file($src)) continue;
    $type = mime_content_type($src) ?: '';
    if (strpos($type, 'image/') !== 0) continue;
    $files++;
    $n = thumbs_make($src);
    $made += $n;
    if (!is_file(thumb_file($src, THUMB_SIZES[0]))) { $skipped++; continue; }
    $before += filesize($src);
    $after += filesize(thumb_file($src, THUMB_SIZES[0]));
}
printf("%d photos, %d copies made, %d could not be read.\n", $files, $made, $skipped);
if ($before) printf("Gallery tiles: %.1f MB of originals -> %.1f MB of 480px copies.\n", $before / 1048576, $after / 1048576);
