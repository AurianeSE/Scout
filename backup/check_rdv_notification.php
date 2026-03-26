<?php
/* =============================================================
   backup/check_rdv_notification.php
   Polling client : vérifie si un RDV vient d'être confirmé
   par le manager (contacted_at récent = moins de 10 minutes)
   ============================================================= */
ini_set('display_errors', 0);
session_start();
require_once 'db_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_token']) || !isset($_SESSION['user_id'])) {
    echo json_encode(['confirmed' => false]);
    exit();
}

$user_id = (int)$_SESSION['user_id'];

/* Cherche un dossier contacté dans les 10 dernières minutes
   pour ce client, qu'on n'a pas encore notifié côté session */
$stmt = $conn->prepare("
    SELECT
        cf.id AS dossier_id,
        cf.contacted_at,
        cf.contact_method,
        cf.meet_link,
        a.book_date,
        a.book_time,
        a.format,
        CONCAT(u.first_name, ' ', u.last_name) AS manager_name
    FROM client_files cf
    JOIN appointments a ON cf.appointment_id = a.id
    JOIN users u ON u.id = cf.manager_id
    WHERE a.user_id = ?
      AND cf.contacted_at IS NOT NULL
      AND cf.contacted_at >= NOW() - INTERVAL 10 MINUTE
    ORDER BY cf.contacted_at DESC
    LIMIT 1
");
$stmt->execute([$user_id]);
$result = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$result) {
    echo json_encode(['confirmed' => false]);
    exit();
}

/* Éviter de re-notifier la même confirmation
   On stocke le dernier dossier_id notifié en session */
$last_notified = $_SESSION['last_notified_dossier'] ?? null;
if ($last_notified == $result['dossier_id']) {
    echo json_encode(['confirmed' => false]);
    exit();
}

/* Marquer comme notifié */
$_SESSION['last_notified_dossier'] = $result['dossier_id'];

$date   = date('d/m/Y', strtotime($result['book_date']));
$heure  = substr($result['book_time'], 0, 5);
$format = $result['format'] === 'online' ? 'Visioconférence' : 'Présentiel';

echo json_encode([
    'confirmed'    => true,
    'manager_name' => $result['manager_name'],
    'date'         => $date,
    'heure'        => $heure,
    'format'       => $format,
    'meet_link'    => $result['meet_link'] ?? null,
]);