<?php
session_start();
require_once 'db_config.php';

header('Content-Type: application/json');

$id = (int)($_POST['id'] ?? 0);
if (!$id) { echo json_encode(['status' => 'error']); exit(); }

try {
    $stmt = $conn->prepare("
        UPDATE manager_instructions 
        SET is_received = 1, received_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$id]);
    echo json_encode(['status' => 'success']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
}
?>