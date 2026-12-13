<?php
/*
 * JSON actions for admin.php. Every call needs a signed-in admin;
 * every POST also needs the page's form token (csrf).
 *
 * Guest uploads land in pending/ (hidden from the public). Approving moves
 * them into uploads/, which is what the public gallery shows.
 *
 *   GET  ?action=list                      all files (public + waiting) + stats
 *   POST action=uploads   enable=0|1       open or close guest uploads
 *   POST action=approve   files[]=name     make waiting files public
 *   POST action=delete    files[]=name     delete files (file + database row)
 *   POST action=password  current, new     change the admin password
 *   POST action=content_save    content=<json>          save the site's text/photos
 *   POST action=content_upload  kind=image|audio, file, max   store a photo/song for the site
 */
require_once __DIR__ . '/admin-auth.php';
admin_require_api();
require __DIR__ . '/db.php';
require __DIR__ . '/thumbs.php';
header('Content-Type: application/json');

const DIRS = ['public' => __DIR__ . '/uploads/', 'pending' => __DIR__ . '/pending/'];

function reply(bool $ok, string $msg = '', array $extra = []): void
{
    if (!$ok) http_response_code(400);
    exit(json_encode(['status' => $ok, 'msg' => $msg] + $extra));
}

/** True when a file has no picture in it: empty, or only zero bytes at the start. */
function is_empty_upload(string $path, int $size): bool
{
    if ($size === 0) return true;
    $head = (string) @file_get_contents($path, false, null, 0, 64);
    return trim($head, "\0") === '';
}

/** Finds a bare file name in uploads/ or pending/. Returns [path, 'public'|'pending'] or null. */
function find_upload(string $name): ?array
{
    $name = basename($name);
    if ($name === '' || $name[0] === '.') return null;
    foreach (DIRS as $where => $dir) {
        $base = realpath($dir);
        $path = $base ? realpath($base . DIRECTORY_SEPARATOR . $name) : false;
        if ($path && strpos($path, $base . DIRECTORY_SEPARATOR) === 0 && is_file($path)) return [$path, $where];
    }
    return null;
}

/** File names posted as files[] (at most 500). */
function posted_names(): array
{
    $names = $_POST['files'] ?? [];
    if (!is_array($names) || !$names) reply(false, 'No files chosen.');
    return array_map('strval', array_slice($names, 0, 500));
}

function count_msg(int $n, string $verb): string
{
    return $n === 1 ? "1 file $verb." : "$n files $verb.";
}

$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['action'] ?? '') : ($_GET['action'] ?? '');

switch ($action) {

    case 'list':
        $rows = [];
        $res = $conn->query('SELECT filename, upload_at FROM photos');
        while ($r = $res->fetch_assoc()) $rows[$r['filename']] = $r['upload_at'];

        $files = [];
        $stats = ['total' => 0, 'photos' => 0, 'videos' => 0, 'bytes' => 0, 'empty' => 0, 'pending' => 0];
        foreach (DIRS as $where => $dir) {
            if (!is_dir($dir)) continue;
            foreach (scandir($dir) as $name) {
                $path = $dir . $name;
                if ($name[0] === '.' || $name === 'index.html' || !is_file($path)) continue;
                $size = filesize($path);
                $type = mime_content_type($path) ?: 'application/octet-stream';
                $kind = strpos($type, 'video/') === 0 ? 'video' : (strpos($type, 'image/') === 0 ? 'photo' : 'other');
                $empty = is_empty_upload($path, $size);
                $pending = $where === 'pending';
                $files[] = [
                    'name' => $name,
                    'url' => $pending ? 'admin-file.php?name=' . rawurlencode($name) : 'uploads/' . rawurlencode($name),
                    'download' => $pending ? 'admin-file.php?download=1&name=' . rawurlencode($name) : 'download.php?file=' . rawurlencode($name),
                    'kind' => $empty ? 'empty' : $kind,
                    'thumb' => (!$pending && !$empty && $kind === 'photo') ? thumb_url($name, 480) : null,
                    'pending' => $pending,
                    'size' => $size,
                    'time' => isset($rows[$name]) ? strtotime($rows[$name]) : filemtime($path),
                ];
                $stats['total']++;
                $stats['bytes'] += $size;
                if ($pending) $stats['pending']++;
                if ($empty) $stats['empty']++;
                elseif ($kind === 'video') $stats['videos']++;
                elseif ($kind === 'photo') $stats['photos']++;
            }
        }
        usort($files, fn($a, $b) => $b['time'] <=> $a['time']);

        $setting = getDisableUploadBtn();
        reply(true, '', [
            'files' => $files,
            'stats' => $stats,
            'uploadsOpen' => !isset($setting['isEnable']) || $setting['isEnable'] != '0',
        ]);

    case 'uploads':
        $open = ($_POST['enable'] ?? '') === '1' ? 1 : 0;
        $res = setActionBtn(['isEnable' => $open, 'action_name' => 'upload_btn']);
        reply((bool) $res['status'], $open ? 'Guest uploads are open.' : 'Guest uploads are closed.', ['uploadsOpen' => (bool) $open]);

    case 'approve':
        if (!is_dir(DIRS['public'])) mkdir(DIRS['public'], 0755, true);
        $done = [];
        foreach (posted_names() as $name) {
            $found = find_upload($name);
            if (!$found || $found[1] !== 'pending') continue;
            $target = DIRS['public'] . basename($found[0]);
            if (file_exists($target)) continue;
            if (@rename($found[0], $target)) {
                $done[] = basename($target);
                thumbs_make($target); // small copies for the gallery tiles
            }
        }
        $n = count($done);
        reply($n > 0, $n ? count_msg($n, 'approved') . ' Now showing in the gallery.' : 'Nothing was approved.', ['approved' => $done]);

    case 'delete':
        $del = $conn->prepare('DELETE FROM photos WHERE filename = ?');
        $done = [];
        foreach (posted_names() as $name) {
            $found = find_upload($name);
            if (!$found || !@unlink($found[0])) continue;
            $base = basename($found[0]);
            thumbs_delete($base);
            $del->bind_param('s', $base);
            $del->execute();
            $done[] = $base;
        }
        $n = count($done);
        reply($n > 0, count_msg($n, 'deleted'), ['deleted' => $done]);

    case 'password':
        $hash = admin_password_hash();
        if (!$hash || !password_verify((string) ($_POST['current'] ?? ''), $hash)) {
            reply(false, 'Your current password is not right.');
        }
        $err = admin_set_password((string) ($_POST['new'] ?? ''));
        $err ? reply(false, $err) : reply(true, 'Password changed.');

    case 'content_save':
        require_once __DIR__ . '/site-content.php';
        $data = json_decode((string) ($_POST['content'] ?? ''), true);
        if (!is_array($data)) reply(false, 'Nothing to save.');
        site_save(site_clean($data)) ? reply(true, 'Saved. The site is updated.') : reply(false, 'Could not save: the server cannot write to the data folder.');

    case 'content_upload':
        require_once __DIR__ . '/site-content.php';
        if (empty($_FILES['file'])) reply(false, 'No file received.');
        [$path, $err] = ($_POST['kind'] ?? '') === 'audio'
            ? site_store_audio($_FILES['file'])
            : site_store_image($_FILES['file'], (int) ($_POST['max'] ?? 1600));
        $err ? reply(false, $err) : reply(true, 'Uploaded.', ['path' => $path]);

    default:
        reply(false, 'Unknown action.');
}
