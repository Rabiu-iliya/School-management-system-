<?php
// create_admin.php - one-time script to create an admin user
// Place in htdocs/school/create_admin.php and open in browser or run via CLI.
// Edit $username and $password below before running.

require_once __DIR__ . "/inc/db.php";

$username = "admin";
$password = "admin123"; // change this before running in a non-dev environment
$full_name = "Site Admin";

// Check if exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE username = :u LIMIT 1");
$stmt->execute(["u" => $username]);
if ($stmt->fetch()) {
    echo "User '{$username}' already exists. Delete or pick another username.\n";
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (username, password, role, full_name) VALUES (:u, :p, 'admin', :fn)");
$stmt->execute(["u" => $username, "p" => $hash, "fn" => $full_name]);

echo "Admin user created: username={$username} password={$password}\n";
echo "Please delete or secure this script after use.\n";
?>
