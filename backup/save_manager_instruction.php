<?php
session_start();
require_once 'db_config.php';

if ($_SESSION['role'] === 'admin' && isset($_POST['manager_id']) && isset($_POST['text'])) {
    try {
        $stmt = $conn->prepare("INSERT INTO manager_instructions (manager_id, admin_id, instruction_text) VALUES (?, ?, ?)");
        $stmt->execute([
            $_POST['manager_id'], 
            $_SESSION['user_id'], 
            $_POST['text']
        ]);
        
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Accès refusé']);
}