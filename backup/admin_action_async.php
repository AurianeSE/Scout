<?php
session_start();
require_once 'db_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Accès refusé']);
    exit();
}

$id     = $_POST['id']     ?? null;
$status = $_POST['status'] ?? null;

if (!$id || !$status) {
    echo json_encode(['success' => false, 'error' => 'Paramètres manquants']);
    exit();
}

try {
    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);

    $notifs = [
        'active'    => [
            'title'   => 'Compte Approuvé',
            'message' => "Votre demande a été validée. Vous pouvez maintenant vous connecter en tant que manager."
        ],
        'rejected'  => [
            'title'   => 'Demande Refusée',
            'message' => "Votre demande d'accès en tant que manager n'a pas été retenue."
        ],
        'suspended' => [
            'title'   => 'Compte Suspendu',
            'message' => "Votre compte a été suspendu par l'administrateur."
        ]
    ];

    if (isset($notifs[$status])) {
        $notif = $conn->prepare("
            INSERT INTO notifications (user_id, title, message, is_read) 
            VALUES (?, ?, ?, 0)
        ");
        $notif->execute([$id, $notifs[$status]['title'], $notifs[$status]['message']]);
    }

    echo json_encode(['success' => true, 'status' => $status]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}