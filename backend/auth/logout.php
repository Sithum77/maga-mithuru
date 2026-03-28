<?php
// backend/auth/logout.php
session_start();
require_once __DIR__ . '/../config/db.php';
/** @var PDO $pdo */

// Mark driver offline on logout
if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'driver') {
    $driver_user_id = $_SESSION['user_id'];
    
    $update_stmt = $pdo->prepare("UPDATE public.driver SET is_available = FALSE WHERE user_id = :user_id");
    $update_stmt->execute(['user_id' => $driver_user_id]);
}

// Clear session data and destroy cookie
$_SESSION = array();
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// Redirect to login page
header("Location: /frontend/login.php");
exit();
?>
