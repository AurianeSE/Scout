<?php
/* =============================================================
   backup/submit_review.php
   Action AJAX : soumettre un avis client sur une consultation
   ============================================================= */
ini_set('display_errors', 0);
error_reporting(E_ALL);

/* Intercepter toute erreur fatale et la convertir en JSON */
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Erreur serveur : ' . $err['message']]);
    }
});

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) session_start();

/* ── Authentification ── */
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Session expirée. Reconnectez-vous.']);
    exit();
}

/* ── Chargement DB ── */
$db_path = __DIR__ . '/db_config.php';
if (!file_exists($db_path)) {
    echo json_encode(['success' => false, 'error' => 'db_config.php introuvable.']);
    exit();
}
require_once $db_path;

if (!isset($conn) || !($conn instanceof PDO)) {
    echo json_encode(['success' => false, 'error' => 'Connexion base de données indisponible.']);
    exit();
}

/* ── Validation des données ── */
$user_id        = (int)$_SESSION['user_id'];
$appointment_id = (int)($_POST['appointment_id'] ?? 0);
$rating         = (int)($_POST['rating']         ?? 0);
$comment        = trim($_POST['comment']          ?? '');

if (!$appointment_id) {
    echo json_encode(['success' => false, 'error' => 'Consultation invalide.']);
    exit();
}

if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'error' => 'Note invalide (1 à 5 étoiles requises).']);
    exit();
}

/* ── Vérifier que le RDV appartient bien à cet utilisateur ── */
try {
    $chk = $conn->prepare("
        SELECT id FROM appointments
        WHERE id = ? AND user_id = ?
        LIMIT 1
    ");
    $chk->execute([$appointment_id, $user_id]);
    if (!$chk->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Consultation introuvable.']);
        exit();
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Erreur DB : ' . $e->getMessage()]);
    exit();
}

/* ── Vérifier qu'un avis n'a pas déjà été soumis ── */
try {
    $dup = $conn->prepare("
        SELECT id FROM consultant_reviews
        WHERE appointment_id = ? AND user_id = ?
        LIMIT 1
    ");
    $dup->execute([$appointment_id, $user_id]);
    if ($dup->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Vous avez déjà évalué cette consultation.']);
        exit();
    }
} catch (PDOException $e) {
    /* Table consultant_reviews absente */
    $msg = $e->getMessage();
    if (stripos($msg, "doesn't exist") !== false || stripos($msg, "no such table") !== false) {
        echo json_encode(['success' => false, 'error' => "Table 'consultant_reviews' absente — exécutez le script SQL correspondant."]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Erreur DB : ' . $msg]);
    }
    exit();
}

/* ── Insertion de l'avis ── */
try {
    $ins = $conn->prepare("
        INSERT INTO consultant_reviews
            (appointment_id, user_id, rating, comment, created_at)
        VALUES
            (?, ?, ?, ?, NOW())
    ");
    $ins->execute([$appointment_id, $user_id, $rating, $comment ?: null]);

    echo json_encode(['success' => true, 'message' => 'Avis enregistré avec succès.']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Impossible d\'enregistrer l\'avis : ' . $e->getMessage()]);
}