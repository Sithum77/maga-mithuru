<?php
// backend/api/accept_ride.php
session_start();
require_once __DIR__ . '/../config/db.php';
/** @var PDO $pdo */

// Verify authenticated driver session
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'driver') {
    die("Access Denied: Unauthorized Action.");
}

// Validate POST ride_id payload
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['ride_id'])) {
    $ride_id = intval($_POST['ride_id']);
    $driver_user_id = $_SESSION['user_id'];

    try {
        // Claim ride atomically via stored procedure
        $stmt = $pdo->prepare("CALL public.accept_ride_request(:ride_id, :user_id)");
        $stmt->execute([
            'ride_id' => $ride_id,
            'user_id' => $driver_user_id
        ]);

        header("Location: /frontend/driver/dashboard.php");
        exit();

    } catch (PDOException $e) {
        echo "Error accepting ride: " . $e->getMessage();
    }
} else {
    header("Location: /frontend/driver/dashboard.php");
    exit();
}
?>
