<?php
// api/subjects.php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/../inc/auth.php";
require_once __DIR__ . "/../inc/db.php";
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") exit;

require_auth();

$method = $_SERVER["REQUEST_METHOD"];

if ($method === "GET") {
    // optional filter by class_id
    $class_id = isset($_GET["class_id"]) && $_GET["class_id"] !== "" ? intval($_GET["class_id"]) : null;
    if ($class_id) {
        $stmt = $pdo->prepare("SELECT s.*, c.name AS class_name FROM subjects s LEFT JOIN classes c ON s.class_id = c.id WHERE s.class_id = :cid ORDER BY s.name");
        $stmt->execute(["cid" => $class_id]);
    } else {
        $stmt = $pdo->query("SELECT s.*, c.name AS class_name FROM subjects s LEFT JOIN classes c ON s.class_id = c.id ORDER BY s.name");
    }
    $rows = $stmt->fetchAll();
    echo json_encode(["success" => true, "data" => $rows]);
    exit;
}

if ($method === "POST") {
    $action = $_POST["action"] ?? "create";

    if ($action === "create") {
        require_auth(["admin","teacher"]);
        $name = trim($_POST["name"] ?? "");
        $class_id = $_POST["class_id"] ?: null;
        if ($name === "") {
            http_response_code(400);
            echo json_encode(["success" => false, "error" => "Name required"]);
            exit;
        }
        $stmt = $pdo->prepare("INSERT INTO subjects (name, class_id) VALUES (:name, :class_id)");
        $stmt->execute(["name" => $name, "class_id" => $class_id ?: null]);
        echo json_encode(["success" => true, "id" => $pdo->lastInsertId()]);
        exit;
    }

    if ($action === "update") {
        require_auth(["admin","teacher"]);
        $id = intval($_POST["id"] ?? 0);
        $name = trim($_POST["name"] ?? "");
        $class_id = $_POST["class_id"] ?: null;
        if ($id <= 0 || $name === "") {
            http_response_code(400);
            echo json_encode(["success" => false, "error" => "Invalid input"]);
            exit;
        }
        $stmt = $pdo->prepare("UPDATE subjects SET name = :name, class_id = :class_id WHERE id = :id");
        $stmt->execute(["name" => $name, "class_id" => $class_id ?: null, "id" => $id]);
        echo json_encode(["success" => true]);
        exit;
    }

    if ($action === "delete") {
        require_auth("admin");
        $id = intval($_POST["id"] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(["success" => false, "error" => "Invalid id"]);
            exit;
        }
        $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = :id");
        $stmt->execute(["id" => $id]);
        echo json_encode(["success" => true]);
        exit;
    }
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed"]);
?>
