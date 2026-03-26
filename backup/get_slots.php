<?php
session_start();
require_once 'db_config.php';
header('Content-Type: application/json');

// Créneaux disponibles (non bloqués, date future + 48h min)
$minDate = date('Y-m-d', strtotime('+2 days'));

$available = $conn->prepare("
    SELECT slot_date, slot_time, label
    FROM available_slots
    WHERE type = 'available'
      AND slot_date >= :min
    ORDER BY slot_date ASC, slot_time ASC
");
$available->execute([':min' => $minDate]);
$availableSlots = $available->fetchAll(PDO::FETCH_ASSOC);

// Journées entièrement bloquées
$blocked = $conn->prepare("
    SELECT slot_date, label
    FROM available_slots
    WHERE type = 'blocked'
      AND slot_date >= :min
");
$blocked->execute([':min' => $minDate]);
$blockedDays = $blocked->fetchAll(PDO::FETCH_ASSOC);

// RDV déjà pris (pour griser les créneaux)
$booked = $conn->query("
    SELECT book_date, book_time
    FROM appointments
    WHERE is_completed = 0
")->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'available' => $availableSlots,
    'blocked'   => $blockedDays,
    'booked'    => $booked
]);