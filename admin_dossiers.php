<?php
/* =============================================================
   INIT & SÉCURITÉ
   ============================================================= */
session_start();
require_once 'backup/db_config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

/* =============================================================
   REQUÊTES — NOTIFICATIONS (pour header.php)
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
    SELECT a.*,
           CONCAT(u.first_name, ' ', u.last_name) AS client_name,
           u.email
    FROM appointments a
    JOIN users u ON a.user_id = u.id
    WHERE a.status = 'pending'
    ORDER BY a.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
$pending_appointments_count = count($pending_appointments);
$total_notif = $pending_count + $pending_appointments_count;

/* =============================================================
   REQUÊTES — DOSSIERS
   ============================================================= */
$dossiers = $conn->query("
    SELECT
        cf.*,
        a.need, a.book_date, a.book_time, a.format,
        a.status AS appt_status, a.description, a.phone, a.company,
        CONCAT(u_client.first_name, ' ', u_client.last_name)   AS client_name,
        u_client.email                                          AS client_email,
        u_manager.id                                            AS manager_id,
        CONCAT(u_manager.first_name, ' ', u_manager.last_name) AS manager_name
    FROM client_files cf
    JOIN appointments a        ON cf.appointment_id = a.id
    JOIN users u_client        ON a.user_id          = u_client.id
    LEFT JOIN users u_manager  ON cf.manager_id      = u_manager.id
    ORDER BY cf.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$total_dossiers = count($dossiers);

/* =============================================================
   MANAGERS ACTIFS (pour modal assignation)
   ============================================================= */
$managers = $conn->query("
    SELECT id,
           CONCAT(first_name, ' ', last_name) AS full_name
    FROM users
    WHERE role = 'manager' AND status = 'active'
    ORDER BY first_name
")->fetchAll(PDO::FETCH_ASSOC);

/* =============================================================
   COMPTEURS MINI-STATS
   ============================================================= */
$count_en_cours = count(array_filter($dossiers, fn($d) => $d['status'] === 'en_cours'));
$count_termine  = count(array_filter($dossiers, fn($d) => $d['status'] === 'termine'));
$count_sans_mgr = count(array_filter($dossiers, fn($d) => !$d['manager_id']));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>NS GROUP — Dossiers Clients</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style-dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
    .btn-sm { padding:7px 14px; border-radius:8px; cursor:pointer; border:none; font-weight:600; display:inline-flex; align-items:center; gap:6px; transition:0.2s; font-size:0.8rem; font-family:inherit; text-decoration:none; }
    .btn-approve { background:rgba(40,167,69,0.12); color:#28a745; border:1px solid #28a745; }
    .btn-approve:hover { background:rgba(40,167,69,0.25); }
    .btn-reject  { background:rgba(220,53,69,0.12);  color:#dc3545; border:1px solid #dc3545; }
    .btn-reject:hover  { background:rgba(220,53,69,0.25); }
    .btn-orange  { background:rgba(255,94,20,0.12);  color:#ff5e14; border:1px solid #ff5e14; }
    .btn-orange:hover  { background:rgba(255,94,20,0.25); }
    .btn-cyan    { background:rgba(0,209,255,0.12);  color:#00d1ff; border:1px solid #00d1ff; }
    .btn-cyan:hover    { background:rgba(0,209,255,0.25); }

    .mini-stats { display:flex; gap:16px; margin-bottom:24px; flex-wrap:wrap; }
    .mini-stat { background:#1a1a1a; border:1px solid #222; border-radius:14px; padding:16px 22px; display:flex; align-items:center; gap:14px; flex:1; }
    .mini-stat-icon { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0; }
    .mini-stat h4 { font-size:1.4rem; font-weight:800; color:#fff; margin:0; }
    .mini-stat p  { font-size:0.72rem; color:#666; margin:2px 0 0; }

    .filter-bar { display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap; }
    .filter-btn { padding:7px 16px; border-radius:50px; border:1px solid #333; background:transparent; color:#888; font-size:0.8rem; cursor:pointer; transition:all 0.2s; font-family:inherit; }
    .filter-btn.active, .filter-btn:hover { background:rgba(255,94,20,0.1); border-color:#ff5e14; color:#ff5e14; }

    .section-card { background:#1a1a1a; border:1px solid #222; border-radius:20px; padding:24px; margin-bottom:24px; }
    .section-card h3 { font-size:1rem; font-weight:700; margin:0 0 20px; display:flex; align-items:center; gap:8px; color:#fff; }

    .dash-table { width:100%; border-collapse:separate; border-spacing:0 8px; }
    .dash-table th { text-align:left; color:#555; font-size:0.72rem; letter-spacing:0.07em; text-transform:uppercase; padding:8px 14px; border-bottom:1px solid #222; font-weight:600; }
    .dash-table tbody tr { background:#161616; border:1px solid #222; border-radius:12px; transition:all 0.2s ease; }
    .dash-table tbody tr:hover { transform:translateY(-2px); box-shadow:0 10px 25px rgba(0,0,0,0.4); background:#1c1c1c; }
    .dash-table td { padding:14px; font-size:0.85rem; color:#ddd; vertical-align:middle; border:none; }

    .dossier-title-cell strong { color:#fff; display:block; font-size:0.9rem; }
    .dossier-title-cell span   { color:#666; font-size:0.75rem; }
    .client-cell strong        { color:#fff; display:block; font-size:0.85rem; }
    .client-cell span          { color:#666; font-size:0.75rem; }

    .status-pill { font-size:0.68rem; font-weight:700; letter-spacing:0.07em; text-transform:uppercase; padding:6px 14px; border-radius:30px; display:inline-block; }
    .pill-en_cours   { background:rgba(0,209,255,0.1); color:#00d1ff; }
    .pill-in_progress{ background:rgba(0,209,255,0.1); color:#00d1ff; }
    .pill-completed  { background:rgba(40,167,69,0.1); color:#28a745; }
    .pill-termine    { background:rgba(40,167,69,0.1); color:#28a745; }
    .pill-suspendu   { background:rgba(255,68,68,0.1); color:#ff4444; }

    .manager-badge { display:inline-flex; align-items:center; gap:5px; background:rgba(255,193,7,0.12); border:1px solid rgba(255,193,7,0.4); color:#ffc107; font-size:0.72rem; padding:3px 9px; border-radius:5px; font-weight:600; }
    .no-manager    { display:inline-flex; align-items:center; gap:5px; color:#ff5e5e; font-size:0.72rem; font-weight:600; }

    .actions-cell { display:flex; gap:6px; flex-wrap:wrap; }

    .modal-overlay { position:fixed; inset:0; background:rgba(10,10,10,0.8); backdrop-filter:blur(8px); display:flex; justify-content:center; align-items:center; opacity:0; visibility:hidden; transition:all 0.3s; z-index:9999; }
    .modal-overlay.active { opacity:1; visibility:visible; }
    .modal-content { position:relative; background:#141414; border:1px solid rgba(255,255,255,0.08); border-radius:20px; width:500px; max-width:95%; padding:32px; color:#fff; box-shadow:0 30px 80px rgba(0,0,0,0.6); transform:scale(0.88) translateY(20px); transition:all 0.35s cubic-bezier(0.34,1.56,0.64,1); }
    .modal-overlay.active .modal-content { transform:scale(1) translateY(0); }
    .modal-content h3 { font-size:1rem; font-weight:700; margin:0 0 20px; }
    .close-btn { position:absolute; top:16px; right:16px; width:34px; height:34px; background:rgba(255,255,255,0.07); border:1px solid rgba(255,255,255,0.1); border-radius:50%; color:#aaa; font-size:1rem; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:0.2s; }
    .close-btn:hover { background:rgba(255,94,20,0.2); border-color:#ff5e14; color:#ff5e14; }

    .form-ctrl { width:100%; background:rgba(0,0,0,0.3); border:1px solid #333; color:#ddd; padding:11px 14px; border-radius:10px; outline:none; font-family:inherit; font-size:0.85rem; transition:border-color 0.2s; box-sizing:border-box; margin-bottom:12px; }
    .form-ctrl:focus { border-color:#ff5e14; }
    .form-ctrl::placeholder { color:#555; }

    .btn-full { width:100%; padding:12px; border-radius:10px; border:none; font-weight:700; font-family:inherit; font-size:0.9rem; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; transition:opacity 0.2s; }
    .btn-full:hover { opacity:0.88; }
    .btn-full.orange { background:#ff5e14; color:#fff; }
    .btn-full.cyan   { background:#00d1ff; color:#0b0b0b; }

    .directive-list { max-height:160px; overflow-y:auto; margin-bottom:14px; }
    .directive-item { background:rgba(0,209,255,0.04); border:1px solid rgba(0,209,255,0.1); border-radius:8px; padding:10px 14px; margin-bottom:8px; font-size:0.82rem; color:#ccc; }
    .directive-item .d-meta  { font-size:0.7rem; color:#555; margin-top:4px; }
    .directive-item .d-read  { color:#28a745; }
    .directive-item .d-unread{ color:#ffc107; font-style:italic; }

    .empty-state { text-align:center; padding:60px 20px; color:#555; }
    .empty-state i { font-size:3rem; display:block; margin-bottom:14px; }
    </style>
</head>
<body class="dashboard-body">

<nav class="sidebar">
    <div class="sidebar-header">
        <img src="assets/img/logo_nsgroup.png" class="sidebar-logo" alt="NSGroup">
    </div>
    <div class="sidebar-links">
        <a href="admin_dashboard.php"><i class="bi bi-speedometer2"></i> <span>Dashboard</span></a>
        <a href="admin_users.php"><i class="bi bi-people"></i> <span>Utilisateurs</span></a>
        <a href="admin_dossiers.php" class="active"><i class="bi bi-folder2-open"></i> <span>Dossiers</span></a>
        <div class="sidebar-separator"></div>
        <a href="logout.php" class="logout"><i class="bi bi-power"></i> <span>Déconnexion</span></a>
    </div>
</nav>

<main class="main-content">

    <?php
    $GLOBALS['admin_pending_managers']     = $pending_managers;
    $GLOBALS['admin_pending_appointments'] = $pending_appointments;
    $GLOBALS['admin_total_notif']          = $total_notif;
    require_once 'header.php';
    ?>

    <!-- MINI STATS -->
    <div class="mini-stats">
        <div class="mini-stat" style="border-left:4px solid #ff5e14;">
            <div class="mini-stat-icon" style="background:rgba(255,94,20,0.1);color:#ff5e14;"><i class="bi bi-folder2-open"></i></div>
            <div><h4><?= $total_dossiers ?></h4><p>Total dossiers</p></div>
        </div>
        <div class="mini-stat" style="border-left:4px solid #00d1ff;">
            <div class="mini-stat-icon" style="background:rgba(0,209,255,0.1);color:#00d1ff;"><i class="bi bi-arrow-repeat"></i></div>
            <div><h4><?= $count_en_cours ?></h4><p>En cours</p></div>
        </div>
        <div class="mini-stat" style="border-left:4px solid #28a745;">
            <div class="mini-stat-icon" style="background:rgba(40,167,69,0.1);color:#28a745;"><i class="bi bi-check-circle"></i></div>
            <div><h4><?= $count_termine ?></h4><p>Terminés</p></div>
        </div>
        <div class="mini-stat" style="border-left:4px solid #ff4444;">
            <div class="mini-stat-icon" style="background:rgba(255,68,68,0.1);color:#ff4444;"><i class="bi bi-person-x"></i></div>
            <div><h4><?= $count_sans_mgr ?></h4><p>Sans manager</p></div>
        </div>
    </div>

    <!-- FILTRES -->
    <div class="filter-bar">
        <button class="filter-btn active" onclick="filterDossiers('all', this)"><i class="bi bi-grid-3x3-gap"></i> Tous</button>
        <button class="filter-btn" onclick="filterDossiers('en_cours', this)"><i class="bi bi-arrow-repeat"></i> En cours</button>
        <button class="filter-btn" onclick="filterDossiers('in_progress', this)"><i class="bi bi-arrow-repeat"></i> In progress</button>
        <button class="filter-btn" onclick="filterDossiers('termine', this)"><i class="bi bi-check-circle"></i> Terminés</button>
        <button class="filter-btn" onclick="filterDossiers('suspendu', this)"><i class="bi bi-pause-circle"></i> Suspendus</button>
        <button class="filter-btn" onclick="filterDossiers('no_manager', this)"><i class="bi bi-person-x"></i> Sans manager</button>
    </div>

    <!-- TABLEAU DOSSIERS -->
    <?php if (empty($dossiers)): ?>
    <div class="empty-state">
        <i class="bi bi-folder-x"></i>
        <p>Aucun dossier créé pour l'instant.</p>
        <p style="font-size:0.8rem;margin-top:6px;">Les dossiers apparaissent après acceptation d'un rendez-vous.</p>
    </div>
    <?php else: ?>
    <div class="section-card">
        <h3><i class="bi bi-folder2-open" style="color:#ff5e14;"></i> Liste des dossiers</h3>
        <div style="overflow-x:auto;">
            <table class="dash-table" id="dossierTable">
                <thead>
                    <tr>
                        <th>Dossier</th>
                        <th>Client</th>
                        <th>Besoin</th>
                        <th>RDV</th>
                        <th>Manager</th>
                        <th>Statut</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dossiers as $d): ?>
                    <tr data-status="<?= $d['status'] ?>"
                        data-manager="<?= $d['manager_id'] ? 'yes' : 'no' ?>">

                        <td class="dossier-title-cell">
                            <strong><?= htmlspecialchars($d['title'] ?: 'Sans titre') ?></strong>
                            <span>#<?= $d['id'] ?> · <?= date('d/m/Y', strtotime($d['created_at'])) ?></span>
                        </td>

                        <td class="client-cell">
                            <strong><?= htmlspecialchars($d['client_name']) ?></strong>
                            <span><?= htmlspecialchars($d['client_email']) ?></span>
                        </td>

                        <td style="max-width:180px;color:#999;font-size:0.8rem;">
                            <?= htmlspecialchars(substr($d['need'] ?? '', 0, 45)) ?>
                            <?= strlen($d['need'] ?? '') > 45 ? '…' : '' ?>
                        </td>

                        <td style="color:#888;font-size:0.8rem;">
                            <?= $d['book_date'] ?><br>
                            <span style="color:#666;"><?= substr($d['book_time'], 0, 5) ?></span>
                        </td>

                        <td>
                            <?php if ($d['manager_name']): ?>
                                <span class="manager-badge">
                                    <i class="bi bi-person-check"></i>
                                    <?= htmlspecialchars($d['manager_name']) ?>
                                </span>
                            <?php else: ?>
                                <span class="no-manager">
                                    <i class="bi bi-person-x"></i> Non assigné
                                </span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <span class="status-pill pill-<?= $d['status'] ?>">
                                <?= str_replace(['_', 'in progress'], [' ', 'En cours'], $d['status']) ?>
                            </span>
                        </td>

                        <td>
                            <div class="actions-cell">
                                <button class="btn-sm btn-orange"
                                        onclick="openManagerModal(
                                            <?= $d['id'] ?>,
                                            '<?= addslashes($d['title'] ?: 'Sans titre') ?>',
                                            <?= $d['manager_id'] ?: 'null' ?>
                                        )">
                                    <i class="bi bi-person-badge"></i>
                                    <?= $d['manager_name'] ? 'Modifier' : 'Assigner' ?>
                                </button>
                                <button class="btn-sm btn-cyan"
                                        onclick="openDirectiveModal(
                                            <?= $d['id'] ?>,
                                            '<?= addslashes($d['title'] ?: 'Sans titre') ?>',
                                            <?= $d['manager_id'] ?: 'null' ?>
                                        )">
                                    <i class="bi bi-megaphone"></i> Directive
                                </button>
                                <a href="admin_dossier_detail.php?id=<?= $d['id'] ?>"
                                   class="btn-sm btn-approve">
                                    <i class="bi bi-eye"></i> Détail
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

</main>

<!-- MODAL MANAGER -->
<div id="managerModal" class="modal-overlay">
    <div class="modal-content">
        <button class="close-btn" onclick="closeModal('managerModal')"><i class="bi bi-x-lg"></i></button>
        <h3><i class="bi bi-person-badge" style="color:#ff5e14;margin-right:8px;"></i> Assigner un manager</h3>
        <p id="managerModalSubtitle" style="color:#666;font-size:0.83rem;margin-bottom:18px;"></p>
        <label style="font-size:0.78rem;color:#888;display:block;margin-bottom:6px;">Choisir le manager responsable</label>
        <select id="managerSelectModal" class="form-ctrl">
            <option value="">— Sélectionner —</option>
            <?php foreach ($managers as $m): ?>
            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button onclick="confirmAssignManager()" class="btn-full orange">
            <i class="bi bi-person-check"></i> Confirmer l'assignation
        </button>
    </div>
</div>

<!-- MODAL DIRECTIVES -->
<div id="directiveModal" class="modal-overlay">
    <div class="modal-content" style="width:540px;">
        <button class="close-btn" onclick="closeModal('directiveModal')"><i class="bi bi-x-lg"></i></button>
        <h3><i class="bi bi-megaphone-fill" style="color:#00d1ff;margin-right:8px;"></i> Directives du dossier</h3>
        <p id="directiveModalSubtitle" style="color:#666;font-size:0.83rem;margin-bottom:16px;"></p>
        <div class="directive-list" id="directiveList">
            <p style="color:#555;font-size:0.82rem;text-align:center;padding:14px 0;">Chargement...</p>
        </div>
        <label style="font-size:0.78rem;color:#888;display:block;margin-bottom:6px;">Nouvelle directive</label>
        <input type="text" id="newDirectiveInput" class="form-ctrl"
               placeholder="Rédigez votre consigne pour le manager..."
               onkeydown="if(event.key==='Enter') sendDirectiveFromModal()">
        <button onclick="sendDirectiveFromModal()" class="btn-full cyan">
            <i class="bi bi-send-fill"></i> Envoyer la directive
        </button>
    </div>
</div>

<script>
setTimeout(() => location.reload(), 30000);

function filterDossiers(filter, btn) {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('#dossierTable tbody tr').forEach(row => {
        let show = true;
        if      (filter === 'no_manager') show = (row.dataset.manager === 'no');
        else if (filter !== 'all')        show = (row.dataset.status  === filter);
        row.style.display = show ? '' : 'none';
    });
}

let _currentFileId = null;
let _currentManagerId = null;

function openModal(id)  { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

function openManagerModal(fileId, title, currentManagerId) {
    _currentFileId = fileId;
    document.getElementById('managerModalSubtitle').textContent = `Dossier : ${title}`;
    document.getElementById('managerSelectModal').value = currentManagerId || '';
    openModal('managerModal');
}

function confirmAssignManager() {
    const managerId = document.getElementById('managerSelectModal').value;
    if (!managerId) {
        Swal.fire({ icon:'warning', title:'Sélectionnez un manager', background:'#1a1a1a', color:'#fff' });
        return;
    }
    fetch('backup/dossier_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=assign_manager&file_id=${_currentFileId}&manager_id=${managerId}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            Swal.fire({ icon:'success', title:'Manager assigné !', html:`<strong>${data.manager_name}</strong> est responsable de ce dossier.`, background:'#1a1a1a', color:'#fff', timer:2000, showConfirmButton:false });
            closeModal('managerModal');
            setTimeout(() => location.reload(), 2100);
        } else {
            Swal.fire({ icon:'error', title:'Erreur', text: data.error, background:'#1a1a1a', color:'#fff' });
        }
    });
}

function openDirectiveModal(fileId, title, managerId) {
    _currentFileId    = fileId;
    _currentManagerId = managerId;
    document.getElementById('directiveModalSubtitle').textContent = `Dossier : ${title}`;

    if (!_currentManagerId) {
        Swal.fire({ icon:'warning', title:'Aucun manager assigné', html:"Assignez d'abord un manager à ce dossier.", background:'#1a1a1a', color:'#fff' });
        return;
    }

    const list = document.getElementById('directiveList');
    list.innerHTML = '<p style="color:#555;font-size:0.82rem;text-align:center;padding:14px 0;">Chargement...</p>';

    fetch(`backup/dossier_actions.php?action=get_directives&file_id=${fileId}`)
        .then(r => r.json())
        .then(data => {
            if (!data.directives || !data.directives.length) {
                list.innerHTML = '<p style="color:#555;font-size:0.82rem;text-align:center;padding:14px 0;">Aucune directive envoyée.</p>';
                return;
            }
            list.innerHTML = data.directives.map(d => `
                <div class="directive-item">
                    <div>${d.instruction}</div>
                    <div class="d-meta">
                        ${d.created_at} &nbsp;·&nbsp;
                        ${d.is_received
                            ? '<span class="d-read"><i class="bi bi-check-all"></i> Lu</span>'
                            : '<span class="d-unread"><i class="bi bi-clock"></i> En attente</span>'
                        }
                    </div>
                </div>`).join('');
        })
        .catch(() => {
            list.innerHTML = '<p style="color:#ff4444;font-size:0.82rem;text-align:center;">Erreur de chargement.</p>';
        });

    document.getElementById('newDirectiveInput').value = '';
    openModal('directiveModal');
}

function sendDirectiveFromModal() {
    const text = document.getElementById('newDirectiveInput').value.trim();
    if (!text) return;
    if (!_currentManagerId) return Swal.fire({ icon:'warning', title:'Aucun manager assigné', background:'#1a1a1a', color:'#fff' });

    fetch('backup/dossier_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=send_directive&file_id=${_currentFileId}&text=${encodeURIComponent(text)}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            document.getElementById('newDirectiveInput').value = '';
            Swal.fire({ toast:true, position:'top-end', icon:'success', title:'Directive envoyée', showConfirmButton:false, timer:1500, background:'#1a1a1a', color:'#fff' });
            openDirectiveModal(_currentFileId, document.getElementById('directiveModalSubtitle').textContent.replace('Dossier : ',''), _currentManagerId);
        } else {
            Swal.fire({ icon:'error', title:'Erreur', text: data.error || 'Erreur inconnue', background:'#1a1a1a', color:'#fff' });
        }
    })
    .catch(() => Swal.fire({ icon:'error', title:'Erreur de connexion', background:'#1a1a1a', color:'#fff' }));
}
</script>
</body>
</html>