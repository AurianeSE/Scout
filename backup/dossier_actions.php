<?php
/* ════════════════════════════════════════════════════════════════
   backup/dossier_actions.php — NS GROUP
   ════════════════════════════════════════════════════════════════
   Actions disponibles (POST) :
     send_directive        — admin : envoyer une directive
     get_directives        — admin + manager : lister les directives
     mark_directives_read  — manager : marquer les directives comme lues
     assign_manager        — admin : assigner un consultant
     update_status         — admin : changer le statut du dossier
     save_notes            — admin : sauvegarder les notes internes
     send_message          — admin : envoyer un message chat
     send_message_manager  — manager : envoyer un message chat
     get_messages          — admin + manager : récupérer les nouveaux messages
   ════════════════════════════════════════════════════════════════ */

/* ─── Init ─── */
ini_set('display_errors', 0);
error_reporting(E_ALL);
session_start();
require_once __DIR__ . '/db_config.php';
header('Content-Type: application/json; charset=utf-8');

/* ─── Sécurité : admin ET manager autorisés ─── */
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'manager'])) {
    echo json_encode(['success' => false, 'error' => 'Accès refusé']);
    exit();
}

$action  = $_REQUEST['action'] ?? '';
$user_id = (int)($_SESSION['user_id'] ?? 0);
$role    = $_SESSION['role'];

if (empty($action)) {
    echo json_encode(['success' => false, 'error' => 'Action manquante']);
    exit();
}

/* ─── Dispatcher ─── */
try {

    /* ══════════════════════════════════════════════════════════
       LIRE LES DIRECTIVES (admin + manager)
       ══════════════════════════════════════════════════════════ */
    if ($action === 'get_directives') {
        $file_id = (int)($_GET['file_id'] ?? 0);
        if (!$file_id) {
            echo json_encode(['success' => false, 'error' => 'file_id manquant']);
            exit();
        }

        $stmt = $conn->prepare("
            SELECT id, instruction, created_at, is_received
            FROM directives
            WHERE file_id = ?
            ORDER BY created_at DESC
        ");
        $stmt->execute([$file_id]);
        echo json_encode(['success' => true, 'directives' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit();
    }


    /* ══════════════════════════════════════════════════════════
       ENVOYER UNE DIRECTIVE (admin uniquement)
       Retourne directive_id pour le tracking JS côté admin
       ══════════════════════════════════════════════════════════ */
    if ($action === 'send_directive') {
        if ($role !== 'admin') {
            echo json_encode(['success' => false, 'error' => 'Réservé admin']);
            exit();
        }

        $file_id = (int)($_POST['file_id'] ?? 0);
        $text    = trim($_POST['text'] ?? '');

        if (!$file_id || $text === '') {
            echo json_encode(['success' => false, 'error' => 'Données incomplètes']);
            exit();
        }

        $stmt = $conn->prepare("
            INSERT INTO directives (file_id, instruction, is_received, created_at)
            VALUES (?, ?, 0, NOW())
        ");
        $stmt->execute([$file_id, $text]);
        $new_id = (int)$conn->lastInsertId();

        echo json_encode(['success' => true, 'directive_id' => $new_id]);
        exit();
    }


    /* ══════════════════════════════════════════════════════════
       MARQUER LES DIRECTIVES COMME LUES (manager uniquement)
       Appelé automatiquement quand le manager ouvre le dossier.
       Le polling admin détecte le changement et affiche un toast.
       ══════════════════════════════════════════════════════════ */
    if ($action === 'mark_directives_read') {
        if ($role !== 'manager') {
            echo json_encode(['success' => false, 'error' => 'Réservé manager']);
            exit();
        }

        $file_id = (int)($_POST['file_id'] ?? 0);
        if (!$file_id) {
            echo json_encode(['success' => false, 'error' => 'file_id manquant']);
            exit();
        }

        // Vérifier que ce dossier appartient bien à ce manager
        $stmtCheck = $conn->prepare("SELECT id FROM client_files WHERE id = ? AND manager_id = ?");
        $stmtCheck->execute([$file_id, $user_id]);
        if (!$stmtCheck->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Accès refusé']);
            exit();
        }

        $stmt = $conn->prepare("
            UPDATE directives
            SET is_received = 1
            WHERE file_id = ? AND is_received = 0
        ");
        $stmt->execute([$file_id]);

        echo json_encode(['success' => true, 'marked' => $stmt->rowCount()]);
        exit();
    }


    /* ══════════════════════════════════════════════════════════
       ASSIGNER UN MANAGER (admin uniquement)
       ══════════════════════════════════════════════════════════ */
    if ($action === 'assign_manager') {
        if ($role !== 'admin') {
            echo json_encode(['success' => false, 'error' => 'Réservé admin']);
            exit();
        }

        $file_id    = (int)($_POST['file_id']    ?? 0);
        $manager_id = (int)($_POST['manager_id'] ?? 0);

        if (!$file_id || !$manager_id) {
            echo json_encode(['success' => false, 'error' => 'Paramètres manquants']);
            exit();
        }

        $conn->prepare("UPDATE client_files SET manager_id = ? WHERE id = ?")
             ->execute([$manager_id, $file_id]);

        $stmtM = $conn->prepare("
            SELECT CONCAT(first_name, ' ', last_name) AS full_name
            FROM users WHERE id = ?
        ");
        $stmtM->execute([$manager_id]);
        $manager_name = $stmtM->fetchColumn();

        if (!$manager_name) {
            echo json_encode(['success' => false, 'error' => 'Manager introuvable']);
            exit();
        }

        // Notification au manager
        $conn->prepare("
            INSERT INTO notifications (user_id, title, message, is_read, created_at)
            VALUES (?, 'Dossier assigné', 'Un dossier vous a été assigné. Connectez-vous pour le consulter.', 0, NOW())
        ")->execute([$manager_id]);

        echo json_encode(['success' => true, 'manager_name' => $manager_name]);
        exit();
    }


    /* ══════════════════════════════════════════════════════════
       CHANGER LE STATUT DU DOSSIER (admin uniquement)
       ══════════════════════════════════════════════════════════ */
    if ($action === 'update_status') {
        if ($role !== 'admin') {
            echo json_encode(['success' => false, 'error' => 'Réservé admin']);
            exit();
        }

        $file_id = (int)($_POST['file_id'] ?? 0);
        $status  = $_POST['status'] ?? '';
        $allowed = ['en_cours', 'termine', 'suspendu'];

        if (!$file_id || !in_array($status, $allowed)) {
            echo json_encode(['success' => false, 'error' => 'Valeur invalide']);
            exit();
        }

        $stmt = $conn->prepare("UPDATE client_files SET status = ? WHERE id = ?");
        echo json_encode(['success' => (bool)$stmt->execute([$status, $file_id])]);
        exit();
    }


    /* ══════════════════════════════════════════════════════════
       SAUVEGARDER LES NOTES INTERNES (admin uniquement)
       ══════════════════════════════════════════════════════════ */
    if ($action === 'save_notes') {
        if ($role !== 'admin') {
            echo json_encode(['success' => false, 'error' => 'Réservé admin']);
            exit();
        }

        $file_id = (int)($_POST['file_id'] ?? 0);
        $notes   = $_POST['notes'] ?? '';

        if (!$file_id) {
            echo json_encode(['success' => false, 'error' => 'file_id manquant']);
            exit();
        }

        $stmt = $conn->prepare("UPDATE client_files SET notes = ? WHERE id = ?");
        echo json_encode(['success' => (bool)$stmt->execute([$notes, $file_id])]);
        exit();
    }


    /* ══════════════════════════════════════════════════════════
       ENVOYER UN MESSAGE CHAT — admin
       ══════════════════════════════════════════════════════════ */
    if ($action === 'send_message') {
        if ($role !== 'admin') {
            echo json_encode(['success' => false, 'error' => 'Réservé admin']);
            exit();
        }

        $file_id = (int)($_POST['file_id'] ?? 0);
        $message = trim($_POST['message']  ?? '');

        if (!$file_id || $message === '') {
            echo json_encode(['success' => false, 'error' => 'Données incomplètes']);
            exit();
        }

        $conn->prepare("
            INSERT INTO dossier_messages (file_id, sender_id, message, created_at)
            VALUES (?, ?, ?, NOW())
        ")->execute([$file_id, $user_id, $message]);

        $new_id = (int)$conn->lastInsertId();

        $stmtU = $conn->prepare("
            SELECT CONCAT(first_name, ' ', last_name) AS full_name FROM users WHERE id = ?
        ");
        $stmtU->execute([$user_id]);
        $full_name = $stmtU->fetchColumn();

        echo json_encode([
            'success'    => true,
            'id'         => $new_id,
            'message'    => htmlspecialchars($message),
            'username'   => htmlspecialchars($full_name),
            'created_at' => date('d/m H:i'),
        ]);
        exit();
    }


    /* ══════════════════════════════════════════════════════════
       ENVOYER UN MESSAGE CHAT — manager
       ══════════════════════════════════════════════════════════ */
    if ($action === 'send_message_manager') {
        if ($role !== 'manager') {
            echo json_encode(['success' => false, 'error' => 'Réservé manager']);
            exit();
        }

        $file_id = (int)($_POST['file_id'] ?? 0);
        $message = trim($_POST['message']  ?? '');

        if (!$file_id || $message === '') {
            echo json_encode(['success' => false, 'error' => 'Données incomplètes']);
            exit();
        }

        // Vérifier que le dossier appartient à ce manager
        $stmtCheck = $conn->prepare("SELECT id FROM client_files WHERE id = ? AND manager_id = ?");
        $stmtCheck->execute([$file_id, $user_id]);
        if (!$stmtCheck->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Accès refusé']);
            exit();
        }

        $conn->prepare("
            INSERT INTO dossier_messages (file_id, sender_id, message, created_at)
            VALUES (?, ?, ?, NOW())
        ")->execute([$file_id, $user_id, $message]);

        $new_id = (int)$conn->lastInsertId();

        $stmtU = $conn->prepare("
            SELECT CONCAT(first_name, ' ', last_name) AS full_name FROM users WHERE id = ?
        ");
        $stmtU->execute([$user_id]);
        $full_name = $stmtU->fetchColumn();

        // Notifier tous les admins
        $admins    = $conn->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
        $notifStmt = $conn->prepare("
            INSERT INTO notifications (user_id, title, message, is_read, created_at)
            VALUES (?, 'Réponse manager', ?, 0, NOW())
        ");
        foreach ($admins as $admin_id) {
            $notifStmt->execute([
                $admin_id,
                "{$full_name} a répondu dans le chat du dossier #{$file_id}.",
            ]);
        }

        echo json_encode([
            'success'    => true,
            'id'         => $new_id,
            'message'    => htmlspecialchars($message),
            'username'   => htmlspecialchars($full_name),
            'created_at' => date('d/m H:i'),
        ]);
        exit();
    }


    /* ══════════════════════════════════════════════════════════
       RÉCUPÉRER LES NOUVEAUX MESSAGES (polling — admin + manager)
       ══════════════════════════════════════════════════════════ */
    if ($action === 'get_messages') {
        $file_id = (int)($_GET['file_id'] ?? 0);
        $last_id = (int)($_GET['last_id'] ?? 0);

        if (!$file_id) {
            echo json_encode(['success' => false, 'error' => 'file_id manquant']);
            exit();
        }

        // Manager : vérifier que le dossier lui appartient
        if ($role === 'manager') {
            $stmtCheck = $conn->prepare("SELECT id FROM client_files WHERE id = ? AND manager_id = ?");
            $stmtCheck->execute([$file_id, $user_id]);
            if (!$stmtCheck->fetch()) {
                echo json_encode(['success' => false, 'error' => 'Accès refusé']);
                exit();
            }
        }

        $stmt = $conn->prepare("
            SELECT
                dm.id, dm.sender_id, dm.message, dm.created_at,
                CONCAT(u.first_name, ' ', u.last_name) AS username,
                u.role
            FROM dossier_messages dm
            JOIN users u ON dm.sender_id = u.id
            WHERE dm.file_id = ? AND dm.id > ?
            ORDER BY dm.created_at ASC
        ");
        $stmt->execute([$file_id, $last_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['id']         = (int)$row['id'];
            $row['sender_id']  = (int)$row['sender_id'];
            $row['created_at'] = date('d/m H:i', strtotime($row['created_at']));
        }
        unset($row);

        echo json_encode(['success' => true, 'messages' => $rows]);
        exit();
    }


    /* ── Action inconnue ── */
    echo json_encode(['success' => false, 'error' => "Action inconnue : {$action}"]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}