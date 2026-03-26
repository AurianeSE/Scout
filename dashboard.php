<?php
/* ╔══════════════════════════════════════════════════════════════╗
   ║  dashboard.php — Dashboard Client NS GROUP                   ║
   ╠══════════════════════════════════════════════════════════════╣
   ║  §PHP-1  Init & Authentification                             ║
   ║  §PHP-2  Détection colonne consultant + auto-sync            ║
   ║  §PHP-3  Requêtes DB                                         ║
   ║  §PHP-4  Helper getRdvBadge()                                ║
   ║  §HTML   Page (sidebar, bandeaux, stats, historique, modals) ║
   ║  §CSS    Styles inline                                        ║
   ║  §JS     Scripts en bas de page                              ║
   ╚══════════════════════════════════════════════════════════════╝ */

/* ════════════════════════════════════════════════════════════════
   §PHP-1. INIT & AUTHENTIFICATION
   ════════════════════════════════════════════════════════════════ */
error_reporting(E_ALL);
ini_set('display_errors', 0);
session_start();
require_once 'backup/db_config.php';
date_default_timezone_set('Africa/Porto-Novo');

if (!isset($_SESSION['user_token'])) {
    header('Location: login.php');
    exit();
}

$stmt = $conn->prepare("
    SELECT id, first_name, last_name, email
    FROM users WHERE id = :id AND token = :token LIMIT 1
");
$stmt->execute([':id' => $_SESSION['user_id'], ':token' => $_SESSION['user_token']]);

if ($stmt->rowCount() === 0) {
    session_destroy();
    header('Location: login.php?error=expired');
    exit();
}

$user              = $stmt->fetch(PDO::FETCH_ASSOC);
$user['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
$uid               = (int)$_SESSION['user_id'];


/* ════════════════════════════════════════════════════════════════
   §PHP-2. DÉTECTION COLONNE CONSULTANT + AUTO-SYNC
   ════════════════════════════════════════════════════════════════ */
$cols   = $conn->query("SHOW COLUMNS FROM appointments")->fetchAll(PDO::FETCH_COLUMN);
$fk_col = in_array('consultant_id', $cols) ? 'consultant_id'
        : (in_array('manager_id',   $cols) ? 'manager_id' : null);

if ($fk_col === 'consultant_id') {
    $conn->exec("
        UPDATE appointments a
        INNER JOIN client_files cf ON cf.appointment_id = a.id
        SET a.consultant_id = cf.manager_id
        WHERE cf.manager_id IS NOT NULL AND a.consultant_id IS NULL
    ");
}


/* ════════════════════════════════════════════════════════════════
   §PHP-3. REQUÊTES DB
   ════════════════════════════════════════════════════════════════ */

/* ── 3-a. Consultant assigné (dernier RDV) ── */
$assigned_consultant = null;
$manager_name        = 'Non assigné';
$manager_initial     = '?';

if ($fk_col) {
    $stmt_m = $conn->prepare("
        SELECT CONCAT(u.first_name,' ',u.last_name) AS full_name, u.email, u.id
        FROM appointments a
        INNER JOIN users u ON u.id = a.{$fk_col}
        WHERE a.user_id = :uid AND a.{$fk_col} IS NOT NULL
        ORDER BY a.book_date DESC, a.book_time DESC LIMIT 1
    ");
    $stmt_m->execute([':uid' => $uid]);
    $assigned_consultant = $stmt_m->fetch(PDO::FETCH_ASSOC);
    if ($assigned_consultant) {
        $manager_name    = $assigned_consultant['full_name'];
        $manager_initial = strtoupper(substr($manager_name, 0, 1));
    }
}

/* ── 3-b. Historique consultations ── */
$sql_cols = $fk_col
    ? "a.{$fk_col} AS consultant_id, COALESCE(CONCAT(u.first_name,' ',u.last_name),'Non assigné') AS consultant_name"
    : "NULL AS consultant_id, 'Non assigné' AS consultant_name";
$sql_join = $fk_col ? "LEFT JOIN users u ON u.id = a.{$fk_col}" : "";

$stmt_h = $conn->prepare("
    SELECT
        a.id, a.book_date, a.book_time, a.need, a.description, a.format,
        a.is_paid, a.is_completed, a.is_free,
        a.status        AS appt_status,
        a.status_reason, a.cancelled_by,
        {$sql_cols},
        cf.status       AS dossier_status
    FROM appointments a
    {$sql_join}
    LEFT JOIN client_files cf ON cf.appointment_id = a.id
    WHERE a.user_id = :uid
    ORDER BY a.book_date DESC, a.book_time DESC
    LIMIT 5
");
$stmt_h->bindParam(':uid', $uid, PDO::PARAM_INT);
$stmt_h->execute();
$appointments = $stmt_h->fetchAll(PDO::FETCH_ASSOC);

/* ── 3-c. Badge offre / tarif ── */
$stmt_c = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE user_id = ?");
$stmt_c->execute([$uid]);
$total_rdv    = (int)$stmt_c->fetchColumn();
$status_text  = ($total_rdv === 0) ? 'Votre première séance est offerte'   : 'Prochaine séance : Tarif standard';
$status_icon  = ($total_rdv === 0) ? 'bi-gift'                             : 'bi-credit-card';
$status_color = ($total_rdv === 0) ? '#00d1ff'                             : '#ffd700';

/* ── 3-d. Statistiques ── */
$BASE_MISSIONS = 53;
$stmt_done     = $conn->query("
    SELECT COUNT(*) FROM appointments
    WHERE status='accepted' AND CONCAT(book_date,' ',book_time) < NOW()
");
$missions_affichees = $BASE_MISSIONS + (int)$stmt_done->fetchColumn();

$stmt_enc = $conn->prepare("
    SELECT COUNT(*) FROM appointments
    WHERE user_id=? AND status='accepted' AND CONCAT(book_date,' ',book_time) >= NOW()
");
$stmt_enc->execute([$uid]);
$rdv_en_cours = (int)$stmt_enc->fetchColumn();

/* ── 3-e. Consultations terminées sans avis ── */
$pending_reviews  = [];
$reviews_table_ok = false;
try {
    $conn->query("SELECT 1 FROM consultant_reviews LIMIT 1");
    $reviews_table_ok = true;
} catch (Exception $e) { /* table absente → bandeaux masqués */ }

if ($fk_col && $reviews_table_ok) {
    try {
        $stmt_pr = $conn->prepare("
            SELECT
                a.id            AS appointment_id,
                a.book_date,
                a.book_time,
                a.{$fk_col}     AS consultant_id,
                COALESCE(CONCAT(u.first_name,' ',u.last_name),'Non assigné') AS consultant_name
            FROM appointments a
            LEFT JOIN users u              ON u.id = a.{$fk_col}
            LEFT JOIN client_files  cf     ON cf.appointment_id = a.id
            LEFT JOIN consultant_reviews cr
                   ON cr.appointment_id = a.id AND cr.user_id = :uid2
            WHERE a.user_id = :uid
              AND cr.id IS NULL
              AND (
                    cf.status = 'termine'
                    OR (
                        a.status  = 'accepted'
                        AND CONCAT(a.book_date,' ',a.book_time) < NOW()
                    )
                  )
            ORDER BY a.book_date DESC
            LIMIT 5
        ");
        $stmt_pr->execute([':uid' => $uid, ':uid2' => $uid]);
        $pending_reviews = $stmt_pr->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $pending_reviews = [];
    }
}

/* ── 3-f. Compteur notifications non lues ── */
$_unreadCount = 0;
try {
    $stmt_un = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
    $stmt_un->execute([$uid]);
    $_unreadCount = (int)$stmt_un->fetchColumn();
} catch (Exception $e) {}


/* ════════════════════════════════════════════════════════════════
   §PHP-4. HELPER — Badge statut d'un RDV
   ════════════════════════════════════════════════════════════════ */
function getRdvBadge(array $app): array {
    $rdvDT = new DateTime($app['book_date'] . ' ' . $app['book_time']);
    $isPast = ($rdvDT < new DateTime());
    $s      = $app['appt_status'] ?? 'pending';

    if (($app['dossier_status'] ?? '') === 'termine') {
        return ['color' => '#28a745', 'label' => 'Terminé',    'icon' => 'bi-check-circle-fill'];
    }
    if ($s === 'accepted' && $isPast) {
        return ['color' => '#28a745', 'label' => 'Terminé',    'icon' => 'bi-check-circle-fill'];
    }
    return match($s) {
        'accepted' => ['color' => '#00d1ff', 'label' => 'Confirmé',    'icon' => 'bi-calendar-check-fill'],
        'refused'  => ['color' => '#dc3545', 'label' => 'Refusé',      'icon' => 'bi-x-circle-fill'],
        default    => $isPast
                      ? ['color' => '#6c757d', 'label' => 'Expiré',    'icon' => 'bi-dash-circle']
                      : ['color' => '#ffc107', 'label' => 'En attente','icon' => 'bi-hourglass-split'],
    };
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NS GROUP — Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style-dashboard.css">
    <style>

    /* ═══════════════════════════════════════════════════════════
       §CSS-A. TOAST — Confirmation RDV
       FIX: position:relative sur .rdv-toast pour le bouton close absolu
       ═══════════════════════════════════════════════════════════ */
    .rdv-toast {
        position: fixed;
        bottom: 28px; right: 28px; z-index: 99999;
        max-width: 380px; width: calc(100% - 40px);
        background: #111;
        border: 1px solid rgba(40,167,69,.35); border-left: 4px solid #28a745;
        border-radius: 16px; padding: 18px 20px;
        box-shadow: 0 20px 60px rgba(0,0,0,.6);
        display: flex; gap: 14px; align-items: flex-start;
        animation: toastIn .4s cubic-bezier(.34,1.56,.64,1);
    }
    .rdv-toast.hiding { animation: toastOut .3s ease forwards; }
    @keyframes toastIn  { from{opacity:0;transform:translateX(60px) scale(.95)} to{opacity:1;transform:translateX(0) scale(1)} }
    @keyframes toastOut { to  {opacity:0;transform:translateX(60px) scale(.95)} }
    .rdv-toast-icon     { width:44px;height:44px;border-radius:12px;flex-shrink:0;background:rgba(40,167,69,.12);color:#28a745;display:flex;align-items:center;justify-content:center;font-size:1.3rem; }
    .rdv-toast-title    { font-size:.9rem;font-weight:800;color:#fff;margin-bottom:4px; }
    .rdv-toast-sub      { font-size:.78rem;color:#888;line-height:1.5; }
    .rdv-toast-meta     { display:flex;gap:10px;flex-wrap:wrap;margin-top:10px; }
    .rdv-toast-chip     { display:inline-flex;align-items:center;gap:5px;font-size:.72rem;font-weight:700;padding:4px 10px;border-radius:20px; }
    .chip-green  { background:rgba(40,167,69,.12);  color:#28a745; }
    .chip-cyan   { background:rgba(0,209,255,.12);  color:#00d1ff; }
    .chip-orange { background:rgba(255,94,20,.12);  color:#ff5e14; }
    /* FIX: position:absolute nécessite un parent position:relative */
    .rdv-toast-close    { position:absolute;top:12px;right:14px;background:none;border:none;color:#444;font-size:.85rem;cursor:pointer;transition:color .2s; }
    .rdv-toast-close:hover { color:#fff; }
    .rdv-toast-progress { position:absolute;bottom:0;left:0;height:3px;background:#28a745;border-radius:0 0 16px 16px;animation:rdvProgress 6s linear forwards; }
    @keyframes rdvProgress { from{width:100%} to{width:0} }

    /* ═══════════════════════════════════════════════════════════
       §CSS-B. BANDEAUX — Consultations à évaluer
       ═══════════════════════════════════════════════════════════ */
    .review-banner {
        background: linear-gradient(135deg,rgba(255,193,7,.07),rgba(255,94,20,.05));
        border: 1px solid rgba(255,193,7,.25); border-left: 4px solid #ffc107;
        border-radius: 16px; padding: 20px 24px; margin-bottom: 14px;
        display: flex; align-items: center; justify-content: space-between;
        gap: 16px; flex-wrap: wrap;
        animation: fadeSlideIn .35s ease both;
    }
    @keyframes fadeSlideIn { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:translateY(0)} }
    .review-banner-left  { display:flex;align-items:center;gap:14px; }
    .review-banner-icon  { width:48px;height:48px;border-radius:12px;background:rgba(255,193,7,.12);color:#ffc107;display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0; }
    .review-banner-title { font-size:.95rem;font-weight:700;color:#fff;margin-bottom:3px; }
    .review-banner-sub   { font-size:.78rem;color:#888; }
    .btn-noter {
        background: linear-gradient(135deg,#ffc107,#ff9500);
        color: #0b0b0b; border: none; padding: 10px 20px; border-radius: 10px;
        font-size: .82rem; font-weight: 800; font-family: inherit; cursor: pointer;
        display: inline-flex; align-items: center; gap: 7px;
        transition: all .2s; white-space: nowrap; flex-shrink: 0;
    }
    .btn-noter:hover { filter:brightness(1.1); transform:translateY(-1px); }

    /* ═══════════════════════════════════════════════════════════
       §CSS-C. STATS + PROMO
       ═══════════════════════════════════════════════════════════ */
    .stats-grid { display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:20px; }
    .promo-card {
        background: linear-gradient(135deg,#ff5e14 0%,#1a1a1a 100%);
        padding: 30px; border-radius: 20px; border: 1px solid rgba(255,94,20,.3);
        display: flex; justify-content: space-between; align-items: center;
        color: white; position: relative; overflow: hidden;
        margin-top: 30px; flex-wrap: wrap; gap: 20px;
    }
    .promo-card-bg    { position:absolute;right:-20px;bottom:-20px;font-size:150px;opacity:.05;color:white;pointer-events:none; }
    .promo-card-inner { position:relative;z-index:2; }
    .promo-card h2    { margin:0;font-size:1.5rem;font-weight:800; }
    .promo-card p     { margin:5px 0 15px;opacity:.8; }
    .promo-badge      { display:inline-flex;align-items:center;gap:8px;background:rgba(0,0,0,.3);padding:5px 15px;border-radius:50px;font-size:.85rem; }
    .btn-promo        { background:white;color:#ff5e14;padding:14px 30px;border-radius:12px;font-weight:700;text-decoration:none;transition:.3s;box-shadow:0 10px 20px rgba(0,0,0,.2);display:flex;align-items:center;gap:10px; }
    .btn-promo:hover  { transform:translateY(-2px);box-shadow:0 14px 28px rgba(0,0,0,.3); }

    /* ═══════════════════════════════════════════════════════════
       §CSS-D. TABLEAU HISTORIQUE
       ═══════════════════════════════════════════════════════════ */
    .history-wrap { background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08);border-radius:20px;overflow:hidden; }
    .history-table { width:100%;border-collapse:collapse;color:white;text-align:left; }
    .history-table thead tr { background:rgba(255,94,20,.1);color:#ff5e14;font-size:.85rem;text-transform:uppercase;letter-spacing:1px; }
    .history-table th,
    .history-table td  { padding:15px 20px; }
    .history-table tbody tr { border-bottom:1px solid rgba(255,255,255,.05);transition:background .2s; }
    .history-table tbody tr:last-child { border-bottom:none; }
    .history-table tbody tr:hover { background:rgba(255,255,255,.025); }
    .consultant-avatar { width:32px;height:32px;border-radius:50%;background:#ff5e14;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;color:white;flex-shrink:0; }
    .status-pill { padding:5px 12px;border-radius:50px;font-size:.82rem;font-weight:600;display:inline-flex;align-items:center;gap:6px; }
    .btn-details { background:rgba(255,255,255,.1);border:none;color:white;padding:6px 14px;border-radius:8px;cursor:pointer;font-size:.82rem;font-family:inherit;transition:.2s;display:inline-flex;align-items:center;gap:5px; }
    .btn-details:hover { background:rgba(255,255,255,.18); }

    /* ═══════════════════════════════════════════════════════════
       §CSS-E. MODAL — Détails RDV
       ═══════════════════════════════════════════════════════════ */
    .modal-overlay  { display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);backdrop-filter:blur(6px);z-index:9999;align-items:center;justify-content:center; }
    .modal-overlay.active { display:flex; }
    .modal-content  { background:#141414;border:1px solid rgba(255,255,255,.08);border-radius:20px;width:560px;max-width:94%;max-height:88vh;overflow-y:auto;padding:32px;color:white;box-shadow:0 30px 80px rgba(0,0,0,.6);position:relative;animation:slideUp .3s ease; }
    @keyframes slideUp { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
    .close-btn      { position:absolute;top:16px;right:16px;width:34px;height:34px;border-radius:50%;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#aaa;font-size:1rem;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:.2s; }
    .close-btn:hover { background:rgba(255,94,20,.2);border-color:#ff5e14;color:#ff5e14; }
    .modal-grid      { display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px; }
    .modal-info-card { display:flex;align-items:center;gap:12px;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);border-radius:12px;padding:14px; }
    .modal-info-icon { width:38px;height:38px;border-radius:10px;background:rgba(255,94,20,.12);display:flex;align-items:center;justify-content:center;font-size:1.05rem;color:#ff5e14;flex-shrink:0; }
    .modal-info-label { display:block;font-size:.7rem;color:#666;text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px; }
    .modal-info-value { display:block;font-size:.88rem;font-weight:600;color:#f0f0f0; }
    .modal-desc-block { background:rgba(255,255,255,.02);border:1px solid rgba(255,255,255,.06);border-radius:12px;padding:16px;margin-bottom:14px; }
    .modal-desc-text  { margin:8px 0 0;font-size:.88rem;color:#bbb;line-height:1.65; }
    .modal-alert-block { background:rgba(255,68,68,.05);border:1px solid rgba(255,68,68,.15);border-radius:10px;padding:12px;margin-bottom:10px;display:flex;gap:10px;align-items:flex-start;font-size:.83rem;color:#ff8888; }
    .status-badge  { font-size:.7rem;font-weight:700;padding:4px 12px;border-radius:20px;display:inline-block;margin-bottom:8px; }
    .sb-confirme   { background:rgba(0,209,255,.12);   color:#00d1ff; }
    .sb-termine    { background:rgba(40,167,69,.12);   color:#28a745; }
    .sb-refuse     { background:rgba(220,53,69,.12);   color:#dc3545; }
    .sb-attente    { background:rgba(255,193,7,.12);   color:#ffc107; }
    .sb-expire     { background:rgba(108,117,125,.12); color:#6c757d; }

    /* ═══════════════════════════════════════════════════════════
       §CSS-F. MODAL — Formulaire évaluation
       ═══════════════════════════════════════════════════════════ */
    .review-modal-overlay { display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);backdrop-filter:blur(6px);z-index:9999;align-items:center;justify-content:center; }
    .review-modal-overlay.active { display:flex; }
    .review-modal      { background:#141414;border:1px solid #252525;border-radius:20px;padding:28px;width:100%;max-width:480px;margin:16px;animation:slideUp .3s ease;position:relative; }
    .review-modal-head { display:flex;align-items:center;gap:10px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #222; }
    .review-modal-head h3 { font-size:.95rem;font-weight:700;color:#fff;margin:0;flex:1; }
    .review-modal-close   { background:transparent;border:none;color:#555;font-size:1.1rem;cursor:pointer;padding:4px;border-radius:6px;transition:color .2s; }
    .review-modal-close:hover { color:#fff; }
    .review-consultant-tag { display:flex;align-items:center;gap:10px;background:rgba(255,94,20,.06);border:1px solid rgba(255,94,20,.15);border-radius:10px;padding:10px 14px;margin-bottom:18px; }
    .review-consultant-av  { width:36px;height:36px;border-radius:50%;background:#ff5e14;color:#fff;font-weight:800;display:flex;align-items:center;justify-content:center;font-size:.9rem;flex-shrink:0; }
    .review-consultant-name { font-size:.85rem;font-weight:700;color:#fff; }
    .review-consultant-role { font-size:.7rem;color:#ff5e14;font-weight:600; }
    /* Étoiles RTL */
    .star-group       { display:flex;flex-direction:row-reverse;gap:8px;justify-content:center;margin:16px 0; }
    .star-group input { display:none; }
    .star-group label { font-size:2.2rem;color:#2a2a2a;cursor:pointer;transition:color .15s,transform .15s;line-height:1; }
    .star-group input:checked ~ label,
    .star-group label:hover,
    .star-group label:hover ~ label { color:#ffc107; }
    .star-group label:hover          { transform:scale(1.15); }
    .star-label-row   { display:flex;justify-content:space-between;font-size:.65rem;color:#444;margin:-10px 0 14px;padding:0 4px; }
    .review-field-label { font-size:.68rem;font-weight:700;color:#555;text-transform:uppercase;letter-spacing:.06em;display:block;margin-bottom:6px; }
    .review-textarea  { width:100%;background:#0d0d0d;border:1px solid #2a2a2a;border-radius:10px;padding:11px 14px;color:#e0e0e0;font-size:.83rem;font-family:inherit;outline:none;resize:vertical;min-height:90px;box-sizing:border-box;transition:border-color .2s; }
    .review-textarea:focus { border-color:#ffc107; }
    .star-error-msg   { font-size:.75rem;color:#ff6b6b;display:none;margin:-8px 0 10px;text-align:center; }
    .btn-submit-review { width:100%;padding:12px;background:linear-gradient(135deg,#ffc107,#ff9500);color:#0b0b0b;border:none;border-radius:10px;font-size:.88rem;font-weight:800;font-family:inherit;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;transition:all .2s;margin-top:14px; }
    .btn-submit-review:hover    { filter:brightness(1.08);transform:translateY(-1px); }
    .btn-submit-review:disabled { opacity:.6;cursor:not-allowed;transform:none; }

    /* ═══════════════════════════════════════════════════════════
       §CSS-G. Sidebar liens désactivés visuellement
       ═══════════════════════════════════════════════════════════ */
    .sidebar-links a.disabled-link {
        opacity: .4;
        cursor: not-allowed;
        pointer-events: none;
    }
    </style>
</head>
<body class="dashboard-body">

<!-- ════════════════════════════════════════════════════════════════
     SIDEBAR
     FIX: liens "Rendez-vous" et "Projets" pointent vers les bonnes pages
          (remplacé href="#" par des URLs réelles + classe disabled-link
           si la page n'existe pas encore)
     ════════════════════════════════════════════════════════════════ -->
<nav class="sidebar">
    <a href="index.php">
        <div class="sidebar-header">
            <img src="assets/img/logo_nsgroup.png" alt="NS GROUP" class="sidebar-logo">
        </div>
    </a>
    <div class="sidebar-links">
        <a href="dashboard.php" class="active"><i class="bi bi-speedometer2"></i> <span>Dashboard</span></a>
        <a href="check_consultation.php"><i class="bi bi-calendar-check"></i> <span>Rendez-vous</span></a>
        <a href="projets.php"><i class="bi bi-briefcase"></i> <span>Projets</span></a>
        <div class="sidebar-separator"></div>
        <a href="logout.php" class="logout"><i class="bi bi-box-arrow-left"></i> <span>Déconnexion</span></a>
    </div>
</nav>

<!-- Conteneur toasts JS -->
<div id="notification-container" style="position:fixed;top:20px;right:20px;z-index:10000;"></div>


<!-- ════════════════════════════════════════════════════════════════
     MAIN CONTENT
     ════════════════════════════════════════════════════════════════ -->
<main class="main-content">

    <?php require_once 'header.php'; ?>


    <!-- ──────────────────────────────────────────────────────────
         §HTML-1. BANDEAUX — Consultations à évaluer
         ────────────────────────────────────────────────────────── -->
    <?php if (!empty($pending_reviews)): ?>
    <section id="review-banners-wrap" style="margin-bottom:28px;">

        <div style="display:flex;align-items:center;gap:8px;margin-bottom:14px;">
            <i class="bi bi-star-fill" style="color:#ffc107;"></i>
            <span style="font-size:.78rem;font-weight:700;color:#ffc107;text-transform:uppercase;letter-spacing:.07em;">
                <?= count($pending_reviews) ?>
                consultation<?= count($pending_reviews) > 1 ? 's' : '' ?> à évaluer
            </span>
        </div>

        <?php foreach ($pending_reviews as $pr): ?>
        <div class="review-banner" data-appt="<?= (int)$pr['appointment_id'] ?>">
            <div class="review-banner-left">
                <div class="review-banner-icon"><i class="bi bi-star-half"></i></div>
                <div>
                    <div class="review-banner-title">
                        Évaluez votre consultation du
                        <?= date('d/m/Y', strtotime($pr['book_date'])) ?>
                        à <?= substr($pr['book_time'], 0, 5) ?>
                    </div>
                    <div class="review-banner-sub">
                        Consultant&nbsp;:
                        <strong style="color:#fff;"><?= htmlspecialchars($pr['consultant_name']) ?></strong>
                        &nbsp;·&nbsp; Votre avis nous aide à améliorer nos services
                    </div>
                </div>
            </div>
            <button class="btn-noter"
                    onclick="openReviewModal(
                        <?= (int)$pr['appointment_id'] ?>,
                        <?= json_encode($pr['consultant_name'], JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                        <?= json_encode(date('d/m/Y', strtotime($pr['book_date'])), JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                    )">
                <i class="bi bi-star-fill"></i> Laisser un avis
            </button>
        </div>
        <?php endforeach; ?>

    </section>
    <?php endif; ?>


    <!-- ──────────────────────────────────────────────────────────
         §HTML-2. STATISTIQUES
         ────────────────────────────────────────────────────────── -->
    <section class="stats-grid">

        <div class="card">
            <i class="bi bi-check-circle" style="color:#28a745;font-size:2rem;"></i>
            <div class="card-info">
                <h3><?= number_format($missions_affichees, 0, ',', ' ') ?>+</h3>
                <p>Consultations Terminées</p>
            </div>
        </div>

        <div class="card" style="border-left:4px solid #ff5e14;background:rgba(255,94,20,.05);">
            <div style="width:45px;height:45px;border-radius:10px;background:#ff5e14;color:white;
                        display:flex;align-items:center;justify-content:center;
                        font-weight:800;font-size:1.2rem;box-shadow:0 4px 10px rgba(255,94,20,.3);flex-shrink:0;">
                <?= htmlspecialchars($manager_initial) ?>
            </div>
            <div class="card-info">
                <h3 style="font-size:1.1rem;margin-bottom:2px;"><?= htmlspecialchars($manager_name) ?></h3>
                <p style="color:#ff5e14;font-weight:700;font-size:.7rem;text-transform:uppercase;letter-spacing:1px;">
                    <i class="bi bi-shield-check"></i>
                    <?= $assigned_consultant ? 'Expert Référent' : 'Aucun expert assigné' ?>
                </p>
            </div>
        </div>

        <div class="card">
            <i class="bi bi-clock-history" style="color:#ffc107;font-size:2rem;"></i>
            <div class="card-info">
                <h3><?= str_pad($rdv_en_cours, 2, '0', STR_PAD_LEFT) ?></h3>
                <p><?= $rdv_en_cours > 0 ? 'Séance(s) à venir' : 'Aucune séance prévue' ?></p>
            </div>
        </div>

    </section>


    <!-- ──────────────────────────────────────────────────────────
         §HTML-3. PROMO / CTA
         ────────────────────────────────────────────────────────── -->
    <div class="promo-card">
        <i class="bi bi-rocket-takeoff promo-card-bg"></i>
        <div class="promo-card-inner">
            <h2>Besoin d'un diagnostic ?</h2>
            <p>Planifiez votre prochaine séance stratégique en un clic.</p>
            <div class="promo-badge" style="border:1px solid <?= $status_color ?>33;color:<?= $status_color ?>;">
                <i class="bi <?= $status_icon ?>"></i>
                <span><?= htmlspecialchars($status_text) ?></span>
            </div>
        </div>
        <div class="promo-card-inner">
            <a href="check_consultation.php" class="btn-promo">
                <i class="bi bi-calendar-plus-fill"></i> Prendre rendez-vous
            </a>
        </div>
    </div>


    <!-- ──────────────────────────────────────────────────────────
         §HTML-4. HISTORIQUE DES CONSULTATIONS
         ────────────────────────────────────────────────────────── -->
    <section style="margin-top:40px;">

        <h3 style="color:white;margin-bottom:20px;font-weight:700;display:flex;align-items:center;gap:10px;">
            <i class="bi bi-clock-history" style="color:#ff5e14;"></i>
            Historique des consultations
        </h3>

        <div class="history-wrap">
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Date &amp; Heure</th>
                        <th>Besoin</th>
                        <th>Paiement</th>
                        <th>Statut</th>
                        <th>Consultant</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($appointments)): ?>
                    <?php foreach ($appointments as $app):
                        $badge         = getRdvBadge($app);
                        $hasConsultant = !empty($app['consultant_id']) && $app['consultant_name'] !== 'Non assigné';

                        /* FIX: JSON_HEX_APOS + JSON_HEX_QUOT pour éviter les conflits
                           de guillemets dans les attributs onclick */
                        $flags = JSON_HEX_APOS | JSON_HEX_QUOT;
                        $js_date       = json_encode(date('d/m/Y', strtotime($app['book_date'])), $flags);
                        $js_time       = json_encode(substr($app['book_time'], 0, 5), $flags);
                        $js_need       = json_encode($app['need']        ?? '', $flags);
                        $js_desc       = json_encode($app['description'] ?? '', $flags);
                        $js_format     = json_encode($app['format'] === 'online' ? 'Visioconférence' : 'Présentiel', $flags);
                        $js_consultant = json_encode($app['consultant_name'] ?? 'Non assigné', $flags);
                        $js_payment    = json_encode(!empty($app['is_paid']) ? 'Payé' : (!empty($app['is_free']) ? 'Gratuit' : 'Non payé'), $flags);
                        $js_label      = json_encode($badge['label'], $flags);
                        $js_reason     = json_encode($app['status_reason'] ?? '', $flags);
                        $js_cancelled  = json_encode($app['cancelled_by']   ?? '', $flags);
                    ?>
                    <tr>
                        <td>
                            <div style="font-weight:600;"><?= date('d/m/Y', strtotime($app['book_date'])) ?></div>
                            <div style="font-size:.8rem;color:#666;"><?= substr($app['book_time'], 0, 5) ?></div>
                        </td>
                        <td style="text-transform:capitalize;">
                            <?= htmlspecialchars($app['need'] ?? '—') ?>
                            <?php if (!empty($app['is_free'])): ?>
                                <span style="font-size:10px;background:#00d1ff22;color:#00d1ff;padding:2px 8px;border-radius:10px;margin-left:5px;">OFFERT</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($app['is_paid'])): ?>
                                <span style="color:#28a745;display:flex;align-items:center;gap:5px;"><i class="bi bi-check-circle-fill"></i> Validé</span>
                            <?php elseif (!empty($app['is_free'])): ?>
                                <span style="color:#00d1ff;display:flex;align-items:center;gap:5px;"><i class="bi bi-gift-fill"></i> Gratuite</span>
                            <?php else: ?>
                                <span style="color:#ffc107;display:flex;align-items:center;gap:5px;"><i class="bi bi-hourglass-split"></i> En attente</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-pill" style="background:<?= $badge['color'] ?>22;color:<?= $badge['color'] ?>;">
                                <i class="bi <?= $badge['icon'] ?>" style="font-size:.75rem;"></i>
                                <?= $badge['label'] ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($hasConsultant): ?>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <div class="consultant-avatar"><?= strtoupper(substr($app['consultant_name'], 0, 1)) ?></div>
                                    <span style="color:#00d1ff;font-weight:600;"><?= htmlspecialchars($app['consultant_name']) ?></span>
                                </div>
                            <?php else: ?>
                                <span style="background:#66666622;color:#999;padding:5px 12px;border-radius:50px;font-size:.75rem;">Non assigné</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <!-- FIX: data-attributes au lieu de paramètres inline → évite les conflits de quotes -->
                            <button class="btn-details"
                                    data-date="<?= htmlspecialchars(date('d/m/Y', strtotime($app['book_date']))) ?>"
                                    data-time="<?= htmlspecialchars(substr($app['book_time'], 0, 5)) ?>"
                                    data-need="<?= htmlspecialchars($app['need'] ?? '') ?>"
                                    data-desc="<?= htmlspecialchars($app['description'] ?? '') ?>"
                                    data-format="<?= htmlspecialchars($app['format'] === 'online' ? 'Visioconférence' : 'Présentiel') ?>"
                                    data-consultant="<?= htmlspecialchars($app['consultant_name'] ?? 'Non assigné') ?>"
                                    data-payment="<?= htmlspecialchars(!empty($app['is_paid']) ? 'Payé' : (!empty($app['is_free']) ? 'Gratuit' : 'Non payé')) ?>"
                                    data-label="<?= htmlspecialchars($badge['label']) ?>"
                                    data-reason="<?= htmlspecialchars($app['status_reason'] ?? '') ?>"
                                    data-cancelled="<?= htmlspecialchars($app['cancelled_by'] ?? '') ?>"
                                    onclick="showDetailsFromBtn(this)">
                                <i class="bi bi-eye"></i> Détails
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="padding:40px;text-align:center;color:#666;">
                            <i class="bi bi-calendar-x" style="font-size:2rem;display:block;margin-bottom:10px;"></i>
                            Aucun rendez-vous enregistré pour le moment.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>


    <!-- ════════════════════════════════════════════════════════════
         §HTML-5. MODALS
         ════════════════════════════════════════════════════════════ -->

    <!-- Modal : Détails RDV -->
    <div id="detailsModal" class="modal-overlay" role="dialog" aria-modal="true">
        <div class="modal-content" id="detailsModalContent">
            <button class="close-btn" id="detailsCloseBtn" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
            <div id="detailsContent"></div>
        </div>
    </div>

    <!-- Modal : Évaluation consultant -->
    <div id="reviewModal" class="review-modal-overlay" role="dialog" aria-modal="true">
        <div class="review-modal" id="reviewModalContent">

            <div class="review-modal-head">
                <i class="bi bi-star-fill" style="color:#ffc107;font-size:1.1rem;"></i>
                <h3>Évaluer ma consultation</h3>
                <button class="review-modal-close" id="reviewCloseBtn" aria-label="Fermer">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="review-consultant-tag">
                <div class="review-consultant-av" id="rv-avatar">?</div>
                <div>
                    <div class="review-consultant-name" id="rv-name">—</div>
                    <div class="review-consultant-role">Expert Consultant NS GROUP</div>
                </div>
            </div>

            <div style="font-size:.75rem;color:#555;margin-bottom:14px;text-align:center;">
                Consultation du <strong id="rv-date" style="color:#888;">—</strong>
            </div>

            <form id="reviewForm" novalidate>
                <input type="hidden" name="appointment_id" id="rv-appt-id">

                <label class="review-field-label" style="text-align:center;display:block;">
                    Votre note globale <span style="color:#ff4444;">*</span>
                </label>

                <div class="star-group" id="rv-stars" role="radiogroup" aria-label="Note de 1 à 5 étoiles">
                    <input type="radio" name="rating" id="rv-s5" value="5"><label for="rv-s5" title="Excellent">★</label>
                    <input type="radio" name="rating" id="rv-s4" value="4"><label for="rv-s4" title="Très bien">★</label>
                    <input type="radio" name="rating" id="rv-s3" value="3"><label for="rv-s3" title="Bien">★</label>
                    <input type="radio" name="rating" id="rv-s2" value="2"><label for="rv-s2" title="Passable">★</label>
                    <input type="radio" name="rating" id="rv-s1" value="1"><label for="rv-s1" title="Décevant">★</label>
                </div>
                <div class="star-label-row"><span>Décevant</span><span>Excellent</span></div>
                <p class="star-error-msg" id="rv-star-error">
                    <i class="bi bi-exclamation-circle"></i> Veuillez sélectionner une note.
                </p>

                <label class="review-field-label" for="rv-comment">
                    <i class="bi bi-chat-text"></i> Votre commentaire (optionnel)
                </label>
                <textarea id="rv-comment" name="comment" class="review-textarea"
                    placeholder="Partagez votre expérience : points forts, axes d'amélioration…"></textarea>

                <button type="button" class="btn-submit-review" id="rv-submit-btn">
                    <i class="bi bi-send-fill"></i> Soumettre mon évaluation
                </button>
            </form>

        </div>
    </div>

</main>


<!-- ════════════════════════════════════════════════════════════════
     §JS — SCRIPTS
     ════════════════════════════════════════════════════════════════ -->
<script>
/* ─────────────────────────────────────────────────────────────────
   §JS-0. UTILITAIRES
   ───────────────────────────────────────────────────────────────── */

/** Échappe le HTML pour insertion sûre dans innerHTML */
function esc(str) {
    return String(str ?? '')
        .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
        .replace(/"/g,'&quot;').replace(/'/g,'&#039;');
}

/** Toast en coin haut-droit */
function showQuickToast(msg, color) {
    color = color || '#28a745';
    var c     = document.getElementById('notification-container');
    var toast = document.createElement('div');
    Object.assign(toast.style, {
        background:   '#1a1a1a',
        border:       '1px solid ' + color + '44',
        borderLeft:   '4px solid ' + color,
        color:        '#fff',
        padding:      '14px 20px',
        borderRadius: '10px',
        marginBottom: '10px',
        fontSize:     '.85rem',
        fontWeight:   '600',
        boxShadow:    '0 8px 24px rgba(0,0,0,.4)',
        transition:   'opacity .5s, transform .5s',
    });
    toast.textContent = msg;
    c.appendChild(toast);
    setTimeout(function() {
        toast.style.opacity   = '0';
        toast.style.transform = 'translateX(100px)';
        setTimeout(function() { toast.remove(); }, 500);
    }, 3000);
}

/** Retire le bandeau d'un avis avec animation, puis la section si vide */
function removeBanner(apptId) {
    var banner = document.querySelector('.review-banner[data-appt="' + apptId + '"]');
    if (!banner) return;
    banner.style.transition = 'opacity .4s, transform .4s';
    banner.style.opacity    = '0';
    banner.style.transform  = 'translateX(-20px)';
    setTimeout(function() {
        banner.remove();
        if (!document.querySelector('.review-banner')) {
            var wrap = document.getElementById('review-banners-wrap');
            if (wrap) wrap.remove();
        }
    }, 420);
}

/* ─────────────────────────────────────────────────────────────────
   §JS-1. TOAST — RDV confirmé
   ───────────────────────────────────────────────────────────────── */
function showRdvToast(data) {
    document.querySelectorAll('.rdv-toast').forEach(function(t){ t.remove(); });
    var isOnline = data.format === 'Visioconférence';
    var meetHtml = (isOnline && data.meet_link)
        ? '<a href="' + data.meet_link + '" target="_blank" rel="noopener"'
          + ' style="display:inline-flex;align-items:center;gap:5px;margin-top:8px;'
          + 'font-size:.75rem;color:#00d1ff;text-decoration:none;font-weight:700;">'
          + '<i class="bi bi-camera-video-fill"></i> Rejoindre la réunion</a>' : '';

    var toast = document.createElement('div');
    toast.className = 'rdv-toast';
    /* FIX: position:relative nécessaire pour que .rdv-toast-close (position:absolute) se positionne correctement */
    toast.style.position = 'fixed';
    toast.innerHTML =
        '<button class="rdv-toast-close" onclick="dismissToast(this.closest(\'.rdv-toast\'))"><i class="bi bi-x"></i></button>'
        + '<div class="rdv-toast-icon"><i class="bi bi-calendar-check-fill"></i></div>'
        + '<div style="flex:1;min-width:0;">'
        +   '<div class="rdv-toast-title">🎉 Rendez-vous confirmé !</div>'
        +   '<div class="rdv-toast-sub">Votre consultation a été validée par votre expert.</div>'
        +   '<div class="rdv-toast-meta">'
        +     '<span class="rdv-toast-chip chip-green"><i class="bi bi-calendar3"></i> ' + esc(data.date) + '</span>'
        +     '<span class="rdv-toast-chip chip-cyan"><i class="bi bi-clock"></i> ' + esc(data.heure) + '</span>'
        +     '<span class="rdv-toast-chip chip-orange">'
        +       '<i class="bi bi-' + (isOnline ? 'camera-video-fill' : 'building') + '"></i> ' + esc(data.format)
        +     '</span>'
        +   '</div>'
        +   meetHtml
        + '</div>'
        + '<div class="rdv-toast-progress"></div>';
    document.body.appendChild(toast);

    try {
        var ctx = new AudioContext(), osc = ctx.createOscillator(), gain = ctx.createGain();
        osc.connect(gain); gain.connect(ctx.destination);
        osc.frequency.setValueAtTime(520, ctx.currentTime);
        osc.frequency.setValueAtTime(660, ctx.currentTime + .1);
        osc.frequency.setValueAtTime(780, ctx.currentTime + .2);
        gain.gain.setValueAtTime(.15, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(.001, ctx.currentTime + .5);
        osc.start(); osc.stop(ctx.currentTime + .5);
    } catch(e) {}

    setTimeout(function(){ dismissToast(toast); }, 6000);
}

function dismissToast(toast) {
    if (!toast || toast.classList.contains('hiding')) return;
    toast.classList.add('hiding');
    setTimeout(function(){ toast.remove(); }, 300);
}


/* ─────────────────────────────────────────────────────────────────
   §JS-2. POLLING — Nouvelles notifications
   FIX: recharge seulement si le compteur AUGMENTE
        compare en number, évite les reloads en boucle
   ───────────────────────────────────────────────────────────────── */
var _lastNotifCount = <?= (int)$_unreadCount ?>;
var _pollActive = true;

function pollNotifications() {
    if (!_pollActive) return;
    fetch('backup/get_pending_count.php')
        .then(function(r){ return r.text(); })
        .then(function(text) {
            var data;
            try { data = JSON.parse(text); } catch(e) { return; }
            var n = parseInt(data.count, 10) || 0;
            if (n > _lastNotifCount) {
                _pollActive = false; /* stoppe le poll avant le reload pour éviter la boucle */
                _lastNotifCount = n;
                location.reload();
            } else {
                _lastNotifCount = n;
            }
        })
        .catch(function() { /* fichier absent → silence */ });
}
setInterval(pollNotifications, 8000);


/* ─────────────────────────────────────────────────────────────────
   §JS-3. MODAL — Évaluation consultant
   FIXES:
   ▸ Listeners sur les boutons de fermeture (pas d'onclick inline)
   ▸ Reset complet à chaque ouverture (étoiles + filtre + erreur)
   ▸ Soumission via button[type=button] + listener → pas de double submit
   ▸ r.text() + JSON.parse manuel
   ▸ Bouton désactivé pendant l'envoi, restauré en cas d'erreur
   ───────────────────────────────────────────────────────────────── */
function openReviewModal(appointmentId, consultantName, date) {
    document.getElementById('rv-appt-id').value      = appointmentId;
    document.getElementById('rv-name').textContent   = consultantName;
    document.getElementById('rv-date').textContent   = date;
    document.getElementById('rv-avatar').textContent = consultantName.charAt(0).toUpperCase();

    /* Reset complet */
    document.querySelectorAll('#rv-stars input').forEach(function(i){ i.checked = false; });
    document.getElementById('rv-comment').value             = '';
    document.getElementById('rv-star-error').style.display  = 'none';
    document.getElementById('rv-stars').style.filter        = '';
    var btn = document.getElementById('rv-submit-btn');
    btn.disabled  = false;
    btn.innerHTML = '<i class="bi bi-send-fill"></i> Soumettre mon évaluation';

    document.getElementById('reviewModal').classList.add('active');
}

function closeReviewModal() {
    document.getElementById('reviewModal').classList.remove('active');
}

function soumettreReview() {
    var form   = document.getElementById('reviewForm');
    var rating = form.querySelector('input[name="rating"]:checked');

    /* Validation étoiles */
    if (!rating) {
        var stars  = document.getElementById('rv-stars');
        var errMsg = document.getElementById('rv-star-error');
        stars.style.filter   = 'drop-shadow(0 0 8px rgba(255,68,68,.7))';
        errMsg.style.display = 'block';
        setTimeout(function(){ stars.style.filter = ''; }, 1200);
        return;
    }

    document.getElementById('rv-star-error').style.display = 'none';

    var btn    = document.getElementById('rv-submit-btn');
    var apptId = document.getElementById('rv-appt-id').value;
    btn.disabled  = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Envoi en cours…';

    fetch('backup/submit_review.php', {
        method: 'POST',
        body:   new FormData(form),
    })
    .then(function(r){ return r.text(); })
    .then(function(text) {
        var data;
        try {
            data = JSON.parse(text);
        } catch(e) {
            throw new Error('Réponse serveur inattendue. Vérifiez backup/submit_review.php.');
        }

        if (data.success) {
            closeReviewModal();
            removeBanner(apptId);
            showQuickToast('✅ Merci pour votre évaluation !', '#28a745');
        } else {
            throw new Error(data.error || 'Erreur inconnue du serveur.');
        }
    })
    .catch(function(err) {
        showQuickToast('❌ ' + err.message, '#ff4444');
        btn.disabled  = false;
        btn.innerHTML = '<i class="bi bi-send-fill"></i> Soumettre mon évaluation';
    });
}


/* ─────────────────────────────────────────────────────────────────
   §JS-4. MODAL — Détails RDV
   FIX: lecture via data-attributes (élimine les conflits de quotes)
        + listeners propres sur close-btn et overlay
   ───────────────────────────────────────────────────────────────── */

/** Appelé depuis le bouton "Détails" en lisant ses data-attributes */
function showDetailsFromBtn(btn) {
    showDetails(
        btn.dataset.date,
        btn.dataset.time,
        btn.dataset.need,
        btn.dataset.desc,
        btn.dataset.format,
        btn.dataset.consultant,
        btn.dataset.payment,
        btn.dataset.label,
        btn.dataset.reason,
        btn.dataset.cancelled
    );
}

function showDetails(date, time, need, description, format, consultant,
                     payment, statusLabel, reason, cancelledBy) {

    /* Map label affiché → classe CSS */
    var cssByLabel = {
        'Confirmé'   : 'sb-confirme',
        'Terminé'    : 'sb-termine',
        'Refusé'     : 'sb-refuse',
        'En attente' : 'sb-attente',
        'Expiré'     : 'sb-expire',
    };
    var badgeCls = cssByLabel[statusLabel] || 'sb-attente';
    var fmtIcon  = (format === 'Visioconférence') ? 'bi-camera-video' : 'bi-building';

    document.getElementById('detailsContent').innerHTML =
        '<div style="margin-bottom:20px;">'
        +   '<span class="status-badge ' + badgeCls + '">' + esc(statusLabel) + '</span>'
        +   '<h3 style="font-size:1.1rem;font-weight:800;color:#fff;margin:0 0 6px;">Détails du rendez-vous</h3>'
        +   '<p style="font-size:.82rem;color:#555;margin:0;display:flex;align-items:center;gap:8px;">'
        +     '<i class="bi bi-calendar3"></i> ' + esc(date)
        +     ' &nbsp;·&nbsp; <i class="bi bi-clock"></i> ' + esc(time)
        +   '</p>'
        + '</div>'
        + '<div class="modal-grid">'
        +   '<div class="modal-info-card">'
        +     '<div class="modal-info-icon"><i class="bi bi-person-check"></i></div>'
        +     '<div><span class="modal-info-label">Consultant</span>'
        +     '<span class="modal-info-value">' + esc(consultant) + '</span></div>'
        +   '</div>'
        +   '<div class="modal-info-card">'
        +     '<div class="modal-info-icon"><i class="bi bi-briefcase"></i></div>'
        +     '<div><span class="modal-info-label">Besoin</span>'
        +     '<span class="modal-info-value">' + esc(need) + '</span></div>'
        +   '</div>'
        +   '<div class="modal-info-card">'
        +     '<div class="modal-info-icon"><i class="bi ' + fmtIcon + '"></i></div>'
        +     '<div><span class="modal-info-label">Format</span>'
        +     '<span class="modal-info-value">' + esc(format) + '</span></div>'
        +   '</div>'
        +   '<div class="modal-info-card">'
        +     '<div class="modal-info-icon"><i class="bi bi-credit-card"></i></div>'
        +     '<div><span class="modal-info-label">Paiement</span>'
        +     '<span class="modal-info-value">' + esc(payment) + '</span></div>'
        +   '</div>'
        + '</div>'
        + '<div class="modal-desc-block">'
        +   '<span class="modal-info-label">Description</span>'
        +   '<p class="modal-desc-text">'
        +     (description ? esc(description) : '<em style="color:#555;">Aucune description fournie.</em>')
        +   '</p>'
        + '</div>'
        + (reason      ? '<div class="modal-alert-block"><i class="bi bi-exclamation-circle"></i><div><span class="modal-info-label">Raison du statut</span><p>' + esc(reason) + '</p></div></div>' : '')
        + (cancelledBy ? '<div class="modal-alert-block"><i class="bi bi-person-x"></i><div><span class="modal-info-label">Action par</span><p>' + esc(cancelledBy) + '</p></div></div>' : '');

    document.getElementById('detailsModal').classList.add('active');
}

function closeDetails() {
    document.getElementById('detailsModal').classList.remove('active');
}


/* ─────────────────────────────────────────────────────────────────
   §JS-5. LISTENERS — Fermeture modals
   FIX: tous les listeners sont centralisés ici (DOMContentLoaded)
        évite les conflits entre onclick inline et addEventListener
   ───────────────────────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', function() {

    /* --- Fermeture modal Détails --- */
    document.getElementById('detailsCloseBtn').addEventListener('click', closeDetails);
    document.getElementById('detailsModal').addEventListener('click', function(e) {
        /* FIX: click sur l'overlay uniquement (pas sur le contenu) */
        if (e.target === this) closeDetails();
    });

    /* --- Fermeture modal Review --- */
    document.getElementById('reviewCloseBtn').addEventListener('click', closeReviewModal);
    document.getElementById('reviewModal').addEventListener('click', function(e) {
        if (e.target === this) closeReviewModal();
    });

    /* FIX: soumission review via listener sur le bouton (type=button, pas submit)
       → évite le double-submit et le reload de page involontaire */
    document.getElementById('rv-submit-btn').addEventListener('click', soumettreReview);

    /* --- Toast ?booking=success --- */
    var params = new URLSearchParams(window.location.search);
    if (params.get('booking') === 'success') {
        showQuickToast('✅ Confirmation envoyée — votre expert a été notifié.', '#28a745');
        window.history.replaceState({}, document.title, window.location.pathname);
    }
});


/* ─────────────────────────────────────────────────────────────────
   §JS-6. Fermeture modals via touche Échap
   ───────────────────────────────────────────────────────────────── */
document.addEventListener('keydown', function(e) {
    if (e.key !== 'Escape') return;
    if (document.getElementById('detailsModal').classList.contains('active')) closeDetails();
    if (document.getElementById('reviewModal').classList.contains('active'))  closeReviewModal();
});
</script>

</body>
</html>