<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['manager', 'admin'])) {
    echo json_encode(['success' => false, 'error' => 'Non autorisé']);
    exit();
}

$manager_id       = $_SESSION['user_id'];
$dossier_id       = intval($_POST['dossier_id'] ?? 0);
$date_consultation = $_POST['date_consultation'] ?? '';
$duree_minutes    = !empty($_POST['duree_minutes']) ? intval($_POST['duree_minutes']) : null;
$resultat         = $_POST['resultat'] ?? '';
$resume           = trim($_POST['resume'] ?? '');
$solutions        = trim($_POST['solutions'] ?? '');
$prochaine_etape  = trim($_POST['prochaine_etape'] ?? '');
$notes_internes   = trim($_POST['notes_internes'] ?? '');

if (!$dossier_id || !$resultat || !$resume || !$date_consultation) {
    echo json_encode(['success' => false, 'error' => 'Champs obligatoires manquants']);
    exit();
}

try {
    // 1. Insérer le rapport
    $stmt = $conn->prepare("
        INSERT INTO consultation_rapports 
        (dossier_id, manager_id, date_consultation, duree_minutes, resultat, resume, solutions, prochaine_etape, notes_internes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $dossier_id, $manager_id, $date_consultation, $duree_minutes,
        $resultat, $resume, $solutions, $prochaine_etape, $notes_internes
    ]);

    // 2. Mettre à jour le statut du dossier → 'termine'
    $stmt2 = $conn->prepare("UPDATE client_files SET status = 'termine' WHERE id = ? AND manager_id = ?");
    $stmt2->execute([$dossier_id, $manager_id]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}