<?php
// backend/auth/login.php
session_start();
require_once '../config/db.php';
/** @var PDO $pdo */

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    try {
        // Authenticate user via stored PostgreSQL function
        $stmt = $pdo->prepare("SELECT out_user_id AS user_id, out_user_type AS user_type, out_is_password_reset AS is_password_reset 
                               FROM public.check_user_login(:email, :password)");
        $stmt->execute(['email' => $email, 'password' => $password]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_type'] = trim($user['user_type']); 
            $is_reset_needed = (bool)$user['is_password_reset']; 

            $current_role = trim($user['user_type']);

            // Bind PostgreSQL RLS context for the authenticated user
            set_db_rls_context($pdo, $user['user_id'], $current_role);

            // Mark driver online upon login
            if ($current_role === 'driver') {
                $update_stmt = $pdo->prepare("UPDATE public.driver SET is_available = TRUE WHERE user_id = :user_id");
                $update_stmt->execute(['user_id' => $user['user_id']]);
            }

            // Force password change on first login for provisioned drivers
            if ($current_role === 'driver' && $is_reset_needed === false) {
                session_write_close();
                header("Location: /frontend/auth/change_password.php");
                exit();
            }

            session_write_close();

            // Redirect to role-specific dashboard
            if ($current_role === 'admin') {
                header("Location: /frontend/admin/dashboard.php");
                exit();
            } elseif ($current_role === 'driver') {
                header("Location: /frontend/driver/dashboard.php");
                exit();
            } else {
                header("Location: /frontend/passenger/dashboard.php");
                exit();
            }
        } else {
            echo "Invalid email or password!";
        }
    } catch (PDOException $e) {
        echo "Invalid email or password!";
    }
}
?>