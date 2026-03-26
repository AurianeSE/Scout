<?php
/* ════════════════════════════════════════════════════════════════
   backup/get_directives_status.php
   Retourne le statut is_received de toutes les directives
   d'un dossier donné.

   Utilisé par le polling JS côté admin pour détecter
   en temps réel quand le manager a lu une directive.

   GET  ?file_id=42
   → { "directives": [ { "id":1, "instruction":"...", "is_received":false }, … ] }
   ════════════════════════════════════════════════════════════════ */

ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

session_start();
require_once 'db_config.php';

// Garde : admin ou manager uniquement
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'manager'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Accès refusé']);
    exit();
}

$file_id = (int)($_GET['file_id'] ?? 0);
if (!$file_id) {
    http_response_code(400);
    echo json_encode(['error' => 'file_id manquant']);
    exit();
}

try {
    $stmt = $conn->prepare("
        SELECT id, instruction, is_received, created_at
        FROM directives
        WHERE file_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$file_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Normalise les types
    $directives = array_map(function($row) {
        return [
            'id'          => (int)$row['id'],
            'instruction' => $row['instruction'],
            'is_received' => (bool)$row['is_received'],
            'created_at'  => $row['created_at'],
        ];
    }, $rows);

    echo json_encode(['directives' => $directives]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur']);
}