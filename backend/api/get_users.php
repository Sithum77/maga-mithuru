<?php
// backend/api/get_users.php
/** @var PDO $pdo */
require_once __DIR__ . '/../config/db.php'; 


// Fetch all users ordered by creation timestamp
function getAllUsers($pdo) {
    $stmt = $pdo->query("SELECT user_id, first_name, last_name, email, user_type FROM public.app_user ORDER BY created_at DESC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$users = getAllUsers($pdo);
?>