<?php
session_start();
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST" && $_SESSION['user_type'] === 'passenger') {
    $passenger_id = $_SESSION['user_id'];
    $pickup = $_POST['pickup_location'];
    $drop = $_POST['drop_location'];
    $vehicle = $_POST['vehicle_type'];

    try {
        set_db_rls_context($pdo, $_SESSION['user_id'], $_SESSION['user_type']);
        // Create pending ride via stored procedure
        $stmt = $pdo->prepare("CALL public.create_ride_request(?, ?, ?, ?)");
        $stmt->execute([$passenger_id, $pickup, $drop, $vehicle]);

        echo json_encode(['status' => 'success', 'message' => 'Ride requested successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access!']);
}
?>