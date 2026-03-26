<?php
/**
 * NS GROUP — Compteur de notifications (managers + RDV + consultants)
 */
require_once 'db_config.php';
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['count' => 0]); exit;
}
header('Content-Type: application/json');

$managers     = $conn->query("SELECT COUNT(*) FROM users WHERE role='manager' AND status='pending'")->fetchColumn();
$appointments = $conn->query("SELECT COUNT(*) FROM appointments WHERE status='pending'")->fetchColumn();
$consultants  = $conn->query("SELECT COUNT(*) FROM consultant_requests WHERE status='pending'")->fetchColumn();

echo json_encode(['count' => (int)$managers + (int)$appointments + (int)$consultants]);