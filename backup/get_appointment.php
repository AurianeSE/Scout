<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['error' => 'Accès refusé']);
    exit();
}

$id = $_GET['id'] ?? null;
if (!$id) {
    echo json_encode(['error' => 'ID manquant']);
    exit();
}

try {
    $stmt = $conn->prepare("
        SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) AS client_name, u.email
        FROM appointments a
        JOIN users u ON a.user_id = u.id
        WHERE a.id = ?
    ");
    $stmt->execute([$id]);
    $app = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$app) {
        echo json_encode(['error' => 'RDV introuvable']);
        exit();
    }

    echo json_encode([
        'id'          => $app['id'],
        'client_name' => htmlspecialchars($app['client_name']),
        'email'       => htmlspecialchars($app['email']),
        'date'        => $app['book_date'],
        'time'        => $app['book_time'],
        'need'        => htmlspecialchars($app['need']),
        'description' => htmlspecialchars($app['description'] ?? ''),
        'format'      => $app['format'] === 'online' ? 'Visioconférence' : 'Présentiel',
        'phone'       => htmlspecialchars($app['phone'] ?? ''),
        'company'     => htmlspecialchars($app['company'] ?? ''),
        'is_paid'     => $app['is_free'] ? 'Gratuit (1ère séance offerte)' : ($app['is_paid'] ? 'Payé' : 'Non payé'),
    ]);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>