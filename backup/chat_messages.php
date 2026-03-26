<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'manager'])) {
    echo json_encode(['messages' => []]);
    exit();
}

$manager_id = intval($_GET['manager_id'] ?? 0);
$admin_id   = $_SESSION['user_id'];
$count_only = isset($_GET['count_only']);

// Créer la table si elle n'existe pas
$conn->exec("
    CREATE TABLE IF NOT EXISTS chat_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        admin_id INT NOT NULL,
        manager_id INT NOT NULL,
        from_role ENUM('admin','manager') NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_conv (admin_id, manager_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

if ($count_only) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM chat_messages WHERE manager_id = ? ORDER BY created_at ASC");
    $stmt->execute([$manager_id]);
    echo json_encode(['count' => (int)$stmt->fetchColumn()]);
    exit();
}

$stmt = $conn->prepare("
    SELECT from_role, message, created_at 
    FROM chat_messages 
    WHERE manager_id = ?
    ORDER BY created_at ASC
    LIMIT 100
");
$stmt->execute([$manager_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$messages = array_map(function($row) {
    return [
        'from' => $row['from_role'],
        'text' => $row['message'],
        'time' => date('H:i', strtotime($row['created_at']))
    ];
}, $rows);

// Marquer comme lus
$conn->prepare("UPDATE chat_messages SET is_read=1 WHERE manager_id=? AND from_role='manager'")->execute([$manager_id]);

echo json_encode(['messages' => $messages]);