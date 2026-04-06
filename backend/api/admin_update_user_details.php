<?php
// backend/api/admin_update_user_details.php
session_start();
require_once __DIR__ . '/../config/db.php';
/** @var PDO $pdo */

header('Content-Type: application/json');

// Verify authenticated admin session
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = intval($_POST['user_id']);
    $first_name = trim($_POST['first_name']);
    $email = trim($_POST['email']);
    $vehicle_color = isset($_POST['vehicle_color']) ? trim($_POST['vehicle_color']) : '';

    if (empty($first_name) || empty($email)) {
        echo json_encode(["status" => "error", "message" => "Name and Email cannot be empty!"]);
        exit();
    }

    try {
        // Set admin RLS context
        set_db_rls_context($pdo, $_SESSION['user_id'], 'admin');

        // Check for duplicate email before updating (UNIQUE constraint)
        $chk_stmt = $pdo->prepare("SELECT user_id FROM public.app_user WHERE LOWER(email) = LOWER(:email) AND user_id != :user_id");
        $chk_stmt->execute(['email' => $email, 'user_id' => $user_id]);
        if ($chk_stmt->fetch()) {
            echo json_encode(["status" => "error", "message" => "This email address is already in use by another user!"]);
            exit();
        }

        // Update first_name and email in app_user
        $stmt1 = $pdo->prepare("UPDATE public.app_user SET first_name = :fname, email = :email WHERE user_id = :user_id");
        $stmt1->execute([
            'fname' => $first_name, 
            'email' => $email, 
            'user_id' => $user_id
        ]);

        // Update vehicle color when the user is a driver
        if (!empty($vehicle_color) && $vehicle_color !== 'N/A') {
            $stmt2 = $pdo->prepare("
                UPDATE public.vehicle 
                SET color = :color 
                WHERE driver_id = (SELECT driver_id FROM public.driver WHERE user_id = :user_id)
            ");
            $stmt2->execute(['color' => $vehicle_color, 'user_id' => $user_id]);
        }

        echo json_encode(["status" => "success", "message" => "User details and email updated successfully!"]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => "Update failed: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid Request Method."]);
}
?>