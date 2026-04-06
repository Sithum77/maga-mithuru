<?php
// backend/api/admin_get_rides.php
session_start();
require_once __DIR__ . '/../config/db.php';
/** @var PDO $pdo */

header('Content-Type: application/json');

// Verify authenticated admin session
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit();
}

try {
    // Bind admin RLS context so all ride logs are visible
    set_db_rls_context($pdo, $_SESSION['user_id'], 'admin');

    // Fetch all rides with passenger and optional assigned driver names
    $stmt = $pdo->query("
        SELECT r.ride_id, r.pickup_location, r.drop_location, r.status, r.fare, r.requested_at,
               p_u.first_name AS passenger_name,
               COALESCE(d_u.first_name, 'N/A') AS driver_name
        FROM public.ride r
        JOIN public.passenger p ON r.passenger_id = p.passenger_id
        JOIN public.app_user p_u ON p.user_id = p_u.user_id
        LEFT JOIN public.driver d ON r.driver_id = d.driver_id
        LEFT JOIN public.app_user d_u ON d.user_id = d_u.user_id
        ORDER BY r.requested_at DESC
    ");
    $rides = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "data" => $rides
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database Query Failed: " . $e->getMessage()
    ]);
}
?>