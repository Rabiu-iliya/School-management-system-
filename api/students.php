<?php
// api/students.php - protected student API (modified to require auth)
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/../inc/auth.php";
require_once __DIR__ . "/../inc/db.php";

// Allow simple CORS for local testing (remove or restrict in production)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") exit;

// Require authentication for all actions
require_auth(); // any logged-in role can access; further checks below for specific actions

$method = $_SERVER["REQUEST_METHOD"];

if ($method === "GET") {
    // List students (optionally filter by q)
    $q = isset($_GET["q"]) && $_GET["q"] !== "" ? "%{$_GET["q"]}%" : null;
    $sql = "SELECT s.*, c.name AS class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id";
    if ($q) {
        $sql .= " WHERE admission_no LIKE :q OR first_name LIKE :q OR last_name LIKE :q OR parent_contact LIKE :q";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(["q" => $q]);
    } else {
        $stmt = $pdo->query($sql);
    }
    $rows = $stmt->fetchAll();
    echo json_encode(["success" => true, "data" => $rows]);
    exit;
}

if ($method === "POST") {
    $action = $_POST["action"] ?? "create";

    if ($action === "create") {
        // Only teachers or admins can create
        require_auth(["admin", "teacher"]);
        $sql = "INSERT INTO students (admission_no, first_name, last_name, dob, gender, class_id, parent_contact, address)
                VALUES (:admission_no, :first_name, :last_name, :dob, :gender, :class_id, :parent_contact, :address)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            "admission_no" => $_POST["admission_no"],
            "first_name" => $_POST["first_name"],
            "last_name" => $_POST["last_name"],
            "dob" => $_POST["dob"] ?: null,
            "gender" => $_POST["gender"] ?? "M",
            "class_id" => $_POST["class_id"] ?: null,
            "parent_contact" => $_POST["parent_contact"] ?? null,
            "address" => $_POST["address"] ?? null
        ]);
        echo json_encode(["success" => true, "id" => $pdo->lastInsertId()]);
        exit;
    } elseif ($action === "update") {
        // Only teachers or admins can update
        require_auth(["admin", "teacher"]);
        $id = intval($_POST["id"]);
        $sql = "UPDATE students SET admission_no=:admission_no, first_name=:first_name, last_name=:last_name,
                dob=:dob, gender=:gender, class_id=:class_id, parent_contact=:parent_contact, address=:address
                WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            "admission_no" => $_POST["admission_no"],
            "first_name" => $_POST["first_name"],
            "last_name" => $_POST["last_name"],
            "dob" => $_POST["dob"] ?: null,
            "gender" => $_POST["gender"] ?? "M",
            "class_id" => $_POST["class_id"] ?: null,
            "parent_contact" => $_POST["parent_contact"] ?? null,
            "address" => $_POST["address"] ?? null,
            "id" => $id
        ]);
        echo json_encode(["success" => true]);
        exit;
    } elseif ($action === "delete") {
        // Only admin can delete students
        require_auth("admin");
        $id = intval($_POST["id"]);
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = :id");
        $stmt->execute(["id" => $id]);
        echo json_encode(["success" => true]);
        exit;
    }
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed"]);
?>
