<?php
/* =============================================================
   update_rdv_status.php
   Met à jour le statut d'un dossier client_files
   ============================================================= */
session_start();
require_once 'db_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['manager', 'admin'])) {
    echo json_encode(['status' => 'error', 'error' => 'Accès refusé']);
    exit();
}

$id            = (int)($_POST['id']     ?? 0);
$status_asked  = trim($_POST['status'] ?? '');

if (!$id || !$status_asked) {
    echo json_encode(['status' => 'error', 'error' => 'Paramètres manquants']);
    exit();
}

/* =============================================================
   RÉCUPÉRER LES VALEURS ENUM AUTORISÉES EN BASE
   ============================================================= */
function getEnumValues(PDO $conn, string $table, string $column): array {
    $row = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'")->fetch(PDO::FETCH_ASSOC);
    if (!$row) return [];
    preg_match_all("/'([^']+)'/", $row['Type'], $matches);
    return $matches[1];
}

$allowedStatuses = getEnumValues($conn, 'client_files', 'status');

/* =============================================================
   TABLE DE CORRESPONDANCE
   Permet d'envoyer 'contacted' ou 'done' depuis le JS
   et d'obtenir automatiquement la vraie valeur ENUM
   ============================================================= */
$aliases = [
    // ce que le JS envoie  =>  candidats dans l'ENUM (ordre de priorité)
    'contacted'   => ['contacted',   'en_cours',  'in_progress'],
    'in_progress' => ['in_progress', 'en_cours',  'contacted'],
    'done'        => ['done',        'termine',   'terminé',    'closed', 'completed'],
    'closed'      => ['closed',      'termine',   'terminé',    'done'],
    'cancelled'   => ['cancelled',   'annule',    'annulé',     'cancel'],
    'assigned'    => ['assigned',    'nouveau',   'en_cours'],
];

// Résoudre la vraie valeur ENUM
function resolveStatus(string $asked, array $aliases, array $allowed): ?string {
    // 1. La valeur demandée est directement dans l'ENUM → parfait
    if (in_array($asked, $allowed, true)) {
        return $asked;
    }
    // 2. On cherche via la table d'alias
    $candidates = $aliases[$asked] ?? [];
    foreach ($candidates as $candidate) {
        if (in_array($candidate, $allowed, true)) {
            return $candidate;
        }
    }
    return null; // aucune correspondance
}

$resolved_status = resolveStatus($status_asked, $aliases, $allowedStatuses);

if ($resolved_status === null) {
    echo json_encode([
        'status'  => 'error',
        'error'   => "Statut « {$status_asked} » non autorisé. Valeurs ENUM disponibles : " . implode(', ', $allowedStatuses)
    ]);
    exit();
}

/* =============================================================
   MISE À JOUR
   ============================================================= */
try {
    $stmt = $conn->prepare("UPDATE client_files SET status = ? WHERE id = ?");
    $stmt->execute([$resolved_status, $id]);

    echo json_encode([
        'status'          => 'success',
        'status_applied'  => $resolved_status   // retourné pour le JS si besoin
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
}