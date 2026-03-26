<?php
/**
 * NS GROUP — Récupérer les détails d'une demande consultant
 */
require_once 'db_config.php';
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['error' => 'Non autorisé']); exit;
}
header('Content-Type: application/json');

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['error' => 'ID manquant']); exit; }

$stmt = $conn->prepare("SELECT * FROM consultant_requests WHERE id = ?");
$stmt->execute([$id]);
$req = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$req) { echo json_encode(['error' => 'Demande introuvable']); exit; }

echo json_encode($req);