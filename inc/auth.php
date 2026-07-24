<?php
// inc/auth.php
// Authentication helpers and session handling

require_once __DIR__ . "/db.php";
if (session_status() === PHP_SESSION_NONE) {
    // Start session with secure defaults for local dev; tighten for production.
    session_start([
      "cookie_httponly" => true,
      //"cookie_secure" => true, // enable if using HTTPS
      "use_strict_mode" => true,
    ]);
}

/**
 * Attempt login with username and password.
 * On success stores minimal user info in $_SESSION["user"] and returns it.
 * On failure returns false.
 */
function auth_login(string $username, string $password) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, username, password, role, full_name FROM users WHERE username = :u LIMIT 1");
    $stmt->execute(["u" => $username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user["password"])) {
        // store safe session info
        $_SESSION["user"] = [
            "id" => (int)$user["id"],
            "username" => $user["username"],
            "role" => $user["role"],
            "full_name" => $user["full_name"]
        ];
        return $_SESSION["user"];
    }
    return false;
}

/**
 * Destroy session (logout)
 */
function auth_logout() {
    // Unset all of the session variables.
    $_SESSION = [];
    // Destroy the session.
    if (session_status() !== PHP_SESSION_NONE) {
        session_destroy();
    }
}

/**
 * Require that a user is authenticated.
 * Optionally pass a role or array of roles to restrict access (e.g., "admin" or ["admin","teacher"]).
 * On failure, emits JSON error and exits with 401/403.
 */
function require_auth($roles = null) {
    header("Content-Type: application/json; charset=utf-8");
    if (!isset($_SESSION["user"])) {
        http_response_code(401);
        echo json_encode(["error" => "Unauthorized"]);
        exit;
    }
    if ($roles !== null) {
        $userRole = $_SESSION["user"]["role"] ?? null;
        $allowed = is_array($roles) ? $roles : [$roles];
        if (!in_array($userRole, $allowed, true)) {
            http_response_code(403);
            echo json_encode(["error" => "Forbidden"]);
            exit;
        }
    }
}

/**
 * Return current user array or null
 */
function current_user() {
    return $_SESSION["user"] ?? null;
}
?>
