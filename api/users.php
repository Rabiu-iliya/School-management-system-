<?php
// api/users.php - admin-only user management
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/../inc/auth.php";
require_once __DIR__ . "/../inc/db.php";
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") exit;

// All operations admin-only
require_auth("admin");

$method = $_SERVER["REQUEST_METHOD"];

if ($method === "GET") {
    // list users (do not return password)
    $stmt = $pdo->query("SELECT id, username, role, full_name, created_at FROM users ORDER BY username");
    $rows = $stmt->fetchAll();
    echo json_encode(["success" => true, "data" => $rows]);
    exit;
}

if ($method === "POST") {
    $action = $_POST["action"] ?? "create";

    if ($action === "create") {
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";
        $role = $_POST["role"] ?? "teacher";
        $full_name = $_POST["full_name"] ?? null;
        if ($username === "" || $password === "") {
            http_response_code(400);
            echo json_encode(["success" => false, "error" => "username and password required"]);
            exit;
        }
        // check unique
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :u LIMIT 1");
        $stmt->execute(["u" => $username]);
        if ($stmt->fetch()) {
            http_response_code(409);
            echo json_encode(["success" => false, "error" => "username exists"]);
            exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role, full_name) VALUES (:u, :p, :r, :fn)");
        $stmt->execute(["u" => $username, "p" => $hash, "r" => $role, "fn" => $full_name]);
        echo json_encode(["success" => true, "id" => $pdo->lastInsertId()]);
        exit;
    }

    if ($action === "update") {
        $id = intval($_POST["id"] ?? 0);
        $username = trim($_POST["username"] ?? "");
        $role = $_POST["role"] ?? "teacher";
        $full_name = $_POST["full_name"] ?? null;
        $password = $_POST["password"] ?? null; // optional
        if ($id <= 0 || $username === "") {
            http_response_code(400);
            echo json_encode(["success" => false, "error" => "Invalid input"]);
            exit;
        }
        // if password provided, hash it
        if ($password) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET username=:u, password=:p, role=:r, full_name=:fn WHERE id=:id");
            $stmt->execute(["u" => $username, "p" => $hash, "r" => $role, "fn" => $full_name, "id" => $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username=:u, role=:r, full_name=:fn WHERE id=:id");
            $stmt->execute(["u" => $username, "r" => $role, "fn" => $full_name, "id" => $id]);
        }
        echo json_encode(["success" => true]);
        exit;
    }

    if ($action === "delete") {
        $id = intval($_POST["id"] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(["success" => false, "error" => "Invalid id"]);
            exit;
        }
        // Prevent deleting yourself
        $current = $_SESSION["user"]["id"] ?? null;
        if ($current && intval($current) === $id) {
            http_response_code(403);
            echo json_encode(["success" => false, "error" => "Cannot delete yourself"]);
            exit;
        }
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute(["id" => $id]);
        echo json_encode(["success" => true]);
        exit;
    }
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed"]);
?>
