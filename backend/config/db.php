<?php
// backend/config/db.php
$host = 'localhost';
$db   = 'MagaMithuru_db';
$user = 'magamithuru_app'; 
$pass = 'MagaMithuru@2026'; 
$port = '5432';

$dsn = "pgsql:host=$host;port=$port;dbname=$db;";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// Set PostgreSQL role and session user ID for Row-Level Security policies
function set_db_rls_context($pdo, $user_id, $user_type) {
    $role_name = $user_type . '_role';
    $pdo->exec("SET ROLE " . $role_name);

    // Store current user ID as a session setting readable by RLS policies
    $stmt = $pdo->prepare("SELECT set_config('app.current_user_id', :user_id, false)");
    $stmt->execute(['user_id' => $user_id]);
}
?>