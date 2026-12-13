<?php
// Admin only (see admin.php).
require_once __DIR__ . "/admin-auth.php";
admin_require_api();
require "db.php";
   
if (isset($_GET["getBtn"])) {
    $res = getFiles();
    echo json_encode(
        [
            "success" => true,
            "data" => $res,
        ]
    );
}
