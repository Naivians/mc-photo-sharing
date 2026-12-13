<?php
/*
 * Public gallery list: approved uploads only (the files in uploads/),
 * newest upload first.
 */
require "db.php";
require "thumbs.php";
header("Content-Type: application/json");

$dir = "uploads/";

// Upload time from the database; the file's own time if it has no row
$uploadedAt = [];
$res = $conn->query("SELECT filename, upload_at FROM photos");
while ($row = $res->fetch_assoc()) $uploadedAt[$row["filename"]] = strtotime($row["upload_at"]);

$result = [];
foreach (scandir($dir) as $file) {
    $path = $dir . $file;
    if ($file[0] === "." || !is_file($path)) continue;
    $type = mime_content_type($path) ?: "application/octet-stream";
    $item = [
        "id" => $file,
        "url" => $path,          // original: lightbox + download
        "type" => $type,
        "time" => $uploadedAt[$file] ?? filemtime($path),
    ];
    if (strpos($type, "image/") === 0) {
        // small WebP copies for the tiles
        $item["thumb"] = thumb_url($file, 480);
        $item["thumb2x"] = thumb_url($file, 960);
    }
    $result[] = $item;
}

usort($result, fn($a, $b) => $b["time"] <=> $a["time"] ?: strcmp($b["id"], $a["id"]));

echo json_encode($result);
