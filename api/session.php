<?php
// api/session.php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/../inc/auth.php";

// Return current session user (no auth required)
$user = current_user();
if ($user) {
    echo json_encode(["logged_in" => true, "user" => $user]);
} else {
    echo json_encode(["logged_in" => false]);
}
?>
