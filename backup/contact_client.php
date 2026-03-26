<?php
/* =============================================================
   backup/contact_client.php
   ============================================================= */
ini_set('display_errors', 0);
error_reporting(E_ALL);

session_start();
require_once 'db_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['manager', 'admin'])) {
    echo json_encode(['success' => false, 'error' => 'Non autorise']);
    exit();
}

$manager_id   = $_SESSION['user_id'];
$dossier_id   = (int)($_POST['dossier_id']   ?? 0);
$format       = trim($_POST['format']         ?? '');
$meet_link    = trim($_POST['meet_link']      ?? '');
$message      = trim($_POST['message']        ?? '');
$client_email = trim($_POST['client_email']   ?? '');
$client_phone = trim($_POST['client_phone']   ?? '');
$client_name  = trim($_POST['client_name']    ?? '');
$book_date    = trim($_POST['book_date']      ?? '');
$book_time    = trim($_POST['book_time']      ?? '');
$company      = trim($_POST['company']        ?? '');

if (!$dossier_id || !$format) {
    echo json_encode(['success' => false, 'error' => 'Donnees manquantes.']);
    exit();
}

/* Verifier que le dossier appartient au manager */
$check = $conn->prepare("SELECT id, status FROM client_files WHERE id = ? AND manager_id = ?");
$check->execute([$dossier_id, $manager_id]);
$dossier_row = $check->fetch(PDO::FETCH_ASSOC);
if (!$dossier_row) {
    echo json_encode(['success' => false, 'error' => 'Dossier non autorise.']);
    exit();
}

/* Detecter les valeurs ENUM autorisees pour status */
$enumResult = $conn->query("SHOW COLUMNS FROM client_files WHERE Field = 'status'");
$enumCol    = $enumResult->fetch(PDO::FETCH_ASSOC);
preg_match_all("/'([^']+)'/", $enumCol['Type'] ?? '', $matches);
$allowedStatuses = $matches[1] ?? [];

$contactedStatus = $dossier_row['status'];
foreach (['contacte', 'contacted', 'en_cours', 'in_progress', 'assigned'] as $c) {
    if (in_array($c, $allowedStatuses)) {
        $contactedStatus = $c;
        break;
    }
}

try {
    $conn->beginTransaction();

    /* 1. Mettre a jour le dossier */
    $upd = $conn->prepare("
        UPDATE client_files
        SET contacted_at   = NOW(),
            contact_method = ?,
            meet_link      = ?,
            status         = ?
        WHERE id = ? AND manager_id = ?
    ");
    $upd->execute([$format, $meet_link ?: null, $contactedStatus, $dossier_id, $manager_id]);

    /* 2. Recuperer le user_id du client */
    $getUser = $conn->prepare("
        SELECT a.user_id AS uid
        FROM client_files cf
        JOIN appointments a ON cf.appointment_id = a.id
        WHERE cf.id = ?
        LIMIT 1
    ");
    $getUser->execute([$dossier_id]);
    $clientRow      = $getUser->fetch(PDO::FETCH_ASSOC);
    $client_user_id = $clientRow['uid'] ?? null;

    /* 3. Inserer la notification — SANS EMOJIS pour compatibilite charset */
    if ($client_user_id) {
        if ($format === 'online') {
            $notif_title   = 'Rendez-vous confirme - Visioconference';
            $notif_message = 'Votre consultation du ' . $book_date . ' a ' . $book_time
                           . ' a ete confirmee.'
                           . ($meet_link ? ' Lien Meet : ' . $meet_link : '');
        } else {
            $notif_title   = 'Rendez-vous confirme - Presentiel';
            $notif_message = 'Votre consultation du ' . $book_date . ' a ' . $book_time
                           . ' a ete confirmee. Lieu : Akpakpa Senade, Immeuble en face'
                           . ' du Pressing Ocean en laissant la station Orthogone.';
        }

        $notif = $conn->prepare("
            INSERT INTO notifications (user_id, title, message, is_read, created_at)
            VALUES (?, ?, ?, 0, NOW())
        ");
        $notif->execute([$client_user_id, $notif_title, $notif_message]);
    }

    $conn->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()]);
}