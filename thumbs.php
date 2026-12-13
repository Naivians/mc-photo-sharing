<?php
/*
 * Small WebP copies of approved photos, for the gallery tiles.
 *
 *   thumbs/<file name>-480.webp   normal tiles
 *   thumbs/<file name>-960.webp   big tiles / sharp screens
 *
 * The originals in uploads/ are never changed: the lightbox and Download
 * still use them. Only approved photos get copies (pending files stay private).
 */

const THUMB_DIR = __DIR__ . '/thumbs/';
const THUMB_SIZES = [480, 960];
const THUMB_QUALITY = 74;

function thumb_file(string $name, int $w): string
{
    return THUMB_DIR . basename($name) . "-$w.webp";
}

function thumb_url(string $name, int $w): string
{
    return is_file(thumb_file($name, $w))
        ? 'thumbs/' . rawurlencode(basename($name)) . "-$w.webp"
        : 'thumb.php?w=' . $w . '&f=' . rawurlencode(basename($name)); // made on first view
}

/** Removes a photo's copies (when the photo is deleted). */
function thumbs_delete(string $name): void
{
    foreach (THUMB_SIZES as $w) @unlink(thumb_file($name, $w));
}

/** Loads a photo with GD, turned upright per its EXIF orientation. Null if GD can't read it (e.g. HEIC). */
function thumb_load(string $src)
{
    $info = @getimagesize($src);
    if (!$info) return null;
    switch ($info[2]) {
        case IMAGETYPE_JPEG: $im = @imagecreatefromjpeg($src); break;
        case IMAGETYPE_PNG:  $im = @imagecreatefrompng($src); break;
        case IMAGETYPE_GIF:  $im = @imagecreatefromgif($src); break;
        case IMAGETYPE_WEBP: $im = @imagecreatefromwebp($src); break;
        default: return null;
    }
    if (!$im) return null;

    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($src);
        $o = (int) ($exif['Orientation'] ?? 1);
        if (in_array($o, [2, 4, 5, 7], true)) imageflip($im, IMG_FLIP_HORIZONTAL);
        $turn = [3 => 180, 4 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90][$o] ?? 0;
        if ($turn) {
            $r = imagerotate($im, $turn, 0);
            if ($r) { imagedestroy($im); $im = $r; }
        }
    }
    return $im;
}

/**
 * Makes any missing copies for one photo in uploads/.
 * Returns how many were written; 0 when nothing was needed or the file isn't a readable photo.
 */
function thumbs_make(string $src): int
{
    $missing = array_filter(THUMB_SIZES, fn($w) => !is_file(thumb_file($src, $w)) || filemtime(thumb_file($src, $w)) < filemtime($src));
    if (!$missing) return 0;
    if (!is_dir(THUMB_DIR)) mkdir(THUMB_DIR, 0755, true);

    $im = thumb_load($src);
    if (!$im) return 0;
    imagepalettetotruecolor($im);
    imagealphablending($im, true);
    imagesavealpha($im, true);

    $sw = imagesx($im);
    $sh = imagesy($im);
    $made = 0;
    foreach ($missing as $w) {
        $tw = min($w, $sw);                      // never enlarge
        $th = max(1, (int) round($sh * $tw / $sw));
        $t = imagecreatetruecolor($tw, $th);
        imagealphablending($t, false);
        imagesavealpha($t, true);
        imagecopyresampled($t, $im, 0, 0, 0, 0, $tw, $th, $sw, $sh);
        $out = thumb_file($src, $w);
        $tmp = $out . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (imagewebp($t, $tmp, THUMB_QUALITY) && @rename($tmp, $out)) $made++;
        else @unlink($tmp);
        imagedestroy($t);
    }
    imagedestroy($im);
    return $made;
}
