<?php
session_start();
require_once 'db_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['rows' => []]);
    exit();
}

try {
    $rows = $conn->query("
        SELECT mi.is_received, 
               TIME_FORMAT(mi.received_at, '%H:%i') as received_at,
               u.username
        FROM manager_instructions mi
        JOIN users u ON mi.manager_id = u.id
        ORDER BY mi.created_at DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['rows' => $rows]);

} catch (PDOException $e) {
    echo json_encode(['rows' => [], 'error' => $e->getMessage()]);
}
?>