<?php
/*
 * Editable site content (text + photos), managed at admin-site.php.
 *
 * site_schema() lists every field with its current default, so the site
 * looks the same until something is changed. Saved changes live in
 * data/site-content.json (blocked from the web, kept out of git).
 *
 * In the pages:
 *   site('hero.photo')      raw value
 *   e(site('hero.text'))    escaped text
 *   em(site('story.heading'))  escaped, with *word* shown as the rose italic accent
 *   paras(site('note.after'))  paragraphs (blank line = new paragraph)
 */

const SITE_CONTENT_FILE = __DIR__ . '/data/site-content.json';
const SITE_IMAGE_DIR = 'assets/img/site/';   // photos uploaded in the admin
const SITE_AUDIO_DIR = 'assets/audio/';      // song uploaded in the admin

function site_schema(): array
{
    // field: [type, label, default, help?]  (types: text, textarea, date, url, image, audio, list)
    // list:  ['list', label, default rows, help, [sub fields], 'item name']
    return [
        'couple' => ['Couple & date', [
            'name1' => ['text', 'First name', 'Marvin'],
            'name2' => ['text', 'Second name', 'Cherry'],
            'date' => ['date', 'Wedding date', '2026-05-09', 'Drives the countdown and switches the site from invitation to thank-you mode on that day.'],
            'date_words' => ['text', 'Date in words', 'the ninth of May', 'Used under the countdown, e.g. “Saturday · the ninth of May · 2026”.'],
            'place' => ['text', 'Town / city', 'Cainta, Rizal'],
            'logo' => ['image', 'Logo (top-left of every page, and browser tab icon)', 'logo.png', 'A PNG with a transparent background works best.', 600],
            'song' => ['audio', 'Song (record player)', 'wedsong.mp3', 'MP3 file.'],
        ]],
        'meta' => ['Page title & sharing', [
            'title' => ['text', 'Browser tab title', 'Marvin & Cherry · May 9, 2026'],
            'description' => ['textarea', 'Description (search engines, link previews)', 'Marvin & Cherry were married on May 9, 2026 in Cainta, Rizal. Our story, our wedding party, and a place to share your photos from the day.'],
        ]],
        'hero' => ['Top of the home page', [
            'photo' => ['image', 'Main photo', 'assets/img/web/hero.jpg', 'Shown in the arch. A tall (portrait) photo fits best.', 1400],
            'photo_alt' => ['text', 'Photo description (for screen readers)', 'Marvin and Cherry on their wedding night, in white'],
            'kicker_after' => ['text', 'Small line above the names', 'Just married · 05.09.2026'],
            'text_after' => ['textarea', 'Text under the names', 'On the ninth of May we said “I do.” Thank you for celebrating with us. This little corner of the internet keeps the day close.'],
            'badge_after' => ['text', 'Round badge text', 'Mr. & Mrs. · Forever begins here · '],
            'kicker_before' => ['text', 'Before the wedding: small line above the names', 'Together with their families'],
            'text_before' => ['textarea', 'Before the wedding: text under the names', 'joyfully invite you to celebrate their wedding on the ninth of May, two thousand twenty-six.'],
            'badge_before' => ['text', 'Before the wedding: round badge text', 'Save the date · 05.09.2026 · '],
            'ribbon' => ['textarea', 'Scrolling ribbon (one phrase per line)', "Salamat\nThank you\nMarvin & Cherry\n05 · 09 · 2026\nForever starts here\nCainta, Rizal"],
        ]],
        'note' => ['A note from us', [
            'label' => ['text', 'Section label', 'A note from us'],
            'after' => ['textarea', 'Letter', "Thank you for laughing with us, crying with us, eating all that laing with us, and dancing until our feet gave up.\n\nYou made the ninth of May feel like home. We hope this page keeps a little of that day for all of us.", 'Leave a blank line between paragraphs.'],
            'before' => ['textarea', 'Before the wedding: letter', "We can't wait to celebrate with the people who made us who we are.\n\nCome hungry, bring your camera, and get ready to dance with us on the ninth of May."],
            'signature' => ['text', 'Signature', 'Marvin & Cherry'],
            'photo' => ['image', 'Polaroid photo', 'assets/img/web/beach.jpg', '', 1200],
            'caption' => ['text', 'Polaroid caption', 'us, somewhere sunny'],
        ]],
        'counter' => ['Countdown', [
            'eyebrow_after' => ['text', 'Small line', 'Happily ever after'],
            'title_after' => ['text', 'Heading', 'Married *for*', 'Put *stars* around a word to show it in the rose italic accent.'],
            'sub_after' => ['text', 'Line under the numbers', 'and counting, since we said “I do.”'],
            'eyebrow_before' => ['text', 'Before the wedding: small line', 'Save the date'],
            'title_before' => ['text', 'Before the wedding: heading', 'Counting down to *forever*'],
            'sub_before' => ['text', 'Before the wedding: line under the numbers', 'until we say “I do.”'],
        ]],
        'story' => ['Our story', [
            'label' => ['text', 'Section label', 'Our story'],
            'heading' => ['text', 'Heading', 'How it all *began*', 'Put *stars* around a word to show it in the rose italic accent.'],
            'lede' => ['textarea', 'Intro', 'Every note of this song is ours. We wrote it together, and somehow it became the story of us. Press play and read along.'],
            'record_caption' => ['text', 'Caption under the record', 'Side A · Our song'],
            'chapters' => ['list', 'Chapters (polaroids)', [
                ['year' => '2018', 'title' => 'First meeting', 'text' => 'We met unexpectedly and instantly felt a connection that would change our lives forever.', 'photo' => ''],
                ['year' => '2019', 'title' => 'First date', 'text' => 'Our first date was filled with laughter, long talks, and the beginning of something beautiful.', 'photo' => ''],
                ['year' => '2024', 'title' => 'First trip together', 'text' => 'We explored new places and realized how much we loved building memories together.', 'photo' => 'assets/img/web/beach.jpg'],
                ['year' => '2025', 'title' => 'The proposal', 'text' => 'A magical moment when one question changed everything and our forever began.', 'photo' => 'assets/img/web/couple.jpg'],
                ['year' => '2026', 'title' => 'The wedding', 'text' => 'May 9: the day we promised to love each other for the rest of our lives.', 'photo' => 'assets/img/web/hero.jpg'],
            ], 'A chapter without a photo shows a soft placeholder card.', [
                'year' => ['text', 'Year'],
                'title' => ['text', 'Title'],
                'text' => ['textarea', 'Text'],
                'photo' => ['image', 'Photo', '', '', 1000],
            ], 'chapter'],
        ]],
        'party' => ['Entourage', [
            'label' => ['text', 'Section label', 'The wedding party'],
            'heading' => ['text', 'Heading', 'Standing *beside us*'],
            'lede' => ['textarea', 'Intro', 'The friends and family who held our hands, fixed our ties, and kept us calm on the big day.'],
            'honor' => ['list', 'Best man & maid of honor', [
                ['name' => 'Erwin Madera', 'role' => 'Best Man', 'photo' => 'assets/img/web/groomsmen/erwin.jpg'],
                ['name' => 'Beamay Nonoy', 'role' => 'Maid of Honor', 'photo' => 'assets/img/web/bridesmaids/beamay.jpg'],
            ], '', [
                'name' => ['text', 'Name'],
                'role' => ['text', 'Role'],
                'photo' => ['image', 'Portrait', '', '', 800],
            ], 'person'],
            'bridesmaids' => ['list', 'Bridesmaids', array_map(fn($p) => ['name' => $p[0], 'photo' => "assets/img/web/bridesmaids/$p[1].jpg"], [
                ['Vence Telebrico', 'vence'], ['Barbie Austria', 'barbs'], ['Joan Madera', 'joan'], ['Grasya Zapanta', 'grasya'],
                ['Johana Amiler', 'hann'], ['Anna Al Dave', 'anna'], ['Hazel Villanueva', 'hazel'], ['Jennelyn Albarico', 'jen'],
                ['Michelle Justiniano', 'michelle'], ['Rhia Mae Madera', 'rhia'], ['Karen Avila', 'karen'],
            ]), '', ['name' => ['text', 'Name'], 'photo' => ['image', 'Portrait', '', '', 800]], 'bridesmaid'],
            'groomsmen' => ['list', 'Groomsmen', array_map(fn($p) => ['name' => $p[0], 'photo' => "assets/img/web/groomsmen/$p[1].jpg"], [
                ['Deither Mantilla', 'deither'], ['Joel Amiler', 'joel'], ['Jericho Cruz', 'jericho'], ['Robert Rances Madera', 'robert'],
                ['Johnrey Madera', 'yuri'], ['Aci Madera', 'aci'], ['John Paolo Madera Manuel', 'paolo'], ['Christopher Guinoo', 'toper'],
                ['Micko Villanueva', 'miks'], ['Ken Atanacio', 'ken'], ['Prince Aquilan', 'kulot'],
            ]), '', ['name' => ['text', 'Name'], 'photo' => ['image', 'Portrait', '', '', 800]], 'groomsman'],
        ]],
        'sponsors' => ['Sponsors', [
            'label' => ['text', 'Section label', 'With gratitude'],
            'heading' => ['text', 'Heading', 'Principal *sponsors*'],
            'lede' => ['textarea', 'Intro', 'To our Ninongs and Ninangs: thank you for your guidance, wisdom, and support as we begin this new journey together.'],
            'ninongs' => ['list', 'Ninongs', array_map(fn($p) => ['name' => $p[0], 'role' => $p[1]], [
                ['Mr. Bobby Aguillon', 'Uncle of the bride'], ['Mr. Winnie Aure', 'Uncle of the bride'],
                ['Mr. Alvin Espero', 'Friend of the bride’s father'], ['Ptr. Edwin Hermano', 'Husband of the groom’s professor'],
                ['Mr. Remegio Yerva', 'Uncle of the bride'], ['Mr. Joel Ballera', 'Friend of the bride’s father'],
            ]), '', ['name' => ['text', 'Name'], 'role' => ['text', 'Relation']], 'ninong'],
            'ninangs' => ['list', 'Ninangs', array_map(fn($p) => ['name' => $p[0], 'role' => $p[1]], [
                ['Mrs. Dolores Azures', 'Aunt of the bride'], ['Mrs. Maria Clara Aure', 'Aunt of the bride'],
                ['Mrs. Evelyn Espero', 'Friend of the bride’s father'], ['Mrs. Ruby Hermano', 'Former professor of the groom'],
                ['Mrs. Mila Madera', 'Aunt of the groom'], ['Mrs. Elizabeth Amiler', 'Friend of the bride & groom'],
                ['Mrs. Rowena Viar', 'Friend of the bride'], ['Mrs. Otelia Bonavente', 'Friend of the bride'],
                ['Mrs. Evangeline De Guzman', 'Aunt of the bride'], ['Ms. Lorena Fernandez', 'Friend of the groom'],
            ]), '', ['name' => ['text', 'Name'], 'role' => ['text', 'Relation']], 'ninang'],
        ]],
        'venue' => ['Venue', [
            'label' => ['text', 'Section label', 'The celebration'],
            'heading' => ['text', 'Heading', 'Ceremony *&* reception'],
            'kicker_after' => ['text', 'Small line', 'Where we said “I do”'],
            'kicker_before' => ['text', 'Before the wedding: small line', 'Where we will say “I do”'],
            'name' => ['text', 'Venue name', 'The Home of Authentic Laing 2'],
            'address' => ['text', 'Address', 'Brick Road, Sta. Lucia, Cainta, Rizal'],
            'photo' => ['image', 'Venue photo', 'assets/img/web/venue.jpg', '', 1600],
            'photo_alt' => ['text', 'Photo description (for screen readers)', 'The reception hall at The Home of Authentic Laing 2'],
            'directions' => ['url', '“Get directions” link', 'https://www.google.com/maps/dir/?api=1&destination=The+Home+of+Authentic+Laing+2+Brick+Road+Cainta+Rizal', 'A Google Maps link.'],
            'map' => ['url', 'Map (embed link)', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3860.6883487903256!2d121.1004664!3d14.616821199999999!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3397b9006a2cee89%3A0x97f4b59d3dd4631f!2sThe%20Home%20of%20Authentic%20Laing%202%20-%20Brick%20Road!5e0!3m2!1sen!2sph!4v1775206066607!5m2!1sen!2sph', 'In Google Maps: Share → Embed a map → copy only the link inside src="…".'],
        ]],
        'share' => ['Share your photos (home page)', [
            'script' => ['text', 'Handwritten line', 'Were you there?'],
            'heading' => ['text', 'Heading', 'Send us the day *through your eyes*'],
            'lede' => ['textarea', 'Text', 'The candid shots, the blurry dance-floor ones, the photo of the food. We want them all.'],
            'button' => ['text', 'Button', 'Upload photos & videos'],
        ]],
        'uploader' => ['Upload page', [
            'heading' => ['text', 'Heading', 'Share the *love*'],
            'lede' => ['textarea', 'Intro', "Every photo tells a part of our story. Add yours, then scroll down to see the day through everyone's eyes."],
            'closed' => ['textarea', 'Message when uploads are closed', 'Photo uploads will be enabled during the wedding and will remain available 3 days afterward.'],
            'thanks' => ['textarea', 'Message after a guest uploads', 'They will appear in the gallery once Marvin & Cherry approve them.'],
        ]],
        'footer' => ['Footer', [
            'thanks' => ['text', 'Thank-you line', 'Thank you for being part of our forever.'],
            'copyright' => ['text', 'Bottom line', '© 2026 Marvin & Cherry · Made with love'],
        ]],
    ];
}

/** Every field's default value, as one nested array. */
function site_defaults(): array
{
    $out = [];
    foreach (site_schema() as $sec => [, $fields]) {
        foreach ($fields as $key => $f) $out[$sec][$key] = $f[2] ?? '';
    }
    return $out;
}

/** Saved content merged over the defaults (cached per request). */
function site_all(): array
{
    static $all = null;
    if ($all !== null) return $all;
    $all = site_defaults();
    $saved = is_file(SITE_CONTENT_FILE) ? json_decode((string) file_get_contents(SITE_CONTENT_FILE), true) : null;
    if (is_array($saved)) {
        foreach ($all as $sec => $fields) {
            foreach ($fields as $key => $_) {
                if (isset($saved[$sec]) && is_array($saved[$sec]) && array_key_exists($key, $saved[$sec])) {
                    $all[$sec][$key] = $saved[$sec][$key];
                }
            }
        }
    }
    return $all;
}

/** One value by "section.key". */
function site(string $path)
{
    [$sec, $key] = explode('.', $path, 2) + [1 => ''];
    return site_all()[$sec][$key] ?? '';
}

function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** Escaped text, with *word* turned into the italic accent (<em>). */
function em($s): string
{
    return preg_replace('/\*([^*]+)\*/u', '<em>$1</em>', e($s));
}

/** Escaped paragraphs: a blank line starts a new <p>. */
function paras($s): string
{
    $parts = preg_split('/\R\s*\R/u', trim((string) $s)) ?: [];
    return implode("\n", array_map(fn($p) => '<p>' . nl2br(e(trim($p)), false) . '</p>', array_filter($parts, fn($p) => trim($p) !== '')));
}

/** A file path saved in the content, if the file is really there (else ''). */
function site_file($path): string
{
    $path = (string) $path;
    return ($path !== '' && is_file(__DIR__ . '/' . $path)) ? $path : '';
}

/** Adds the file's change time to a path, so browsers fetch a replaced file. */
function site_v($path): string
{
    $path = (string) $path;
    $t = $path !== '' ? @filemtime(__DIR__ . '/' . $path) : false;
    return e($path . ($t ? '?v=' . $t : ''));
}

function site_wedding_ts(): int
{
    $ts = strtotime((string) site('couple.date') . ' 00:00:00 Asia/Manila');
    return $ts ?: strtotime('2026-05-09 00:00:00 Asia/Manila');
}

/** Wedding date in a given format, e.g. site_date('F j, Y') -> "May 9, 2026". */
function site_date(string $format): string
{
    $d = new DateTime('@' . site_wedding_ts());
    $d->setTimezone(new DateTimeZone('Asia/Manila'));
    return $d->format($format);
}

function site_couple(string $joiner = ' & '): string
{
    return site('couple.name1') . $joiner . site('couple.name2');
}

// ---------------------------------------------------------------------------
// Saving (admin only: called from admin-api.php)
// ---------------------------------------------------------------------------

/** Cleans posted content against the schema. Unknown keys are dropped. */
function site_clean(array $in): array
{
    $out = [];
    foreach (site_schema() as $sec => [, $fields]) {
        foreach ($fields as $key => $f) {
            $v = $in[$sec][$key] ?? ($f[2] ?? '');
            $out[$sec][$key] = $f[0] === 'list'
                ? site_clean_list(is_array($v) ? $v : [], $f[4])
                : site_clean_value($f[0], $v);
            // section photos, logo and song can't be left empty: keep the original instead
            if (in_array($f[0], ['image', 'audio', 'date'], true) && $out[$sec][$key] === '') {
                $out[$sec][$key] = $f[2] ?? '';
            }
        }
    }
    return $out;
}

function site_clean_list(array $rows, array $sub): array
{
    $out = [];
    foreach (array_slice(array_values($rows), 0, 100) as $row) {
        if (!is_array($row)) continue;
        $clean = [];
        foreach ($sub as $k => $f) $clean[$k] = site_clean_value($f[0], $row[$k] ?? '');
        if (implode('', $clean) !== '') $out[] = $clean;   // drop fully empty rows
    }
    return $out;
}

function site_clean_value(string $type, $v): string
{
    $v = is_scalar($v) ? trim((string) $v) : '';
    $v = str_replace("\r\n", "\n", $v);
    switch ($type) {
        case 'date':
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        case 'url':
            return preg_match('~^https://~i', $v) ? mb_substr($v, 0, 2000) : '';
        case 'image':
        case 'audio':
            // only files inside this site's own folders
            $ok = $v === '' || (preg_match('~^[A-Za-z0-9_./-]+$~', $v) && strpos($v, '..') === false && is_file(__DIR__ . '/' . $v));
            return $ok ? $v : '';
        case 'textarea':
            return mb_substr($v, 0, 4000);
        default:
            return mb_substr(str_replace("\n", ' ', $v), 0, 400);
    }
}

function site_save(array $content): bool
{
    $dir = dirname(SITE_CONTENT_FILE);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    if (!is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Require all denied\n");
    $tmp = SITE_CONTENT_FILE . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $json = json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $json !== false && file_put_contents($tmp, $json, LOCK_EX) !== false && rename($tmp, SITE_CONTENT_FILE);
}

/**
 * Stores an uploaded photo for the site: turned upright, shrunk to at most
 * $max px on the long side, saved as JPEG (PNG if it has transparency).
 * Returns [path, error].
 */
function site_store_image(array $file, int $max): array
{
    if (($file['error'] ?? 1) !== UPLOAD_ERR_OK) return [null, 'The photo did not arrive. Try again.'];
    if ($file['size'] > 30 * 1048576) return [null, 'That photo is too large (30 MB max).'];
    require_once __DIR__ . '/thumbs.php';
    $im = thumb_load($file['tmp_name']);
    if (!$im) return [null, 'That file is not a photo this server can read (use JPG, PNG or WebP).'];

    $info = getimagesize($file['tmp_name']);
    $keepPng = $info && $info[2] === IMAGETYPE_PNG;
    $max = max(200, min(2400, $max));
    $w = imagesx($im);
    $h = imagesy($im);
    $scale = min(1, $max / max($w, $h));
    $tw = max(1, (int) round($w * $scale));
    $th = max(1, (int) round($h * $scale));
    $out = imagecreatetruecolor($tw, $th);
    if ($keepPng) {
        imagealphablending($out, false);
        imagesavealpha($out, true);
    }
    imagecopyresampled($out, $im, 0, 0, 0, 0, $tw, $th, $w, $h);

    if (!is_dir(__DIR__ . '/' . SITE_IMAGE_DIR)) mkdir(__DIR__ . '/' . SITE_IMAGE_DIR, 0755, true);
    $name = SITE_IMAGE_DIR . date('Ymd') . '-' . bin2hex(random_bytes(5)) . ($keepPng ? '.png' : '.jpg');
    $ok = $keepPng ? imagepng($out, __DIR__ . '/' . $name, 7) : imagejpeg($out, __DIR__ . '/' . $name, 84);
    imagedestroy($im);
    imagedestroy($out);
    return $ok ? [$name, null] : [null, 'Could not save the photo.'];
}

/** Stores an uploaded MP3. Returns [path, error]. */
function site_store_audio(array $file): array
{
    if (($file['error'] ?? 1) !== UPLOAD_ERR_OK) return [null, 'The song did not arrive. Try again.'];
    if ($file['size'] > 40 * 1048576) return [null, 'That song is too large (40 MB max).'];
    $mime = mime_content_type($file['tmp_name']) ?: '';
    if (!in_array($mime, ['audio/mpeg', 'audio/mp3', 'audio/x-mpeg', 'application/octet-stream'], true)
        || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'mp3') {
        return [null, 'Please choose an MP3 file.'];
    }
    if (!is_dir(__DIR__ . '/' . SITE_AUDIO_DIR)) mkdir(__DIR__ . '/' . SITE_AUDIO_DIR, 0755, true);
    $name = SITE_AUDIO_DIR . 'song-' . date('Ymd') . '-' . bin2hex(random_bytes(4)) . '.mp3';
    return move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $name) ? [$name, null] : [null, 'Could not save the song.'];
}
