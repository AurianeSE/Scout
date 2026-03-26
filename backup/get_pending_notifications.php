<?php
/**
 * NS GROUP — Liste des notifications (managers + RDV + consultants)
 */
require_once 'db_config.php';
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['total' => 0]); exit;
}
header('Content-Type: application/json');

// Managers en attente
$managers = $conn->query("
    SELECT id, first_name, last_name, email FROM users
    WHERE role = 'manager' AND status = 'pending' ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);
foreach ($managers as &$m) $m['full_name'] = $m['first_name'] . ' ' . $m['last_name'];
unset($m);

// RDV en attente
$appointments = $conn->query("
    SELECT a.id, a.need, a.book_date AS date, a.book_time AS time,
           CONCAT(u.first_name,' ',u.last_name) AS client_name
    FROM appointments a
    JOIN users u ON a.user_id = u.id
    WHERE a.status = 'pending' ORDER BY a.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Consultants en attente
$consultants = $conn->query("
    SELECT id, first_name, last_name, email, expertise, experience, created_at
    FROM consultant_requests WHERE status = 'pending' ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
foreach ($consultants as &$c) $c['full_name'] = $c['first_name'] . ' ' . $c['last_name'];
unset($c);

$total = count($managers) + count($appointments) + count($consultants);

echo json_encode([
    'total'        => $total,
    'managers'     => $managers,
    'appointments' => $appointments,
    'consultants'  => $consultants,
]);