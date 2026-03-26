<?php
    session_start();
    require_once 'db_config.php';

    header('Content-Type: application/json');

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false]);
        exit();
    }

    $user_id = $_SESSION['user_id'];

    try {
        if ($_POST['all'] ?? false) {
            // Tout marquer comme lu
            $stmt = $conn->prepare("
                UPDATE notifications SET is_read = 1 
                WHERE user_id = ?
            ");
            $stmt->execute([$user_id]);
        } else {
            // Une seule
            $notif_id = (int)($_POST['id'] ?? 0);
            $stmt = $conn->prepare("
                UPDATE notifications SET is_read = 1 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$notif_id, $user_id]);
        }

        echo json_encode(['success' => true]);

    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
?>