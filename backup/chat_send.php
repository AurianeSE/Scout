<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'manager'])) {
    echo json_encode(['success' => false]);
    exit();
}

$manager_id = intval($_POST['manager_id'] ?? 0);
$message    = trim($_POST['message'] ?? '');
$from       = $_POST['from'] ?? 'admin';

if (!$manager_id || !$message) {
    echo json_encode(['success' => false, 'error' => 'Données manquantes']);
    exit();
}

try {
    $stmt = $conn->prepare("
        INSERT INTO chat_messages (admin_id, manager_id, from_role, message)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$_SESSION['user_id'], $manager_id, $from, $message]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}