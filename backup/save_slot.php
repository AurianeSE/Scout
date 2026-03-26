<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Non autorisé']); exit();
}

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

/* ── AJOUTER CRÉNEAU ── */
if ($action === 'add') {
    $date  = $_POST['slot_date'] ?? '';
    $time  = $_POST['slot_time']  ?: null;   // null = journée entière
    $type  = $_POST['type']  ?? 'available';
    $label = trim($_POST['label'] ?? '') ?: null;

    if (!$date) { echo json_encode(['success'=>false,'error'=>'Date requise']); exit(); }

    try {
        $stmt = $conn->prepare("
            INSERT INTO available_slots (slot_date, slot_time, type, label)
            VALUES (:date, :time, :type, :label)
            ON DUPLICATE KEY UPDATE type=:type, label=:label
        ");
        $stmt->execute([
            ':date'  => $date,
            ':time'  => $time,
            ':type'  => $type,
            ':label' => $label
        ]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit();
}

/* ── SUPPRIMER CRÉNEAU ── */
if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $conn->prepare("DELETE FROM available_slots WHERE id = ?")->execute([$id]);
    echo json_encode(['success' => true]);
    exit();
}

/* ── LISTER LES CRÉNEAUX (pour le calendrier admin) ── */
if ($action === 'list') {
    $rows = $conn->query("
        SELECT * FROM available_slots
        ORDER BY slot_date ASC, slot_time ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'slots' => $rows]);
    exit();
}

echo json_encode(['success' => false, 'error' => 'Action inconnue']);