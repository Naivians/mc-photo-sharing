<?php
/*
 * Receives guest photos and videos.
 *
 * Big files arrive in pieces ("chunks") so they get past the server's
 * upload size limit. Each request carries one piece plus:
 *   uploadId    random id for this file (same for all its pieces)
 *   chunkIndex  0-based number of this piece
 *   totalChunks how many pieces the file has
 *   offset      byte position of this piece in the whole file
 * The pieces are joined in a temp folder outside uploads/ (the gallery lists
 * everything in uploads/). After the last piece, the file is checked and
 * moved into uploads/. A request without uploadId is a whole file at once.
 */
require "db.php";
header("Content-Type: application/json");

function fail($message, $extra = [])
{
    http_response_code(400);
    echo json_encode(["error" => $message] + $extra);
    exit;
}

$setting = getDisableUploadBtn();
if (isset($setting['isEnable']) && $setting['isEnable'] == "0") {
    fail("Uploads are closed");
}

if (empty($_FILES["photo"]) || $_FILES["photo"]["error"] !== UPLOAD_ERR_OK) {
    fail("Nothing was received");
}

// Only real images and videos are kept, and the server picks the extension
$allowed = [
    "image/jpeg" => "jpg", "image/png" => "png", "image/gif" => "gif", "image/webp" => "webp",
    "image/heic" => "heic", "image/heif" => "heif",
    "video/mp4" => "mp4", "video/quicktime" => "mov", "video/webm" => "webm",
    "video/3gpp" => "3gp", "video/x-matroska" => "mkv", "video/x-m4v" => "m4v", "video/x-msvideo" => "avi",
];
$maxBytes = 4 * 1024 * 1024 * 1024; // 4 GB per file

// New uploads wait in pending/ (blocked from the web) until the admin
// approves them; approving moves them into uploads/, which the gallery shows.
$uploadDir = __DIR__ . "/pending/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
if (!is_file($uploadDir . ".htaccess")) {
    @file_put_contents($uploadDir . ".htaccess", "Require all denied\n");
}

$piece = $_FILES["photo"]["tmp_name"];
$uploadId = $_POST["uploadId"] ?? "";

if ($uploadId === "") {
    // Whole file in one request
    $assembled = $piece;
    $isLast = true;
} else {
    if (!preg_match('/^[A-Za-z0-9]{8,64}$/', $uploadId)) fail("Bad upload id");
    $index = filter_var($_POST["chunkIndex"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
    $total = filter_var($_POST["totalChunks"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    $offset = filter_var($_POST["offset"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
    if ($index === false || $total === false || $offset === false || $index >= $total) fail("Bad piece info");

    $tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "mc-upload-chunks";
    if (!is_dir($tmpDir)) mkdir($tmpDir, 0700, true);

    // Now and then, clear pieces of uploads abandoned more than a day ago
    if (mt_rand(1, 50) === 1) {
        foreach (glob($tmpDir . DIRECTORY_SEPARATOR . "*.part") ?: [] as $old) {
            if (filemtime($old) < time() - 86400) @unlink($old);
        }
    }

    $assembled = $tmpDir . DIRECTORY_SEPARATOR . $uploadId . ".part";
    clearstatcache();
    $have = ($index === 0 || !file_exists($assembled)) ? 0 : filesize($assembled);
    $pieceSize = filesize($piece);

    if ($index > 0 && $have !== $offset) {
        // The same piece sent twice (reply lost, browser retried): already stored
        if ($have === $offset + $pieceSize) {
            echo json_encode(["ok" => true, "received" => $have]);
            exit;
        }
        fail("Piece out of order", ["expected" => $have]);
    }
    if ($offset + $pieceSize > $maxBytes) fail("File is too large");

    $in = fopen($piece, "rb");
    $out = fopen($assembled, $index === 0 ? "wb" : "ab");
    if (!$in || !$out) fail("Could not store piece");
    stream_copy_to_stream($in, $out);
    fclose($in);
    fclose($out);

    $isLast = ($index === $total - 1);
    if (!$isLast) {
        echo json_encode(["ok" => true, "received" => $offset + $pieceSize]);
        exit;
    }
}

// ---- Whole file is here: check it and keep it ----
$mime = mime_content_type($assembled) ?: "";
if (!isset($allowed[$mime])) {
    if ($uploadId !== "") @unlink($assembled);
    fail("Only photos and videos can be shared");
}

$prefix = (strpos($mime, "video/") === 0) ? "VID" : "IMG";
// Random part: a waiting file cannot be found by guessing its name
$filename = $prefix . "-" . uniqid() . "-" . bin2hex(random_bytes(6)) . "." . $allowed[$mime];
$target = $uploadDir . $filename;

$moved = ($uploadId === "")
    ? move_uploaded_file($assembled, $target)
    : (@rename($assembled, $target) || (copy($assembled, $target) && unlink($assembled)));

if (!$moved) fail("Upload failed");

if (!insertFile($filename, $mime)) {
    @unlink($target);
    fail("DB insert failed");
}

echo json_encode(["success" => "Upload received", "file" => $filename, "pending" => true]);
