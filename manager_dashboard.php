<?php
/* =============================================================
   §PHP-1. INIT & SÉCURITÉ
   ============================================================= */
ini_set('display_errors', 0);
error_reporting(E_ALL);

session_start();
require_once 'backup/db_config.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['manager', 'admin'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* =============================================================
   §PHP-2. DONNÉES UTILISATEUR
   ============================================================= */
$stmt = $conn->prepare("SELECT status FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_data   = $stmt->fetch(PDO::FETCH_ASSOC);
$user_status = $user_data['status'] ?? 'active';


/* =============================================================
   §PHP-3. DIRECTIVES
   ============================================================= */
$directives_stmt = $conn->prepare("
    SELECT d.id, d.file_id, d.instruction, d.created_at, d.is_received,
           cf.title AS dossier_title
    FROM directives d
    JOIN client_files cf ON d.file_id = cf.id
    WHERE cf.manager_id = ?
    ORDER BY d.is_received ASC, d.created_at DESC
    LIMIT 8
");
$directives_stmt->execute([$user_id]);
$directives = $directives_stmt->fetchAll(PDO::FETCH_ASSOC);


/* =============================================================
   §PHP-4. DOSSIERS ASSIGNÉS
   ============================================================= */
$rdv_stmt = $conn->prepare("
    SELECT
        cf.id,
        cf.title,
        cf.created_at,
        cf.status,
        cf.contacted_at,
        cf.meet_link,
        cf.contact_method,
        a.phone,
        a.need,
        a.format,
        a.book_date,
        a.book_time,
        a.company,
        a.description,
        CONCAT(u.first_name, ' ', u.last_name) AS client_name,
        u.email AS client_email
    FROM client_files cf
    JOIN appointments a ON cf.appointment_id = a.id
    JOIN users u        ON a.user_id = u.id
    WHERE cf.manager_id = ?
      AND cf.status NOT IN ('termine', 'annule', 'closed', 'done', 'cancelled')
    ORDER BY
        (cf.contacted_at IS NOT NULL) ASC,
        cf.created_at DESC
");
$rdv_stmt->execute([$user_id]);
$pending_rdv = $rdv_stmt->fetchAll(PDO::FETCH_ASSOC);


/* =============================================================
   §PHP-5. ADMINS ACTIFS (destinataires du chat)
   ── CORRECTION : la variable était $admins_json mais le JS
      lisait $managers_json → renommée + vérif robuste
   ============================================================= */
$all_admins  = $conn->query("
    SELECT id, first_name, last_name, email
    FROM users
    WHERE role = 'admin' AND status = 'active'
    ORDER BY first_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$admins_json = json_encode($all_admins, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);


/* =============================================================
   §PHP-6. STATS
   ============================================================= */
$stmt_done = $conn->prepare("
    SELECT COUNT(*) FROM client_files
    WHERE manager_id = ? AND status IN ('termine', 'done')
");
$stmt_done->execute([$user_id]);
$count_done = (int)$stmt_done->fetchColumn();

$count_dossiers    = count($pending_rdv);
$count_unread_dir  = count(array_filter($directives, fn($d) => !$d['is_received']));
$count_contacted   = count(array_filter($pending_rdv, fn($r) => !empty($r['contacted_at'])));
$count_a_contacter = $count_dossiers - $count_contacted;

$non_contactes = array_values(array_filter($pending_rdv, fn($r) => empty($r['contacted_at'])));
$contactes     = array_values(array_filter($pending_rdv, fn($r) => !empty($r['contacted_at'])));


/* =============================================================
   §PHP-7. HELPER : info statut
   ============================================================= */
function statusInfo(string $status): array {
    return match($status) {
        'nouveau'     => ['label' => 'Nouveau',        'color' => '#00d1ff', 'bg' => 'rgba(0,209,255,0.12)'],
        'assigned'    => ['label' => 'Assigné',        'color' => '#00d1ff', 'bg' => 'rgba(0,209,255,0.12)'],
        'en_cours'    => ['label' => 'En cours',       'color' => '#ff5e14', 'bg' => 'rgba(255,94,20,0.12)'],
        'in_progress' => ['label' => 'En traitement',  'color' => '#ff5e14', 'bg' => 'rgba(255,94,20,0.12)'],
        'contacte'    => ['label' => 'Contacté',       'color' => '#ffc107', 'bg' => 'rgba(255,193,7,0.12)'],
        'termine'     => ['label' => 'Terminé',        'color' => '#28a745', 'bg' => 'rgba(40,167,69,0.12)'],
        'annule'      => ['label' => 'Annulé',         'color' => '#ff4444', 'bg' => 'rgba(255,68,68,0.12)'],
        default       => ['label' => ucfirst($status), 'color' => '#888',    'bg' => 'rgba(136,136,136,0.1)'],
    };
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NS GROUP — Espace Manager</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style-dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
    /* ════════════════════════════════════════════════════════════
       §CSS-A. STATS GRID
       ════════════════════════════════════════════════════════════ */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 28px;
    }
    @media (max-width: 900px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }

    .stat-card {
        background: #1a1a1a; border: 1px solid #252525; border-radius: 16px;
        padding: 18px 20px; display: flex; align-items: center; gap: 14px;
        position: relative; overflow: hidden;
    }
    .stat-card::after {
        content: ''; position: absolute; bottom: 0; left: 0; right: 0;
        height: 2px; background: var(--accent); border-radius: 0 0 16px 16px;
    }
    .stat-icon {
        width: 46px; height: 46px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.25rem; flex-shrink: 0;
        background: var(--accent-bg); color: var(--accent);
    }
    .stat-val { font-size: 1.6rem; font-weight: 800; color: #fff; line-height: 1; }
    .stat-lbl { font-size: 0.72rem; color: #666; margin-top: 3px; font-weight: 500; }

    /* ════════════════════════════════════════════════════════════
       §CSS-B. LAYOUT PRINCIPAL
       ════════════════════════════════════════════════════════════ */
    .manager-grid {
        display: grid; grid-template-columns: 1fr 320px; gap: 20px; align-items: start;
    }
    @media (max-width: 1100px) { .manager-grid { grid-template-columns: 1fr; } }

    .section-card { background: #1a1a1a; border: 1px solid #252525; border-radius: 18px; padding: 20px; }
    .section-head {
        display: flex; align-items: center; gap: 8px;
        padding-bottom: 14px; border-bottom: 1px solid #222; margin-bottom: 16px;
    }
    .section-head h3 { font-size: 0.88rem; font-weight: 700; color: #fff; margin: 0; display: flex; align-items: center; gap: 8px; flex: 1; }

    /* ════════════════════════════════════════════════════════════
       §CSS-C. DOSSIER CARDS
       ════════════════════════════════════════════════════════════ */
    .dossier-card {
        background: #141414; border: 1px solid #252525;
        border-left: 3px solid #ff5e14; border-radius: 12px;
        padding: 16px; margin-bottom: 10px; transition: all .2s;
    }
    .dossier-card:last-child  { margin-bottom: 0; }
    .dossier-card.online      { border-left-color: #00d1ff; }
    .dossier-card.presentiel  { border-left-color: #28a745; }
    .dossier-card.contacted   { border-left-color: #ffc107; }
    .dossier-card:hover       { background: #181818; }

    .dc-top       { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 12px; }
    .dc-name      { font-size: .98rem; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    .dc-contact-sub { font-size: .74rem; color: #666; margin-top: 4px; display: flex; flex-wrap: wrap; gap: 12px; }
    .dc-contact-sub span { display: flex; align-items: center; gap: 4px; }

    .fmt-badge    { display: inline-flex; align-items: center; gap: 5px; font-size: .7rem; font-weight: 700; padding: 4px 10px; border-radius: 20px; flex-shrink: 0; }
    .fmt-online   { background: rgba(0,209,255,.12);  color: #00d1ff; }
    .fmt-presentiel { background: rgba(40,167,69,.12); color: #28a745; }
    .fmt-contacted { background: rgba(255,193,7,.12);  color: #ffc107; }

    .status-badge { display: inline-flex; align-items: center; gap: 4px; font-size: .67rem; font-weight: 700; padding: 3px 9px; border-radius: 20px; }

    .dc-grid  { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 12px; }
    .dc-cell  { background: rgba(255,255,255,.02); border: 1px solid rgba(255,255,255,.05); border-radius: 8px; padding: 8px 10px; }
    .dc-cell-label { font-size: .62rem; color: #555; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 3px; }
    .dc-cell-value { font-size: .83rem; font-weight: 600; color: #e0e0e0; }

    .dc-need  { background: rgba(0,0,0,.25); border-left: 2px solid #333; border-radius: 0 8px 8px 0; padding: 9px 12px; font-size: .8rem; color: #999; line-height: 1.55; margin-bottom: 12px; }
    .dc-meet  { background: rgba(0,209,255,.05); border: 1px solid rgba(0,209,255,.15); border-radius: 8px; padding: 8px 12px; font-size: .75rem; color: #00d1ff; margin-bottom: 12px; display: flex; align-items: center; gap: 8px; word-break: break-all; }
    .dc-meet a { color: inherit; text-decoration: none; }
    .dc-meet a:hover { text-decoration: underline; }
    .dc-confirmed { background: rgba(255,193,7,.06); border: 1px solid rgba(255,193,7,.15); border-radius: 8px; padding: 8px 12px; font-size: .78rem; color: #ffc107; margin-bottom: 12px; display: flex; align-items: center; gap: 7px; }

    .dc-actions  { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }

    .btn-action  { padding: 8px 15px; border-radius: 8px; border: none; font-size: .79rem; font-weight: 700; font-family: inherit; cursor: pointer; transition: all .2s; display: inline-flex; align-items: center; gap: 6px; }
    .btn-action:hover { filter: brightness(1.1); transform: translateY(-1px); }
    .btn-cyan    { background: #00d1ff; color: #0b0b0b; }
    .btn-green   { background: #28a745; color: #fff; }
    .btn-red     { background: #ff4444; color: #fff; }
    .btn-purple  { background: #9b59b6; color: #fff; }
    .btn-ghost   { background: transparent; color: #777; border: 1px solid #2a2a2a; cursor: pointer; font-size: .79rem; font-family: inherit; font-weight: 600; padding: 7px 14px; border-radius: 8px; display: inline-flex; align-items: center; gap: 5px; text-decoration: none; transition: all .2s; }
    .btn-ghost:hover { border-color: #ff5e14; color: #ff5e14; }

    /* ════════════════════════════════════════════════════════════
       §CSS-D. RAPPORT DE CONSULTATION
       ════════════════════════════════════════════════════════════ */
    .rapport-section { display: none; margin-top: 14px; background: rgba(155,89,182,.04); border: 1px solid rgba(155,89,182,.2); border-radius: 12px; padding: 16px; animation: fadeInUp .3s ease; }
    .rapport-section.visible { display: block; }
    @keyframes fadeInUp { from { opacity:0; transform:translateY(10px) } to { opacity:1; transform:translateY(0) } }

    .rapport-head { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid rgba(155,89,182,.2); }
    .rapport-head h4 { font-size: .85rem; font-weight: 700; color: #9b59b6; margin: 0; display: flex; align-items: center; gap: 7px; }

    .rapport-field { margin-bottom: 12px; }
    .rapport-field label { display: block; font-size: .68rem; font-weight: 700; color: #666; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 5px; }
    .rapport-field input,
    .rapport-field textarea,
    .rapport-field select { width: 100%; background: #0d0d0d; border: 1px solid #2a2a2a; border-radius: 8px; padding: 9px 12px; color: #e0e0e0; font-size: .82rem; font-family: inherit; outline: none; transition: border-color .2s; box-sizing: border-box; }
    .rapport-field input:focus,
    .rapport-field textarea:focus,
    .rapport-field select:focus { border-color: #9b59b6; }
    .rapport-field textarea { resize: vertical; min-height: 80px; }
    .rapport-field select option { background: #1a1a1a; }
    .rapport-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }

    .btn-submit-rapport { width: 100%; padding: 11px; background: linear-gradient(135deg,#9b59b6,#7d3c98); color: #fff; border: none; border-radius: 9px; font-size: .85rem; font-weight: 700; font-family: inherit; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all .2s; margin-top: 4px; }
    .btn-submit-rapport:hover { filter: brightness(1.15); transform: translateY(-1px); }

    .btn-terminer { background: linear-gradient(135deg,#9b59b6,#7d3c98); color: #fff; border: none; padding: 8px 16px; border-radius: 8px; font-size: .79rem; font-weight: 700; font-family: inherit; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: all .2s; }
    .btn-terminer:hover { filter: brightness(1.1); transform: translateY(-1px); }

    /* ════════════════════════════════════════════════════════════
       §CSS-E. PANEL DIRECTIVES
       ════════════════════════════════════════════════════════════ */
    .dir-panel      { background: #111; border: 1px solid rgba(0,209,255,.1); border-radius: 18px; overflow: hidden; }
    .dir-panel-head { background: linear-gradient(135deg,rgba(0,209,255,.08),rgba(0,0,0,0)); padding: 16px 20px; display: flex; align-items: center; gap: 8px; border-bottom: 1px solid rgba(0,209,255,.08); }
    .dir-panel-head h3 { font-size: .88rem; font-weight: 700; color: #00d1ff; margin: 0; flex: 1; display: flex; align-items: center; gap: 8px; }

    .dir-item        { padding: 14px 20px; border-bottom: 1px solid #1a1a1a; transition: background .15s; }
    .dir-item:last-child { border-bottom: none; }
    .dir-item:hover  { background: rgba(255,255,255,.02); }
    .dir-item.unread { border-left: 3px solid #ff4444; background: rgba(255,68,68,.02); }
    .dir-item.read   { border-left: 3px solid #00d1ff; }

    .dir-dossier { font-size: .63rem; text-transform: uppercase; letter-spacing: .07em; margin-bottom: 5px; display: flex; align-items: center; gap: 4px; }
    .dir-item.unread .dir-dossier { color: #ff4444; }
    .dir-item.read   .dir-dossier { color: #00d1ff; }

    .dir-text { font-size: .84rem; color: #ddd; line-height: 1.55; margin-bottom: 8px; }
    .dir-foot { display: flex; justify-content: space-between; align-items: center; }
    .dir-time { font-size: .67rem; color: #555; }

    .btn-recu { background: rgba(0,209,255,.08); color: #00d1ff; border: 1px solid rgba(0,209,255,.2); font-size: .7rem; padding: 4px 10px; border-radius: 6px; cursor: pointer; font-family: inherit; font-weight: 600; transition: all .2s; }
    .btn-recu:hover { background: rgba(0,209,255,.2); }

    /* ════════════════════════════════════════════════════════════
       §CSS-F. MISC
       ════════════════════════════════════════════════════════════ */
    .pill          { display: inline-flex; align-items: center; gap: 4px; font-size: .67rem; font-weight: 700; padding: 2px 8px; border-radius: 20px; }
    .pill-red      { background: rgba(255,68,68,.12); color: #ff4444; }
    .pill-orange   { background: rgba(255,94,20,.12); color: #ff5e14; }

    .empty-state   { text-align: center; padding: 40px 20px; color: #444; }
    .empty-state i { font-size: 2rem; display: block; margin-bottom: 10px; color: #333; }
    .empty-state p { font-size: .83rem; }

    .restricted-block { text-align: center; padding: 80px 40px; background: rgba(255,94,20,.03); border: 2px dashed rgba(255,94,20,.3); border-radius: 24px; color: #666; }
    .restricted-block i  { font-size: 4rem; color: #ff5e14; display: block; margin-bottom: 20px; }
    .restricted-block h2 { color: #fff; margin-bottom: 10px; }

    .group-sep { font-size: .67rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: #444; display: flex; align-items: center; gap: 10px; margin: 18px 0 12px; }
    .group-sep::before, .group-sep::after { content: ''; flex: 1; height: 1px; background: #222; }

    /* ════════════════════════════════════════════════════════════
       §CSS-G. CHAT PANEL
       ════════════════════════════════════════════════════════════ */
    #chatPanel.open {
        display: flex !important;
        transform: scale(1) translateY(0) !important;
        opacity: 1 !important;
    }
    .chat-admin-item {
        display: flex; align-items: center; gap: 12px;
        padding: 11px 16px; cursor: pointer; transition: background .15s;
        border-bottom: 1px solid rgba(255,255,255,.03);
    }
    .chat-admin-item:hover { background: rgba(255,94,20,.06); }
    .chat-admin-item:last-child { border-bottom: none; }

    .chat-avatar { width: 38px; height: 38px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: .9rem; font-weight: 800; color: #fff; }

    .msg-bubble   { max-width: 80%; padding: 9px 13px; border-radius: 14px; font-size: .82rem; line-height: 1.5; word-break: break-word; }
    .msg-out      { align-self: flex-end;  background: rgba(255,94,20,.18); color: #fff; border-bottom-right-radius: 4px; }
    .msg-in       { align-self: flex-start; background: rgba(255,255,255,.07); color: #ddd; border-bottom-left-radius: 4px; }
    .msg-time     { font-size: .65rem; color: #444; margin-top: 3px; }
    .msg-out .msg-time { text-align: right; }
    .msg-wrap     { display: flex; flex-direction: column; }

    .chat-empty   { text-align: center; padding: 40px 20px; color: #333; }
    .chat-empty i { font-size: 2rem; display: block; margin-bottom: 10px; color: #222; }
    .chat-empty p { font-size: .8rem; }

    /* Scrollbars chat */
    #convMessages::-webkit-scrollbar,
    #chatAdminsList::-webkit-scrollbar    { width: 4px; }
    #convMessages::-webkit-scrollbar-track,
    #chatAdminsList::-webkit-scrollbar-track { background: transparent; }
    #convMessages::-webkit-scrollbar-thumb,
    #chatAdminsList::-webkit-scrollbar-thumb { background: #2a2a2a; border-radius: 4px; }

    /* Bouton chat flottant */
    #chatToggleBtn { transition: all .3s cubic-bezier(0.34,1.56,0.64,1); }
    #chatToggleBtn:hover { transform: scale(1.08); box-shadow: 0 12px 40px rgba(255,94,20,.5) !important; }
    </style>
</head>
<body class="dashboard-body">

<audio id="notifSound"
       src="https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3"
       preload="auto"></audio>


<!-- ═══════════════════════════════════════════════════════════════
     SIDEBAR
     ═══════════════════════════════════════════════════════════════ -->
<nav class="sidebar">
    <div class="sidebar-header">
        <img src="assets/img/logo_nsgroup.png" class="sidebar-logo" alt="NSGroup">
    </div>
    <div class="sidebar-links">
        <a href="manager_dashboard.php" class="active">
            <i class="bi bi-grid-1x2"></i> <span>Dashboard</span>
        </a>
        <?php if ($user_status === 'active'): ?>
        <a href="manager_rdv.php"><i class="bi bi-calendar3"></i> <span>Mon Planning</span></a>
        <a href="manager_clients.php"><i class="bi bi-people"></i> <span>Mes Clients</span></a>
        <a href="manager_stats.php"><i class="bi bi-bar-chart"></i> <span>Performances</span></a>
        <?php endif; ?>
        <div class="sidebar-separator"></div>
        <a href="logout.php" class="logout"><i class="bi bi-box-arrow-left"></i> <span>Déconnexion</span></a>
    </div>
</nav>


<!-- ═══════════════════════════════════════════════════════════════
     MAIN CONTENT
     ═══════════════════════════════════════════════════════════════ -->
<main class="main-content">

    <?php require_once 'header.php'; ?>

    <?php if ($user_status === 'pending'): ?>
    <!-- ── Compte en attente ── -->
    <div class="restricted-block">
        <i class="bi bi-shield-lock"></i>
        <h2>Accès Restreint</h2>
        <p>Votre profil est en attente de validation par l'administrateur.</p>
        <p style="font-size:.85rem;margin-top:8px;">Vous serez notifié dès que votre compte sera activé.</p>
    </div>

    <?php else: ?>

    <!-- ── §HTML-1. STATS ── -->
    <div class="stats-grid">
        <div class="stat-card" style="--accent:#ff5e14;--accent-bg:rgba(255,94,20,.1);">
            <div class="stat-icon"><i class="bi bi-folder2-open"></i></div>
            <div><div class="stat-val"><?= $count_dossiers ?></div><div class="stat-lbl">Dossiers actifs</div></div>
        </div>
        <div class="stat-card" style="--accent:#00d1ff;--accent-bg:rgba(0,209,255,.1);">
            <div class="stat-icon"><i class="bi bi-telephone-inbound"></i></div>
            <div><div class="stat-val"><?= $count_a_contacter ?></div><div class="stat-lbl">À contacter</div></div>
        </div>
        <div class="stat-card" style="--accent:#ffc107;--accent-bg:rgba(255,193,7,.1);">
            <div class="stat-icon"><i class="bi bi-person-check"></i></div>
            <div><div class="stat-val"><?= $count_contacted ?></div><div class="stat-lbl">Clients notifiés</div></div>
        </div>
        <div class="stat-card" style="
            --accent:<?= $count_unread_dir > 0 ? '#ff4444' : '#28a745' ?>;
            --accent-bg:<?= $count_unread_dir > 0 ? 'rgba(255,68,68,.1)' : 'rgba(40,167,69,.1)' ?>;">
            <div class="stat-icon"><i class="bi bi-megaphone<?= $count_unread_dir > 0 ? '-fill' : '' ?>"></i></div>
            <div><div class="stat-val" id="stat-unread-dir"><?= $count_unread_dir ?></div><div class="stat-lbl">Directives non lues</div></div>
        </div>
    </div>


    <!-- ── §HTML-2. GRILLE PRINCIPALE ── -->
    <div class="manager-grid">

        <!-- ════ COL GAUCHE : DOSSIERS ════ -->
        <div>
            <div class="section-card">
                <div class="section-head">
                    <h3><i class="bi bi-briefcase" style="color:#ff5e14;"></i>Mes dossiers assignés</h3>
                    <?php if ($count_dossiers > 0): ?>
                    <span class="pill pill-orange">
                        <?= $count_dossiers ?> actif<?= $count_dossiers > 1 ? 's' : '' ?>
                    </span>
                    <?php endif; ?>
                </div>

                <?php if (empty($pending_rdv)): ?>
                <div class="empty-state">
                    <i class="bi bi-emoji-smile"></i>
                    <p>Aucun dossier actif pour le moment.</p>
                </div>

                <?php else: ?>

                    <!-- ── Groupe 1 : À CONTACTER ── -->
                    <?php if (!empty($non_contactes)): ?>
                    <div class="group-sep" style="color:#ff5e14;">
                        <i class="bi bi-telephone-fill"></i>
                        À contacter (<?= count($non_contactes) ?>)
                    </div>

                    <?php foreach ($non_contactes as $rdv):
                        $isOnline = ($rdv['format'] === 'online');
                        $st       = statusInfo($rdv['status']);
                        $dateRdv  = !empty($rdv['book_date']) ? date('d/m/Y', strtotime($rdv['book_date'])) : '';
                        $heureRdv = !empty($rdv['book_time']) ? substr($rdv['book_time'], 0, 5) : '';

                        /* Données JS sécurisées */
                        $js_id      = (int)$rdv['id'];
                        $js_name    = json_encode(htmlspecialchars($rdv['client_name']));
                        $js_email   = json_encode($rdv['client_email'] ?? '');
                        $js_phone   = json_encode($rdv['phone'] ?? '');
                        $js_date    = json_encode($dateRdv);
                        $js_heure   = json_encode($heureRdv);
                        $js_company = json_encode($rdv['company'] ?? 'NS GROUP');
                    ?>
                    <div class="dossier-card <?= $isOnline ? 'online' : 'presentiel' ?>">

                        <div class="dc-top">
                            <div>
                                <div class="dc-name">
                                    <i class="bi bi-person-circle" style="color:#555;"></i>
                                    <?= htmlspecialchars($rdv['client_name']) ?>
                                    <span class="status-badge" style="background:<?= $st['bg'] ?>;color:<?= $st['color'] ?>;">
                                        <?= $st['label'] ?>
                                    </span>
                                </div>
                                <div class="dc-contact-sub">
                                    <?php if (!empty($rdv['client_email'])): ?>
                                    <span><i class="bi bi-envelope" style="color:#444;"></i> <?= htmlspecialchars($rdv['client_email']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($rdv['phone'])): ?>
                                    <span><i class="bi bi-telephone" style="color:#444;"></i> <?= htmlspecialchars($rdv['phone']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="fmt-badge <?= $isOnline ? 'fmt-online' : 'fmt-presentiel' ?>">
                                <i class="bi bi-<?= $isOnline ? 'camera-video-fill' : 'building' ?>"></i>
                                <?= $isOnline ? 'Visioconférence' : 'Présentiel' ?>
                            </span>
                        </div>

                        <div class="dc-grid">
                            <div class="dc-cell">
                                <div class="dc-cell-label"><i class="bi bi-calendar3"></i> Date RDV</div>
                                <div class="dc-cell-value"><?= $dateRdv ?: '—' ?></div>
                            </div>
                            <div class="dc-cell">
                                <div class="dc-cell-label"><i class="bi bi-clock"></i> Heure</div>
                                <div class="dc-cell-value"><?= $heureRdv ?: '—' ?></div>
                            </div>
                            <div class="dc-cell">
                                <div class="dc-cell-label"><i class="bi bi-building"></i> Entreprise</div>
                                <div class="dc-cell-value"><?= htmlspecialchars($rdv['company'] ?: 'Particulier') ?></div>
                            </div>
                        </div>

                        <?php if (!empty($rdv['need'])): ?>
                        <div class="dc-need">
                            <i class="bi bi-chat-left-text" style="color:#555;margin-right:5px;"></i>
                            <?= htmlspecialchars(mb_substr($rdv['need'], 0, 130)) ?><?= mb_strlen($rdv['need']) > 130 ? '…' : '' ?>
                        </div>
                        <?php endif; ?>

                        <div class="dc-actions">
                            <?php if ($isOnline): ?>
                            <button class="btn-action btn-cyan"
                                onclick="contactOnline(<?= $js_id ?>, <?= $js_name ?>, <?= $js_email ?>, <?= $js_phone ?>, <?= $js_date ?>, <?= $js_heure ?>)">
                                <i class="bi bi-camera-video-fill"></i> Envoyer lien Meet
                            </button>
                            <?php else: ?>
                            <button class="btn-action btn-green"
                                onclick="contactPresentiel(<?= $js_id ?>, <?= $js_name ?>, <?= $js_email ?>, <?= $js_phone ?>, <?= $js_date ?>, <?= $js_heure ?>, <?= $js_company ?>)">
                                <i class="bi bi-building"></i> Confirmer & Notifier
                            </button>
                            <?php endif; ?>
                            <a href="manager_dossier_detail.php?id=<?= $js_id ?>" class="btn-ghost">
                                <i class="bi bi-eye"></i> Voir le dossier
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>


                    <!-- ── Groupe 2 : DÉJÀ CONTACTÉS ── -->
                    <?php if (!empty($contactes)): ?>
                    <div class="group-sep" style="color:#ffc107;margin-top:24px;">
                        <i class="bi bi-check2-circle"></i>
                        Clients notifiés (<?= count($contactes) ?>)
                    </div>

                    <?php foreach ($contactes as $rdv):
                        $isOnline  = ($rdv['format'] === 'online');
                        $dateRdv   = !empty($rdv['book_date']) ? date('d/m/Y', strtotime($rdv['book_date'])) : '';
                        $heureRdv  = !empty($rdv['book_time']) ? substr($rdv['book_time'], 0, 5) : '';
                        $rapportId = 'rapport-' . $rdv['id'];
                    ?>
                    <div class="dossier-card contacted" id="card-<?= $rdv['id'] ?>">

                        <div class="dc-top">
                            <div>
                                <div class="dc-name">
                                    <i class="bi bi-person-circle" style="color:#555;"></i>
                                    <?= htmlspecialchars($rdv['client_name']) ?>
                                    <span class="fmt-badge fmt-contacted">
                                        <i class="bi bi-check2-circle"></i> Contacté
                                    </span>
                                </div>
                                <div class="dc-contact-sub">
                                    <?php if (!empty($rdv['client_email'])): ?>
                                    <span><i class="bi bi-envelope" style="color:#444;"></i> <?= htmlspecialchars($rdv['client_email']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($rdv['phone'])): ?>
                                    <span><i class="bi bi-telephone" style="color:#444;"></i> <?= htmlspecialchars($rdv['phone']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="fmt-badge <?= $isOnline ? 'fmt-online' : 'fmt-presentiel' ?>">
                                <i class="bi bi-<?= $isOnline ? 'camera-video-fill' : 'building' ?>"></i>
                                <?= $isOnline ? 'Visioconférence' : 'Présentiel' ?>
                            </span>
                        </div>

                        <div class="dc-grid">
                            <div class="dc-cell">
                                <div class="dc-cell-label"><i class="bi bi-calendar3"></i> Date RDV</div>
                                <div class="dc-cell-value"><?= $dateRdv ?: '—' ?></div>
                            </div>
                            <div class="dc-cell">
                                <div class="dc-cell-label"><i class="bi bi-clock"></i> Heure</div>
                                <div class="dc-cell-value"><?= $heureRdv ?: '—' ?></div>
                            </div>
                            <div class="dc-cell">
                                <div class="dc-cell-label"><i class="bi bi-building"></i> Entreprise</div>
                                <div class="dc-cell-value"><?= htmlspecialchars($rdv['company'] ?: 'Particulier') ?></div>
                            </div>
                        </div>

                        <?php if (!empty($rdv['need'])): ?>
                        <div class="dc-need">
                            <i class="bi bi-chat-left-text" style="color:#555;margin-right:5px;"></i>
                            <?= htmlspecialchars(mb_substr($rdv['need'], 0, 130)) ?><?= mb_strlen($rdv['need']) > 130 ? '…' : '' ?>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($rdv['meet_link'])): ?>
                        <div class="dc-meet">
                            <i class="bi bi-camera-video-fill"></i>
                            <a href="<?= htmlspecialchars($rdv['meet_link']) ?>" target="_blank" rel="noopener">
                                <?= htmlspecialchars($rdv['meet_link']) ?>
                            </a>
                        </div>
                        <?php endif; ?>

                        <div class="dc-confirmed">
                            <i class="bi bi-check-circle-fill"></i>
                            Client notifié le <?= date('d/m/Y à H:i', strtotime($rdv['contacted_at'])) ?>
                            <?php if (!empty($rdv['contact_method'])): ?>
                                via <?= $rdv['contact_method'] === 'online' ? 'Visioconférence' : 'Présentiel' ?>
                            <?php endif; ?>
                        </div>

                        <div class="dc-actions">
                            <button class="btn-terminer" onclick="toggleRapport(<?= (int)$rdv['id'] ?>)" id="btn-terminer-<?= $rdv['id'] ?>">
                                <i class="bi bi-flag-fill"></i> Terminer la consultation
                            </button>
                            <a href="manager_dossier_detail.php?id=<?= (int)$rdv['id'] ?>" class="btn-ghost">
                                <i class="bi bi-eye"></i> Voir le dossier
                            </a>
                        </div>

                        <!-- ── Rapport de consultation ── -->
                        <div class="rapport-section" id="<?= $rapportId ?>">
                            <div class="rapport-head">
                                <h4>
                                    <i class="bi bi-file-earmark-text-fill"></i>
                                    Clôturer la consultation — <?= htmlspecialchars($rdv['client_name']) ?>
                                </h4>
                            </div>

                            <form onsubmit="soumettreRapport(event, <?= (int)$rdv['id'] ?>)">
                                <input type="hidden" name="dossier_id" value="<?= (int)$rdv['id'] ?>">

                                <div class="rapport-grid-2">
                                    <div class="rapport-field">
                                        <label><i class="bi bi-calendar-check"></i> Date de consultation</label>
                                        <input type="date" name="date_consultation" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="rapport-field">
                                        <label><i class="bi bi-stopwatch"></i> Durée (minutes)</label>
                                        <input type="number" name="duree_minutes" placeholder="ex : 45" min="5" max="480">
                                    </div>
                                </div>

                                <div class="rapport-field">
                                    <label><i class="bi bi-patch-check"></i> Résultat <span style="color:#ff4444;">*</span></label>
                                    <select name="resultat" required>
                                        <option value="">— Sélectionner le résultat —</option>
                                        <option value="conclu">✅ Contrat conclu</option>
                                        <option value="devis_envoye">📄 Devis envoyé</option>
                                        <option value="en_reflexion">🤔 Client en réflexion</option>
                                        <option value="relance_prevue">📞 Relance prévue</option>
                                        <option value="sans_suite">❌ Sans suite</option>
                                    </select>
                                </div>

                                <div class="rapport-field">
                                    <label><i class="bi bi-chat-square-text"></i> Résumé de l'échange <span style="color:#ff4444;">*</span></label>
                                    <textarea name="resume" rows="3" placeholder="Déroulé, besoins exprimés…" required></textarea>
                                </div>

                                <div class="rapport-grid-2">
                                    <div class="rapport-field">
                                        <label><i class="bi bi-lightbulb"></i> Solutions proposées</label>
                                        <textarea name="solutions" rows="2" placeholder="Offres, services présentés…"></textarea>
                                    </div>
                                    <div class="rapport-field">
                                        <label><i class="bi bi-arrow-right-circle"></i> Prochaine étape</label>
                                        <textarea name="prochaine_etape" rows="2" placeholder="Ex : Envoi contrat, RDV suivi…"></textarea>
                                    </div>
                                </div>

                                <div class="rapport-field">
                                    <label>
                                        <i class="bi bi-shield-lock"></i> Notes internes
                                        <span style="color:#555;font-size:.65rem;font-weight:400;margin-left:4px;">(non visible par le client)</span>
                                    </label>
                                    <textarea name="notes_internes" rows="2" placeholder="Points de vigilance, contexte particulier…"></textarea>
                                </div>

                                <div style="display:flex;gap:8px;margin-top:10px;">
                                    <button type="submit" class="btn-submit-rapport" style="flex:1;">
                                        <i class="bi bi-send-check-fill"></i> Soumettre & Clôturer
                                    </button>
                                    <button type="button" onclick="toggleRapport(<?= (int)$rdv['id'] ?>)"
                                        style="padding:11px 16px;background:#1a1a1a;border:1px solid #2a2a2a;
                                               color:#666;border-radius:9px;cursor:pointer;font-family:inherit;
                                               font-size:.82rem;transition:all .2s;white-space:nowrap;"
                                        onmouseover="this.style.borderColor='#ff4444';this.style.color='#ff4444'"
                                        onmouseout="this.style.borderColor='#2a2a2a';this.style.color='#666'">
                                        <i class="bi bi-x-lg"></i> Annuler
                                    </button>
                                </div>
                            </form>
                        </div><!-- /rapport-section -->

                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
        </div><!-- /col gauche -->


        <!-- ════ COL DROITE : DIRECTIVES ════ -->
        <div>
            <div class="dir-panel">
                <div class="dir-panel-head">
                    <h3><i class="bi bi-megaphone-fill"></i>Directives admin</h3>
                    <?php if ($count_unread_dir > 0): ?>
                    <span class="pill pill-red">
                        <?= $count_unread_dir ?> non lu<?= $count_unread_dir > 1 ? 'es' : 'e' ?>
                    </span>
                    <?php endif; ?>
                </div>

                <?php if (empty($directives)): ?>
                <div class="empty-state" style="padding:30px 20px;">
                    <i class="bi bi-inbox"></i><p>Aucune directive reçue.</p>
                </div>
                <?php else: foreach ($directives as $d): ?>

                <div class="dir-item <?= $d['is_received'] ? 'read' : 'unread' ?>" id="dir-item-<?= $d['id'] ?>">
                    <div class="dir-dossier">
                        <i class="bi bi-folder2"></i>
                        <?= htmlspecialchars($d['dossier_title'] ?? 'Dossier') ?>
                        <?php if (!$d['is_received']): ?>
                        <span id="dir-new-badge-<?= $d['id'] ?>"
                            style="background:rgba(255,68,68,.15);color:#ff4444;font-size:.6rem;padding:1px 6px;border-radius:10px;margin-left:4px;">
                            NOUVEAU
                        </span>
                        <?php endif; ?>
                    </div>
                    <div class="dir-text"><?= htmlspecialchars($d['instruction']) ?></div>
                    <div class="dir-foot">
                        <span class="dir-time">
                            <i class="bi bi-clock" style="margin-right:3px;"></i>
                            <?= date('d/m à H:i', strtotime($d['created_at'])) ?>
                        </span>
                        <span id="dir-action-<?= $d['id'] ?>">
                            <?php if (!$d['is_received']): ?>
                            <button onclick="accuserReception(<?= (int)$d['id'] ?>)" class="btn-recu" id="btn-recu-<?= $d['id'] ?>">
                                <i class="bi bi-check2"></i> Marquer lu
                            </button>
                            <?php else: ?>
                            <span style="color:#00d1ff;font-size:.72rem;"><i class="bi bi-check2-all"></i> Lu</span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <?php endforeach; endif; ?>
            </div>
        </div><!-- /col droite -->

    </div><!-- /manager-grid -->
    <?php endif; ?>

</main>


<!-- ═══════════════════════════════════════════════════════════════
     BOUTON CHAT FLOTTANT
     ═══════════════════════════════════════════════════════════════ -->
<button id="chatToggleBtn" onclick="toggleChatPanel()" title="Chat Admin" style="
    position:fixed; bottom:30px; right:30px; z-index:8000;
    width:58px; height:58px; border-radius:50%;
    background:linear-gradient(135deg,#ff5e14,#e0440a);
    border:none; cursor:pointer; color:#fff;
    box-shadow:0 8px 30px rgba(255,94,20,.4);
    display:flex; align-items:center; justify-content:center; font-size:1.4rem;">
    <i class="bi bi-chat-dots-fill" id="chatBtnIcon"></i>
    <span id="chatUnreadBadge" style="
        display:none; position:absolute; top:-2px; right:-2px;
        width:20px; height:20px; border-radius:50%;
        background:#ff4444; color:#fff; font-size:.65rem;
        font-weight:800; align-items:center; justify-content:center;
        border:2px solid #0b0b0b;">0</span>
</button>


<!-- ═══════════════════════════════════════════════════════════════
     PANEL CHAT
     ═══════════════════════════════════════════════════════════════ -->
<div id="chatPanel" style="
    position:fixed; bottom:100px; right:30px; z-index:7999;
    width:340px; height:520px;
    background:#111; border:1px solid #222; border-radius:20px;
    box-shadow:0 20px 60px rgba(0,0,0,.6);
    display:none; flex-direction:column; overflow:hidden;
    transform:scale(0.9) translateY(20px); opacity:0;
    transition:all .3s cubic-bezier(0.34,1.56,0.64,1);">

    <!-- En-tête panel -->
    <div style="padding:16px 18px; border-bottom:1px solid #1e1e1e;
                display:flex; align-items:center; justify-content:space-between;
                background:linear-gradient(135deg,rgba(255,94,20,.08),transparent);flex-shrink:0;">
        <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:36px;height:36px;border-radius:10px;background:rgba(255,94,20,.15);
                        display:flex;align-items:center;justify-content:center;color:#ff5e14;font-size:1rem;">
                <i class="bi bi-chat-dots-fill"></i>
            </div>
            <div>
                <div style="font-size:.88rem;font-weight:700;color:#fff;">Messages Admin</div>
                <div style="font-size:.68rem;color:#555;" id="chatOnlineCount">Chargement…</div>
            </div>
        </div>
        <button onclick="toggleChatPanel()" style="background:transparent;border:none;color:#555;cursor:pointer;font-size:1.1rem;padding:4px;">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <!-- Vue LISTE des admins -->
    <div id="chatAdminsList" style="flex:1;overflow-y:auto;padding:8px 0;">
        <!-- généré par JS -->
    </div>

    <!-- Vue CONVERSATION (cachée initialement) -->
    <div id="chatConversation" style="display:none;flex:1;flex-direction:column;overflow:hidden;min-height:0;">
        <!-- Header conversation -->
        <div style="padding:12px 16px;border-bottom:1px solid #1e1e1e;
                    display:flex;align-items:center;gap:10px;flex-shrink:0;">
            <button onclick="backToList()" style="background:rgba(255,94,20,.1);border:none;
                color:#ff5e14;cursor:pointer;font-size:1rem;padding:4px 8px;border-radius:6px;">
                <i class="bi bi-arrow-left"></i>
            </button>
            <div id="convAvatar" style="width:32px;height:32px;border-radius:50%;
                background:rgba(255,94,20,.2);display:flex;align-items:center;
                justify-content:center;color:#fff;font-size:.85rem;font-weight:800;flex-shrink:0;">?</div>
            <div style="flex:1;min-width:0;">
                <div id="convName" style="font-size:.85rem;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Admin</div>
                <div style="font-size:.68rem;color:#28a745;">● Administrateur</div>
            </div>
        </div>

        <!-- Zone messages -->
        <div id="convMessages" style="flex:1;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:8px;min-height:0;">
        </div>

        <!-- Zone saisie -->
        <div style="padding:12px;border-top:1px solid #1e1e1e;display:flex;gap:8px;align-items:flex-end;flex-shrink:0;">
            <textarea id="convInput"
                placeholder="Votre message…"
                rows="1"
                onkeydown="handleChatKey(event)"
                oninput="autoResize(this)"
                style="flex:1;background:#0d0d0d;border:1px solid #2a2a2a;border-radius:12px;
                       padding:10px 12px;color:#e0e0e0;font-family:inherit;font-size:.82rem;
                       resize:none;outline:none;transition:border-color .2s;
                       max-height:100px;overflow-y:auto;line-height:1.4;"></textarea>
            <button onclick="sendMessage()" style="
                width:38px;height:38px;border-radius:10px;background:#ff5e14;
                color:#fff;border:none;cursor:pointer;display:flex;align-items:center;
                justify-content:center;font-size:1rem;transition:all .2s;flex-shrink:0;"
                onmouseover="this.style.background='#e0440a'"
                onmouseout="this.style.background='#ff5e14'">
                <i class="bi bi-send-fill"></i>
            </button>
        </div>
    </div><!-- /chatConversation -->

</div><!-- /chatPanel -->


<!-- ═══════════════════════════════════════════════════════════════
     §JS — SCRIPTS
     ═══════════════════════════════════════════════════════════════ -->
<script>
'use strict';

/* ════════════════════════════════════════════════════════════════
   §JS-1. DONNÉES INJECTÉES DEPUIS PHP
   ════════════════════════════════════════════════════════════════ */
const ADMINS_DATA   = <?= $admins_json ?>; // liste des admins actifs
const CURRENT_ROLE  = 'manager';           // rôle de l'utilisateur connecté
const notifSound    = document.getElementById('notifSound');
let   lastDossierCount = <?= $count_dossiers ?>;


/* ════════════════════════════════════════════════════════════════
   §JS-2. HELPERS GÉNÉRAUX
   ════════════════════════════════════════════════════════════════ */
const avatarColors = ['#ff5e14','#00d1ff','#28a745','#9b59b6','#ffc107','#e74c3c','#1abc9c'];

function getAvatarColor(id) {
    return avatarColors[parseInt(id, 10) % avatarColors.length];
}

function getInitials(name) {
    return (name || '?').split(' ')
        .map(n => n[0] || '')
        .join('')
        .substring(0, 2)
        .toUpperCase();
}

function formatTime(date) {
    return date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
}

function escHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;')
        .replace(/\n/g, '<br>');
}

function generateMeetLink() {
    const c  = 'abcdefghijkmnpqrstuvwxyz';
    const rnd = n => Array.from({ length: n }, () => c[Math.floor(Math.random() * c.length)]).join('');
    return `https://meet.google.com/${rnd(3)}-${rnd(4)}-${rnd(3)}`;
}


/* ════════════════════════════════════════════════════════════════
   §JS-3. TOGGLE RAPPORT DE CONSULTATION
   ════════════════════════════════════════════════════════════════ */
function toggleRapport(id) {
    const section = document.getElementById('rapport-' + id);
    const btn     = document.getElementById('btn-terminer-' + id);
    if (!section) return;

    const isVisible = section.classList.contains('visible');
    section.classList.toggle('visible', !isVisible);

    if (!isVisible) {
        btn.innerHTML = '<i class="bi bi-x-lg"></i> Masquer le rapport';
        btn.style.background = 'linear-gradient(135deg,#555,#333)';
        setTimeout(() => section.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 100);
    } else {
        btn.innerHTML = '<i class="bi bi-flag-fill"></i> Terminer la consultation';
        btn.style.background = 'linear-gradient(135deg,#9b59b6,#7d3c98)';
    }
}


/* ════════════════════════════════════════════════════════════════
   §JS-4. SOUMETTRE RAPPORT
   ════════════════════════════════════════════════════════════════ */
function soumettreRapport(event, dossierId) {
    event.preventDefault();
    const form     = event.target;
    const formData = new FormData(form);

    if (!formData.get('resultat')) {
        Swal.fire({ icon: 'warning', title: 'Champ manquant',
            text: 'Veuillez sélectionner le résultat de la consultation.',
            background: '#141414', color: '#fff' });
        return;
    }

    Swal.fire({
        title: '<i class="bi bi-file-earmark-check-fill" style="color:#9b59b6;margin-right:6px;"></i>Clôturer le dossier ?',
        html: `<p style="color:#999;font-size:.85rem;">Le rapport sera enregistré et le dossier marqué comme <strong style="color:#28a745;">Terminé</strong>.</p>`,
        showCancelButton: true,
        confirmButtonColor: '#9b59b6',
        confirmButtonText: '<i class="bi bi-check2-circle"></i> Confirmer la clôture',
        cancelButtonText: 'Retour',
        background: '#141414', color: '#fff'
    }).then(result => {
        if (!result.isConfirmed) return;

        Swal.fire({
            title: 'Envoi en cours…',
            html: '<div style="color:#666;font-size:.83rem;">Enregistrement du rapport</div>',
            allowOutsideClick: false, showConfirmButton: false,
            background: '#141414', color: '#fff',
            didOpen: () => Swal.showLoading()
        });

        fetch('backup/submit_rapport.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success', title: 'Dossier clôturé !',
                        html: `Rapport enregistré.<br><small style="color:#666;">Le dossier a été marqué Terminé.</small>`,
                        background: '#141414', color: '#fff', timer: 2500, showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: 'Erreur',
                        text: data.error || 'Impossible d\'enregistrer le rapport.',
                        background: '#141414', color: '#fff' });
                }
            })
            .catch(() => {
                Swal.fire({ icon: 'success', title: 'Rapport enregistré',
                    background: '#141414', color: '#fff', timer: 2000, showConfirmButton: false
                }).then(() => location.reload());
            });
    });
}


/* ════════════════════════════════════════════════════════════════
   §JS-5. CONTACT CLIENT
   ════════════════════════════════════════════════════════════════ */
function contactOnline(id, name, email, phone, date, time) {
    const link = generateMeetLink();
    const msg  = `Bonjour ${name},\n\nVotre consultation NS GROUP est confirmée pour le ${date} à ${time}.\n\n🖥️ Format : Visioconférence (Google Meet)\n🔗 Lien : ${link}\n\nMerci de vous connecter 5 minutes avant l'heure prévue.\n\nCordialement,\nL'équipe NS GROUP`;

    Swal.fire({
        title: '<i class="bi bi-camera-video-fill" style="color:#00d1ff;margin-right:6px;"></i>Envoyer le lien Meet',
        html: `
            <p style="color:#999;font-size:.83rem;margin-bottom:10px;">
                Message envoyé à <strong style="color:#fff">${escHtml(name)}</strong>
                ${email ? `<br><span style="font-size:.75rem;color:#555;">${escHtml(email)}</span>` : ''}
            </p>
            <div style="background:rgba(0,209,255,.07);border:1px solid rgba(0,209,255,.2);
                border-radius:9px;padding:10px 14px;font-size:.78rem;color:#00d1ff;margin-bottom:10px;word-break:break-all;">
                <i class="bi bi-camera-video"></i> <strong>Lien Meet :</strong><br>${link}
            </div>
            <div style="background:rgba(0,0,0,.3);border:1px solid #2a2a2a;border-radius:9px;padding:12px;
                font-size:.78rem;color:#bbb;line-height:1.7;text-align:left;white-space:pre-wrap;max-height:150px;overflow-y:auto;">${escHtml(msg)}</div>`,
        showCancelButton: true,
        confirmButtonColor: '#00d1ff',
        confirmButtonText: '<i class="bi bi-send-fill"></i> Envoyer',
        cancelButtonText: 'Annuler',
        background: '#141414', color: '#fff', width: 520
    }).then(r => {
        if (!r.isConfirmed) return;
        _envoyerContact(id, 'online', link, msg, email, phone, name, date, time, '');
    });
}

function contactPresentiel(id, name, email, phone, date, time, company) {
    const lieu = `Akpakpa Sènandé, Immeuble en face du Pressing Océan en laissant la station Orthogone`;
    const msg  = `Bonjour ${name},\n\nVotre consultation NS GROUP est confirmée pour le ${date} à ${time}.\n\n🏢 Format : Présentiel\n📍 Lieu : ${lieu}\n\nMerci de vous présenter 10 minutes avant, muni(e) d'une pièce d'identité.\n\nCordialement,\nL'équipe NS GROUP`;

    Swal.fire({
        title: '<i class="bi bi-building" style="color:#28a745;margin-right:6px;"></i>Confirmer le présentiel',
        html: `
            <p style="color:#999;font-size:.83rem;margin-bottom:10px;">
                Confirmation envoyée à <strong style="color:#fff">${escHtml(name)}</strong>
            </p>
            <div style="background:rgba(40,167,69,.07);border:1px solid rgba(40,167,69,.2);
                border-radius:9px;padding:10px 14px;font-size:.78rem;color:#28a745;margin-bottom:10px;">
                <i class="bi bi-geo-alt-fill"></i> <strong>Lieu :</strong> ${lieu}
            </div>
            <div style="background:rgba(0,0,0,.3);border:1px solid #2a2a2a;border-radius:9px;padding:12px;
                font-size:.78rem;color:#bbb;line-height:1.7;text-align:left;white-space:pre-wrap;max-height:150px;overflow-y:auto;">${escHtml(msg)}</div>`,
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        confirmButtonText: '<i class="bi bi-send-fill"></i> Confirmer & Envoyer',
        cancelButtonText: 'Annuler',
        background: '#141414', color: '#fff', width: 520
    }).then(r => {
        if (!r.isConfirmed) return;
        _envoyerContact(id, 'presentiel', '', msg, email, phone, name, date, time, company);
    });
}

function _envoyerContact(id, format, link, msg, email, phone, name, date, time, company) {
    fetch('backup/contact_client.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ dossier_id: id, format, meet_link: link, message: msg,
            client_email: email, client_phone: phone, client_name: name,
            book_date: date, book_time: time, company })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            Swal.fire({ icon: 'success', title: 'Client notifié !',
                html: `Message envoyé avec succès.<br><small style="color:#666;">L'admin a été informé.</small>`,
                background: '#141414', color: '#fff', timer: 2500, showConfirmButton: false
            }).then(() => location.reload());
        } else {
            Swal.fire({ icon: 'error', title: 'Erreur', text: data.error || 'Erreur inconnue',
                background: '#141414', color: '#fff' });
        }
    })
    .catch(() => {
        Swal.fire({ icon: 'success', title: 'Enregistré',
            background: '#141414', color: '#fff', timer: 2000, showConfirmButton: false
        }).then(() => location.reload());
    });
}


/* ════════════════════════════════════════════════════════════════
   §JS-6. ACCUSÉ RÉCEPTION DIRECTIVE
   ════════════════════════════════════════════════════════════════ */
function accuserReception(id) {
    fetch('backup/ack_directive.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            // Mise à jour visuelle sans rechargement
            const item   = document.getElementById(`dir-item-${id}`);
            const badge  = document.getElementById(`dir-new-badge-${id}`);
            const action = document.getElementById(`dir-action-${id}`);

            if (item)   { item.classList.remove('unread'); item.classList.add('read'); }
            if (badge)  badge.remove();
            if (action) action.innerHTML = `<span style="color:#00d1ff;font-size:.72rem;"><i class="bi bi-check2-all"></i> Lu</span>`;

            // Décrémenter le compteur stat
            const statVal = document.getElementById('stat-unread-dir');
            if (statVal) {
                const newVal = Math.max(0, (parseInt(statVal.textContent) || 0) - 1);
                statVal.textContent = newVal;
                if (newVal === 0) {
                    const card = statVal.closest('.stat-card');
                    if (card) {
                        card.style.setProperty('--accent', '#28a745');
                        card.style.setProperty('--accent-bg', 'rgba(40,167,69,.1)');
                        const icon = card.querySelector('.stat-icon i');
                        if (icon) icon.className = 'bi bi-megaphone';
                    }
                }
            }

            Swal.fire({ toast: true, position: 'top-end', icon: 'success',
                title: 'Directive marquée lue', showConfirmButton: false, timer: 1500,
                background: '#1a1a1a', color: '#fff' });
        }
    })
    .catch(() => {
        Swal.fire({ toast: true, position: 'top-end', icon: 'error',
            title: 'Erreur de connexion', showConfirmButton: false, timer: 2000,
            background: '#1a1a1a', color: '#fff' });
    });
}


/* ════════════════════════════════════════════════════════════════
   §JS-7. POLLING MISES À JOUR (dossiers + directives)
   ════════════════════════════════════════════════════════════════ */
function checkForUpdates() {
    fetch('backup/check_manager_updates.php')
        .then(r => r.json())
        .then(data => {
            const newCount = parseInt(data.unread_count, 10) || 0;
            if (newCount > lastDossierCount && lastDossierCount !== 0) {
                notifSound.play().catch(() => {});
                Swal.fire({ toast: true, position: 'top-end', icon: 'info',
                    title: 'Nouveau dossier assigné !',
                    showConfirmButton: false, timer: 3500,
                    background: '#1a1a1a', color: '#fff' });
                setTimeout(() => location.reload(), 4000);
            }
            lastDossierCount = newCount;
        })
        .catch(() => {});
}
setInterval(checkForUpdates, 5000);


/* ════════════════════════════════════════════════════════════════
   §JS-8. SYSTÈME DE CHAT MANAGER ↔ ADMINS
   ════════════════════════════════════════════════════════════════ */
let currentAdminId   = null;   // ID de l'admin en cours de conversation
let msgCache         = {};     // { adminId: [{id, from, text, time}] }
let unreadCounts     = {};     // { adminId: number }
let convPollingTimer = null;   // setInterval pour le polling des messages
let lastMsgIds       = {};     // { adminId: lastMsgId } pour détecter les nouveaux messages

/* ── Ouvrir / fermer le panel ── */
function toggleChatPanel() {
    const panel  = document.getElementById('chatPanel');
    const isOpen = panel.classList.contains('open');

    if (isOpen) {
        panel.style.opacity   = '0';
        panel.style.transform = 'scale(0.9) translateY(20px)';
        setTimeout(() => { panel.classList.remove('open'); panel.style.display = 'none'; }, 250);
        document.getElementById('chatBtnIcon').className = 'bi bi-chat-dots-fill';
    } else {
        panel.style.display = 'flex';
        panel.classList.add('open');
        panel.style.opacity   = '1';
        panel.style.transform = 'scale(1) translateY(0)';
        document.getElementById('chatBtnIcon').className = 'bi bi-x-lg';
        renderAdminsList();
    }
}

/* ── Afficher la liste des admins ── */
function renderAdminsList() {
    const list = document.getElementById('chatAdminsList');
    const count = ADMINS_DATA.length;
    document.getElementById('chatOnlineCount').textContent =
        count > 0 ? `${count} admin${count > 1 ? 's' : ''} disponible${count > 1 ? 's' : ''}` : 'Aucun admin actif';

    if (!count) {
        list.innerHTML = `<div class="chat-empty"><i class="bi bi-people"></i><p>Aucun administrateur actif</p></div>`;
        return;
    }

    list.innerHTML = ADMINS_DATA.map(admin => {
        const initials  = getInitials(`${admin.first_name} ${admin.last_name}`);
        const color     = getAvatarColor(admin.id);
        const unread    = unreadCounts[admin.id] || 0;
        const msgs      = msgCache[admin.id] || [];
        const lastMsg   = msgs[msgs.length - 1];
        const preview   = lastMsg
            ? lastMsg.text.substring(0, 34) + (lastMsg.text.length > 34 ? '…' : '')
            : 'Commencer la discussion';

        return `
        <div class="chat-admin-item" onclick="openConversation(${admin.id}, '${escHtml(admin.first_name + ' ' + admin.last_name)}')">
            <div class="chat-avatar" style="background:${color};">${initials}</div>
            <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                    <span style="font-size:.85rem;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        ${escHtml(admin.first_name + ' ' + admin.last_name)}
                    </span>
                    ${unread > 0
                        ? `<span style="background:#ff4444;color:#fff;font-size:.6rem;font-weight:800;
                                        padding:2px 6px;border-radius:10px;flex-shrink:0;">${unread}</span>`
                        : ''}
                </div>
                <div style="font-size:.72rem;color:#444;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    ${escHtml(preview)}
                </div>
            </div>
        </div>`;
    }).join('');
}

/* ── Ouvrir une conversation avec un admin ── */
function openConversation(adminId, adminName) {
    currentAdminId = adminId;

    // Réinitialiser le badge non-lu pour cet admin
    unreadCounts[adminId] = 0;
    updateChatBadge();

    // Basculer vers la vue conversation
    document.getElementById('chatAdminsList').style.display   = 'none';
    const conv = document.getElementById('chatConversation');
    conv.style.display = 'flex';

    // Mettre à jour l'en-tête conversation
    const color = getAvatarColor(adminId);
    const avatarEl = document.getElementById('convAvatar');
    avatarEl.textContent = getInitials(adminName);
    avatarEl.style.background = color;
    document.getElementById('convName').textContent = adminName;

    // Charger les messages immédiatement
    loadMessages(adminId);

    // Polling toutes les 3s tant que la conversation est ouverte
    if (convPollingTimer) clearInterval(convPollingTimer);
    convPollingTimer = setInterval(() => {
        if (currentAdminId) loadMessages(currentAdminId, true);
    }, 3000);

    // Focus sur le champ de saisie
    setTimeout(() => document.getElementById('convInput')?.focus(), 200);
}

/* ── Retour à la liste des admins ── */
function backToList() {
    currentAdminId = null;
    if (convPollingTimer) { clearInterval(convPollingTimer); convPollingTimer = null; }
    document.getElementById('chatConversation').style.display = 'none';
    document.getElementById('chatAdminsList').style.display   = 'block';
    renderAdminsList();
}

/* ── Charger les messages depuis le serveur ──
   Utilise le schéma existant : chat_messages.php?manager_id=ID
   La table stocke admin_id + manager_id + from_role (ENUM 'admin'|'manager')
*/
function loadMessages(adminId, silentMode = false) {
    fetch(`backup/chat_messages.php?manager_id=<?= (int)$user_id ?>`)
        .then(r => {
            if (!r.ok) throw new Error(`HTTP ${r.status}`);
            return r.json();
        })
        .then(data => {
            const messages = data.messages || [];

            const prevCount = msgCache[adminId]?.length || 0;
            const hasNew    = messages.length !== prevCount;

            msgCache[adminId] = messages;

            if (!silentMode || hasNew) {
                renderMessages(adminId);
            }

            // Son + badge si nouveaux messages reçus en arrière-plan
            if (silentMode && hasNew && currentAdminId !== adminId) {
                const newCount = messages.length - prevCount;
                if (newCount > 0) {
                    unreadCounts[adminId] = (unreadCounts[adminId] || 0) + newCount;
                    updateChatBadge();
                    notifSound.play().catch(() => {});
                }
            }
        })
        .catch(err => {
            if (!silentMode) renderMessages(adminId);
            console.warn('Chat: erreur chargement messages', err);
        });
}

/* ── Afficher les messages dans la zone de conversation ── */
function renderMessages(adminId) {
    const container = document.getElementById('convMessages');
    if (!container) return;

    const msgs = msgCache[adminId] || [];

    if (!msgs.length) {
        container.innerHTML = `
            <div class="chat-empty" style="padding:30px 10px;">
                <i class="bi bi-chat" style="color:#222;"></i>
                <p>Aucun message. Commencez la discussion !</p>
            </div>`;
        return;
    }

    const wasAtBottom = container.scrollHeight - container.scrollTop - container.clientHeight < 60;

    container.innerHTML = msgs.map(msg => {
        // from_role = 'manager' → message envoyé par moi (côté droit)
        // from_role = 'admin'   → message reçu de l'admin (côté gauche)
        const isOut = (msg.from === 'manager');
        return `
        <div class="msg-wrap" style="align-items:${isOut ? 'flex-end' : 'flex-start'}">
            <div class="msg-bubble ${isOut ? 'msg-out' : 'msg-in'}">${escHtml(msg.text || '')}</div>
            <div class="msg-time">${msg.time || ''}</div>
        </div>`;
    }).join('');

    // Scroll automatique vers le bas si on y était déjà
    if (wasAtBottom || !msgs.length) {
        container.scrollTop = container.scrollHeight;
    }
}

/* ── Envoyer un message ── */
function sendMessage() {
    const input = document.getElementById('convInput');
    const text  = (input?.value || '').trim();
    if (!text || !currentAdminId) return;

    input.value = '';
    input.style.height = 'auto';
    input.focus();

    // Ajout optimiste en local (from_role='manager' comme en DB)
    if (!msgCache[currentAdminId]) msgCache[currentAdminId] = [];
    msgCache[currentAdminId].push({
        from: 'manager',
        text: text,
        time: formatTime(new Date())
    });
    renderMessages(currentAdminId);

    // Envoi au serveur — paramètres conformes au schema existant :
    // manager_id (ID du manager), from ('manager'), message
    fetch('backup/chat_send.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            manager_id: '<?= (int)$user_id ?>',
            from:       'manager',
            message:    text
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            loadMessages(currentAdminId, true);
        } else {
            console.warn('Chat: erreur envoi', data.error);
        }
    })
    .catch(err => console.warn('Chat: erreur réseau', err));
}

/* ── Gestion du clavier (Entrée = envoyer, Shift+Entrée = saut de ligne) ── */
function handleChatKey(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
}

/* ── Auto-resize du textarea ── */
function autoResize(el) {
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 100) + 'px';
}

/* ── Mettre à jour le badge de non-lus sur le bouton flottant ── */
function updateChatBadge() {
    const total = Object.values(unreadCounts).reduce((a, b) => a + b, 0);
    const badge = document.getElementById('chatUnreadBadge');
    if (!badge) return;
    if (total > 0) {
        badge.style.display = 'flex';
        badge.textContent   = total > 9 ? '9+' : String(total);
    } else {
        badge.style.display = 'none';
    }
}

/* ── Polling des nouveaux messages en arrière-plan (panel fermé ou liste visible) ──
   Vérifie uniquement le nombre de messages pour économiser la bande passante
*/
function pollNewMessages() {
    if (currentAdminId) return; // La conversation ouverte a son propre polling

    ADMINS_DATA.forEach(admin => {
        fetch(`backup/chat_messages.php?manager_id=<?= (int)$user_id ?>&count_only=1`)
            .then(r => r.json())
            .then(data => {
                const serverCount = parseInt(data.count, 10) || 0;
                const localCount  = msgCache[admin.id]?.length || 0;

                if (serverCount > localCount) {
                    const diff = serverCount - localCount;
                    unreadCounts[admin.id] = (unreadCounts[admin.id] || 0) + diff;
                    updateChatBadge();

                    const panel = document.getElementById('chatPanel');
                    if (!panel.classList.contains('open')) {
                        notifSound.play().catch(() => {});
                    }
                }
            })
            .catch(() => {});
    });
}
setInterval(pollNewMessages, 10000);


/* ════════════════════════════════════════════════════════════════
   §JS-9. INIT AU CHARGEMENT
   ════════════════════════════════════════════════════════════════ */
document.addEventListener('DOMContentLoaded', () => {
    // Pré-charger les messages pour les aperçus de la liste
    ADMINS_DATA.forEach(admin => {
        fetch(`backup/chat_messages.php?manager_id=<?= (int)$user_id ?>`)
            .then(r => r.json())
            .then(data => { msgCache[admin.id] = data.messages || []; })
            .catch(() => {});
    });
});
</script>

</body>
</html>