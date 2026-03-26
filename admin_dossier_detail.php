<?php
/* ╔══════════════════════════════════════════════════════════════════╗
   ║  admin_dossier_detail.php — NS GROUP                            ║
   ╠══════════════════════════════════════════════════════════════════╣
   ║  §PHP-1  Init, sécurité, constantes                             ║
   ║  §PHP-2  Notifications admin                                     ║
   ║  §PHP-3  Requêtes DB (dossier, managers, directives, rapport)   ║
   ║  §PHP-4  Helpers (labels, badges)                               ║
   ║  §HTML   Layout (sidebar, colonne gauche, colonne droite)       ║
   ║  §CSS    Styles inline                                           ║
   ║  §JS     Actions AJAX + polling directives lues                 ║
   ╚══════════════════════════════════════════════════════════════════╝ */

/* ════════════════════════════════════════════════════════════════════
   §PHP-1. INIT, SÉCURITÉ, CONSTANTES
   ════════════════════════════════════════════════════════════════════ */
ini_set('display_errors', 0);
error_reporting(E_ALL);
session_start();
require_once 'backup/db_config.php';

// Garde : admin uniquement
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$file_id  = (int)($_GET['id'] ?? 0);
if (!$file_id) { header('Location: admin_dossiers.php'); exit(); }

$admin_id = (int)($_SESSION['user_id'] ?? 0);


/* ════════════════════════════════════════════════════════════════════
   §PHP-2. NOTIFICATIONS ADMIN
   ════════════════════════════════════════════════════════════════════ */
$pending_managers = $conn->query("
    SELECT *, CONCAT(first_name,' ',last_name) AS full_name
    FROM users
    WHERE role = 'manager' AND status = 'pending'
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$pending_appointments = $conn->query("
    SELECT a.*, CONCAT(u.first_name,' ',u.last_name) AS client_name, u.email
    FROM appointments a
    JOIN users u ON a.user_id = u.id
    WHERE a.status = 'pending'
    ORDER BY a.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$total_notif = count($pending_managers) + count($pending_appointments);

// Directives de CE dossier encore non lues par le manager
$stmt_unread = $conn->prepare("
    SELECT COUNT(*) FROM directives
    WHERE file_id = ? AND is_received = 0
");
$stmt_unread->execute([$file_id]);
$unread_directives_count = (int)$stmt_unread->fetchColumn();


/* ════════════════════════════════════════════════════════════════════
   §PHP-3. REQUÊTES DB
   ════════════════════════════════════════════════════════════════════ */

/* ── 3-a. Dossier principal ── */
$stmt = $conn->prepare("
    SELECT
        cf.*,
        a.need, a.book_date, a.book_time, a.format,
        a.description   AS appt_description,
        a.phone, a.company, a.is_free, a.is_paid,
        a.status        AS appt_status,
        a.status_reason, a.cancelled_by,
        u_client.id                                           AS client_id,
        CONCAT(u_client.first_name,' ',u_client.last_name)   AS client_name,
        u_client.email                                        AS client_email,
        u_manager.id                                          AS manager_id,
        CONCAT(u_manager.first_name,' ',u_manager.last_name) AS manager_name,
        u_manager.email                                       AS manager_email
    FROM client_files cf
    JOIN  appointments a       ON cf.appointment_id = a.id
    JOIN  users u_client       ON a.user_id         = u_client.id
    LEFT JOIN users u_manager  ON cf.manager_id     = u_manager.id
    WHERE cf.id = ?
");
$stmt->execute([$file_id]);
$dossier = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$dossier) { header('Location: admin_dossiers.php'); exit(); }

/* ── 3-b. Managers actifs ── */
$managers = $conn->query("
    SELECT id, CONCAT(first_name,' ',last_name) AS full_name
    FROM users
    WHERE role = 'manager' AND status = 'active'
    ORDER BY first_name
")->fetchAll(PDO::FETCH_ASSOC);

/* ── 3-c. Directives du dossier ── */
$stmt_dir = $conn->prepare("
    SELECT id, instruction, created_at, is_received
    FROM directives
    WHERE file_id = ?
    ORDER BY created_at DESC
");
$stmt_dir->execute([$file_id]);
$directives = $stmt_dir->fetchAll(PDO::FETCH_ASSOC);

/* ── 3-d. Rapport du manager ── */
$report = null;
try {
    $stmt_report = $conn->prepare("
        SELECT dr.*, CONCAT(u.first_name,' ',u.last_name) AS manager_name
        FROM dossier_reports dr
        JOIN users u ON dr.manager_id = u.id
        WHERE dr.file_id = ?
        ORDER BY dr.updated_at DESC
        LIMIT 1
    ");
    $stmt_report->execute([$file_id]);
    $report = $stmt_report->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Exception $e) {
    $report = null;
}


/* ════════════════════════════════════════════════════════════════════
   §PHP-4. HELPERS & LABELS
   ════════════════════════════════════════════════════════════════════ */

/** Badge paiement HTML */
$paymentLabel = $dossier['is_free']
    ? '<span style="color:#00d1ff;"><i class="bi bi-gift-fill"></i> Gratuit (1ère séance)</span>'
    : ($dossier['is_paid']
        ? '<span style="color:#28a745;"><i class="bi bi-check-circle-fill"></i> Payé</span>'
        : '<span style="color:#ffc107;"><i class="bi bi-hourglass-split"></i> En attente</span>');

/** Badge statut RDV */
$apptBadge = [
    'accepted' => ['color' => '#28a745', 'label' => 'Confirmé'],
    'pending'  => ['color' => '#ffc107', 'label' => 'En attente'],
    'refused'  => ['color' => '#dc3545', 'label' => 'Refusé'],
][$dossier['appt_status']] ?? ['color' => '#888', 'label' => $dossier['appt_status']];

/** Config statuts dossier */
$dossierStatusConfig = [
    'en_cours' => ['label' => 'En cours',                  'color' => '#00d1ff', 'icon' => 'bi-arrow-repeat'],
    'termine'  => ['label' => 'Terminé',                   'color' => '#28a745', 'icon' => 'bi-check-circle-fill'],
    'suspendu' => ['label' => 'Suspendu',                  'color' => '#ff4444', 'icon' => 'bi-pause-circle-fill'],
    'contacte' => ['label' => 'Prise en charge confirmée', 'color' => '#ff5e14', 'icon' => 'bi-shield-check'],
];
$currentStatus = $dossierStatusConfig[$dossier['status']] ?? [
    'label' => ucfirst(str_replace('_', ' ', $dossier['status'])),
    'color' => '#888',
    'icon'  => 'bi-circle',
];

/** Retourne le HTML d'un badge directive selon is_received */
function directiveBadge(bool $read): string {
    return $read
        ? '<span style="background:rgba(40,167,69,.12);color:#28a745;font-size:.65rem;
            font-weight:700;padding:2px 8px;border-radius:20px;letter-spacing:.04em;">
            <i class="bi bi-check-all"></i> Lu</span>'
        : '<span style="background:rgba(255,193,7,.12);color:#ffc107;font-size:.65rem;
            font-weight:700;padding:2px 8px;border-radius:20px;letter-spacing:.04em;">
            <i class="bi bi-clock"></i> En attente</span>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dossier — <?= htmlspecialchars($dossier['title'] ?: 'Sans titre') ?> | NS GROUP Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style-dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
    /* ═══════════════════════════════════════════════════════════════
       §CSS-A. LAYOUT GÉNÉRAL
       ═══════════════════════════════════════════════════════════════ */
    .detail-layout {
        display: grid;
        grid-template-columns: 1fr 360px;
        gap: 24px;
        align-items: start;
    }
    @media (max-width: 1100px) {
        .detail-layout { grid-template-columns: 1fr; }
    }

    .page-back {
        display: inline-flex; align-items: center; gap: 7px;
        color: #666; font-size: .83rem; text-decoration: none;
        margin-bottom: 22px; transition: color .2s;
    }
    .page-back:hover { color: #ff5e14; }

    .page-title {
        font-size: 1.2rem; font-weight: 800; color: #fff;
        margin: 0 0 24px;
        display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
    }

    /* ═══════════════════════════════════════════════════════════════
       §CSS-B. CARDS GÉNÉRIQUES
       ═══════════════════════════════════════════════════════════════ */
    .section-card {
        background: #1a1a1a;
        border: 1px solid #222;
        border-radius: 20px;
        padding: 22px;
        margin-bottom: 20px;
    }
    .section-card:last-child { margin-bottom: 0; }

    .section-card h3 {
        font-size: .88rem; font-weight: 700;
        margin: 0 0 16px;
        display: flex; align-items: center; gap: 8px;
        color: #fff;
        padding-bottom: 12px;
        border-bottom: 1px solid #222;
    }

    /* ═══════════════════════════════════════════════════════════════
       §CSS-C. CONSULTATION HEADER
       ═══════════════════════════════════════════════════════════════ */
    .consultation-header {
        background: linear-gradient(135deg,rgba(255,94,20,.08),rgba(255,94,20,.02));
        border: 1px solid rgba(255,94,20,.15);
        border-radius: 14px; padding: 18px; margin-bottom: 16px;
        display: flex; justify-content: space-between;
        align-items: flex-start; flex-wrap: wrap; gap: 12px;
    }
    .consult-title { font-size: 1rem; font-weight: 800; color: #fff; margin: 0 0 4px; }
    .consult-sub   { font-size: .78rem; color: #666; }

    /* ═══════════════════════════════════════════════════════════════
       §CSS-D. INFO GRID & BLOCS TEXTE
       ═══════════════════════════════════════════════════════════════ */
    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }

    .info-item {
        background: rgba(255,255,255,.02);
        border: 1px solid rgba(255,255,255,.05);
        border-radius: 10px; padding: 12px;
    }
    .info-label {
        font-size: .65rem; color: #555;
        text-transform: uppercase; letter-spacing: .07em; margin-bottom: 4px;
    }
    .info-value { font-size: .85rem; font-weight: 600; color: #f0f0f0; }

    .need-block {
        background: rgba(0,0,0,.2);
        border: 1px solid rgba(255,255,255,.06);
        border-radius: 10px; padding: 14px; margin-top: 10px;
    }
    .need-block p { font-size: .85rem; color: #bbb; line-height: 1.65; margin: 6px 0 0; }

    /* ═══════════════════════════════════════════════════════════════
       §CSS-E. TIMELINE
       ═══════════════════════════════════════════════════════════════ */
    .timeline { position: relative; padding-left: 24px; }
    .timeline::before {
        content: ''; position: absolute;
        left: 7px; top: 0; bottom: 0;
        width: 2px; background: #222;
    }
    .tl-item { position: relative; margin-bottom: 18px; }
    .tl-item:last-child { margin-bottom: 0; }
    .tl-dot {
        position: absolute; left: -20px; top: 3px;
        width: 10px; height: 10px;
        border-radius: 50%; border: 2px solid #0b0b0b;
    }
    .tl-date { font-size: .68rem; color: #555; margin-bottom: 3px; }
    .tl-text { font-size: .83rem; color: #ccc; }
    .tl-badge {
        display: inline-block; font-size: .65rem; font-weight: 700;
        padding: 2px 8px; border-radius: 20px; margin-left: 6px;
        text-transform: uppercase; letter-spacing: .05em;
    }

    /* ═══════════════════════════════════════════════════════════════
       §CSS-F. RAPPORT MANAGER
       ═══════════════════════════════════════════════════════════════ */
    .report-wrap {
        background: rgba(124,58,237,.04);
        border: 1px solid rgba(124,58,237,.18);
        border-radius: 14px; padding: 18px;
    }
    .report-empty {
        text-align: center; padding: 28px 0;
        color: #555; font-size: .83rem;
    }
    .report-empty i { font-size: 2rem; display: block; margin-bottom: 10px; color: #2a2a2a; }

    .progress-wrap { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; }
    .progress-bar-bg {
        flex: 1; height: 8px;
        background: #222; border-radius: 20px; overflow: hidden;
    }
    .progress-bar-fill {
        height: 100%; border-radius: 20px;
        background: linear-gradient(90deg,#7c3aed,#a855f7);
        transition: width .6s ease;
    }
    .progress-pct {
        font-size: .85rem; font-weight: 800;
        color: #a855f7; min-width: 36px; text-align: right;
    }

    .report-field {
        background: rgba(0,0,0,.2);
        border: 1px solid rgba(255,255,255,.05);
        border-radius: 10px; padding: 12px 14px; margin-bottom: 8px;
    }
    .report-field:last-child { margin-bottom: 0; }
    .report-field-label {
        font-size: .65rem; color: #555;
        text-transform: uppercase; letter-spacing: .07em;
        margin-bottom: 6px;
        display: flex; align-items: center; gap: 6px;
    }
    .report-field-value  { font-size: .84rem; color: #ccc; line-height: 1.6; white-space: pre-wrap; }
    .report-field-empty  { color: #444; font-style: italic; font-size: .82rem; }
    .report-meta {
        font-size: .72rem; color: #555;
        margin-top: 14px; padding-top: 12px;
        border-top: 1px solid #222;
        display: flex; justify-content: space-between;
        align-items: center; flex-wrap: wrap; gap: 6px;
    }
    .report-badge {
        display: inline-flex; align-items: center; gap: 5px;
        font-size: .68rem; font-weight: 700;
        padding: 3px 10px; border-radius: 20px;
        text-transform: uppercase; letter-spacing: .05em;
    }
    .report-badge-new     { background: rgba(124,58,237,.12); color: #a855f7; border: 1px solid rgba(124,58,237,.25); }
    .report-badge-updated { background: rgba(0,209,255,.08);  color: #00d1ff; border: 1px solid rgba(0,209,255,.2);  }

    /* ═══════════════════════════════════════════════════════════════
       §CSS-G. DIRECTIVES
       ═══════════════════════════════════════════════════════════════ */
    .directive-item {
        background: rgba(0,209,255,.03);
        border: 1px solid rgba(0,209,255,.1);
        border-radius: 10px; padding: 12px 14px; margin-bottom: 8px;
        transition: border-color .3s, background .3s;
    }
    .directive-item:last-of-type { margin-bottom: 0; }
    /* Highlight visuel quand une directive vient d'être lue */
    .directive-item.just-read {
        border-color: rgba(40,167,69,.4);
        background: rgba(40,167,69,.05);
        animation: pulseRead .6s ease;
    }
    @keyframes pulseRead {
        0%   { box-shadow: 0 0 0 0 rgba(40,167,69,.4); }
        50%  { box-shadow: 0 0 0 6px rgba(40,167,69,.1); }
        100% { box-shadow: 0 0 0 0 rgba(40,167,69,.0); }
    }

    .directive-text { font-size: .84rem; color: #ddd; margin-bottom: 5px; }
    .directive-meta { font-size: .7rem; color: #555; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

    /* Badge compteur directives non lues (dans le h3) */
    .unread-badge {
        display: inline-flex; align-items: center; gap: 4px;
        background: rgba(255,193,7,.15); color: #ffc107;
        border: 1px solid rgba(255,193,7,.3);
        font-size: .68rem; font-weight: 700;
        padding: 2px 9px; border-radius: 20px;
        animation: badgePulse 2s infinite;
    }
    @keyframes badgePulse {
        0%, 100% { opacity: 1; }
        50%       { opacity: .65; }
    }
    .unread-badge.zero {
        background: rgba(40,167,69,.1); color: #28a745;
        border-color: rgba(40,167,69,.25);
        animation: none;
    }

    /* Toast "directive lue" */
    .directive-toast {
        position: fixed; bottom: 28px; right: 28px; z-index: 99999;
        max-width: 360px; width: calc(100% - 40px);
        background: #111;
        border: 1px solid rgba(40,167,69,.35); border-left: 4px solid #28a745;
        border-radius: 14px; padding: 16px 18px;
        display: flex; align-items: center; gap: 14px;
        box-shadow: 0 16px 48px rgba(0,0,0,.6);
        animation: toastSlideIn .35s cubic-bezier(.34,1.56,.64,1);
        color: #fff; font-size: .85rem;
    }
    .directive-toast.hiding { animation: toastSlideOut .3s ease forwards; }
    @keyframes toastSlideIn  { from{opacity:0;transform:translateX(60px)} to{opacity:1;transform:translateX(0)} }
    @keyframes toastSlideOut { to  {opacity:0;transform:translateX(60px)} }
    .directive-toast-icon {
        width: 38px; height: 38px; border-radius: 10px;
        background: rgba(40,167,69,.12); color: #28a745;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.1rem; flex-shrink: 0;
    }
    .directive-toast-title { font-weight: 800; margin-bottom: 2px; }
    .directive-toast-sub   { font-size: .75rem; color: #888; }

    /* ═══════════════════════════════════════════════════════════════
       §CSS-H. FORMULAIRES & BOUTONS
       ═══════════════════════════════════════════════════════════════ */
    .form-ctrl {
        width: 100%;
        background: rgba(0,0,0,.3); border: 1px solid #333;
        color: #ddd; padding: 10px 14px;
        border-radius: 10px; outline: none;
        font-family: inherit; font-size: .85rem;
        transition: border-color .2s; box-sizing: border-box;
    }
    .form-ctrl:focus { border-color: #ff5e14; }

    .notes-textarea {
        width: 100%; min-height: 90px;
        background: rgba(0,0,0,.3); border: 1px solid #333;
        color: #ddd; padding: 12px 14px;
        border-radius: 10px; outline: none;
        font-family: inherit; font-size: .85rem; resize: vertical;
        transition: border-color .2s; box-sizing: border-box;
    }
    .notes-textarea:focus { border-color: #ffc107; }

    .btn-block {
        width: 100%; padding: 11px;
        border-radius: 10px; border: none;
        font-weight: 700; font-family: inherit; font-size: .85rem;
        cursor: pointer;
        display: flex; align-items: center; justify-content: center; gap: 7px;
        transition: opacity .2s, transform .2s; margin-top: 10px;
    }
    .btn-block:hover:not(:disabled) { opacity: .88; transform: translateY(-1px); }
    .btn-block:disabled { opacity: .5; cursor: not-allowed; }
    .btn-orange { background: #ff5e14; color: #fff; }
    .btn-gold   { background: #ffc107; color: #0b0b0b; }

    .input-row { display: flex; gap: 8px; margin-top: 14px; }
    .btn-icon {
        padding: 10px 16px;
        background: #00d1ff; color: #0b0b0b;
        border: none; border-radius: 10px;
        cursor: pointer; font-size: .95rem;
        transition: opacity .2s; flex-shrink: 0;
    }
    .btn-icon:hover { opacity: .85; }

    /* ═══════════════════════════════════════════════════════════════
       §CSS-I. STATUT SELECTOR
       ═══════════════════════════════════════════════════════════════ */
    .status-selector { display: grid; grid-template-columns: repeat(3,1fr); gap: 10px; }
    .status-opt {
        display: flex; flex-direction: column; align-items: center;
        justify-content: center; gap: 6px;
        padding: 14px 10px; border-radius: 14px;
        border: 1.5px solid #2a2a2a;
        background: rgba(255,255,255,.02);
        color: #555; font-size: .78rem; font-weight: 600;
        cursor: pointer; transition: all .22s ease; font-family: inherit;
    }
    .status-opt i { font-size: 1.2rem; }
    .status-opt:hover {
        border-color: #444; background: rgba(255,255,255,.05);
        color: #bbb; transform: translateY(-1px);
    }
    .status-opt.active-en_cours { background:rgba(0,209,255,.08);  border-color:#00d1ff; color:#00d1ff; box-shadow:0 0 14px rgba(0,209,255,.12); }
    .status-opt.active-termine  { background:rgba(40,167,69,.08);  border-color:#28a745; color:#28a745; box-shadow:0 0 14px rgba(40,167,69,.12); }
    .status-opt.active-suspendu { background:rgba(255,68,68,.08);  border-color:#ff4444; color:#ff4444; box-shadow:0 0 14px rgba(255,68,68,.12); }

    /* ═══════════════════════════════════════════════════════════════
       §CSS-J. MANAGER CARD
       ═══════════════════════════════════════════════════════════════ */
    .manager-card {
        display: flex; align-items: center; gap: 14px;
        background: rgba(255,193,7,.05); border: 1px solid rgba(255,193,7,.2);
        border-radius: 12px; padding: 14px; margin-bottom: 12px;
    }
    .manager-avatar {
        width: 44px; height: 44px; border-radius: 50%;
        background: rgba(255,193,7,.15);
        display: flex; align-items: center; justify-content: center;
        font-size: 1.1rem; color: #ffc107; flex-shrink: 0;
    }
    .manager-info strong { color: #fff; font-size: .88rem; display: block; }
    .manager-info span   { color: #888; font-size: .75rem; }
    </style>
</head>
<body class="dashboard-body">

<!-- ════════════════════════════════════════════════════════════════
     SIDEBAR
     ════════════════════════════════════════════════════════════════ -->
<nav class="sidebar">
    <div class="sidebar-header">
        <img src="assets/img/logo_nsgroup.png" class="sidebar-logo" alt="NS GROUP">
    </div>
    <div class="sidebar-links">
        <a href="admin_dashboard.php"><i class="bi bi-speedometer2"></i> <span>Dashboard</span></a>
        <a href="admin_users.php"><i class="bi bi-people"></i> <span>Utilisateurs</span></a>
        <a href="admin_dossiers.php" class="active"><i class="bi bi-folder2-open"></i> <span>Dossiers</span></a>
        <div class="sidebar-separator"></div>
        <a href="logout.php" class="logout"><i class="bi bi-power"></i> <span>Déconnexion</span></a>
    </div>
</nav>


<!-- ════════════════════════════════════════════════════════════════
     MAIN CONTENT
     ════════════════════════════════════════════════════════════════ -->
<main class="main-content">

    <?php
    $GLOBALS['admin_pending_managers']     = $pending_managers;
    $GLOBALS['admin_pending_appointments'] = $pending_appointments;
    $GLOBALS['admin_total_notif']          = $total_notif;
    require_once 'header.php';
    ?>

    <!-- Navigation retour -->
    <a href="admin_dossiers.php" class="page-back">
        <i class="bi bi-arrow-left"></i> Retour aux dossiers
    </a>

    <!-- Titre + badge statut dossier -->
    <div class="page-title">
        <i class="bi bi-folder2-open" style="color:#ff5e14;"></i>
        <?= htmlspecialchars($dossier['title'] ?: 'Dossier sans titre') ?>
        <span style="margin-left:auto; display:inline-flex; align-items:center; gap:6px;
            background:<?= $currentStatus['color'] ?>18; color:<?= $currentStatus['color'] ?>;
            border:1px solid <?= $currentStatus['color'] ?>44;
            padding:5px 14px; border-radius:20px; font-size:.75rem; font-weight:700;">
            <i class="bi <?= $currentStatus['icon'] ?>"></i>
            <?= htmlspecialchars($currentStatus['label']) ?>
        </span>
    </div>

    <div class="detail-layout">

        <!-- ════════════════════════════════════════════════════════
             COLONNE GAUCHE
             ════════════════════════════════════════════════════════ -->
        <div>

            <!-- ──────────────────────────────────────────────────
                 §HTML-1. DÉTAILS DE LA CONSULTATION
                 ────────────────────────────────────────────────── -->
            <div class="section-card">
                <h3><i class="bi bi-calendar-check" style="color:#ff5e14;"></i> Détails de la consultation</h3>

                <div class="consultation-header">
                    <div>
                        <div class="consult-title">
                            <?= date('d/m/Y', strtotime($dossier['book_date'])) ?>
                            à <?= substr($dossier['book_time'], 0, 5) ?>
                        </div>
                        <div class="consult-sub">
                            <?= $dossier['format'] === 'online' ? '💻 Visioconférence' : '🏢 Présentiel' ?>
                            &nbsp;·&nbsp;
                            <?= htmlspecialchars($dossier['client_name']) ?>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <span style="background:<?= $apptBadge['color'] ?>22; color:<?= $apptBadge['color'] ?>;
                            padding:5px 12px; border-radius:20px; font-size:.75rem; font-weight:700;">
                            <?= $apptBadge['label'] ?>
                        </span>
                        <div style="margin-top:6px; font-size:.75rem; color:#666;">
                            Paiement : <?= $paymentLabel ?>
                        </div>
                    </div>
                </div>

                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Client</div>
                        <div class="info-value"><?= htmlspecialchars($dossier['client_name']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value" style="font-size:.78rem;"><?= htmlspecialchars($dossier['client_email']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Téléphone</div>
                        <div class="info-value"><?= htmlspecialchars($dossier['phone'] ?: '—') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Entreprise</div>
                        <div class="info-value"><?= htmlspecialchars($dossier['company'] ?: 'Particulier') ?></div>
                    </div>
                </div>

                <div class="need-block">
                    <div class="info-label">Besoin exprimé</div>
                    <p><?= htmlspecialchars($dossier['need']) ?></p>
                </div>

                <?php if (!empty($dossier['appt_description'])): ?>
                <div class="need-block">
                    <div class="info-label">Description complémentaire</div>
                    <p><?= htmlspecialchars($dossier['appt_description']) ?></p>
                </div>
                <?php endif; ?>

                <?php if (!empty($dossier['status_reason'])): ?>
                <div class="need-block" style="border-color:rgba(220,53,69,.2);background:rgba(220,53,69,.04);">
                    <div class="info-label" style="color:#dc3545;">Raison du statut</div>
                    <p><?= htmlspecialchars($dossier['status_reason']) ?></p>
                </div>
                <?php endif; ?>
            </div>


            <!-- ──────────────────────────────────────────────────
                 §HTML-2. TIMELINE
                 ────────────────────────────────────────────────── -->
            <div class="section-card">
                <h3><i class="bi bi-activity" style="color:#00d1ff;"></i> Suivi du dossier</h3>
                <div class="timeline">

                    <div class="tl-item">
                        <div class="tl-dot" style="background:#ff5e14;"></div>
                        <div class="tl-date"><?= date('d/m/Y à H:i', strtotime($dossier['created_at'])) ?></div>
                        <div class="tl-text">
                            Dossier créé — RDV du <strong><?= date('d/m/Y', strtotime($dossier['book_date'])) ?></strong>
                            <span class="tl-badge" style="background:rgba(255,94,20,.12);color:#ff5e14;">Ouverture</span>
                        </div>
                    </div>

                    <?php if (!empty($dossier['manager_name'])): ?>
                    <div class="tl-item">
                        <div class="tl-dot" style="background:#ffc107;"></div>
                        <div class="tl-date">Assignation</div>
                        <div class="tl-text">
                            Consultant <strong><?= htmlspecialchars($dossier['manager_name']) ?></strong> assigné
                            <span class="tl-badge" style="background:rgba(255,193,7,.12);color:#ffc107;">Manager</span>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="tl-item">
                        <div class="tl-dot" style="background:#ff4444;"></div>
                        <div class="tl-date">En attente</div>
                        <div class="tl-text" style="color:#ff4444;">
                            <i class="bi bi-exclamation-triangle"></i> Aucun consultant assigné
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php foreach (array_reverse($directives) as $dir): ?>
                    <div class="tl-item">
                        <div class="tl-dot" style="background:#00d1ff;"></div>
                        <div class="tl-date"><?= date('d/m/Y à H:i', strtotime($dir['created_at'])) ?></div>
                        <div class="tl-text">
                            Directive :
                            <em>"<?= htmlspecialchars(mb_substr($dir['instruction'], 0, 60)) ?><?= mb_strlen($dir['instruction']) > 60 ? '…' : '' ?>"</em>
                            <?= directiveBadge((bool)$dir['is_received']) ?>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <?php if ($report): ?>
                    <div class="tl-item">
                        <div class="tl-dot" style="background:#a855f7;"></div>
                        <div class="tl-date"><?= date('d/m/Y à H:i', strtotime($report['updated_at'])) ?></div>
                        <div class="tl-text">
                            Rapport mis à jour —
                            avancement <strong style="color:#a855f7;"><?= (int)$report['advancement'] ?>%</strong>
                            <span class="tl-badge" style="background:rgba(168,85,247,.12);color:#a855f7;">Rapport</span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="tl-item">
                        <div class="tl-dot" style="background:<?= $currentStatus['color'] ?>;"></div>
                        <div class="tl-date">Statut actuel</div>
                        <div class="tl-text">Dossier <strong><?= htmlspecialchars($currentStatus['label']) ?></strong></div>
                    </div>

                </div>
            </div>


            <!-- ──────────────────────────────────────────────────
                 §HTML-3. RAPPORT DU MANAGER
                 ────────────────────────────────────────────────── -->
            <div class="section-card">
                <h3>
                    <i class="bi bi-file-earmark-bar-graph-fill" style="color:#a855f7;"></i>
                    Rapport du manager
                    <?php if ($report): ?>
                        <?php $isNew = ($report['created_at'] === $report['updated_at']); ?>
                        <span class="report-badge <?= $isNew ? 'report-badge-new' : 'report-badge-updated' ?>" style="margin-left:auto;">
                            <i class="bi bi-<?= $isNew ? 'plus-circle' : 'arrow-repeat' ?>"></i>
                            <?= $isNew ? 'Nouveau' : 'Mis à jour' ?>
                        </span>
                    <?php endif; ?>
                </h3>

                <?php if (!$report): ?>
                    <div class="report-empty">
                        <i class="bi bi-file-earmark-x"></i>
                        Aucun rapport soumis par le manager pour ce dossier.
                        <?php if (empty($dossier['manager_id'])): ?>
                        <br><span style="color:#444;font-size:.78rem;margin-top:6px;display:block;">
                            Assignez d'abord un consultant.
                        </span>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="report-wrap">
                        <div style="margin-bottom:14px;">
                            <div class="report-field-label" style="margin-bottom:8px;">
                                <i class="bi bi-speedometer2" style="color:#a855f7;"></i> Avancement global
                            </div>
                            <div class="progress-wrap">
                                <div class="progress-bar-bg">
                                    <div class="progress-bar-fill" style="width:<?= (int)$report['advancement'] ?>%;"></div>
                                </div>
                                <span class="progress-pct"><?= (int)$report['advancement'] ?>%</span>
                            </div>
                        </div>

                        <div class="report-field">
                            <div class="report-field-label">
                                <i class="bi bi-check2-circle" style="color:#28a745;"></i> Actions réalisées
                            </div>
                            <?php if (!empty($report['actions_done'])): ?>
                                <div class="report-field-value"><?= htmlspecialchars($report['actions_done']) ?></div>
                            <?php else: ?>
                                <div class="report-field-empty">Non renseigné</div>
                            <?php endif; ?>
                        </div>

                        <div class="report-field">
                            <div class="report-field-label">
                                <i class="bi bi-exclamation-triangle-fill" style="color:#ffc107;"></i> Problèmes rencontrés
                            </div>
                            <?php if (!empty($report['problems'])): ?>
                                <div class="report-field-value"><?= htmlspecialchars($report['problems']) ?></div>
                            <?php else: ?>
                                <div class="report-field-empty">Aucun problème signalé</div>
                            <?php endif; ?>
                        </div>

                        <div class="report-field">
                            <div class="report-field-label">
                                <i class="bi bi-arrow-right-circle-fill" style="color:#00d1ff;"></i> Prochaines étapes
                            </div>
                            <?php if (!empty($report['next_steps'])): ?>
                                <div class="report-field-value"><?= htmlspecialchars($report['next_steps']) ?></div>
                            <?php else: ?>
                                <div class="report-field-empty">Non renseigné</div>
                            <?php endif; ?>
                        </div>

                        <div class="report-meta">
                            <span>
                                <i class="bi bi-person-badge" style="color:#ffc107;margin-right:4px;"></i>
                                Soumis par <strong style="color:#ddd;"><?= htmlspecialchars($report['manager_name']) ?></strong>
                            </span>
                            <span>Mis à jour le <?= date('d/m/Y à H:i', strtotime($report['updated_at'])) ?></span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>


            <!-- ──────────────────────────────────────────────────
                 §HTML-4. DIRECTIVES AU CONSULTANT
                 ────────────────────────────────────────────────── -->
            <div class="section-card">
                <h3>
                    <i class="bi bi-megaphone-fill" style="color:#00d1ff;"></i>
                    Directives au consultant

                    <!-- Badge compteur non-lues — mis à jour par le polling JS -->
                    <span id="unread-badge"
                          class="unread-badge <?= $unread_directives_count === 0 ? 'zero' : '' ?>"
                          style="margin-left:8px;<?= $unread_directives_count === 0 ? 'display:none;' : '' ?>">
                        <i class="bi bi-eye-slash-fill"></i>
                        <span id="unread-count"><?= $unread_directives_count ?></span> non lue<?= $unread_directives_count > 1 ? 's' : '' ?>
                    </span>

                    <span style="margin-left:auto;font-size:.72rem;color:#555;font-weight:400;">
                        <span id="total-directives-count"><?= count($directives) ?></span>
                        directive<?= count($directives) > 1 ? 's' : '' ?>
                    </span>
                </h3>

                <div id="directives-list">
                    <?php if (empty($directives)): ?>
                        <p style="color:#555;font-size:.83rem;text-align:center;padding:16px 0;" id="no-directive-msg">
                            Aucune directive envoyée pour ce dossier.
                        </p>
                    <?php else: ?>
                        <?php foreach ($directives as $dir): ?>
                        <div class="directive-item" data-directive-id="<?= (int)$dir['id'] ?>">
                            <div class="directive-text"><?= htmlspecialchars($dir['instruction']) ?></div>
                            <div class="directive-meta">
                                <span><?= date('d/m/Y à H:i', strtotime($dir['created_at'])) ?></span>
                                <span class="directive-status-badge">
                                    <?= directiveBadge((bool)$dir['is_received']) ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="input-row">
                    <input type="text" id="directiveInput" class="form-ctrl"
                           placeholder="Nouvelle directive pour le consultant…"
                           onkeydown="if(event.key==='Enter') sendDirective()">
                    <button class="btn-icon" onclick="sendDirective()" title="Envoyer la directive">
                        <i class="bi bi-send-fill"></i>
                    </button>
                </div>
            </div>


            <!-- ──────────────────────────────────────────────────
                 §HTML-5. NOTES INTERNES ADMIN
                 ────────────────────────────────────────────────── -->
            <div class="section-card">
                <h3><i class="bi bi-journal-text" style="color:#ffc107;"></i> Notes internes admin</h3>
                <textarea class="notes-textarea" id="notesArea"
                          placeholder="Vos notes privées (non visibles par le manager)…"><?= htmlspecialchars($dossier['notes'] ?? '') ?></textarea>
                <button onclick="saveNotes()" class="btn-block btn-gold">
                    <i class="bi bi-floppy"></i> Sauvegarder les notes
                </button>
            </div>

        </div><!-- /colonne gauche -->


        <!-- ════════════════════════════════════════════════════════
             COLONNE DROITE
             ════════════════════════════════════════════════════════ -->
        <div>

            <!-- ──────────────────────────────────────────────────
                 §HTML-6. CONSULTANT ASSIGNÉ
                 ────────────────────────────────────────────────── -->
            <div class="section-card">
                <h3><i class="bi bi-person-badge" style="color:#ffc107;"></i> Consultant</h3>

                <?php if (!empty($dossier['manager_name'])): ?>
                <div class="manager-card">
                    <div class="manager-avatar"><i class="bi bi-person-badge-fill"></i></div>
                    <div class="manager-info">
                        <strong><?= htmlspecialchars($dossier['manager_name']) ?></strong>
                        <span><?= htmlspecialchars($dossier['manager_email']) ?></span>
                    </div>
                </div>
                <p style="color:#666;font-size:.78rem;margin-bottom:10px;">Changer de consultant :</p>
                <?php else: ?>
                <div style="background:rgba(255,68,68,.05);border:1px solid rgba(255,68,68,.2);
                    border-radius:10px;padding:12px;margin-bottom:12px;font-size:.83rem;color:#ff4444;">
                    <i class="bi bi-exclamation-triangle"></i> Aucun consultant assigné.
                </div>
                <?php endif; ?>

                <select id="managerSelect" class="form-ctrl">
                    <option value="">— Choisir un consultant —</option>
                    <?php foreach ($managers as $m): ?>
                    <option value="<?= (int)$m['id'] ?>" <?= $dossier['manager_id'] == $m['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($m['full_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>

                <button onclick="assignManager()" class="btn-block btn-orange">
                    <i class="bi bi-person-check"></i>
                    <?= !empty($dossier['manager_id']) ? 'Changer le consultant' : 'Assigner un consultant' ?>
                </button>
            </div>


            <!-- ──────────────────────────────────────────────────
                 §HTML-7. STATUT DU DOSSIER
                 ────────────────────────────────────────────────── -->
            <div class="section-card">
                <h3><i class="bi bi-toggles" style="color:#ff5e14;"></i> Statut du dossier</h3>
                <div class="status-selector">
                    <?php
                    $statusOpts = [
                        'en_cours' => ['En cours', 'bi-arrow-repeat'],
                        'termine'  => ['Terminé',  'bi-check-circle-fill'],
                        'suspendu' => ['Suspendu', 'bi-pause-circle-fill'],
                    ];
                    foreach ($statusOpts as $val => [$lbl, $ico]):
                    ?>
                    <button class="status-opt <?= $dossier['status'] === $val ? "active-{$val}" : '' ?>"
                            onclick="updateStatus('<?= $val ?>', this)">
                        <i class="bi <?= $ico ?>"></i>
                        <?= $lbl ?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>


            <!-- ──────────────────────────────────────────────────
                 §HTML-8. PAIEMENT
                 ────────────────────────────────────────────────── -->
            <div class="section-card">
                <h3><i class="bi bi-credit-card" style="color:#28a745;"></i> Paiement</h3>
                <div class="info-item" style="margin-bottom:8px;">
                    <div class="info-label">Statut</div>
                    <div class="info-value"><?= $paymentLabel ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Type de séance</div>
                    <div class="info-value">
                        <?php if ($dossier['is_free']): ?>
                            <span style="color:#00d1ff;"><i class="bi bi-gift"></i> 1ère séance offerte</span>
                        <?php else: ?>
                            <span style="color:#ffc107;"><i class="bi bi-credit-card"></i> Séance standard</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div><!-- /colonne droite -->

    </div><!-- /detail-layout -->
</main>


<!-- ════════════════════════════════════════════════════════════════
     §JS — SCRIPTS
     ════════════════════════════════════════════════════════════════ -->
<script>
/* ─────────────────────────────────────────────────────────────────
   §JS-0. CONSTANTES
   ───────────────────────────────────────────────────────────────── */
const FILE_ID  = <?= $file_id ?>;
const ADMIN_ID = <?= $admin_id ?>;

// État des directives connu côté client (id → is_received)
// Permet de détecter les nouvelles lectures sans rechargement
const directiveState = {
    <?php foreach ($directives as $dir): ?>
    <?= (int)$dir['id'] ?>: <?= $dir['is_received'] ? 'true' : 'false' ?>,
    <?php endforeach; ?>
};


/* ─────────────────────────────────────────────────────────────────
   §JS-1. UTILITAIRES
   ───────────────────────────────────────────────────────────────── */

/** Toast bas-droit */
function showDirectiveToast(msg, sub) {
    var old = document.querySelector('.directive-toast');
    if (old) old.remove();

    var toast = document.createElement('div');
    toast.className = 'directive-toast';
    toast.innerHTML =
        '<div class="directive-toast-icon"><i class="bi bi-check-all"></i></div>'
        + '<div>'
        +   '<div class="directive-toast-title">' + msg + '</div>'
        +   '<div class="directive-toast-sub">' + sub + '</div>'
        + '</div>';
    document.body.appendChild(toast);

    setTimeout(function() {
        toast.classList.add('hiding');
        setTimeout(function() { toast.remove(); }, 300);
    }, 4000);
}

/** Met à jour le badge "N non lue(s)" dans le h3 des directives */
function refreshUnreadBadge(count) {
    var badge      = document.getElementById('unread-badge');
    var countSpan  = document.getElementById('unread-count');
    if (!badge || !countSpan) return;

    countSpan.textContent = count;

    if (count === 0) {
        badge.style.display = 'none';
    } else {
        badge.style.display = '';
        badge.classList.remove('zero');
        badge.querySelector('i').className = 'bi bi-eye-slash-fill';
    }
}

/** Met à jour visuellement le badge d'une directive dans la liste */
function markDirectiveAsRead(directiveId) {
    var item = document.querySelector('.directive-item[data-directive-id="' + directiveId + '"]');
    if (!item) return;

    var badgeSpan = item.querySelector('.directive-status-badge');
    if (badgeSpan) {
        badgeSpan.innerHTML =
            '<span style="background:rgba(40,167,69,.12);color:#28a745;font-size:.65rem;'
            + 'font-weight:700;padding:2px 8px;border-radius:20px;letter-spacing:.04em;">'
            + '<i class="bi bi-check-all"></i> Lu</span>';
    }
    item.classList.add('just-read');
    setTimeout(function() { item.classList.remove('just-read'); }, 2000);
}


/* ─────────────────────────────────────────────────────────────────
   §JS-2. POLLING — Détection directives lues par le manager
   Toutes les 8s, on interroge l'endpoint qui renvoie les ids + statuts
   des directives de ce dossier. Si un statut passe à "lu", on met
   à jour le DOM en temps réel et on affiche un toast.
   ───────────────────────────────────────────────────────────────── */
function pollDirectivesStatus() {
    fetch('backup/get_directives_status.php?file_id=' + FILE_ID)
        .then(function(r) { return r.text(); })
        .then(function(text) {
            var data;
            try { data = JSON.parse(text); } catch(e) { return; }
            if (!data.directives) return;

            var newlyRead = [];
            var unreadCount = 0;

            data.directives.forEach(function(dir) {
                var wasRead = directiveState[dir.id];

                // Directive nouvellement lue
                if (!wasRead && dir.is_received) {
                    directiveState[dir.id] = true;
                    markDirectiveAsRead(dir.id);
                    newlyRead.push(dir);
                }

                if (!dir.is_received) unreadCount++;
            });

            // Toast pour les nouvelles lectures
            if (newlyRead.length === 1) {
                showDirectiveToast(
                    '✅ Directive lue par le manager',
                    '"' + newlyRead[0].instruction.substring(0, 55)
                        + (newlyRead[0].instruction.length > 55 ? '…' : '') + '"'
                );
            } else if (newlyRead.length > 1) {
                showDirectiveToast(
                    '✅ ' + newlyRead.length + ' directives lues par le manager',
                    'Toutes les nouvelles directives ont été consultées.'
                );
            }

            refreshUnreadBadge(unreadCount);
        })
        .catch(function() { /* endpoint absent → silence */ });
}

setInterval(pollDirectivesStatus, 8000);


/* ─────────────────────────────────────────────────────────────────
   §JS-3. ACTIONS AJAX — Assigner manager
   ───────────────────────────────────────────────────────────────── */
function assignManager() {
    var managerId = document.getElementById('managerSelect').value;
    if (!managerId) {
        Swal.fire({
            icon: 'warning', title: 'Sélectionnez un consultant',
            background: '#1a1a1a', color: '#fff'
        });
        return;
    }

    fetch('backup/dossier_actions.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body:    'action=assign_manager&file_id=' + FILE_ID + '&manager_id=' + managerId,
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            Swal.fire({
                icon: 'success', title: 'Consultant assigné !',
                text: data.manager_name + ' est maintenant responsable de ce dossier.',
                background: '#1a1a1a', color: '#fff',
                timer: 2000, showConfirmButton: false,
            });
            setTimeout(function() { location.reload(); }, 2100);
        } else {
            Swal.fire({ icon: 'error', title: 'Erreur', text: data.error, background: '#1a1a1a', color: '#fff' });
        }
    });
}


/* ─────────────────────────────────────────────────────────────────
   §JS-4. ACTIONS AJAX — Changer le statut du dossier
   ───────────────────────────────────────────────────────────────── */
function updateStatus(newStatus, btn) {
    // Feedback visuel immédiat
    document.querySelectorAll('.status-opt').forEach(function(b) {
        b.className = 'status-opt';
    });
    btn.classList.add('active-' + newStatus);

    fetch('backup/dossier_actions.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body:    'action=update_status&file_id=' + FILE_ID + '&status=' + newStatus,
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            Swal.fire({
                toast: true, position: 'top-end', icon: 'success',
                title: 'Statut mis à jour',
                showConfirmButton: false, timer: 1600,
                background: '#1a1a1a', color: '#fff',
            });
        } else {
            Swal.fire({ icon: 'error', title: 'Erreur', text: data.error, background: '#1a1a1a', color: '#fff' });
        }
    });
}


/* ─────────────────────────────────────────────────────────────────
   §JS-5. ACTIONS AJAX — Envoyer une directive
   ───────────────────────────────────────────────────────────────── */
function sendDirective() {
    var input = document.getElementById('directiveInput');
    var text  = input.value.trim();
    if (!text) return;

    var btn = input.nextElementSibling;
    btn.disabled = true;

    fetch('backup/dossier_actions.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body:    'action=send_directive&file_id=' + FILE_ID + '&text=' + encodeURIComponent(text),
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        btn.disabled = false;
        if (data.success) {
            input.value = '';

            // Injection immédiate dans le DOM (pas de reload)
            var noMsg = document.getElementById('no-directive-msg');
            if (noMsg) noMsg.remove();

            var list = document.getElementById('directives-list');
            var id   = data.directive_id || 0;

            var item = document.createElement('div');
            item.className = 'directive-item';
            item.dataset.directiveId = id;
            item.innerHTML =
                '<div class="directive-text">' + escHtml(text) + '</div>'
                + '<div class="directive-meta">'
                +   '<span>À l\'instant</span>'
                +   '<span class="directive-status-badge">'
                +     '<span style="background:rgba(255,193,7,.12);color:#ffc107;font-size:.65rem;'
                +     'font-weight:700;padding:2px 8px;border-radius:20px;letter-spacing:.04em;">'
                +     '<i class="bi bi-clock"></i> En attente</span>'
                +   '</span>'
                + '</div>';
            list.insertBefore(item, list.firstChild);

            // Maj état local
            if (id) directiveState[id] = false;

            // Maj badge non-lues
            var currentUnread = Object.values(directiveState).filter(function(v) { return !v; }).length;
            refreshUnreadBadge(currentUnread);

            Swal.fire({
                toast: true, position: 'top-end', icon: 'success',
                title: 'Directive envoyée',
                showConfirmButton: false, timer: 1500,
                background: '#1a1a1a', color: '#fff',
            });
        } else {
            Swal.fire({ icon: 'error', title: 'Erreur', text: data.error, background: '#1a1a1a', color: '#fff' });
        }
    })
    .catch(function() {
        btn.disabled = false;
        Swal.fire({ icon: 'error', title: 'Erreur réseau', background: '#1a1a1a', color: '#fff' });
    });
}


/* ─────────────────────────────────────────────────────────────────
   §JS-6. ACTIONS AJAX — Sauvegarder les notes
   ───────────────────────────────────────────────────────────────── */
function saveNotes() {
    var notes = document.getElementById('notesArea').value;

    fetch('backup/dossier_actions.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body:    'action=save_notes&file_id=' + FILE_ID + '&notes=' + encodeURIComponent(notes),
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            Swal.fire({
                toast: true, position: 'top-end', icon: 'success',
                title: 'Notes sauvegardées',
                showConfirmButton: false, timer: 1500,
                background: '#1a1a1a', color: '#fff',
            });
        } else {
            Swal.fire({ icon: 'error', title: 'Erreur', text: data.error, background: '#1a1a1a', color: '#fff' });
        }
    });
}


/* ─────────────────────────────────────────────────────────────────
   §JS-7. UTILITAIRE — Escape HTML côté JS
   ───────────────────────────────────────────────────────────────── */
function escHtml(str) {
    return String(str)
        .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
        .replace(/"/g,'&quot;').replace(/'/g,'&#039;');
}
</script>

</body>
</html>