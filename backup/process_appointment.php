<?php
session_start();
require_once 'db_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Accès refusé']);
    exit();
}

$id           = $_POST['id']           ?? $_GET['id']           ?? null;
$status       = $_POST['status']       ?? $_GET['status']       ?? null;
$dossier_name = $_POST['dossier_name'] ?? $_GET['dossier_name'] ?? '';

if (!$id || !$status) {
    echo json_encode(['success' => false, 'error' => 'Paramètres manquants — id:'.$id.' status:'.$status]);
    exit();
}

try {
    // 1. Met à jour le statut du RDV
    $stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);

    // 2. Récupère les infos du RDV — CORRIGÉ sans username
    $appt = $conn->prepare("
        SELECT a.*, u.id as uid,
               CONCAT(u.first_name, ' ', u.last_name) AS full_name,
               u.email
        FROM appointments a
        JOIN users u ON a.user_id = u.id
        WHERE a.id = ?
    ");
    $appt->execute([$id]);
    $app = $appt->fetch(PDO::FETCH_ASSOC);

    if (!$app) {
        echo json_encode(['success' => false, 'error' => 'RDV introuvable']);
        exit();
    }

    // 3. Si accepté — crée le dossier
    if ($status === 'accepted') {
        $name = $dossier_name ?: ("Dossier " . $app['full_name']);

        $file = $conn->prepare("
            INSERT INTO client_files (appointment_id, title, created_at)
            VALUES (?, ?, NOW())
        ");
        $file->execute([$id, $name]);
    }

    // 4. Notifie le client
    $messages = [
        'accepted' => [
            'title'   => 'Rendez-vous Confirmé',
            'message' => "Votre rendez-vous du {$app['book_date']} a été validé. Notre équipe vous contactera prochainement."
        ],
        'refused' => [
            'title'   => 'Rendez-vous Refusé',
            'message' => "Votre demande de rendez-vous du {$app['book_date']} n'a pas été retenue."
        ]
    ];

    if (isset($messages[$status])) {
        $notifClient = $conn->prepare("
            INSERT INTO notifications (user_id, title, message, is_read)
            VALUES (?, ?, ?, 0)
        ");
        $notifClient->execute([
            $app['uid'],
            $messages[$status]['title'],
            $messages[$status]['message']
        ]);
    }

    echo json_encode(['success' => true, 'status' => $status]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}