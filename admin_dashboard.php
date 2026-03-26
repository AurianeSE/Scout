<?php
/* =============================================================
   INIT & SÉCURITÉ
   ============================================================= */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'backup/db_config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

/* =============================================================
   STATISTIQUES GLOBALES
   ============================================================= */
$count_users    = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn() ?: 0;
$count_managers = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'manager' AND status = 'active'")->fetchColumn() ?: 0;

/* =============================================================
   DEMANDES EN ATTENTE
   ============================================================= */
$pending_managers = $conn->query("
    SELECT * FROM users
    WHERE role = 'manager' AND status = 'pending'
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

foreach ($pending_managers as &$pm) {
    $pm['full_name'] = $pm['first_name'] . ' ' . $pm['last_name'];
}
unset($pm);

$pending_count = count($pending_managers);

$pending_appointments = $conn->query("
    SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) AS client_name, u.email
    FROM appointments a
    JOIN users u ON a.user_id = u.id
    WHERE a.status = 'pending'
    ORDER BY a.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
$pending_appointments_count = count($pending_appointments);

$pending_consultants = $conn->query("
    SELECT * FROM consultant_requests
    WHERE status IN ('pending','pending_rdv')
    ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
$pending_consultants_count = count($pending_consultants);

$total_notif = $pending_count + $pending_appointments_count + $pending_consultants_count;

/* =============================================================
   GRAPHIQUE INSCRIPTIONS (7 derniers jours)
   ============================================================= */
$stats_data = $conn->query("
    SELECT DATE(created_at) AS date, COUNT(*) AS count
    FROM users
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date ASC
")->fetchAll(PDO::FETCH_ASSOC);

$chart_labels = [];
$chart_counts = [];
foreach ($stats_data as $row) {
    $chart_labels[] = date('d M', strtotime($row['date']));
    $chart_counts[] = $row['count'];
}

/* =============================================================
   TOP MANAGERS
   ============================================================= */
$top_managers = $conn->query("
    SELECT
        u.id,
        CONCAT(u.first_name, ' ', u.last_name)                           AS full_name,
        COUNT(cf.id)                                                      AS total_dossiers,
        SUM(CASE WHEN cf.status IN ('termine','done') THEN 1 ELSE 0 END) AS total_termines,
        COUNT(CASE WHEN cf.rating IS NOT NULL THEN 1 END)                 AS nb_avis,
        ROUND(AVG(cf.rating), 1)                                          AS moyenne_etoiles,
        SUM(cf.rating)                                                    AS total_etoiles
    FROM users u
    LEFT JOIN client_files cf ON u.id = cf.manager_id
    WHERE u.role = 'manager' AND u.status = 'active'
    GROUP BY u.id
    HAVING nb_avis > 0
    ORDER BY moyenne_etoiles DESC, nb_avis DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

/* =============================================================
   DOSSIERS RÉCENTS
   ============================================================= */
$recent_dossiers = $conn->query("
    SELECT
        cf.id, cf.title, cf.status, cf.created_at, cf.notes,
        COALESCE(CONCAT(u.first_name, ' ', u.last_name), 'Client inconnu') AS client_name
    FROM client_files cf
    LEFT JOIN appointments a ON cf.appointment_id = a.id
    LEFT JOIN users u ON a.user_id = u.id
    ORDER BY cf.created_at DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

$total_dossiers = $conn->query("SELECT COUNT(*) FROM client_files")->fetchColumn();

/* =============================================================
   CALENDRIER
   ============================================================= */
$all_slots  = $conn->query("
    SELECT * FROM available_slots
    ORDER BY slot_date ASC, slot_time ASC
")->fetchAll(PDO::FETCH_ASSOC);
$slots_json = json_encode($all_slots);

/* =============================================================
   CHAT — managers actifs
   ============================================================= */
$active_managers = $conn->query("
    SELECT id, first_name, last_name, email
    FROM users
    WHERE role = 'manager' AND status = 'active'
    ORDER BY first_name ASC
")->fetchAll(PDO::FETCH_ASSOC);
$managers_json = json_encode($active_managers);

/* =============================================================
   HELPERS
   ============================================================= */
$status_styles = [
    'en_cours'   => ['bg' => 'rgba(0,209,255,0.08)',  'border' => 'rgba(0,209,255,0.25)',  'color' => '#00d1ff', 'dot' => '#00d1ff', 'label' => 'En cours'],
    'termine'    => ['bg' => 'rgba(40,167,69,0.08)',  'border' => 'rgba(40,167,69,0.25)',  'color' => '#28a745', 'dot' => '#28a745', 'label' => 'Terminé'],
    'suspendu'   => ['bg' => 'rgba(255,68,68,0.08)',  'border' => 'rgba(255,68,68,0.25)',  'color' => '#ff4444', 'dot' => '#ff4444', 'label' => 'Suspendu'],
    'en_attente' => ['bg' => 'rgba(255,193,7,0.08)',  'border' => 'rgba(255,193,7,0.25)',  'color' => '#ffc107', 'dot' => '#ffc107', 'label' => 'En attente'],
    'nouveau'    => ['bg' => 'rgba(255,94,20,0.08)',  'border' => 'rgba(255,94,20,0.25)',  'color' => '#ff5e14', 'dot' => '#ff5e14', 'label' => 'Nouveau'],
    'assigned'   => ['bg' => 'rgba(0,209,255,0.06)',  'border' => 'rgba(0,209,255,0.2)',   'color' => '#00d1ff', 'dot' => '#00d1ff', 'label' => 'Assigné'],
];

$expertise_labels = [
    'strategie' => "Stratégie d'entreprise",
    'finance'   => 'Finance & Investissement',
    'digital'   => 'Transformation Digitale',
    'rh'        => 'Ressources Humaines',
    'marketing' => 'Marketing & Communication',
    'juridique' => 'Juridique & Conformité',
    'autre'     => 'Autre',
];
$medal_colors = ['#ffc107', '#c0c0c0', '#cd7f32'];
$medal_icons  = ['bi-trophy-fill', 'bi-award-fill', 'bi-patch-check-fill'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NS GROUP — Dashboard Admin</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css">
    <link rel="stylesheet" href="assets/css/style-dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>

    <style>
    /* ── LAYOUT ── */
    .stats-container { display:grid; grid-template-columns:repeat(4,1fr); gap:20px; margin-bottom:30px; }
    @media(max-width:900px){ .stats-container{ grid-template-columns:repeat(2,1fr); } }
    .card.accent-orange { border-left:4px solid #ff5e14; }
    .card.accent-gold   { border-left:4px solid #ffc107; }
    .card.accent-blue   { border-left:4px solid #00bfff; }
    .grid-2-1 { display:grid; grid-template-columns:2fr 1fr; gap:25px; margin-bottom:25px; }
    @media(max-width:900px){ .grid-2-1{ grid-template-columns:1fr; } }

    /* ── SECTION CARDS ── */
    .section-card { background:#1a1a1a; border:1px solid #222; border-radius:20px; padding:25px; margin-bottom:25px; }
    .section-card h3 { font-size:1rem; font-weight:700; margin:0 0 20px; display:flex; align-items:center; gap:8px; }
    .section-card.alert-pending { border:1.5px solid rgba(255,193,7,0.5); background:rgba(255,193,7,0.04); }

    /* ── TABLEAU ── */
    .dash-table { width:100%; border-collapse:collapse; }
    .dash-table th { text-align:left; color:#555; font-size:.72rem; letter-spacing:.07em; text-transform:uppercase; padding:8px 12px; border-bottom:1px solid #222; font-weight:600; }
    .dash-table td { padding:13px 12px; border-bottom:1px solid rgba(255,255,255,0.04); font-size:.85rem; color:#ddd; }
    .dash-table tr:last-child td { border-bottom:none; }

    /* ── BOUTONS ── */
    .btn-sm { padding:7px 14px; border-radius:8px; cursor:pointer; border:none; font-weight:600; display:inline-flex; align-items:center; gap:6px; transition:.2s; font-size:.8rem; font-family:inherit; text-decoration:none; }
    .btn-approve { background:rgba(40,167,69,0.12); color:#28a745; border:1px solid #28a745; }
    .btn-approve:hover { background:rgba(40,167,69,0.25); }
    .btn-reject  { background:rgba(220,53,69,0.12); color:#dc3545; border:1px solid #dc3545; }
    .btn-reject:hover  { background:rgba(220,53,69,0.25); }

    /* ── PILLS ── */
    .status-pill { font-size:.68rem; font-weight:700; letter-spacing:.07em; text-transform:uppercase; padding:3px 9px; border-radius:5px; background:rgba(255,193,7,0.1); color:#ffc107; display:inline-block; }

    /* ── DOSSIERS ── */
    .dossier-card-link { display:block; text-decoration:none; background:#141414; border:1px solid #202020; border-radius:16px; padding:18px 18px 14px; position:relative; overflow:hidden; transition:border-color .2s,transform .2s,box-shadow .2s; }
    .dossier-card-link:hover { border-color:#ff5e14; transform:translateY(-3px); box-shadow:0 10px 35px rgba(255,94,20,0.1); }

    /* ── MODALS ── */
    .modal-overlay { position:fixed; inset:0; background:rgba(10,10,10,0.75); backdrop-filter:blur(8px); display:flex; justify-content:center; align-items:center; opacity:0; visibility:hidden; transition:all .3s ease; z-index:9999; }
    .modal-overlay.active { opacity:1; visibility:visible; }
    .modal-content { position:relative; background:#141414; border:1px solid rgba(255,255,255,0.08); border-radius:20px; width:580px; max-width:94%; max-height:88vh; overflow-y:auto; padding:32px; color:white; box-shadow:0 30px 80px rgba(0,0,0,0.6); transform:scale(0.88) translateY(20px); transition:all .35s cubic-bezier(0.34,1.56,0.64,1); }
    .modal-overlay.active .modal-content { transform:scale(1) translateY(0); }
    .close-btn { position:absolute; top:16px; right:16px; width:34px; height:34px; background:rgba(255,255,255,0.07); border:1px solid rgba(255,255,255,0.1); border-radius:50%; color:#aaa; font-size:1rem; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:all .2s; }
    .close-btn:hover { background:rgba(255,94,20,0.2); border-color:#ff5e14; color:#ff5e14; }
    .modal-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px; }
    .modal-info-card { display:flex; align-items:center; gap:12px; background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.06); border-radius:12px; padding:14px; }
    .modal-info-icon { width:38px; height:38px; border-radius:10px; background:rgba(255,94,20,0.12); display:flex; align-items:center; justify-content:center; font-size:1.05rem; color:#ff5e14; flex-shrink:0; }
    .modal-info-label { display:block; font-size:.7rem; color:#666; text-transform:uppercase; letter-spacing:.6px; margin-bottom:4px; }
    .modal-info-value { display:block; font-size:.88rem; font-weight:600; color:#f0f0f0; }
    .modal-description-block { background:rgba(255,255,255,0.02); border:1px solid rgba(255,255,255,0.06); border-radius:12px; padding:16px; margin-bottom:14px; }
    .modal-description-text { margin:8px 0 0; font-size:.88rem; color:#bbb; line-height:1.65; }

    /* ── NOTIFICATIONS ── */
    .notif-dd-dot  { width:8px; height:8px; border-radius:50%; background:#ffc107; margin-top:5px; flex-shrink:0; }
    .notif-dd-item { display:flex; align-items:flex-start; gap:11px; padding:13px 18px; border-bottom:1px solid rgba(255,255,255,0.04); font-size:.82rem; color:#ccc; transition:background .2s; }
    .notif-dd-item:hover { background:rgba(255,94,20,0.06); }
    .notif-dd-item:last-child { border-bottom:none; }
    .notif-dd-empty { padding:24px 18px; text-align:center; color:#555; font-size:.82rem; }
    @keyframes livePulse { 0%,100%{opacity:1;transform:scale(1);} 50%{opacity:.3;transform:scale(.7);} }

    /* ── CALENDRIER DISPO ── */
    .cal-section-inner { display:grid; grid-template-columns:1fr 340px; gap:24px; align-items:start; }
    @media(max-width:960px){ .cal-section-inner{ grid-template-columns:1fr; } }
    .fc { color:#ccc !important; font-family:inherit !important; }
    .fc .fc-toolbar-title { font-size:1rem !important; font-weight:700 !important; color:#fff !important; }
    .fc .fc-button { background:rgba(255,255,255,0.05) !important; border:1px solid #2a2a2a !important; color:#aaa !important; border-radius:8px !important; font-size:.8rem !important; padding:6px 12px !important; box-shadow:none !important; transition:.2s !important; }
    .fc .fc-button:hover { border-color:#ff5e14 !important; color:#ff5e14 !important; }
    .fc .fc-button-active { background:rgba(255,94,20,0.12) !important; border-color:#ff5e14 !important; color:#ff5e14 !important; }
    .fc .fc-col-header-cell { background:rgba(255,255,255,0.02) !important; }
    .fc .fc-col-header-cell-cushion { color:#555 !important; font-size:.72rem !important; text-transform:uppercase !important; letter-spacing:1px !important; text-decoration:none !important; padding:8px 4px !important; }
    .fc .fc-daygrid-day { cursor:pointer !important; transition:background .15s !important; }
    .fc .fc-daygrid-day:hover { background:rgba(255,94,20,0.04) !important; }
    .fc .fc-day-today { background:rgba(255,94,20,0.07) !important; }
    .fc .fc-daygrid-day-number { color:#777 !important; font-size:.8rem !important; text-decoration:none !important; padding:6px !important; }
    .fc .fc-scrollgrid, .fc .fc-scrollgrid-section > td { border-color:#222 !important; }
    .fc td, .fc th { border-color:#1e1e1e !important; }
    .fc .fc-daygrid-day-frame { min-height:72px !important; padding:2px !important; }
    .fc-day-available { background:rgba(40,167,69,0.06) !important; }
    .fc-day-blocked   { background:rgba(220,53,69,0.06) !important; }
    .fc-day-selected  { outline:2px solid #ff5e14 !important; outline-offset:-2px; border-radius:4px; z-index:1; }
    .day-dots { display:flex; gap:3px; justify-content:center; padding-bottom:4px; flex-wrap:wrap; }
    .day-dot  { width:5px; height:5px; border-radius:50%; flex-shrink:0; }
    .day-dot.avail   { background:#28a745; }
    .day-dot.blocked { background:#dc3545; }
    .day-dot.booked  { background:#888; }
    .day-lock-icon { font-size:10px; color:#dc3545; position:absolute; top:4px; right:6px; }
    .cal-panel { background:rgba(255,255,255,0.02); border:1px solid #222; border-radius:16px; overflow:hidden; }
    .cal-panel-header { padding:16px 20px; border-bottom:1px solid #222; display:flex; align-items:center; justify-content:space-between; }
    .cal-panel-header h4 { margin:0; font-size:.9rem; font-weight:700; color:#fff; }
    .cal-panel-date { font-size:.78rem; color:#ff5e14; font-weight:600; background:rgba(255,94,20,0.1); padding:3px 10px; border-radius:20px; }
    .cal-panel-body { padding:16px 20px; }
    .day-type-toggle { display:flex; background:rgba(0,0,0,0.3); border:1px solid #2a2a2a; border-radius:10px; overflow:hidden; margin-bottom:16px; }
    .day-type-btn { flex:1; padding:9px 8px; border:none; cursor:pointer; font-size:.8rem; font-weight:700; font-family:inherit; background:transparent; color:#555; transition:.2s; display:flex; align-items:center; justify-content:center; gap:6px; }
    .day-type-btn.active-avail { background:rgba(40,167,69,0.15); color:#28a745; }
    .day-type-btn.active-block { background:rgba(220,53,69,0.15); color:#dc3545; }
    .hours-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin-bottom:16px; }
    .hour-chip { position:relative; padding:10px 6px; border-radius:10px; border:1px solid #2a2a2a; background:rgba(255,255,255,0.02); text-align:center; cursor:pointer; font-size:.82rem; font-weight:600; color:#666; transition:all .2s; user-select:none; }
    .hour-chip:hover          { border-color:#444; color:#aaa; }
    .hour-chip.selected-avail { background:rgba(40,167,69,0.12); border-color:#28a745; color:#28a745; }
    .hour-chip.selected-block { background:rgba(220,53,69,0.1);  border-color:#dc3545; color:#dc3545; }
    .hour-chip.is-booked      { opacity:.4; cursor:not-allowed; }
    .hour-chip.is-booked::after { content:'•'; position:absolute; top:2px; right:5px; font-size:8px; color:#888; }
    .cal-label-input { width:100%; background:rgba(0,0,0,0.3); border:1px solid #2a2a2a; color:#ddd; padding:9px 12px; border-radius:10px; outline:none; font-family:inherit; font-size:.83rem; box-sizing:border-box; margin-bottom:14px; transition:border-color .2s; }
    .cal-label-input:focus { border-color:#ff5e14; }
    .cal-label-input::placeholder { color:#444; }
    .btn-cal-save { width:100%; padding:11px; border-radius:10px; border:none; background:#ff5e14; color:white; font-weight:700; font-size:.85rem; font-family:inherit; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:7px; transition:.2s; margin-bottom:16px; }
    .btn-cal-save:hover    { background:#e5540e; }
    .btn-cal-save:disabled { opacity:.4; cursor:not-allowed; }
    .existing-slots-title { font-size:.72rem; color:#555; text-transform:uppercase; letter-spacing:1px; margin-bottom:10px; }
    .existing-slot-row    { display:flex; align-items:center; justify-content:space-between; padding:8px 12px; border-radius:8px; margin-bottom:6px; font-size:.82rem; }
    .existing-slot-row.avail-row { background:rgba(40,167,69,0.07); border:1px solid rgba(40,167,69,0.15); }
    .existing-slot-row.block-row { background:rgba(220,53,69,0.07); border:1px solid rgba(220,53,69,0.15); }
    .existing-slot-left   { display:flex; align-items:center; gap:8px; }
    .slot-time-badge      { font-weight:700; color:#fff; }
    .slot-reason-text     { color:#666; font-size:.75rem; font-style:italic; }
    .btn-del-slot-row     { background:transparent; border:none; color:#555; cursor:pointer; font-size:.9rem; padding:2px 4px; border-radius:4px; transition:color .2s; }
    .btn-del-slot-row:hover { color:#dc3545; }
    .cal-placeholder { display:flex; flex-direction:column; align-items:center; justify-content:center; padding:40px 20px; color:#444; text-align:center; }
    .cal-placeholder i { font-size:2.5rem; margin-bottom:12px; color:#2a2a2a; }
    .cal-placeholder p { font-size:.85rem; line-height:1.6; }
    .cal-legend      { display:flex; gap:16px; flex-wrap:wrap; margin-top:14px; }
    .cal-legend-item { display:flex; align-items:center; gap:6px; font-size:.75rem; color:#666; }
    .cal-legend-dot  { width:8px; height:8px; border-radius:50%; }

    /* ── MINI-CALENDRIER RDV ── */
    .rdv-mini-cal-wrap  { background:rgba(0,209,255,0.03); border:1px solid rgba(0,209,255,0.15); border-radius:14px; padding:18px; margin-bottom:14px; }
    .rdv-cal-header     { display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; }
    .rdv-cal-title      { font-size:.9rem; font-weight:700; color:#fff; }
    .rdv-cal-nav        { background:rgba(255,255,255,0.05); border:1px solid #2a2a2a; border-radius:8px; color:#aaa; cursor:pointer; width:30px; height:30px; display:flex; align-items:center; justify-content:center; font-size:.8rem; transition:.2s; }
    .rdv-cal-nav:hover  { border-color:#00d1ff; color:#00d1ff; }
    .rdv-cal-grid       { display:grid; grid-template-columns:repeat(7,1fr); gap:3px; }
    .rdv-cal-dow        { text-align:center; font-size:.6rem; color:#444; font-weight:700; text-transform:uppercase; letter-spacing:.5px; padding:4px 0 6px; }
    .rdv-cal-day        { aspect-ratio:1; display:flex; align-items:center; justify-content:center; border-radius:8px; font-size:.76rem; font-weight:600; cursor:pointer; color:#666; transition:.15s; border:1px solid transparent; }
    .rdv-cal-day:hover:not(.rdv-day-empty):not(.rdv-day-past) { background:rgba(0,209,255,0.1); border-color:rgba(0,209,255,0.3); color:#00d1ff; }
    .rdv-day-empty      { cursor:default; }
    .rdv-day-past       { opacity:.25; cursor:not-allowed; }
    .rdv-day-today      { border:1px solid rgba(0,209,255,0.35); color:#00d1ff; }
    .rdv-day-selected   { background:linear-gradient(135deg,#00bfff,#0077aa) !important; color:#000 !important; border-color:transparent !important; font-weight:800; }
    .rdv-selected-label { text-align:center; margin:12px 0 0; font-size:.8rem; color:#00d1ff; font-weight:600; background:rgba(0,209,255,0.06); border-radius:8px; padding:7px 12px; min-height:30px; border:1px solid rgba(0,209,255,0.12); }

    /* ── RDV FIELDS ── */
    .rdv-field-label  { font-size:.68rem; color:#555; text-transform:uppercase; letter-spacing:.8px; display:block; margin-bottom:5px; font-weight:600; }
    .rdv-input        { width:100%; background:#0d0d0d; border:1px solid #2a2a2a; border-radius:8px; padding:9px 12px; color:#e0e0e0; font-family:inherit; font-size:.84rem; outline:none; box-sizing:border-box; transition:border-color .2s; }
    .rdv-input:focus  { border-color:#00d1ff; }
    .rdv-textarea     { width:100%; background:#0d0d0d; border:1px solid #2a2a2a; border-radius:8px; padding:9px 12px; color:#e0e0e0; font-family:inherit; font-size:.84rem; outline:none; resize:none; box-sizing:border-box; transition:border-color .2s; }
    .rdv-textarea:focus { border-color:#00d1ff; }
    .rdv-row2         { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:12px; }

    /* ── FORMAT SELECTOR ── */
    .rdv-format-grid  { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin-bottom:12px; }
    .rdv-format-btn   { padding:10px 6px; border-radius:10px; border:1px solid #2a2a2a; background:rgba(255,255,255,0.02); color:#555; font-size:.74rem; font-weight:700; font-family:inherit; cursor:pointer; transition:.2s; text-align:center; display:flex; flex-direction:column; align-items:center; gap:5px; }
    .rdv-format-btn i { font-size:1.1rem; }
    .rdv-format-btn:hover { border-color:#00d1ff; color:#00d1ff; background:rgba(0,209,255,0.05); }
    .rdv-format-btn.active-fmt { background:rgba(0,209,255,0.12); border-color:#00d1ff; color:#00d1ff; }

    /* ── LIEN/ADRESSE DYNAMIQUE ── */
    .rdv-link-row     { margin-bottom:12px; }
    .rdv-link-inner   { position:relative; }
    .rdv-link-icon    { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:#444; font-size:.9rem; pointer-events:none; }
    .rdv-link-inner .rdv-input { padding-left:32px; }

    /* ── BTN ENVOYER ── */
    .btn-rdv-send     { width:100%; padding:12px; border-radius:10px; border:none; background:linear-gradient(135deg,#00bfff,#0088cc); color:#000; font-weight:800; font-size:.88rem; font-family:inherit; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; transition:.2s; }
    .btn-rdv-send:hover { filter:brightness(1.1); transform:translateY(-1px); box-shadow:0 6px 20px rgba(0,191,255,0.3); }

    /* ── CHAT ── */
    #chatPanel.open { display:flex !important; transform:scale(1) translateY(0) !important; opacity:1 !important; }
    .chat-manager-item { display:flex; align-items:center; gap:12px; padding:11px 16px; cursor:pointer; transition:background .15s; border-bottom:1px solid rgba(255,255,255,0.03); }
    .chat-manager-item:hover { background:rgba(255,94,20,0.06); }
    .chat-manager-item:last-child { border-bottom:none; }
    .chat-avatar { width:38px; height:38px; border-radius:50%; flex-shrink:0; display:flex; align-items:center; justify-content:center; font-size:.9rem; font-weight:800; color:#fff; }
    .msg-bubble { max-width:80%; padding:9px 13px; border-radius:14px; font-size:.82rem; line-height:1.5; word-break:break-word; }
    .msg-out { align-self:flex-end;   background:rgba(255,94,20,0.18); color:#fff; border-bottom-right-radius:4px; }
    .msg-in  { align-self:flex-start; background:rgba(255,255,255,0.07); color:#ddd; border-bottom-left-radius:4px; }
    .msg-time { font-size:.65rem; color:#444; margin-top:3px; }
    .msg-out .msg-time { text-align:right; }
    .msg-wrap { display:flex; flex-direction:column; }
    .chat-empty { text-align:center; padding:40px 20px; color:#333; }
    .chat-empty i { font-size:2rem; display:block; margin-bottom:10px; color:#222; }
    .chat-empty p { font-size:.8rem; margin:0; }
    #convMessages::-webkit-scrollbar, #chatManagersList::-webkit-scrollbar { width:4px; }
    #convMessages::-webkit-scrollbar-track, #chatManagersList::-webkit-scrollbar-track { background:transparent; }
    #convMessages::-webkit-scrollbar-thumb, #chatManagersList::-webkit-scrollbar-thumb { background:#2a2a2a; border-radius:4px; }

    /* Animation pour le badge de notification chat */  
    @keyframes badgePop {  
        0% { transform: scale(0); opacity: 0; }  
        50% { transform: scale(1.3); opacity: 1; }  
        100% { transform: scale(1); opacity: 1; }  
    }  
    .badge-pop {  
        animation: badgePop 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;  
    }  

    </style>
</head>
<body class="dashboard-body">

<!-- ═══ SIDEBAR ═══ -->
<nav class="sidebar">
    <div class="sidebar-header">
        <img src="assets/img/logo_nsgroup.png" class="sidebar-logo" alt="NSGroup">
    </div>
    <div class="sidebar-links">
        <a href="admin_dashboard.php" class="active"><i class="bi bi-speedometer2"></i> <span>Dashboard</span></a>
        <a href="admin_users.php"><i class="bi bi-people"></i> <span>Utilisateurs</span></a>
        <a href="admin_dossiers.php"><i class="bi bi-folder2-open"></i> <span>Dossiers</span></a>
        <div class="sidebar-separator"></div>
        <a href="logout.php" class="logout"><i class="bi bi-power"></i> <span>Déconnexion</span></a>
    </div>
</nav>

<!-- ═══ MAIN ═══ -->
<main class="main-content">

    <?php
    $GLOBALS['admin_pending_managers']     = $pending_managers;
    $GLOBALS['admin_pending_appointments'] = $pending_appointments;
    $GLOBALS['admin_total_notif']          = $total_notif;
    require_once 'header.php';
    ?>

    <!-- STATISTIQUES -->
    <div class="stats-container">
        <div class="card">
            <i class="bi bi-people-fill"></i>
            <div><h3 id="stat-clients"><?= $count_users ?></h3><p>Clients</p></div>
        </div>
        <div class="card accent-orange">
            <i class="bi bi-person-badge-fill"></i>
            <div><h3 id="stat-managers"><?= $count_managers ?></h3><p>Managers Actifs</p></div>
        </div>
        <div class="card accent-gold">
            <i class="bi bi-hourglass-split" style="color:#ffc107;"></i>
            <div><h3 id="stat-pending"><?= $pending_count ?></h3><p>Ententes (Attente)</p></div>
        </div>
        <div class="card accent-blue">
            <i class="bi bi-calendar-check" style="color:#00bfff;"></i>
            <div><h3 id="stat-rdv"><?= $pending_appointments_count ?></h3><p>RDV en Attente</p></div>
        </div>
    </div>

    <!-- DEMANDES À TRAITER -->
    <?php if ($total_notif > 0): ?>
    <div class="section-card alert-pending">
        <h3 style="color:#ffc107;">
            <i class="bi bi-exclamation-triangle-fill"></i>
            Demandes à Traiter
            <span style="margin-left:8px;background:rgba(255,193,7,0.15);border:1px solid rgba(255,193,7,0.3);color:#ffc107;font-size:.7rem;padding:2px 10px;border-radius:20px;"><?= $total_notif ?></span>
        </h3>
        <div style="overflow-x:auto;">
            <table class="dash-table">
                <thead><tr><th>Nom</th><th>Email</th><th>Type</th><th>Détail</th><th style="text-align:right;">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($pending_managers as $pm): ?>
                    <tr id="managerRow<?= $pm['id'] ?>">
                        <td><strong><?= htmlspecialchars($pm['full_name']) ?></strong></td>
                        <td style="color:#888;"><?= htmlspecialchars($pm['email']) ?></td>
                        <td><span class="status-pill">Manager</span></td>
                        <td style="color:#666;">Demande d'entente</td>
                        <td style="text-align:right;">
                            <button onclick="processUser(<?= $pm['id'] ?>, 'active')" class="btn-sm btn-approve"><i class="bi bi-check-circle"></i> Valider</button>
                            &nbsp;
                            <button onclick="processUser(<?= $pm['id'] ?>, 'rejected')" class="btn-sm btn-reject"><i class="bi bi-x-circle"></i> Refuser</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php foreach ($pending_appointments as $app): ?>
                    <tr id="appointmentRow<?= $app['id'] ?>">
                        <td><strong><?= htmlspecialchars($app['client_name']) ?></strong></td>
                        <td style="color:#888;"><?= htmlspecialchars($app['email']) ?></td>
                        <td><span class="status-pill" style="background:rgba(255,94,20,0.1);color:#ff5e14;">RDV</span></td>
                        <td><?= htmlspecialchars($app['need']) ?></td>
                        <td style="text-align:right;">
                            <button onclick="showAppointmentDetails(<?= $app['id'] ?>)" class="btn-sm btn-approve"><i class="bi bi-eye"></i> Voir détails</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php foreach ($pending_consultants as $c): ?>
                    <tr id="consultantRow<?= $c['id'] ?>">
                        <td><strong><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></strong></td>
                        <td style="color:#888;"><?= htmlspecialchars($c['email']) ?></td>
                        <td>
                            <span class="status-pill" style="background:rgba(201,169,110,0.12);color:#C9A96E;border:1px solid rgba(201,169,110,0.2);">Consultant</span>
                            <?php if (($c['status'] ?? '') === 'pending_rdv'): ?>
                                <span class="status-pill rdv-sent-badge" style="background:rgba(0,209,255,0.08);color:#00d1ff;border:1px solid rgba(0,209,255,0.2);margin-left:8px;">RDV envoyé</span>
                            <?php endif; ?>
                        </td>
                        <td style="color:#666;"><?= htmlspecialchars($expertise_labels[$c['expertise']] ?? $c['expertise']) ?></td>
                        <td style="text-align:right;">
                            <button onclick="showConsultantDetails(<?= $c['id'] ?>)" class="btn-sm btn-approve"><i class="bi bi-eye"></i> Voir profil</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- GRAPHIQUE + TOP PERFORMANCE -->
    <div class="grid-2-1">
        <div class="section-card" style="margin-bottom:0;">
            <h3><i class="bi bi-graph-up" style="color:#ff5e14;"></i> Inscriptions (7 derniers jours)</h3>
            <canvas id="registrationChart" style="max-height:200px;"></canvas>
        </div>

        <div class="section-card" style="margin-bottom:0;overflow:hidden;">
            <h3 style="color:#ffc107;margin-bottom:16px;"><i class="bi bi-trophy-fill"></i> Top Performance</h3>
            <?php if (!empty($top_managers)): ?>
                <?php foreach ($top_managers as $i => $tm):
                    $color = $medal_colors[$i] ?? '#555';
                    $icon  = $medal_icons[$i]  ?? 'bi-person-circle';
                    $moy   = floatval($tm['moyenne_etoiles'] ?? 0);
                    $nb    = intval($tm['nb_avis'] ?? 0);
                    $total = intval($tm['total_etoiles'] ?? 0);
                    $pct   = min(100, round(($moy / 5) * 100));
                    $stmt_reviews = $conn->prepare("SELECT cf.rating, cf.review, cf.reviewed_at, CONCAT(u.first_name, ' ', u.last_name) AS client_name FROM client_files cf JOIN appointments a ON cf.appointment_id = a.id JOIN users u ON a.user_id = u.id WHERE cf.manager_id = ? AND cf.rating IS NOT NULL AND cf.review IS NOT NULL AND cf.review != '' ORDER BY cf.reviewed_at DESC LIMIT 2");
                    $stmt_reviews->execute([$tm['id']]);
                    $reviews = $stmt_reviews->fetchAll(PDO::FETCH_ASSOC);
                    $rgb = $i === 0 ? '255,193,7' : ($i === 1 ? '192,192,192' : '205,127,50');
                ?>
                <div style="padding:14px 0;border-bottom:1px solid #1f1f1f;">
                    <div style="display:flex;align-items:flex-start;gap:10px;margin-bottom:10px;">
                        <div style="width:32px;height:32px;border-radius:10px;flex-shrink:0;background:<?= $i < 3 ? "rgba($rgb,0.12)" : 'rgba(255,255,255,0.04)' ?>;display:flex;align-items:center;justify-content:center;">
                            <i class="bi <?= $icon ?>" style="color:<?= $color ?>;font-size:.95rem;"></i>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:.88rem;font-weight:700;color:#fff;margin-bottom:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($tm['full_name']) ?></div>
                            <div style="display:flex;align-items:center;gap:2px;margin-bottom:5px;">
                                <?php for ($s = 1; $s <= 5; $s++): $filled = $s <= floor($moy); $half = !$filled && ($s - $moy) < 1 && ($s - $moy) > 0; ?>
                                <i class="bi bi-star<?= $filled ? '-fill' : ($half ? '-half' : '') ?>" style="color:<?= ($filled || $half) ? '#ffc107' : '#2a2a2a' ?>;font-size:.8rem;"></i>
                                <?php endfor; ?>
                                <span style="font-size:.72rem;color:#888;margin-left:5px;font-weight:600;"><?= number_format($moy, 1) ?> <span style="color:#444;font-weight:400;">/ 5</span></span>
                            </div>
                            <div style="flex:1;height:3px;background:#1a1a1a;border-radius:10px;overflow:hidden;"><div style="height:100%;width:<?= $pct ?>%;background:linear-gradient(90deg,<?= $color ?>,#ffc107);border-radius:10px;"></div></div>
                        </div>
                        <div style="text-align:center;flex-shrink:0;">
                            <div style="font-size:1.5rem;font-weight:800;color:<?= $color ?>;line-height:1;"><?= number_format($moy, 1) ?></div>
                            <div style="font-size:.6rem;color:#555;white-space:nowrap;"><?= $nb ?> avis</div>
                        </div>
                    </div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px;">
                        <span style="background:rgba(255,193,7,0.08);border:1px solid rgba(255,193,7,0.18);color:#ffc107;font-size:.65rem;font-weight:700;padding:3px 8px;border-radius:20px;display:inline-flex;align-items:center;gap:4px;"><i class="bi bi-star-fill"></i> <?= $total ?> étoiles</span>
                        <span style="background:rgba(40,167,69,0.08);border:1px solid rgba(40,167,69,0.18);color:#28a745;font-size:.65rem;font-weight:700;padding:3px 8px;border-radius:20px;display:inline-flex;align-items:center;gap:4px;"><i class="bi bi-check-circle-fill"></i> <?= $tm['total_termines'] ?> clôturés</span>
                        <span style="background:rgba(0,209,255,0.08);border:1px solid rgba(0,209,255,0.18);color:#00d1ff;font-size:.65rem;font-weight:700;padding:3px 8px;border-radius:20px;display:inline-flex;align-items:center;gap:4px;"><i class="bi bi-chat-square-heart-fill"></i> <?= $nb ?> avis</span>
                    </div>
                    <?php if (!empty($reviews)): ?>
                    <div style="display:flex;flex-direction:column;gap:6px;">
                        <?php foreach ($reviews as $rv): ?>
                        <div style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.05);border-left:2px solid <?= $color ?>;border-radius:0 8px 8px 0;padding:8px 10px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;">
                                <div style="display:flex;align-items:center;gap:5px;">
                                    <div style="width:20px;height:20px;border-radius:50%;background:rgba(255,94,20,0.2);display:flex;align-items:center;justify-content:center;font-size:.55rem;font-weight:800;color:#ff5e14;"><?= strtoupper(substr($rv['client_name'], 0, 1)) ?></div>
                                    <span style="font-size:.7rem;font-weight:600;color:#ccc;"><?= htmlspecialchars($rv['client_name']) ?></span>
                                </div>
                                <div style="display:flex;align-items:center;gap:2px;">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <i class="bi bi-star<?= $s <= $rv['rating'] ? '-fill' : '' ?>" style="color:<?= $s <= $rv['rating'] ? '#ffc107' : '#2a2a2a' ?>;font-size:.6rem;"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <div style="font-size:.75rem;color:#888;line-height:1.5;font-style:italic;">"<?= htmlspecialchars(mb_substr($rv['review'], 0, 90)) ?><?= mb_strlen($rv['review']) > 90 ? '…' : '' ?>"</div>
                            <?php if (!empty($rv['reviewed_at'])): ?>
                            <div style="font-size:.62rem;color:#444;margin-top:4px;"><i class="bi bi-clock"></i> <?= date('d/m/Y', strtotime($rv['reviewed_at'])) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div style="font-size:.72rem;color:#333;font-style:italic;padding:4px 2px;"><i class="bi bi-chat" style="margin-right:4px;"></i>Aucun commentaire pour le moment</div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align:center;padding:30px;color:#333;">
                    <i class="bi bi-star" style="font-size:2rem;display:block;margin-bottom:8px;color:#2a2a2a;"></i>
                    <p style="font-size:.83rem;color:#444;margin:0;">Aucun avis client pour le moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- DOSSIERS RÉCENTS -->
    <div class="section-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <h3 style="margin:0;"><i class="bi bi-folder2-open" style="color:#ff5e14;"></i> Dossiers Récents</h3>
            <div style="display:flex;align-items:center;gap:14px;">
                <span style="font-size:.78rem;color:#555;"><?= $total_dossiers ?> dossier<?= $total_dossiers > 1 ? 's' : '' ?> au total</span>
                <a href="admin_dossiers.php" style="color:#ff5e14;font-size:.8rem;text-decoration:none;font-weight:600;display:flex;align-items:center;gap:5px;">Voir tout <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
        <?php if (empty($recent_dossiers)): ?>
            <div style="text-align:center;padding:40px;color:#444;">
                <i class="bi bi-folder2" style="font-size:2rem;display:block;margin-bottom:10px;color:#2a2a2a;"></i>
                <p style="font-size:.85rem;margin:0;">Aucun dossier pour le moment.</p>
            </div>
        <?php else: ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px;">
            <?php foreach ($recent_dossiers as $d):
                $st  = $status_styles[$d['status']] ?? ['bg'=>'rgba(255,255,255,0.04)','border'=>'rgba(255,255,255,0.08)','color'=>'#888','dot'=>'#555','label'=>ucfirst(str_replace('_',' ',$d['status']))];
                $fmt = !empty($d['created_at']) ? date('d/m/Y', strtotime($d['created_at'])) : '—';
            ?>
            <a href="admin_dossier_detail.php?id=<?= $d['id'] ?>" class="dossier-card-link">
                <div style="position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,<?= $st['color'] ?>,transparent);border-radius:16px 16px 0 0;"></div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
                    <span style="display:inline-flex;align-items:center;gap:5px;font-size:.65rem;font-weight:700;letter-spacing:.7px;text-transform:uppercase;padding:3px 9px;border-radius:20px;background:<?= $st['bg'] ?>;color:<?= $st['color'] ?>;border:1px solid <?= $st['border'] ?>;">
                        <span style="width:5px;height:5px;border-radius:50%;background:<?= $st['dot'] ?>;display:inline-block;"></span>
                        <?= $st['label'] ?>
                    </span>
                    <span style="font-size:.7rem;color:#2e2e2e;font-weight:600;">#<?= $d['id'] ?></span>
                </div>
                <div style="font-size:.92rem;font-weight:700;color:#fff;margin-bottom:5px;line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?= htmlspecialchars($d['title']) ?>"><?= htmlspecialchars($d['title'] ?: 'Sans titre') ?></div>
                <div style="display:flex;align-items:center;gap:5px;font-size:.78rem;color:#666;margin-bottom:14px;">
                    <i class="bi bi-person-circle" style="color:#ff5e14;font-size:.82rem;flex-shrink:0;"></i>
                    <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($d['client_name']) ?></span>
                </div>
                <div style="border-top:1px solid #1c1c1c;padding-top:11px;display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:.72rem;color:#3a3a3a;display:flex;align-items:center;gap:5px;"><i class="bi bi-clock-history"></i> <?= $fmt ?></span>
                    <span style="font-size:.75rem;color:#ff5e14;font-weight:600;display:flex;align-items:center;gap:4px;">Voir <i class="bi bi-arrow-right-short" style="font-size:1rem;"></i></span>
                </div>
            </a>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- CALENDRIER DISPONIBILITÉS -->
    <div class="section-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
            <h3 style="margin:0;"><i class="bi bi-calendar3-week" style="color:#ff5e14;"></i> Gestion des Disponibilités</h3>
            <button onclick="document.getElementById('calHelpModal').classList.add('active')"
                    style="display:inline-flex;align-items:center;gap:7px;background:rgba(255,94,20,0.08);border:1px solid rgba(255,94,20,0.25);color:#ff5e14;padding:7px 16px;border-radius:50px;font-size:.8rem;font-weight:700;cursor:pointer;font-family:inherit;transition:.2s;"
                    onmouseover="this.style.background='rgba(255,94,20,0.16)'" onmouseout="this.style.background='rgba(255,94,20,0.08)'">
                <i class="bi bi-question-circle-fill"></i> Aide
            </button>
        </div>
        <p style="color:#555;font-size:.82rem;margin-bottom:20px;">Cliquez sur un jour pour gérer ses créneaux horaires.</p>
        <div class="cal-section-inner">
            <div>
                <div id="adminCalendar"></div>
                <div class="cal-legend">
                    <div class="cal-legend-item"><div class="cal-legend-dot" style="background:#28a745;"></div> Disponibles</div>
                    <div class="cal-legend-item"><div class="cal-legend-dot" style="background:#dc3545;"></div> Bloqué</div>
                    <div class="cal-legend-item"><div class="cal-legend-dot" style="background:#888;"></div> RDV pris</div>
                    <div class="cal-legend-item"><div class="cal-legend-dot" style="background:#ff5e14;border:2px solid #ff5e14;"></div> Sélectionné</div>
                </div>
            </div>
            <div class="cal-panel">
                <div id="calPlaceholder" class="cal-placeholder">
                    <i class="bi bi-calendar2-plus"></i>
                    <p>Cliquez sur un jour dans le calendrier pour gérer ses créneaux.</p>
                </div>
                <div id="calDayPanel" style="display:none;">
                    <div class="cal-panel-header">
                        <h4 id="calPanelTitle"></h4>
                        <span id="calPanelDate" class="cal-panel-date"></span>
                    </div>
                    <div class="cal-panel-body">
                        <div class="day-type-toggle">
                            <button id="btnModeAvail" class="day-type-btn active-avail" onclick="setDayMode('available')"><i class="bi bi-check-circle-fill"></i> Disponible</button>
                            <button id="btnModeBlock" class="day-type-btn" onclick="setDayMode('blocked')"><i class="bi bi-slash-circle-fill"></i> Bloquer journée</button>
                        </div>
                        <div id="hoursZone">
                            <div style="font-size:.72rem;color:#555;text-transform:uppercase;letter-spacing:1px;margin-bottom:10px;">Sélectionnez les créneaux</div>
                            <div class="hours-grid" id="hoursGrid"></div>
                        </div>
                        <input type="text" id="slotReasonInput" class="cal-label-input" placeholder="Raison / label (optionnel)">
                        <button class="btn-cal-save" id="btnSaveDay" onclick="saveDay()"><i class="bi bi-check2-circle"></i> Enregistrer</button>
                        <div id="existingSlotsWrap">
                            <div class="existing-slots-title">Créneaux enregistrés</div>
                            <div id="existingSlotsList"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══ MODALS ═══ -->

    <!-- Modal : Détails RDV -->
    <div id="appointmentModal" class="modal-overlay">
        <div class="modal-content">
            <button class="close-btn" onclick="closeAppointment()"><i class="bi bi-x-lg"></i></button>
            <div id="appointmentDetails"></div>
        </div>
    </div>

    <!-- Modal : Créer dossier -->
    <div id="dossierModal" class="modal-overlay">
        <div class="modal-content" style="max-width:440px;">
            <button class="close-btn" onclick="closeDossierModal()"><i class="bi bi-x-lg"></i></button>
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:22px;">
                <div style="width:42px;height:42px;border-radius:12px;background:rgba(255,94,20,0.12);border:1px solid rgba(255,94,20,0.25);display:flex;align-items:center;justify-content:center;font-size:1.1rem;color:#ff5e14;flex-shrink:0;"><i class="bi bi-folder-plus"></i></div>
                <div>
                    <h3 style="margin:0;font-size:1rem;font-weight:800;">Créer le dossier client</h3>
                    <p style="margin:3px 0 0;color:#555;font-size:.78rem;">Une référence unique est générée automatiquement</p>
                </div>
            </div>
            <div style="margin-bottom:16px;">
                <label style="font-size:.72rem;color:#555;text-transform:uppercase;letter-spacing:1px;display:block;margin-bottom:7px;font-weight:600;">Référence du dossier</label>
                <div style="background:rgba(255,94,20,0.05);border:1px solid rgba(255,94,20,0.2);border-radius:10px;padding:12px 16px;font-size:1.1rem;font-weight:800;color:#ff5e14;letter-spacing:2px;display:flex;align-items:center;gap:10px;">
                    <i class="bi bi-hash"></i>
                    <span id="dnsRefValue" style="font-family:monospace;">DNS·····</span>
                    <span id="dnsRefLoader" style="font-size:.7rem;color:#555;margin-left:auto;font-weight:400;font-family:inherit;"><i class="bi bi-hourglass-split"></i> génération...</span>
                </div>
                <input type="hidden" id="dossierNameInput">
            </div>
            <div id="dossierClientInfo" style="background:rgba(255,255,255,0.02);border:1px solid #222;border-radius:10px;padding:12px 14px;margin-bottom:18px;font-size:.83rem;color:#888;display:flex;align-items:center;gap:8px;">
                <i class="bi bi-person-circle" style="color:#ff5e14;"></i>
                <span id="dossierClientName">—</span>
            </div>
            <div style="display:flex;gap:10px;">
                <button onclick="confirmDossier()" id="btnConfirmDossier" class="btn-sm btn-approve" style="flex:1;justify-content:center;opacity:.5;cursor:not-allowed;" disabled>
                    <i class="bi bi-check-circle"></i> Confirmer & Accepter
                </button>
                <button onclick="closeDossierModal()" class="btn-sm btn-reject">Annuler</button>
            </div>
        </div>
    </div>

    <!-- Modal : Aide calendrier -->
    <div id="calHelpModal" class="modal-overlay">
        <div class="modal-content" style="width:680px;max-width:95%;">
            <button class="close-btn" onclick="document.getElementById('calHelpModal').classList.remove('active')"><i class="bi bi-x-lg"></i></button>
            <div style="display:flex;align-items:center;gap:14px;margin-bottom:28px;">
                <div style="width:46px;height:46px;border-radius:14px;background:rgba(255,94,20,0.12);border:1px solid rgba(255,94,20,0.25);display:flex;align-items:center;justify-content:center;font-size:1.3rem;color:#ff5e14;flex-shrink:0;"><i class="bi bi-calendar3-week"></i></div>
                <div>
                    <h3 style="margin:0;font-size:1.1rem;font-weight:800;">Comment utiliser le calendrier</h3>
                    <p style="margin:4px 0 0;color:#555;font-size:.82rem;">Guide d'utilisation de la gestion des disponibilités</p>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:24px;">
                <?php
                $help_steps = [
                    ['num'=>'01','color'=>'#ff5e14','rgb'=>'255,94,20',   'icon'=>'bi-cursor-fill',       'label'=>'Étape 1',                'title'=>'Cliquer sur un jour',         'text'=>"Dans le calendrier, cliquez sur n'importe quelle date. Le panneau de gestion s'ouvre immédiatement à droite."],
                    ['num'=>'02','color'=>'#28a745','rgb'=>'40,167,69',   'icon'=>'bi-check-circle-fill', 'label'=>'Étape 2 — Mode Disponible','title'=>'Ouvrir des créneaux',        'text'=>'Sélectionnez le mode Disponible, cochez les heures à ouvrir. Ajoutez un label optionnel.'],
                    ['num'=>'03','color'=>'#dc3545','rgb'=>'220,53,69',   'icon'=>'bi-slash-circle-fill', 'label'=>'Étape 3 — Mode Bloquer',   'title'=>'Bloquer une journée',        'text'=>'Activez le mode Bloquer journée pour rendre une date entièrement indisponible.'],
                    ['num'=>'04','color'=>'#888',   'rgb'=>'255,255,255', 'icon'=>'bi-trash3-fill',       'label'=>'Étape 4',                'title'=>'Gérer les créneaux existants','text'=>'En bas du panneau, les créneaux enregistrés sont listés. Utilisez la poubelle pour supprimer.'],
                ];
                foreach ($help_steps as $step): ?>
                <div style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.06);border-radius:16px;padding:20px;position:relative;overflow:hidden;">
                    <div style="position:absolute;top:-10px;right:-10px;font-size:4rem;opacity:.04;color:<?= $step['color'] ?>;line-height:1;"><?= $step['num'] ?></div>
                    <div style="width:36px;height:36px;border-radius:10px;background:rgba(<?= $step['rgb'] ?>,0.12);display:flex;align-items:center;justify-content:center;font-size:1rem;color:<?= $step['color'] ?>;margin-bottom:12px;"><i class="bi <?= $step['icon'] ?>"></i></div>
                    <div style="font-size:.7rem;color:<?= $step['color'] ?>;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;margin-bottom:6px;"><?= $step['label'] ?></div>
                    <div style="font-size:.92rem;font-weight:700;color:#fff;margin-bottom:8px;"><?= $step['title'] ?></div>
                    <p style="font-size:.82rem;color:#888;line-height:1.6;margin:0;"><?= $step['text'] ?></p>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.05);border-radius:14px;padding:16px 20px;">
                <div style="font-size:.72rem;color:#555;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px;font-weight:700;">Légende des couleurs</div>
                <div style="display:flex;flex-wrap:wrap;gap:16px;">
                    <div style="display:flex;align-items:center;gap:8px;font-size:.82rem;color:#aaa;"><span style="width:10px;height:10px;border-radius:50%;background:#28a745;display:inline-block;"></span> Points verts = créneaux ouverts</div>
                    <div style="display:flex;align-items:center;gap:8px;font-size:.82rem;color:#aaa;"><span style="width:10px;height:10px;border-radius:50%;background:#dc3545;display:inline-block;"></span> Fond rouge = journée bloquée</div>
                    <div style="display:flex;align-items:center;gap:8px;font-size:.82rem;color:#aaa;"><span style="width:10px;height:10px;border-radius:50%;background:#888;display:inline-block;"></span> Point gris = RDV pris</div>
                    <div style="display:flex;align-items:center;gap:8px;font-size:.82rem;color:#aaa;"><span style="width:10px;height:10px;border-radius:2px;border:2px solid #ff5e14;display:inline-block;"></span> Contour orange = sélectionné</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ══════════════════════════════════════════
         MODAL CONSULTANT — VERSION AMÉLIORÉE
    ══════════════════════════════════════════ -->
    <div id="consultantModal" class="modal-overlay">
        <div class="modal-content" style="width:640px;">
            <button class="close-btn" onclick="closeConsultantModal()"><i class="bi bi-x-lg"></i></button>
            <div style="display:flex;align-items:center;gap:14px;margin-bottom:24px;">
                <div style="width:46px;height:46px;border-radius:14px;background:rgba(201,169,110,0.12);border:1px solid rgba(201,169,110,0.25);display:flex;align-items:center;justify-content:center;font-size:1.2rem;color:#C9A96E;flex-shrink:0;"><i class="bi bi-briefcase-fill"></i></div>
                <div>
                    <h3 style="margin:0;font-size:1rem;font-weight:800;">Demande Consultant</h3>
                    <p style="margin:3px 0 0;color:#555;font-size:.78rem;">Examinez le profil et choisissez une action</p>
                </div>
            </div>
            <div id="consultantProfileInfo"></div>
            <div style="display:flex;gap:8px;margin:20px 0 16px;">
                <button onclick="setConsultantTab('rdv')"     class="btn-sm" style="flex:1;justify-content:center;background:rgba(0,209,255,0.1);color:#00d1ff;border:1px solid rgba(0,209,255,0.25);"><i class="bi bi-calendar-event"></i> Inviter à un RDV</button>
                <button onclick="setConsultantTab('approve')" class="btn-sm" style="flex:1;justify-content:center;background:rgba(40,167,69,0.1);color:#28a745;border:1px solid #28a745;"><i class="bi bi-check-circle"></i> Valider directement</button>
                <button onclick="setConsultantTab('reject')"  class="btn-sm" style="flex:1;justify-content:center;background:rgba(220,53,69,0.1);color:#dc3545;border:1px solid #dc3545;"><i class="bi bi-x-circle"></i> Refuser</button>
            </div>

            <!-- ── Panel RDV : mini-calendrier ── -->
            <div id="panelRdv" style="display:none;">
                <!-- Mini calendrier -->
                <div class="rdv-mini-cal-wrap">
                    <div class="rdv-cal-header">
                        <button class="rdv-cal-nav" onclick="rdvCalPrev()"><i class="bi bi-chevron-left"></i></button>
                        <span class="rdv-cal-title" id="rdvCalTitle">—</span>
                        <button class="rdv-cal-nav" onclick="rdvCalNext()"><i class="bi bi-chevron-right"></i></button>
                    </div>
                    <div class="rdv-cal-grid" id="rdvCalGrid"></div>
                    <div class="rdv-selected-label" id="rdvSelectedLabel">📅 Sélectionnez une date</div>
                    <!-- Champ caché pour la date sélectionnée -->
                    <input type="hidden" id="rdvDate">
                </div>

                <!-- Heure + message court -->
                <div class="rdv-row2">
                    <div>
                        <label class="rdv-field-label">Heure du RDV</label>
                        <input type="time" id="rdvTime" class="rdv-input" value="10:00">
                    </div>
                    <div>
                        <label class="rdv-field-label">Note courte (optionnel)</label>
                        <input type="text" id="rdvNote" class="rdv-input" placeholder="Ex: Entretien de 30 min">
                    </div>
                </div>

                <!-- Format -->
                <label class="rdv-field-label" style="margin-bottom:7px;">Format du RDV</label>
                <div class="rdv-format-grid">
                    <button class="rdv-format-btn active-fmt" data-format="Visioconférence" onclick="selectRdvFormat(this)">
                        <i class="bi bi-camera-video-fill"></i> Visio
                    </button>
                    <button class="rdv-format-btn" data-format="Téléphone" onclick="selectRdvFormat(this)">
                        <i class="bi bi-telephone-fill"></i> Téléphone
                    </button>
                    <button class="rdv-format-btn" data-format="Présentiel" onclick="selectRdvFormat(this)">
                        <i class="bi bi-geo-alt-fill"></i> Présentiel
                    </button>
                </div>

                <!-- Lien / Adresse dynamique -->
                <div class="rdv-link-row" id="rdvLinkRow">
                    <label class="rdv-field-label" id="rdvLinkLabel">Lien de visioconférence (optionnel)</label>
                    <div class="rdv-link-inner">
                        <i class="rdv-link-icon bi bi-link-45deg" id="rdvLinkIcon"></i>
                        <input type="text" id="rdvLink" class="rdv-input" placeholder="https://meet.google.com/...">
                    </div>
                </div>

                <!-- Message personnalisé -->
                <div style="margin-bottom:14px;">
                    <label class="rdv-field-label">Message personnalisé (optionnel)</label>
                    <textarea id="rdvMessage" class="rdv-textarea" rows="2" placeholder="Ajoutez un message pour le candidat…"></textarea>
                </div>

                <button class="btn-rdv-send" onclick="sendConsultantRdv()">
                    <i class="bi bi-send-fill"></i> Envoyer l'invitation par email
                </button>
            </div>

            <!-- ── Panel Approuver ── -->
            <div id="panelApprove" style="display:none;">
                <div style="background:rgba(40,167,69,0.06);border:1px solid rgba(40,167,69,0.2);border-radius:12px;padding:20px;margin-bottom:12px;">
                    <p style="color:#888;font-size:.88rem;line-height:1.6;margin:0 0 14px;">Un compte <strong style="color:#28a745;">Manager</strong> sera créé automatiquement avec un mot de passe temporaire envoyé par email.</p>
                    <div style="display:flex;align-items:center;gap:8px;background:rgba(255,193,7,0.06);border:1px solid rgba(255,193,7,0.15);border-radius:8px;padding:10px 14px;font-size:.82rem;color:#ffc107;"><i class="bi bi-info-circle-fill"></i> Le candidat recevra un email avec ses identifiants de connexion.</div>
                </div>
                <button onclick="approveConsultant()" class="btn-sm btn-approve" style="width:100%;justify-content:center;padding:12px;font-size:.88rem;"><i class="bi bi-check-circle-fill"></i> Confirmer la validation</button>
            </div>

            <!-- ── Panel Refuser ── -->
            <div id="panelReject" style="display:none;">
                <div style="background:rgba(220,53,69,0.05);border:1px solid rgba(220,53,69,0.2);border-radius:12px;padding:20px;margin-bottom:12px;">
                    <label style="font-size:.72rem;color:#555;text-transform:uppercase;letter-spacing:1px;display:block;margin-bottom:8px;">Motif du refus (optionnel)</label>
                    <textarea id="rejectReason" rows="3" placeholder="Profil ne correspond pas aux besoins actuels..." style="width:100%;background:#0d0d0d;border:1px solid #2a2a2a;border-radius:8px;padding:10px 12px;color:#e0e0e0;font-family:inherit;font-size:.85rem;outline:none;resize:none;box-sizing:border-box;"></textarea>
                </div>
                <button onclick="rejectConsultant()" class="btn-sm btn-reject" style="width:100%;justify-content:center;padding:12px;font-size:.88rem;"><i class="bi bi-x-circle-fill"></i> Confirmer le refus</button>
            </div>
        </div>
    </div>

    <!-- ═══ CHAT FLOTTANT ═══ -->
    <button id="chatToggleBtn" onclick="toggleChatPanel()" title="Messages"
            style="position:fixed;bottom:30px;right:30px;z-index:8000;width:58px;height:58px;border-radius:50%;background:linear-gradient(135deg,#ff5e14,#e0440a);border:none;cursor:pointer;color:#fff;box-shadow:0 8px 30px rgba(255,94,20,0.4);display:flex;align-items:center;justify-content:center;font-size:1.4rem;transition:all .3s cubic-bezier(0.34,1.56,0.64,1);">
        <i class="bi bi-chat-dots-fill" id="chatBtnIcon"></i>
        <span id="chatUnreadBadge" style="display:none;position:absolute;top:-2px;right:-2px;width:20px;height:20px;border-radius:50%;background:#ff4444;color:#fff;font-size:.65rem;font-weight:800;align-items:center;justify-content:center;border:2px solid #0b0b0b;">0</span>
    </button>

    <div id="chatPanel" style="position:fixed;bottom:100px;right:30px;z-index:7999;width:340px;height:520px;background:#111;border:1px solid #222;border-radius:20px;box-shadow:0 20px 60px rgba(0,0,0,0.6);display:none;flex-direction:column;overflow:hidden;transform:scale(0.9) translateY(20px);opacity:0;transition:all .3s cubic-bezier(0.34,1.56,0.64,1);">
        <div style="padding:16px 18px;border-bottom:1px solid #1e1e1e;display:flex;align-items:center;justify-content:space-between;background:linear-gradient(135deg,rgba(255,94,20,0.08),transparent);">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:36px;height:36px;border-radius:10px;background:rgba(255,94,20,0.15);display:flex;align-items:center;justify-content:center;color:#ff5e14;font-size:1rem;"><i class="bi bi-chat-dots-fill"></i></div>
                <div>
                    <div style="font-size:.88rem;font-weight:700;color:#fff;">Messages</div>
                    <div style="font-size:.68rem;color:#555;" id="chatOnlineCount">— managers</div>
                </div>
            </div>
            <button onclick="toggleChatPanel()" style="background:transparent;border:none;color:#555;cursor:pointer;font-size:1.1rem;padding:4px;"><i class="bi bi-x-lg"></i></button>
        </div>
        <div id="chatManagersList" style="flex:1;overflow-y:auto;padding:8px 0;"></div>
        <div id="chatConversation" style="display:none;flex:1;flex-direction:column;overflow:hidden;">
            <div style="padding:12px 16px;border-bottom:1px solid #1e1e1e;display:flex;align-items:center;gap:10px;">
                <button onclick="backToList()" style="background:rgba(255,94,20,0.1);border:none;color:#ff5e14;cursor:pointer;font-size:1rem;padding:4px 8px;border-radius:6px;"><i class="bi bi-arrow-left"></i></button>
                <div id="convAvatar" style="width:32px;height:32px;border-radius:50%;background:rgba(255,94,20,0.2);display:flex;align-items:center;justify-content:center;color:#ff5e14;font-size:.85rem;font-weight:800;flex-shrink:0;">?</div>
                <div>
                    <div id="convName" style="font-size:.85rem;font-weight:700;color:#fff;">Manager</div>
                    <div style="font-size:.68rem;color:#28a745;">● En ligne</div>
                </div>
            </div>
            <div id="convMessages" style="flex:1;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:8px;"></div>
            <div style="padding:12px;border-top:1px solid #1e1e1e;display:flex;gap:8px;align-items:flex-end;">
                <textarea id="convInput" placeholder="Votre message…" rows="1" onkeydown="handleChatKey(event)" oninput="autoResize(this)"
                    style="flex:1;background:#0d0d0d;border:1px solid #2a2a2a;border-radius:12px;padding:10px 12px;color:#e0e0e0;font-family:inherit;font-size:.82rem;resize:none;outline:none;transition:border-color .2s;max-height:100px;overflow-y:auto;line-height:1.4;"></textarea>
                <button onclick="sendMessage()" style="width:38px;height:38px;border-radius:10px;background:#ff5e14;color:#fff;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:1rem;transition:all .2s;flex-shrink:0;" onmouseover="this.style.background='#e0440a'" onmouseout="this.style.background='#ff5e14'">
                    <i class="bi bi-send-fill"></i>
                </button>
            </div>
        </div>
    </div>

</main>

<!-- ═══════════════════════════════════════
     JAVASCRIPT
═══════════════════════════════════════ -->
<script>
'use strict';

/* ── DONNÉES PHP → JS ── */
let allSlots       = <?= $slots_json ?>;
const managersData = <?= $managers_json ?>;
const ALL_HOURS    = ['08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00'];

/* ── INIT ── */
document.addEventListener('DOMContentLoaded', () => {
    initChart();
    initAdminCalendar();
    rdvCalInit();   // initialiser le mini-calendrier RDV
});

/* ══════════════════════════════════════════
   GRAPHIQUE
══════════════════════════════════════════ */
function initChart() {
    new Chart(document.getElementById('registrationChart').getContext('2d'), {
        type: 'line',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [{
                label: 'Inscriptions',
                data: <?= json_encode($chart_counts) ?>,
                borderColor: '#ff5e14',
                backgroundColor: 'rgba(255,94,20,0.08)',
                fill: true, tension: 0.4,
                pointBackgroundColor: '#ff5e14', pointRadius: 4, pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { color: '#555' } },
                y: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { color: '#555' } }
            }
        }
    });
}

/* ══════════════════════════════════════════
   CALENDRIER DISPONIBILITÉS
══════════════════════════════════════════ */
let selectedDate  = null;
let selectedMode  = 'available';
let selectedHours = new Set();
let adminCal;

function initAdminCalendar() {
    if (adminCal) adminCal.destroy();
    adminCal = new FullCalendar.Calendar(document.getElementById('adminCalendar'), {
        initialView: 'dayGridMonth', locale: 'fr', height: 'auto', firstDay: 1,
        headerToolbar: { left: 'prev', center: 'title', right: 'next' },
        dayCellDidMount(info) { decorateDay(info.el, info.date.toLocaleDateString('en-CA')); },
        dateClick(info) {
            document.querySelectorAll('.fc-day-selected').forEach(el => el.classList.remove('fc-day-selected'));
            info.dayEl.classList.add('fc-day-selected');
            selectedDate  = info.dateStr;
            selectedHours = new Set();
            selectedMode  = 'available';
            openDayPanel(info.dateStr);
        }
    });
    adminCal.render();
}

function decorateDay(dayEl, dateStr) {
    const daySlots = allSlots.filter(s => s.slot_date === dateStr);
    if (!daySlots.length) return;
    const hasBlocked   = daySlots.some(s => s.type === 'blocked');
    const hasAvailable = daySlots.some(s => s.type === 'available');
    if (hasBlocked && !hasAvailable) dayEl.classList.add('fc-day-blocked');
    else if (hasAvailable)           dayEl.classList.add('fc-day-available');
    const top = dayEl.querySelector('.fc-daygrid-day-top');
    if (!top) return;
    const wrap = document.createElement('div');
    wrap.className = 'day-dots';
    if (hasAvailable) daySlots.filter(s => s.type === 'available' && s.slot_time).slice(0, 4).forEach(() => {
        const d = document.createElement('span'); d.className = 'day-dot avail'; wrap.appendChild(d);
    });
    if (hasBlocked) { const d = document.createElement('span'); d.className = 'day-dot blocked'; wrap.appendChild(d); }
    top.after(wrap);
    if (hasBlocked && daySlots.some(s => !s.slot_time)) {
        const lock = document.createElement('span');
        lock.className = 'day-lock-icon';
        lock.innerHTML = '<i class="bi bi-lock-fill"></i>';
        dayEl.style.position = 'relative';
        dayEl.appendChild(lock);
    }
}

function openDayPanel(dateStr) {
    document.getElementById('calPlaceholder').style.display = 'none';
    document.getElementById('calDayPanel').style.display    = 'block';
    const d = new Date(dateStr + 'T12:00:00');
    document.getElementById('calPanelTitle').textContent = d.toLocaleDateString('fr-FR', { weekday:'long', day:'numeric', month:'long' });
    document.getElementById('calPanelDate').textContent  = dateStr;
    setDayMode('available');
    renderHoursGrid(dateStr);
    renderExistingSlots(dateStr);
    const existing = allSlots.filter(s => s.slot_date === dateStr && s.label);
    document.getElementById('slotReasonInput').value = existing.length ? existing[0].label : '';
}

function renderHoursGrid(dateStr) {
    const grid = document.getElementById('hoursGrid');
    grid.innerHTML = '';
    const dbHours = new Set(
        allSlots.filter(s => s.slot_date === dateStr && s.type === 'available' && s.slot_time)
                .map(s => s.slot_time.substring(0, 5))
    );
    ALL_HOURS.forEach(h => {
        const chip = document.createElement('div');
        chip.className = 'hour-chip';
        chip.textContent = h;
        chip.dataset.hour = h;
        if (dbHours.has(h)) { chip.classList.add('selected-avail'); selectedHours.add(h); }
        chip.addEventListener('click', () => toggleHour(chip, h));
        grid.appendChild(chip);
    });
}

function toggleHour(chip, hour) {
    if (chip.classList.contains('is-booked')) return;
    if (selectedHours.has(hour)) {
        selectedHours.delete(hour);
        chip.classList.remove('selected-avail', 'selected-block');
    } else {
        selectedHours.add(hour);
        chip.classList.add(selectedMode === 'available' ? 'selected-avail' : 'selected-block');
    }
}

function setDayMode(mode) {
    selectedMode = mode;
    document.getElementById('btnModeAvail').classList.toggle('active-avail', mode === 'available');
    document.getElementById('btnModeBlock').classList.toggle('active-block', mode === 'blocked');
    document.getElementById('hoursZone').style.display = mode === 'available' ? 'block' : 'none';
    if (mode === 'blocked') {
        selectedHours.clear();
        document.querySelectorAll('.hour-chip').forEach(c => c.classList.remove('selected-avail', 'selected-block'));
    } else {
        document.querySelectorAll('.hour-chip.selected-block').forEach(c => {
            c.classList.remove('selected-block'); c.classList.add('selected-avail');
        });
    }
}

function renderExistingSlots(dateStr) {
    const list  = document.getElementById('existingSlotsList');
    const slots = allSlots.filter(s => s.slot_date === dateStr);
    if (!slots.length) { list.innerHTML = '<p style="color:#444;font-size:.8rem;">Aucun créneau pour ce jour.</p>'; return; }
    list.innerHTML = slots.map(s => {
        const isBlock   = s.type === 'blocked';
        const timeLabel = s.slot_time ? s.slot_time.substring(0, 5) : 'Journée entière';
        return `<div class="existing-slot-row ${isBlock ? 'block-row' : 'avail-row'}">
            <div class="existing-slot-left">
                <i class="bi ${isBlock ? 'bi-slash-circle-fill' : 'bi-check-circle-fill'}" style="color:${isBlock ? '#dc3545' : '#28a745'};font-size:.8rem;"></i>
                <span class="slot-time-badge">${timeLabel}</span>
                ${s.label ? `<span class="slot-reason-text">· ${s.label}</span>` : ''}
            </div>
            <button class="btn-del-slot-row" onclick="deleteSlot(${s.id})"><i class="bi bi-trash3"></i></button>
        </div>`;
    }).join('');
}

async function saveDay() {
    if (!selectedDate) return;
    const reason = document.getElementById('slotReasonInput').value.trim();
    const btn    = document.getElementById('btnSaveDay');
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Enregistrement...';
    try {
        if (selectedMode === 'blocked') {
            await postSlot({ action:'add', slot_date:selectedDate, slot_time:'', type:'blocked', label:reason });
        } else {
            if (!selectedHours.size) {
                Swal.fire({ icon:'warning', title:'Aucune heure sélectionnée', background:'#1a1a1a', color:'#fff' });
                btn.disabled = false; btn.innerHTML = '<i class="bi bi-check2-circle"></i> Enregistrer'; return;
            }
            await Promise.all([...selectedHours].map(h => postSlot({ action:'add', slot_date:selectedDate, slot_time:h, type:'available', label:reason })));
        }
        await reloadSlots();
        Swal.fire({ icon:'success', title:'Enregistré !', background:'#1a1a1a', color:'#fff', timer:1200, showConfirmButton:false });
        renderExistingSlots(selectedDate);
        initAdminCalendar();
        openDayPanel(selectedDate);
    } catch(e) {
        Swal.fire({ icon:'error', title:'Erreur', text:e.message, background:'#1a1a1a', color:'#fff' });
    }
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-check2-circle"></i> Enregistrer';
}

async function deleteSlot(id) {
    const r = await Swal.fire({ title:'Supprimer ce créneau ?', icon:'warning', showCancelButton:true, confirmButtonText:'Supprimer', confirmButtonColor:'#dc3545', background:'#1a1a1a', color:'#fff' });
    if (!r.isConfirmed) return;
    await postSlot({ action:'delete', id });
    await reloadSlots();
    initAdminCalendar();
    if (selectedDate) openDayPanel(selectedDate);
}

function postSlot(params) {
    const body = Object.entries(params).map(([k, v]) => `${k}=${encodeURIComponent(v)}`).join('&');
    return fetch('backup/save_slot.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body })
        .then(r => r.json())
        .then(d => { if (!d.success) throw new Error(d.error || 'Erreur serveur'); return d; });
}

async function reloadSlots() {
    const data = await postSlot({ action:'list' });
    allSlots = data.slots || [];
}

/* ══════════════════════════════════════════
   NOTIFICATIONS & REFRESH
══════════════════════════════════════════ */
function silentRefresh() {
    if (document.querySelector('.modal-overlay.active')) return;
    refreshNotifBadge(); refreshNotifList(); refreshStatCards();
}

function refreshStatCards() {
    fetch('backup/get_dashboard_stats.php')
        .then(r => r.json())
        .then(data => {
            if (data.count_users    !== undefined) document.getElementById('stat-clients').textContent  = data.count_users;
            if (data.count_managers !== undefined) document.getElementById('stat-managers').textContent = data.count_managers;
            if (data.pending_count  !== undefined) document.getElementById('stat-pending').textContent  = data.pending_count;
            if (data.pending_rdv    !== undefined) document.getElementById('stat-rdv').textContent      = data.pending_rdv;
        }).catch(() => {});
}

function refreshNotifBadge() {
    fetch('backup/get_pending_count.php')
        .then(r => r.json())
        .then(data => {
            const bell  = document.getElementById('nsBellBtn');
            let   badge = document.getElementById('nsBadge');
            if (data.count > 0) {
                bell.classList.add('ringing');
                if (!badge) { badge = document.createElement('span'); badge.id = 'nsBadge'; badge.className = 'ns-notif-badge'; bell.appendChild(badge); }
                badge.textContent = data.count > 9 ? '9+' : data.count;
            } else {
                bell.classList.remove('ringing');
                if (badge) badge.remove();
            }
        }).catch(() => {});
}

function refreshNotifList() {
    fetch('backup/get_pending_notifications.php')
        .then(r => r.json())
        .then(data => {
            const list = document.getElementById('nsNotifList');
            refreshNotifBadge();
            let html = '';
            (data.managers || []).forEach(m => {
                html += `<div class="notif-dd-item"><div class="notif-dd-dot"></div><div><strong style="color:#fff;">${m.full_name}</strong> demande à devenir manager<div style="font-size:.75rem;color:#555;margin-top:3px;">${m.email}</div><div style="margin-top:6px;display:flex;gap:6px;"><button onclick="processUser(${m.id},'active')" class="btn-sm btn-approve"><i class="bi bi-check-circle"></i> Valider</button><button onclick="processUser(${m.id},'rejected')" class="btn-sm btn-reject"><i class="bi bi-x-circle"></i> Refuser</button></div></div></div>`;
            });
            (data.appointments || []).forEach(a => {
                html += `<div class="notif-dd-item"><div class="notif-dd-dot" style="background:#ff5e14;"></div><div><strong style="color:#fff;">${a.client_name}</strong> a demandé un RDV<div style="font-size:.75rem;color:#555;">${a.date} à ${a.time} — ${a.need}</div><button onclick="showAppointmentDetails(${a.id})" class="btn-sm btn-approve" style="margin-top:6px;"><i class="bi bi-eye"></i> Voir détails</button></div></div>`;
            });
            (data.consultants || []).forEach(c => {
                const expL = { strategie:"Stratégie d'entreprise", finance:'Finance', digital:'Digital', rh:'RH', marketing:'Marketing', juridique:'Juridique', autre:'Autre' };
                html += `<div class="notif-dd-item"><div class="notif-dd-dot" style="background:#C9A96E;"></div><div style="flex:1;"><strong style="color:#fff;">${c.full_name}</strong><span style="background:rgba(201,169,110,0.12);color:#C9A96E;font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:10px;margin-left:6px;border:1px solid rgba(201,169,110,0.2);">Consultant</span><div style="font-size:.75rem;color:#555;margin-top:3px;">${c.email} · ${expL[c.expertise] || c.expertise}</div><button onclick="showConsultantDetails(${c.id})" class="btn-sm btn-approve" style="margin-top:6px;background:rgba(201,169,110,0.1);color:#C9A96E;border-color:rgba(201,169,110,0.3);"><i class="bi bi-eye"></i> Voir profil</button></div></div>`;
            });
            if (!data.total) html = `<div class="notif-dd-empty"><i class="bi bi-check-circle" style="color:#28a745;font-size:1.4rem;display:block;margin-bottom:8px;"></i>Aucune notification</div>`;
            if (list) list.innerHTML = html;
        }).catch(() => {});
}

setInterval(silentRefresh, 60000);
setInterval(() => { refreshNotifBadge(); refreshNotifList(); }, 20000);

/* ══════════════════════════════════════════
   MANAGERS
══════════════════════════════════════════ */
function processUser(id, status) {
    const isActive = status === 'active';
    Swal.fire({
        title: isActive ? 'Valider ce manager ?' : 'Refuser ce manager ?',
        icon: 'question', showCancelButton: true,
        confirmButtonText: isActive ? '<i class="bi bi-check-circle"></i> Valider' : '<i class="bi bi-x-circle"></i> Refuser',
        cancelButtonText: 'Annuler', confirmButtonColor: isActive ? '#28a745' : '#dc3545',
        background: '#1a1a1a', color: '#fff'
    }).then(result => {
        if (!result.isConfirmed) return;
        Swal.fire({ title:'Traitement...', allowOutsideClick:false, background:'#1a1a1a', color:'#fff', didOpen:()=>Swal.showLoading() });
        fetch('backup/admin_action_async.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`id=${id}&status=${status}` })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                Swal.fire({ icon:'success', title: isActive ? 'Manager validé !' : 'Demande refusée', confirmButtonColor: isActive ? '#28a745' : '#dc3545', background:'#1a1a1a', color:'#fff' })
                .then(() => { document.getElementById(`managerRow${id}`)?.remove(); refreshNotifBadge(); refreshNotifList(); });
            } else {
                Swal.fire({ icon:'error', title:'Erreur', text: data.error, background:'#1a1a1a', color:'#fff' });
            }
        }).catch(() => Swal.fire({ icon:'error', title:'Erreur réseau', background:'#1a1a1a', color:'#fff' }));
    });
}

/* ══════════════════════════════════════════
   RDV APPOINTMENTS
══════════════════════════════════════════ */
function showAppointmentDetails(appId) {
    fetch(`backup/get_appointment.php?id=${appId}`)
        .then(r => r.json())
        .then(data => {
            if (data.error) { Swal.fire({ icon:'error', title:data.error, background:'#1a1a1a', color:'#fff' }); return; }
            document.getElementById('appointmentDetails').innerHTML = `
                <h3 style="margin-bottom:20px;">Détails du RDV</h3>
                <div class="modal-grid">
                    <div class="modal-info-card"><div class="modal-info-icon"><i class="bi bi-person"></i></div><div><span class="modal-info-label">Client</span><span class="modal-info-value">${data.client_name}</span></div></div>
                    <div class="modal-info-card"><div class="modal-info-icon"><i class="bi bi-envelope"></i></div><div><span class="modal-info-label">Email</span><span class="modal-info-value">${data.email}</span></div></div>
                    <div class="modal-info-card"><div class="modal-info-icon"><i class="bi bi-calendar3"></i></div><div><span class="modal-info-label">Date</span><span class="modal-info-value">${data.date} à ${data.time}</span></div></div>
                    <div class="modal-info-card"><div class="modal-info-icon"><i class="bi bi-camera-video"></i></div><div><span class="modal-info-label">Format</span><span class="modal-info-value">${data.format}</span></div></div>
                    <div class="modal-info-card"><div class="modal-info-icon"><i class="bi bi-telephone"></i></div><div><span class="modal-info-label">Téléphone</span><span class="modal-info-value">${data.phone || 'Non renseigné'}</span></div></div>
                    <div class="modal-info-card"><div class="modal-info-icon"><i class="bi bi-credit-card"></i></div><div><span class="modal-info-label">Paiement</span><span class="modal-info-value" style="color:${data.is_paid==='Gratuit (1ère séance offerte)'?'#00d1ff':data.is_paid==='Payé'?'#28a745':'#ffc107'}">${data.is_paid}</span></div></div>
                </div>
                <div class="modal-description-block" style="margin-top:14px;"><span class="modal-info-label">Besoin</span><p class="modal-description-text">${data.need}</p></div>
                ${data.description ? `<div class="modal-description-block"><span class="modal-info-label">Description</span><p class="modal-description-text">${data.description}</p></div>` : ''}
                <div style="margin-top:20px;display:flex;gap:10px;">
                    <button class="btn-sm btn-approve" onclick="openDossierModal(${data.id},'${data.client_name}')"><i class="bi bi-check-circle"></i> Accepter</button>
                    <button class="btn-sm btn-reject"  onclick="processAppointment(${data.id},'refused')"><i class="bi bi-x-circle"></i> Refuser</button>
                </div>`;
            document.getElementById('appointmentModal').classList.add('active');
        }).catch(() => Swal.fire({ icon:'error', title:'Erreur de connexion', background:'#1a1a1a', color:'#fff' }));
}

function closeAppointment() { document.getElementById('appointmentModal').classList.remove('active'); }

let _pendingAppId = null;

function openDossierModal(appId, clientName = '') {
    _pendingAppId = appId;
    document.getElementById('dossierClientName').textContent = clientName || '—';
    const btn = document.getElementById('btnConfirmDossier');
    btn.disabled = true; btn.style.opacity = '0.5'; btn.style.cursor = 'not-allowed';
    document.getElementById('dnsRefValue').textContent    = 'DNS·····';
    document.getElementById('dossierNameInput').value    = '';
    document.getElementById('dnsRefLoader').style.display = 'inline';
    document.getElementById('appointmentModal').classList.remove('active');
    document.getElementById('dossierModal').classList.add('active');
    fetch('backup/get_next_dns.php').then(r => r.json()).then(data => {
        const ref = data.ref || 'DNS00001';
        document.getElementById('dnsRefValue').textContent    = ref;
        document.getElementById('dossierNameInput').value     = ref;
        document.getElementById('dnsRefLoader').style.display = 'none';
        btn.disabled = false; btn.style.opacity = '1'; btn.style.cursor = 'pointer';
    }).catch(() => {
        document.getElementById('dnsRefValue').textContent    = 'DNS00001';
        document.getElementById('dossierNameInput').value     = 'DNS00001';
        document.getElementById('dnsRefLoader').style.display = 'none';
        btn.disabled = false; btn.style.opacity = '1'; btn.style.cursor = 'pointer';
    });
}

function closeDossierModal() { document.getElementById('dossierModal').classList.remove('active'); _pendingAppId = null; }

function confirmDossier() {
    const name = document.getElementById('dossierNameInput').value.trim();
    if (!name) return;
    processAppointment(_pendingAppId, 'accepted', name);
    closeDossierModal();
}

function processAppointment(appId, status, dossierName = '') {
    if (status !== 'accepted') {
        Swal.fire({ title:'Refuser ce RDV ?', icon:'warning', showCancelButton:true, confirmButtonText:'<i class="bi bi-x-circle"></i> Confirmer', cancelButtonText:'Annuler', confirmButtonColor:'#dc3545', background:'#1a1a1a', color:'#fff' })
        .then(r => { if (r.isConfirmed) sendAppointmentRequest(appId, status, dossierName); });
    } else {
        sendAppointmentRequest(appId, status, dossierName);
    }
}

function sendAppointmentRequest(appId, status, dossierName) {
    Swal.fire({ title:'Traitement...', allowOutsideClick:false, background:'#1a1a1a', color:'#fff', didOpen:()=>Swal.showLoading() });
    fetch('backup/process_appointment.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`id=${appId}&status=${status}&dossier_name=${encodeURIComponent(dossierName)}` })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            Swal.fire({ icon: status === 'accepted' ? 'success' : 'info', title: status === 'accepted' ? 'RDV Accepté !' : 'RDV Refusé', html: status === 'accepted' ? `Le dossier <strong>${dossierName}</strong> a été créé.` : 'Le client a été notifié.', confirmButtonColor: status === 'accepted' ? '#28a745' : '#dc3545', background:'#1a1a1a', color:'#fff' })
            .then(() => { document.getElementById(`appointmentRow${appId}`)?.remove(); closeAppointment(); refreshNotifBadge(); refreshNotifList(); });
        } else {
            Swal.fire({ icon:'error', title:'Erreur', text: data.error || 'Une erreur est survenue.', background:'#1a1a1a', color:'#fff' });
        }
    }).catch(() => Swal.fire({ icon:'error', title:'Erreur réseau', background:'#1a1a1a', color:'#fff' }));
}

/* ══════════════════════════════════════════
   MINI-CALENDRIER RDV
══════════════════════════════════════════ */
const RDV_MONTHS_FR = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
const RDV_DAYS_FR   = ['Lu','Ma','Me','Je','Ve','Sa','Di'];

let rdvCalYear   = new Date().getFullYear();
let rdvCalMonth  = new Date().getMonth();
let rdvSelDate   = null;     // YYYY-MM-DD
let rdvFmtActive = 'Visioconférence';

function rdvCalInit() {
    rdvCalYear  = new Date().getFullYear();
    rdvCalMonth = new Date().getMonth();
    rdvSelDate  = null;
    rdvCalRender();
}

function rdvCalRender() {
    const today    = new Date(); today.setHours(0,0,0,0);
    const firstDay = new Date(rdvCalYear, rdvCalMonth, 1);
    const lastDate = new Date(rdvCalYear, rdvCalMonth + 1, 0).getDate();
    let startDow   = firstDay.getDay() - 1;
    if (startDow < 0) startDow = 6;

    document.getElementById('rdvCalTitle').textContent = `${RDV_MONTHS_FR[rdvCalMonth]} ${rdvCalYear}`;

    const grid = document.getElementById('rdvCalGrid');
    grid.innerHTML = RDV_DAYS_FR.map(d => `<div class="rdv-cal-dow">${d}</div>`).join('');

    for (let i = 0; i < startDow; i++) {
        grid.insertAdjacentHTML('beforeend', '<div class="rdv-cal-day rdv-day-empty"></div>');
    }
    for (let d = 1; d <= lastDate; d++) {
        const dt      = new Date(rdvCalYear, rdvCalMonth, d); dt.setHours(0,0,0,0);
        const isPast  = dt < today;
        const isToday = dt.getTime() === today.getTime();
        const ds      = `${rdvCalYear}-${String(rdvCalMonth + 1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
        const isSel   = rdvSelDate === ds;

        let cls = 'rdv-cal-day';
        if (isPast)   cls += ' rdv-day-past';
        if (isToday)  cls += ' rdv-day-today';
        if (isSel)    cls += ' rdv-day-selected';

        const click = !isPast ? `onclick="rdvCalSelect('${ds}')"` : '';
        grid.insertAdjacentHTML('beforeend', `<div class="${cls}" ${click}>${d}</div>`);
    }
}

function rdvCalSelect(ds) {
    rdvSelDate = ds;
    document.getElementById('rdvDate').value = ds;
    const [y, m, d] = ds.split('-');
    const label = new Date(+y, +m-1, +d).toLocaleDateString('fr-FR', { weekday:'long', day:'numeric', month:'long', year:'numeric' });
    document.getElementById('rdvSelectedLabel').textContent = '📅 ' + label.charAt(0).toUpperCase() + label.slice(1);
    rdvCalRender();
}

function rdvCalPrev() {
    rdvCalMonth--;
    if (rdvCalMonth < 0)  { rdvCalMonth = 11; rdvCalYear--; }
    rdvCalRender();
}

function rdvCalNext() {
    rdvCalMonth++;
    if (rdvCalMonth > 11) { rdvCalMonth = 0;  rdvCalYear++; }
    rdvCalRender();
}

/* ── Format selector → champ lien/adresse dynamique ── */
function selectRdvFormat(btn) {
    document.querySelectorAll('.rdv-format-btn').forEach(b => b.classList.remove('active-fmt'));
    btn.classList.add('active-fmt');
    rdvFmtActive = btn.dataset.format;
    updateRdvLinkField();
}

function updateRdvLinkField() {
    const label = document.getElementById('rdvLinkLabel');
    const icon  = document.getElementById('rdvLinkIcon');
    const input = document.getElementById('rdvLink');

    if (rdvFmtActive === 'Visioconférence') {
        label.textContent    = 'Lien de visioconférence (optionnel)';
        icon.className       = 'rdv-link-icon bi bi-link-45deg';
        input.placeholder    = 'https://meet.google.com/...';
    } else if (rdvFmtActive === 'Téléphone') {
        label.textContent    = 'Numéro de téléphone (optionnel)';
        icon.className       = 'rdv-link-icon bi bi-telephone-fill';
        input.placeholder    = '+33 6 00 00 00 00';
    } else if (rdvFmtActive === 'Présentiel') {
        label.textContent    = 'Adresse du lieu (optionnel)';
        icon.className       = 'rdv-link-icon bi bi-geo-alt-fill';
        input.placeholder    = '12 rue de la Paix, Paris 75001';
    }
    input.value = '';
}

/* ══════════════════════════════════════════
   CONSULTANT — MODAL & ACTIONS
══════════════════════════════════════════ */
let currentConsultantId = null;

const expertiseLabels = {
    strategie: "Stratégie d'entreprise", finance: "Finance & Investissement",
    digital: "Transformation Digitale", rh: "Ressources Humaines",
    marketing: "Marketing & Communication", juridique: "Juridique & Conformité",
    autre: "Autre"
};
const experienceLabels = {
    '1-3': '1 – 3 ans', '3-5': '3 – 5 ans', '5-10': '5 – 10 ans', '10+': '10 ans et plus'
};

function showConsultantDetails(id) {
    fetch(`backup/get_consultant_request.php?id=${id}`)
        .then(r => r.json())
        .then(data => {
            if (data.error) { Swal.fire({ icon:'error', title:data.error, background:'#1a1a1a', color:'#fff' }); return; }
            currentConsultantId = id;

            const expertise  = expertiseLabels[data.expertise]  || data.expertise;
            const experience = experienceLabels[data.experience] || data.experience;
            const date       = new Date(data.created_at).toLocaleDateString('fr-FR', { day:'2-digit', month:'long', year:'numeric' });

            document.getElementById('consultantProfileInfo').innerHTML = `
                <div class="modal-grid">
                    <div class="modal-info-card"><div class="modal-info-icon" style="background:rgba(201,169,110,0.12);"><i class="bi bi-person-fill" style="color:#C9A96E;"></i></div><div><span class="modal-info-label">Candidat</span><span class="modal-info-value">${data.first_name} ${data.last_name}</span></div></div>
                    <div class="modal-info-card"><div class="modal-info-icon"><i class="bi bi-envelope"></i></div><div><span class="modal-info-label">Email</span><span class="modal-info-value" style="font-size:.82rem;">${data.email}</span></div></div>
                    <div class="modal-info-card"><div class="modal-info-icon"><i class="bi bi-briefcase"></i></div><div><span class="modal-info-label">Expertise</span><span class="modal-info-value">${expertise}</span></div></div>
                    <div class="modal-info-card"><div class="modal-info-icon"><i class="bi bi-calendar3"></i></div><div><span class="modal-info-label">Expérience</span><span class="modal-info-value">${experience}</span></div></div>
                    <div class="modal-info-card"><div class="modal-info-icon"><i class="bi bi-telephone"></i></div><div><span class="modal-info-label">Téléphone</span><span class="modal-info-value">${data.phone || 'Non renseigné'}</span></div></div>
                    <div class="modal-info-card"><div class="modal-info-icon"><i class="bi bi-clock-history"></i></div><div><span class="modal-info-label">Reçue le</span><span class="modal-info-value">${date}</span></div></div>
                </div>
                <div class="modal-description-block">
                    <span class="modal-info-label">Message de présentation</span>
                    <p class="modal-description-text">${data.message}</p>
                </div>`;

            // reset le calendrier RDV à chaque ouverture
            rdvCalInit();
            document.getElementById('rdvTime').value    = '10:00';
            document.getElementById('rdvNote').value    = '';
            document.getElementById('rdvLink').value    = '';
            document.getElementById('rdvMessage').value = '';
            document.querySelectorAll('.rdv-format-btn').forEach(b => b.classList.remove('active-fmt'));
            document.querySelector('.rdv-format-btn[data-format="Visioconférence"]').classList.add('active-fmt');
            rdvFmtActive = 'Visioconférence';
            updateRdvLinkField();

            setConsultantTab(null);
            document.getElementById('consultantModal').classList.add('active');
        }).catch(() => Swal.fire({ icon:'error', title:'Erreur de connexion', background:'#1a1a1a', color:'#fff' }));
}

function closeConsultantModal() {
    document.getElementById('consultantModal').classList.remove('active');
    currentConsultantId = null;
}

function setConsultantTab(tab) {
    ['Rdv','Approve','Reject'].forEach(t => {
        document.getElementById(`panel${t}`).style.display = (tab === t.toLowerCase()) ? 'block' : 'none';
    });
}

/* ── Envoi invitation RDV ── */
function sendConsultantRdv() {
    const date    = document.getElementById('rdvDate').value;
    const time    = document.getElementById('rdvTime').value;
    const format  = rdvFmtActive;
    const link    = document.getElementById('rdvLink').value.trim();
    const message = document.getElementById('rdvMessage').value.trim();

    if (!date) { Swal.fire({ icon:'warning', title:'Veuillez sélectionner une date dans le calendrier', background:'#1a1a1a', color:'#fff' }); return; }
    if (!time) { Swal.fire({ icon:'warning', title:"Veuillez renseigner l'heure du RDV", background:'#1a1a1a', color:'#fff' }); return; }

    const savedId = currentConsultantId;
    closeConsultantModal();
    Swal.fire({ title:'Envoi en cours...', allowOutsideClick:false, background:'#1a1a1a', color:'#fff', didOpen:()=>Swal.showLoading() });

    const body = [
        `action=send_rdv`,
        `id=${savedId}`,
        `rdv_date=${encodeURIComponent(date)}`,
        `rdv_time=${encodeURIComponent(time)}`,
        `rdv_format=${encodeURIComponent(format)}`,
        `rdv_link=${encodeURIComponent(link)}`,
        `rdv_message=${encodeURIComponent(message)}`
    ].join('&');

    fetch('backup/process_consultant.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body
    })
    .then(response => {
        // lire d'abord le texte brut (permet de voir HTML d'erreur ou JSON)
        return response.text().then(text => ({ ok: response.ok, status: response.status, text }));
    })
    .then(obj => {
        if (!obj.ok) {
            Swal.fire({ icon:'error', title:`Erreur HTTP ${obj.status}`, html:`<pre style="text-align:left;white-space:pre-wrap;color:#ddd">${escapeHtml(obj.text)}</pre>`, background:'#1a1a1a', color:'#fff' });
            return;
        }
        // essayer de parser JSON ; si échec, afficher le texte reçu pour debug
        let data = null;
        try { data = JSON.parse(obj.text); } catch(e) {
            Swal.fire({ icon:'error', title:'Réponse non-JSON', html:`<pre style="text-align:left;white-space:pre-wrap;color:#ddd">${escapeHtml(obj.text)}</pre>`, background:'#1a1a1a', color:'#fff' });
            return;
        }

        if (data.success) {
            Swal.fire({ icon:'success', title:'Invitation envoyée !', text:"Le candidat a reçu l'email d'invitation au RDV.", background:'#1a1a1a', color:'#fff' })
            .then(() => {
                const row = document.getElementById(`consultantRow${savedId}`);
                if (row) {
                    const typeTd = row.querySelector('td:nth-child(3)');
                    if (typeTd && !typeTd.querySelector('.rdv-sent-badge')) {
                        const b = document.createElement('span');
                        b.className = 'status-pill rdv-sent-badge';
                        b.style.background = 'rgba(0,209,255,0.08)';
                        b.style.color = '#00d1ff';
                        b.style.border = '1px solid rgba(0,209,255,0.2)';
                        b.style.marginLeft = '8px';
                        b.textContent = 'RDV envoyé';
                        typeTd.appendChild(b);
                    }
                }
                refreshNotifBadge(); refreshNotifList();
            });
        } else {
            Swal.fire({ icon:'error', title:'Erreur', text: data.error || 'Une erreur est survenue.', background:'#1a1a1a', color:'#fff' });
        }
    }).catch(() => Swal.fire({ icon:'error', title:'Erreur réseau', background:'#1a1a1a', color:'#fff' }));
}

/* ── Approuver consultant ── */
/* ── Approuver consultant ── */  
function approveConsultant() {    
    const savedId = currentConsultantId;    
    
    // ✅ Fermer le modal instantanément (suppression de la double confirmation Swal)  
    closeConsultantModal();    
    
    Swal.fire({ title:'Traitement...', allowOutsideClick:false, background:'#1a1a1a', color:'#fff', didOpen:()=>Swal.showLoading() });    
    
    const body = `action=approve&id=${savedId}`;    
    
    fetch('backup/process_consultant.php', {   
        method: 'POST',    
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },    
        body: body    
    })    
    .then(r => r.json())    
    .then(data => {    
        if (data.success) {    
            // Construction du HTML pour afficher le mot de passe    
            const successHtml = `    
                <div style="font-size: 0.9rem; margin-bottom: 15px; color: #ccc;">    
                    Le compte a été créé avec succès et un email a été envoyé à <b>${data.email}</b>.    
                </div>    
                <div style="background: rgba(255,255,255,0.03); border: 1px dashed #444; border-radius: 12px; padding: 15px; display: inline-block;">    
                    <span style="display: block; font-size: 0.75rem; color: #888; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px;">    
                        Mot de passe généré    
                    </span>    
                    <span style="font-size: 1.5rem; font-weight: 800; color: #28a745; letter-spacing: 3px; user-select: all;">    
                        ${data.temp_password}    
                    </span>    
                </div>    
                <div style="font-size: 0.75rem; color: #666; margin-top: 15px; font-style: italic;">    
                    <i class="bi bi-info-circle"></i> Vous pouvez copier ce mot de passe pour le transmettre au manager si besoin.    
                </div>    
            `;    
    
            Swal.fire({     
                icon: 'success',     
                title: 'Consultant validé !',     
                html: successHtml,    
                confirmButtonColor: '#28a745',     
                background: '#1a1a1a',     
                color: '#fff'     
            })    
            .then(() => {     
                document.getElementById(`consultantRow${savedId}`)?.remove();     
                refreshNotifBadge();     
                refreshNotifList();     
            });    
        } else {    
            Swal.fire({ icon:'error', title:'Erreur', text: data.error || 'Une erreur est survenue.', background:'#1a1a1a', color:'#fff' });    
        }    
    }).catch(() => Swal.fire({ icon:'error', title:'Erreur réseau', background:'#1a1a1a', color:'#fff' }));    
}    
  
/* ── Refuser consultant ── */  
function rejectConsultant() {  
    const reason  = document.getElementById('rejectReason').value.trim();  
    const savedId = currentConsultantId;  
  
    // ✅ Fermer le modal instantanément  
    closeConsultantModal();  
  
    Swal.fire({ title:'Traitement...', allowOutsideClick:false, background:'#1a1a1a', color:'#fff', didOpen:()=>Swal.showLoading() });  
  
    const body = `action=reject&id=${savedId}&reason=${encodeURIComponent(reason)}`;  
  
    fetch('backup/process_consultant.php', {  
        method: 'POST',  
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },  
        body: body  
    })  
    .then(r => r.json())  
    .then(data => {  
        if (data.success) {  
            Swal.fire({ icon:'info', title:'Candidature refusée', text:'Le candidat a été notifié par email.', confirmButtonColor:'#dc3545', background:'#1a1a1a', color:'#fff' })  
            .then(() => { document.getElementById(`consultantRow${savedId}`)?.remove(); refreshNotifBadge(); refreshNotifList(); });  
        } else {  
            Swal.fire({ icon:'error', title:'Erreur', text: data.error || 'Une erreur est survenue.', background:'#1a1a1a', color:'#fff' });  
        }  
    }).catch(() => Swal.fire({ icon:'error', title:'Erreur réseau', background:'#1a1a1a', color:'#fff' }));  
}    

/* ── Refuser consultant ── */
function rejectConsultant() {
    const reason  = document.getElementById('rejectReason').value.trim();
    const savedId = currentConsultantId;

    Swal.fire({
        title: 'Refuser cette candidature ?', icon: 'warning', showCancelButton: true,
        confirmButtonText: '<i class="bi bi-x-circle"></i> Refuser',
        cancelButtonText: 'Annuler', confirmButtonColor: '#dc3545',
        background: '#1a1a1a', color: '#fff'
    }).then(result => {
        if (!result.isConfirmed) return;

        // ✅ Fermer le modal AVANT le loading
        closeConsultantModal();

        Swal.fire({ title:'Traitement...', allowOutsideClick:false, background:'#1a1a1a', color:'#fff', didOpen:()=>Swal.showLoading() });

        const body = `action=reject&id=${savedId}&reason=${encodeURIComponent(reason)}`;

        fetch('backup/process_consultant.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                Swal.fire({ icon:'info', title:'Candidature refusée', text:'Le candidat a été notifié par email.', confirmButtonColor:'#dc3545', background:'#1a1a1a', color:'#fff' })
                .then(() => { document.getElementById(`consultantRow${savedId}`)?.remove(); refreshNotifBadge(); refreshNotifList(); });
            } else {
                Swal.fire({ icon:'error', title:'Erreur', text: data.error || 'Une erreur est survenue.', background:'#1a1a1a', color:'#fff' });
            }
        }).catch(() => Swal.fire({ icon:'error', title:'Erreur réseau', background:'#1a1a1a', color:'#fff' }));
    });
}

/* ══════════════════════════════════════════
   CHAT FLOTTANT
══════════════════════════════════════════ */
let currentManagerId = null;
let chatMessages     = {};
let chatPollingTimer = null;
let unreadCounts     = {};
const avatarColors   = ['#ff5e14','#00d1ff','#28a745','#9b59b6','#ffc107','#e74c3c','#1abc9c'];

const getAvatarColor = id   => avatarColors[id % avatarColors.length];
const getInitials    = name => name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();
const formatTime     = date => date.toLocaleTimeString('fr-FR', { hour:'2-digit', minute:'2-digit' });
const escapeHtml     = text => text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');

function toggleChatPanel() {
    const panel  = document.getElementById('chatPanel');
    const isOpen = panel.classList.contains('open');
    if (isOpen) {
        panel.style.opacity = '0'; panel.style.transform = 'scale(0.9) translateY(20px)';
        setTimeout(() => { panel.classList.remove('open'); panel.style.display = 'none'; }, 250);
        document.getElementById('chatBtnIcon').className = 'bi bi-chat-dots-fill';
    } else {
        panel.style.display = 'flex'; panel.classList.add('open');
        document.getElementById('chatBtnIcon').className = 'bi bi-x-lg';
        renderManagersList();
    }
}

function renderManagersList() {
    const list = document.getElementById('chatManagersList');
    document.getElementById('chatOnlineCount').textContent = `${managersData.length} manager${managersData.length > 1 ? 's' : ''}`;
    if (!managersData.length) { list.innerHTML = `<div class="chat-empty"><i class="bi bi-people"></i><p>Aucun manager actif</p></div>`; return; }
    list.innerHTML = managersData.map(m => {
        const lastMsg = chatMessages[m.id]?.slice(-1)[0];
        const preview = lastMsg ? lastMsg.text.substring(0,32) + (lastMsg.text.length > 32 ? '…' : '') : 'Commencer la discussion';
        const unread  = unreadCounts[m.id] || 0;
        return `<div class="chat-manager-item" onclick="openConversation(${m.id},'${m.first_name} ${m.last_name}')">
            <div class="chat-avatar" style="background:${getAvatarColor(m.id)};">${getInitials(m.first_name + ' ' + m.last_name)}</div>
            <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:center;justify-content:space-between;">
                    <span style="font-size:.85rem;font-weight:700;color:#fff;">${m.first_name} ${m.last_name}</span>
                    ${unread > 0 ? `<span style="background:#ff4444;color:#fff;font-size:.6rem;font-weight:800;padding:2px 6px;border-radius:10px;">${unread}</span>` : ''}
                </div>
                <div style="font-size:.72rem;color:#444;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${preview}</div>
            </div>
        </div>`;
    }).join('');
}

function openConversation(managerId, managerName) {
    currentManagerId = managerId;
    unreadCounts[managerId] = 0; updateChatBadge();
    document.getElementById('chatManagersList').style.display = 'none';
    const conv = document.getElementById('chatConversation');
    conv.style.display = 'flex';
    document.getElementById('convAvatar').textContent       = getInitials(managerName);
    document.getElementById('convAvatar').style.background = getAvatarColor(managerId);
    document.getElementById('convName').textContent         = managerName;
    loadMessages(managerId);
    if (chatPollingTimer) clearInterval(chatPollingTimer);
    chatPollingTimer = setInterval(() => { if (currentManagerId) loadMessages(currentManagerId); }, 5000);
}

function backToList() {
    currentManagerId = null;
    if (chatPollingTimer) { clearInterval(chatPollingTimer); chatPollingTimer = null; }
    document.getElementById('chatConversation').style.display = 'none';
    document.getElementById('chatManagersList').style.display = 'block';
    renderManagersList();
}

function loadMessages(managerId) {
    fetch(`backup/chat_messages.php?manager_id=${managerId}`)
        .then(r => r.json())
        .then(data => { chatMessages[managerId] = data.messages || []; renderMessages(managerId); })
        .catch(() => renderMessages(managerId));
}

function renderMessages(managerId) {
    const container = document.getElementById('convMessages');
    const msgs      = chatMessages[managerId] || [];
    if (!msgs.length) { container.innerHTML = `<div class="chat-empty" style="padding:30px 10px;"><i class="bi bi-chat" style="color:#222;"></i><p>Aucun message. Commencez la discussion !</p></div>`; return; }
    container.innerHTML = msgs.map(msg => {
        const isOut = msg.from === 'admin';
        return `<div class="msg-wrap" style="align-items:${isOut?'flex-end':'flex-start'}">
            <div class="msg-bubble ${isOut?'msg-out':'msg-in'}">${escapeHtml(msg.text)}</div>
            <div class="msg-time">${msg.time}</div>
        </div>`;
    }).join('');
    container.scrollTop = container.scrollHeight;
}

function sendMessage() {
    const input = document.getElementById('convInput');
    const text  = input.value.trim();
    if (!text || !currentManagerId) return;
    input.value = ''; input.style.height = 'auto';
    if (!chatMessages[currentManagerId]) chatMessages[currentManagerId] = [];
    chatMessages[currentManagerId].push({ from:'admin', text, time:formatTime(new Date()) });
    renderMessages(currentManagerId);
    fetch('backup/chat_send.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`manager_id=${currentManagerId}&message=${encodeURIComponent(text)}&from=admin` })
    .then(r => r.json()).then(() => loadMessages(currentManagerId)).catch(() => {});
}

function handleChatKey(e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); } }
function autoResize(el)   { el.style.height = 'auto'; el.style.height = Math.min(el.scrollHeight,100)+'px'; }

function updateChatBadge(animate = false) {  
    const total = Object.values(unreadCounts).reduce((a,b) => a+b, 0);  
    const badge = document.getElementById('chatUnreadBadge');  
      
    if (total > 0) {  
        badge.style.display = 'flex';  
        badge.textContent = total > 9 ? '9+' : total;  
          
        // Jouer l'animation si un NOUVEAU message arrive  
        if (animate) {  
            badge.classList.remove('badge-pop');  
            void badge.offsetWidth; // Force le navigateur à recalculer (restart animation)  
            badge.classList.add('badge-pop');  
              
            // Faire rebondir légèrement le gros bouton principal  
            const btn = document.getElementById('chatToggleBtn');  
            btn.style.transform = 'scale(1.1)';  
            setTimeout(() => { btn.style.transform = 'scale(1)'; }, 200);  
        }  
    } else {  
        badge.style.display = 'none';  
    }  
}  


setInterval(() => {
    if (currentManagerId) return;
    managersData.forEach(m => {
        fetch(`backup/chat_messages.php?manager_id=${m.id}&count_only=1`)
            .then(r => r.json())
            .then(data => {
                const prev = chatMessages[m.id]?.length || 0;
                if (data.count > prev) {
                    unreadCounts[m.id] = (unreadCounts[m.id] || 0) + (data.count - prev);
                    updateChatBadge();
                }
            }).catch(() => {});
    });
}, 15000);

// Variable pour mémoriser le nombre de messages connus par manager  
let knownMessageCounts = {};  
  
function checkForNewMessages() {  
    managersData.forEach(m => {  
        // On récupère la conversation complète pour comparer  
        fetch(`backup/chat_messages.php?manager_id=${m.id}`)  
            .then(r => r.json())  
            .then(data => {  
                const msgs = data.messages || [];  
                const newCount = msgs.length;  
                const oldCount = knownMessageCounts[m.id] || 0;  
  
                // Si on détecte de nouveaux messages  
                if (newCount > oldCount) {  
                    const diff = newCount - oldCount;  
                    knownMessageCounts[m.id] = newCount; // On met à jour la mémoire  
                    chatMessages[m.id] = msgs; // On met à jour le cache local  
  
                    // Si on N'EST PAS en train de discuter avec ce manager précis  
                    if (currentManagerId !== m.id) {  
                        unreadCounts[m.id] = (unreadCounts[m.id] || 0) + diff;  
                        updateChatBadge(true); // True = déclenche l'animation visuelle  
                          
                        // Si la liste des managers est ouverte, on la met à jour pour afficher la pastille rouge sur son nom  
                        if (document.getElementById('chatPanel').classList.contains('open') && !currentManagerId) {  
                            renderManagersList();  
                        }  
                    } else {  
                        // Si on est DÉJÀ dans la conversation avec lui, on affiche direct le message  
                        renderMessages(m.id);  
                    }  
                }  
            }).catch(() => {});  
    });  
}  
  
// Lancer la vérification 2 secondes après le chargement, puis toutes les 8 secondes  
setTimeout(checkForNewMessages, 2000);  
setInterval(checkForNewMessages, 8000);  




function openConversation(managerId, managerName) {  
    currentManagerId = managerId;  
      
    // Remettre le compteur de non-lus à zéro pour ce manager  
    unreadCounts[managerId] = 0;   
    updateChatBadge(); // Met à jour le compteur global (fait disparaître la pastille si = 0)  
      
    document.getElementById('chatManagersList').style.display = 'none';  
    const conv = document.getElementById('chatConversation');  
    conv.style.display = 'flex';  
    document.getElementById('convAvatar').textContent       = getInitials(managerName);  
    document.getElementById('convAvatar').style.background  = getAvatarColor(managerId);  
    document.getElementById('convName').textContent         = managerName;  
      
    loadMessages(managerId);  
}  

</script>
</body>
</html>