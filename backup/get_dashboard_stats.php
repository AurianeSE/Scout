<?php
/* =============================================================
   get_dashboard_stats.php
   Retourne les stats du dashboard en JSON pour le refresh silencieux
   ============================================================= */
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

echo json_encode([
    'count_users'    => (int) $conn->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn(),
    'count_managers' => (int) $conn->query("SELECT COUNT(*) FROM users WHERE role = 'manager' AND status = 'active'")->fetchColumn(),
    'pending_count'  => (int) $conn->query("SELECT COUNT(*) FROM users WHERE role = 'manager' AND status = 'pending'")->fetchColumn(),
    'pending_rdv'    => (int) $conn->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'")->fetchColumn(),
]);