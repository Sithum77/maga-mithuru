<?php
// backend/auth/update_password.php
session_start();
require_once '../config/db.php';
/** @var PDO $pdo */

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized session!"]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $user_id = $_SESSION['user_id'];

    if ($new_password !== $confirm_password) {
        echo json_encode(["status" => "error", "message" => "Passwords do not match!"]);
        exit();
    }

    if (strlen($new_password) < 4) {
        echo json_encode(["status" => "error", "message" => "Password must be at least 4 characters long!"]);
        exit();
    }

    try {
        // Hash new password with pgcrypto bcrypt and mark reset complete
        $stmt = $pdo->prepare("UPDATE public.app_user 
                               SET password_hash = crypt(:password, gen_salt('bf')), 
                                   is_password_reset = TRUE 
                               WHERE user_id = :user_id");
        $stmt->execute([
            'password' => $new_password,
            'user_id' => $user_id
        ]);

        // Re-fetch authoritative user_type from database to refresh session
        $type_stmt = $pdo->prepare("SELECT user_type FROM public.app_user WHERE user_id = :user_id");
        $type_stmt->execute(['user_id' => $user_id]);
        $real_type = $type_stmt->fetchColumn();

        $_SESSION['user_type'] = $real_type;

        // Determine destination dashboard based on role
        $redirect_url = "/frontend/passenger/dashboard.php";
        if ($real_type === 'driver') {
            $redirect_url = "/frontend/driver/dashboard.php";
        }

        echo json_encode([
            "status" => "success", 
            "message" => "Password updated successfully! Redirecting...",
            "redirect" => $redirect_url
        ]);

    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
    }
}
?>
