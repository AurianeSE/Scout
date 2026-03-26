<?php
session_start();
require_once 'db_config.php';

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'] ?? 0;

$stmt = $conn->prepare("
    SELECT COUNT(*) FROM notifications 
    WHERE user_id = ? AND is_read = 0
");
$stmt->execute([$user_id]);

echo json_encode(['unread_count' => (int)$stmt->fetchColumn()]);
?>