<?php
/* =============================================================
   backup/manager_report_action.php
   ============================================================= */
ini_set('display_errors', 0);
error_reporting(E_ALL);

register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Erreur fatale : ' . $err['message'] . ' L.' . $err['line']]);
    }
});

/* ── Session : même cookie que le reste du site ── */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

/* ── Auth ── */
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['manager', 'admin'])) {
    echo json_encode(['success' => false, 'error' => 'Session expirée. Reconnectez-vous.']);
    exit();
}

/* ── DB ── */
$db_path = __DIR__ . '/db_config.php';
if (!file_exists($db_path)) {
    echo json_encode(['success' => false, 'error' => 'db_config.php introuvable dans backup/.']);
    exit();
}
require_once $db_path;
if (!isset($conn) || !($conn instanceof PDO)) {
    echo json_encode(['success' => false, 'error' => 'Connexion BDD indisponible.']);
    exit();
}

/* ── Paramètres ── */
$action     = trim($_POST['action'] ?? $_GET['action'] ?? '');
$manager_id = (int)($_SESSION['user_id'] ?? 0);

/*
 * file_id peut arriver sous différentes formes selon l'encodage du body.
 * On tente $_POST['file_id'] puis $_GET['file_id'].
 */
$file_id = 0;
if (!empty($_POST['file_id'])) {
    $file_id = (int)$_POST['file_id'];
} elseif (!empty($_GET['file_id'])) {
    $file_id = (int)$_GET['file_id'];
}

/* ── Validations de base ── */
if (!$manager_id) {
    echo json_encode(['success' => false, 'error' => 'user_id absent de la session. Reconnectez-vous.']);
    exit();
}
if (!$file_id) {
    echo json_encode([
        'success' => false,
        'error'   => 'file_id invalide ou absent.',
        '_debug'  => ['post_keys' => array_keys($_POST), 'post_file_id' => $_POST['file_id'] ?? 'absent'],
    ]);
    exit();
}

/* =============================================================
   submit_report
   ============================================================= */
if ($action === 'submit_report') {

    $advancement  = max(0, min(100, (int)($_POST['advancement'] ?? 0)));
    $actions_done = trim($_POST['actions_done'] ?? '');
    $problems     = trim($_POST['problems']     ?? '');
    $next_steps   = trim($_POST['next_steps']   ?? '');

    /* Vérifier assignation (rôle manager uniquement) */
    if ($_SESSION['role'] === 'manager') {
        try {
            $chk = $conn->prepare("SELECT id FROM client_files WHERE id = ? AND manager_id = ?");
            $chk->execute([$file_id, $manager_id]);
            if (!$chk->fetch()) {
                echo json_encode(['success' => false, 'error' => 'Ce dossier ne vous est pas assigné.']);
                exit();
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => 'Erreur vérif. dossier : ' . $e->getMessage()]);
            exit();
        }
    }

    try {
        $existing = $conn->prepare("SELECT id FROM dossier_reports WHERE file_id = ? AND manager_id = ? LIMIT 1");
        $existing->execute([$file_id, $manager_id]);
        $row = $existing->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $conn->prepare("
                UPDATE dossier_reports
                SET advancement=?, actions_done=?, problems=?, next_steps=?
                WHERE id=?
            ")->execute([$advancement, $actions_done, $problems, $next_steps, $row['id']]);
        } else {
            $conn->prepare("
                INSERT INTO dossier_reports (file_id, manager_id, advancement, actions_done, problems, next_steps)
                VALUES (?,?,?,?,?,?)
            ")->execute([$file_id, $manager_id, $advancement, $actions_done, $problems, $next_steps]);
        }

        echo json_encode(['success' => true, 'advancement' => $advancement]);

    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (stripos($msg, "doesn't exist") !== false || stripos($msg, "no such table") !== false) {
            echo json_encode(['success' => false, 'error' => "Table 'dossier_reports' absente — exécutez dossier_reports.sql."]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Erreur BDD : ' . $msg]);
        }
    }
    exit();
}

/* =============================================================
   get_report
   ============================================================= */
if ($action === 'get_report') {
    try {
        $stmt = $conn->prepare("SELECT * FROM dossier_reports WHERE file_id=? AND manager_id=? ORDER BY updated_at DESC LIMIT 1");
        $stmt->execute([$file_id, $manager_id]);
        echo json_encode(['success' => true, 'report' => $stmt->fetch(PDO::FETCH_ASSOC) ?: null]);
    } catch (PDOException $e) {
        echo json_encode(['success' => true, 'report' => null]);
    }
    exit();
}

echo json_encode(['success' => false, 'error' => "Action inconnue : '{$action}'"]);