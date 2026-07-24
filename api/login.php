<?php
// api/login.php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/../inc/auth.php";

// Allow CORS for local testing (restrict in production)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") exit;

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

$raw = $_POST;
$username = trim($raw["username"] ?? "");
$password = $raw["password"] ?? "";

if ($username === "" || $password === "") {
    http_response_code(400);
    echo json_encode(["error" => "username and password required"]);
    exit;
}

$user = auth_login($username, $password);
if ($user) {
    echo json_encode(["success" => true, "user" => $user]);
} else {
    http_response_code(401);
    echo json_encode(["success" => false, "error" => "Invalid credentials"]);
}
?>
