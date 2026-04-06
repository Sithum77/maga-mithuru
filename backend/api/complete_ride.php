<?php
// backend/api/complete_ride.php
session_start();
require_once __DIR__ . '/../config/db.php';
/** @var PDO $pdo */

$isAjax = (
    (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
    (!empty($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
);

function send_complete_response($isAjax, $statusCode, $payload, $redirectUrl = '/frontend/driver/dashboard.php') {
    if ($isAjax) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($payload);
        exit();
    }
    if ($payload['status'] === 'success') {
        header("Location: " . $redirectUrl);
        exit();
    }
    http_response_code($statusCode);
    echo $payload['message'];
    exit();
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'driver') {
    send_complete_response($isAjax, 401, [
        'status' => 'error',
        'message' => 'Unauthorized: Driver session expired or another role is active. Please sign in as a driver.'
    ]);
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['ride_id'])) {
    $ride_id = intval($_POST['ride_id']);
    $pay_method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : 'cash';

    if ($ride_id <= 0) {
        send_complete_response($isAjax, 400, [
            'status' => 'error',
            'message' => 'Invalid ride ID.'
        ]);
    }

    if (!in_array($pay_method, ['cash', 'card'], true)) {
        send_complete_response($isAjax, 400, [
            'status' => 'error',
            'message' => 'Invalid payment method selected.'
        ]);
    }

    try {
        // Settle ride and payment atomically via stored procedure
        $stmt = $pdo->prepare("CALL public.complete_ride_and_payment(:ride_id, :pay_method)");
        $stmt->execute([
            'ride_id' => $ride_id,
            'pay_method' => $pay_method
        ]);

        send_complete_response($isAjax, 200, [
            'status' => 'success',
            'message' => 'Ride completed and payment recorded!',
            'redirect' => '/frontend/driver/dashboard.php'
        ]);
    } catch (PDOException $e) {
        send_complete_response($isAjax, 400, [
            'status' => 'error',
            'message' => 'Error completing ride: ' . $e->getMessage()
        ]);
    }
} else {
    send_complete_response($isAjax, 400, [
        'status' => 'error',
        'message' => 'Invalid request parameters.'
    ]);
}
?>
