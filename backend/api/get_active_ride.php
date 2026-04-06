<?php
// backend/api/get_active_ride.php
session_start();
require_once __DIR__ . '/../config/db.php';
/** @var PDO $pdo */

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'passenger') {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit();
}

$passenger_user_id = $_SESSION['user_id'];

try {
    // Resolve passenger_id for the authenticated user
    $p_stmt = $pdo->prepare("SELECT passenger_id FROM public.passenger WHERE user_id = :user_id");
    $p_stmt->execute(['user_id' => $passenger_user_id]);
    $passenger_id = $p_stmt->fetchColumn();

    if (!$passenger_id) {
        echo json_encode(["status" => "none"]);
        exit();
    }

    // Fetch active ('requested' or 'accepted') ride with assigned driver and vehicle details
    $stmt = $pdo->prepare("
        SELECT r.ride_id, r.pickup_location, r.drop_location, r.status, r.fare,
               u.first_name AS driver_name, u.phone AS driver_phone,
               v.plate_number, v.model, v.color
        FROM public.ride r
        LEFT JOIN public.driver d ON r.driver_id = d.driver_id
        LEFT JOIN public.app_user u ON d.user_id = u.user_id
        LEFT JOIN public.vehicle v ON d.driver_id = v.driver_id
        WHERE r.passenger_id = :passenger_id AND r.status IN ('requested', 'accepted')
        LIMIT 1
    ");
    $stmt->execute(['passenger_id' => $passenger_id]);
    $active_ride = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($active_ride) {
        echo json_encode(["status" => "found", "data" => $active_ride]);
    } else {
        echo json_encode(["status" => "none"]);
    }

} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
