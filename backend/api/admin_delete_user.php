<?php
// backend/api/admin_delete_user.php
session_start();
require_once __DIR__ . '/../config/db.php';
/** @var PDO $pdo */

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);

    try {
        set_db_rls_context($pdo, $_SESSION['user_id'], 'admin');

        // Prevent admins from deleting their own account
        if ($user_id === intval($_SESSION['user_id'])) {
            echo json_encode(["status" => "error", "message" => "You cannot delete your own admin account!"]);
            exit();
        }

        $stmt = $pdo->prepare("DELETE FROM public.app_user WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $user_id]);

        echo json_encode(["status" => "success", "message" => "User deleted successfully!"]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}