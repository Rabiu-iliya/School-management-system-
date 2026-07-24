<?php
// api/classes.php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/../inc/auth.php";
require_once __DIR__ . "/../inc/db.php";
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") exit;

// Require auth for any access
require_auth();

$method = $_SERVER["REQUEST_METHOD"];

if ($method === "GET") {
    // list classes
    $stmt = $pdo->query("SELECT id, name, created_at FROM classes ORDER BY name");
    $rows = $stmt->fetchAll();
    echo json_encode(["success" => true, "data" => $rows]);
    exit;
}

if ($method === "POST") {
    $action = $_POST["action"] ?? "create";

    if ($action === "create") {
        require_auth(["admin","teacher"]);
        $name = trim($_POST["name"] ?? "");
        if ($name === "") {
            http_response_code(400);
            echo json_encode(["success" => false, "error" => "Name required"]);
            exit;
        }
        $stmt = $pdo->prepare("INSERT INTO classes (name) VALUES (:name)");
        $stmt->execute(["name" => $name]);
        echo json_encode(["success" => true, "id" => $pdo->lastInsertId()]);
        exit;
    }

    if ($action === "update") {
        require_auth(["admin","teacher"]);
        $id = intval($_POST["id"] ?? 0);
        $name = trim($_POST["name"] ?? "");
        if ($id <= 0 || $name === "") {
            http_response_code(400);
            echo json_encode(["success" => false, "error" => "Invalid input"]);
            exit;
        }
        $stmt = $pdo->prepare("UPDATE classes SET name = :name WHERE id = :id");
        $stmt->execute(["name" => $name, "id" => $id]);
        echo json_encode(["success" => true]);
        exit;
    }

    if ($action === "delete") {
        # delete classes - admin only (to avoid accidental loss)
        require_auth("admin");
        $id = intval($_POST["id"] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(["success" => false, "error" => "Invalid id"]);
            exit;
        }
        $stmt = $pdo->prepare("DELETE FROM classes WHERE id = :id");
        $stmt->execute(["id" => $id]);
        echo json_encode(["success" => true]);
        exit;
    }
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed"]);
?>
