<?php
// api/logout.php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/../inc/auth.php";

// Allow CORS for local testing (restrict in production)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") exit;

auth_logout();
echo json_encode(["success" => true]);
?>
