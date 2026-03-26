<?php
/* =============================================================
   INIT & SÉCURITÉ
   ============================================================= */
ini_set('display_errors', 0);
error_reporting(E_ALL);

session_start();
require_once 'backup/db_config.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['manager', 'admin'])) {
    header("Location: login.php");
    exit();
}

$manager_id = $_SESSION['user_id'];
$file_id    = (int)($_GET['id'] ?? 0);
if (!$file_id) { header("Location: manager_dashboard.php"); exit(); }

/* Vérifier que ce dossier appartient à ce manager */
$stmt = $conn->prepare("
    SELECT
        cf.*,
        a.need, a.book_date, a.book_time, a.format,
        a.description AS appt_description,
        a.phone, a.company, a.is_free, a.is_paid,
        u_client.id                                           AS client_id,
        CONCAT(u_client.first_name, ' ', u_client.last_name) AS client_name,
        u_client.email                                        AS client_email
    FROM client_files cf
    JOIN appointments a  ON cf.appointment_id = a.id
    JOIN users u_client  ON a.user_id          = u_client.id
    WHERE cf.id = ? AND cf.manager_id = ?
");
$stmt->execute([$file_id, $manager_id]);
$dossier = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$dossier) { header("Location: manager_dashboard.php"); exit(); }

/* Directives */
$stmt_dir = $conn->prepare("
    SELECT id, instruction, created_at, is_received
    FROM directives
    WHERE file_id = ?
    ORDER BY created_at DESC
");
$stmt_dir->execute([$file_id]);
$directives = $stmt_dir->fetchAll(PDO::FETCH_ASSOC);

/* Nom du manager */
$stmtU = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) AS full_name FROM users WHERE id = ?");
$stmtU->execute([$manager_id]);
$manager_name = $stmtU->fetchColumn();

/* Rapport existant — protection si table absente */
$existing_report = null;
try {
    $stmtR = $conn->prepare("
        SELECT * FROM dossier_reports
        WHERE file_id = ? AND manager_id = ?
        ORDER BY updated_at DESC
        LIMIT 1
    ");
    $stmtR->execute([$file_id, $manager_id]);
    $existing_report = $stmtR->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Exception $e) {
    $existing_report = null;
}

$unread_dir = count(array_filter($directives, fn($d) => !$d['is_received']));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dossier — <?= htmlspecialchars($dossier['title'] ?: 'Sans titre') ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style-dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
    /* ── LAYOUT ── */
    .detail-layout {
        display: grid;
        grid-template-columns: 1fr 340px;
        gap: 22px;
        align-items: start;
    }
    @media (max-width: 1000px) { .detail-layout { grid-template-columns: 1fr; } }

    .page-back {
        display: inline-flex; align-items: center; gap: 7px;
        color: #666; font-size: .83rem; text-decoration: none;
        margin-bottom: 20px; transition: color .2s;
    }
    .page-back:hover { color: #ff5e14; }

    .page-title {
        font-size: 1.15rem; font-weight: 800; color: #fff;
        margin: 0 0 22px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
    }

    /* ── CARDS ── */
    .section-card {
        background: #1a1a1a; border: 1px solid #222;
        border-radius: 18px; padding: 20px; margin-bottom: 18px;
    }
    .section-card:last-child { margin-bottom: 0; }
    .section-card h3 {
        font-size: .88rem; font-weight: 700; margin: 0 0 14px;
        display: flex; align-items: center; gap: 8px; color: #fff;
        padding-bottom: 12px; border-bottom: 1px solid #222;
    }

    /* ── INFO GRID ── */
    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .info-item {
        background: rgba(255,255,255,.02); border: 1px solid rgba(255,255,255,.05);
        border-radius: 10px; padding: 11px;
    }
    .info-label { font-size: .65rem; color: #555; text-transform: uppercase; letter-spacing: .07em; margin-bottom: 4px; }
    .info-value { font-size: .84rem; font-weight: 600; color: #f0f0f0; }

    .need-block {
        background: rgba(0,0,0,.2); border: 1px solid rgba(255,255,255,.05);
        border-radius: 10px; padding: 13px; margin-top: 10px;
    }
    .need-block p { font-size: .84rem; color: #bbb; line-height: 1.65; margin: 5px 0 0; }

    /* ── DIRECTIVES ── */
    .directive-item {
        border-radius: 12px; padding: 14px 16px;
        margin-bottom: 10px; transition: background .2s; position: relative;
    }
    .directive-item:last-child { margin-bottom: 0; }
    .directive-item.unread {
        background: rgba(255,68,68,.04); border: 1px solid rgba(255,68,68,.15); border-left: 3px solid #ff4444;
    }
    .directive-item.read {
        background: rgba(0,209,255,.03); border: 1px solid rgba(0,209,255,.08); border-left: 3px solid #00d1ff;
    }
    .dir-header {
        display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 8px;
    }
    .dir-badge-new {
        display: inline-flex; align-items: center; gap: 4px;
        background: rgba(255,68,68,.15); color: #ff4444;
        font-size: .62rem; font-weight: 700; padding: 2px 8px;
        border-radius: 20px; flex-shrink: 0; letter-spacing: .05em;
        animation: pulse 1.8s ease-in-out infinite;
    }
    @keyframes pulse {
        0%,100% { box-shadow: 0 0 0 0 rgba(255,68,68,.4); }
        50%      { box-shadow: 0 0 0 4px rgba(255,68,68,0); }
    }
    .directive-text { font-size: .84rem; color: #ddd; line-height: 1.6; margin-bottom: 10px; }
    .dir-foot { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; }
    .dir-time { font-size: .68rem; color: #555; display: flex; align-items: center; gap: 4px; }
    .btn-marquer-lu {
        display: inline-flex; align-items: center; gap: 6px;
        background: linear-gradient(135deg,#00d1ff,#0099cc);
        color: #0b0b0b; border: none; font-size: .75rem; font-weight: 700;
        padding: 6px 14px; border-radius: 8px; cursor: pointer;
        font-family: inherit; transition: all .2s;
    }
    .btn-marquer-lu:hover { filter: brightness(1.1); transform: translateY(-1px); }
    .dir-read-label { display: inline-flex; align-items: center; gap: 5px; color: #00d1ff; font-size: .72rem; font-weight: 600; }

    /* ── BOUTONS ── */
    .btn-block {
        width: 100%; padding: 11px; border-radius: 10px; border: none;
        font-weight: 700; font-family: inherit; font-size: .85rem;
        cursor: pointer; display: flex; align-items: center;
        justify-content: center; gap: 7px; transition: all .2s; margin-top: 10px;
    }
    .btn-block:hover { opacity: .88; transform: translateY(-1px); }
    .btn-green  { background: #28a745; color: #fff; }
    .btn-cyan   { background: #00d1ff; color: #0b0b0b; }
    .btn-purple { background: #7c3aed; color: #fff; }

    /* ── STATUS BADGES ── */
    .status-badge {
        display: inline-block; font-size: .68rem; font-weight: 700;
        padding: 5px 12px; border-radius: 20px; text-transform: uppercase; letter-spacing: .06em;
    }
    .s-en_cours { background: rgba(0,209,255,.1);  color: #00d1ff; }
    .s-suivie   { background: rgba(255,193,7,.1);  color: #ffc107; }
    .s-termine  { background: rgba(40,167,69,.1);  color: #28a745; }
    .s-suspendu { background: rgba(255,68,68,.1);  color: #ff4444; }
    .s-nouveau  { background: rgba(0,209,255,.1);  color: #00d1ff; }
    .s-contacte { background: rgba(255,94,20,.1);  color: #ff5e14; }

    .contact-log {
        background: rgba(40,167,69,.05); border: 1px solid rgba(40,167,69,.15);
        border-radius: 10px; padding: 12px 14px; font-size: .8rem; color: #bbb;
    }
    .contact-log strong { color: #28a745; }

    /* ── STAT ROW ── */
    .stat-row { display: flex; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; }
    .stat-mini {
        flex: 1; min-width: 80px; background: rgba(255,255,255,.02);
        border: 1px solid #252525; border-radius: 12px; padding: 12px; text-align: center;
    }
    .stat-mini-val { font-size: 1.4rem; font-weight: 800; color: #fff; line-height: 1; }
    .stat-mini-lbl { font-size: .65rem; color: #555; margin-top: 3px; }

    .dir-empty { text-align: center; padding: 30px 20px; color: #444; }
    .dir-empty i { font-size: 2rem; display: block; margin-bottom: 10px; color: #2a2a2a; }
    .dir-empty p { font-size: .82rem; }

    /* ── RAPPORT MANAGER ── */
    .report-form-label {
        font-size: .72rem; color: #888; text-transform: uppercase;
        letter-spacing: .07em; margin-bottom: 8px; font-weight: 700;
        display: flex; align-items: center; gap: 6px;
    }
    .report-textarea {
        width: 100%; min-height: 80px;
        background: rgba(0,0,0,.3); border: 1px solid #333;
        color: #ddd; padding: 12px 14px; border-radius: 10px; outline: none;
        font-family: inherit; font-size: .85rem; resize: vertical;
        transition: border-color .2s; box-sizing: border-box; line-height: 1.6;
    }
    .report-textarea:focus { border-color: #a855f7; }
    .report-textarea::placeholder { color: #444; }
    </style>
</head>
<body class="dashboard-body">

<!-- ══ SIDEBAR ══ -->
<nav class="sidebar">
    <div class="sidebar-header">
        <img src="assets/img/logo_nsgroup.png" class="sidebar-logo" alt="NSGroup">
    </div>
    <div class="sidebar-links">
        <a href="manager_dashboard.php"><i class="bi bi-grid-1x2"></i> <span>Dashboard</span></a>
        <a href="manager_rdv.php"><i class="bi bi-calendar3"></i> <span>Mon Planning</span></a>
        <a href="manager_clients.php"><i class="bi bi-people"></i> <span>Mes Clients</span></a>
        <div class="sidebar-separator"></div>
        <a href="logout.php" class="logout"><i class="bi bi-box-arrow-left"></i> <span>Déconnexion</span></a>
    </div>
</nav>

<!-- ══ MAIN ══ -->
<main class="main-content">

    <?php require_once 'header.php'; ?>

    <a href="manager_dashboard.php" class="page-back">
        <i class="bi bi-arrow-left"></i> Retour au dashboard
    </a>

    <div class="page-title">
        <i class="bi bi-folder2-open" style="color:#ff5e14;"></i>
        <?= htmlspecialchars($dossier['title'] ?: 'Dossier sans titre') ?>
        <span class="status-badge s-<?= htmlspecialchars($dossier['status']) ?>">
            <?= $dossier['status'] === 'contacte'
                ? 'Prise en charge confirmée'
                : str_replace('_', ' ', ucfirst($dossier['status'])) ?>
        </span>
        <?php if ($unread_dir > 0): ?>
        <span style="background:rgba(255,68,68,.12); color:#ff4444; font-size:.7rem; font-weight:700;
            padding:4px 12px; border-radius:20px; display:inline-flex; align-items:center; gap:5px;">
            <i class="bi bi-megaphone-fill"></i>
            <?= $unread_dir ?> directive<?= $unread_dir > 1 ? 's' : '' ?> non lue<?= $unread_dir > 1 ? 's' : '' ?>
        </span>
        <?php endif; ?>
    </div>

    <div class="detail-layout">

        <!-- ════ COLONNE GAUCHE ════ -->
        <div>

            <!-- 1. DÉTAILS DE LA CONSULTATION -->
            <div class="section-card">
                <h3><i class="bi bi-calendar-check" style="color:#ff5e14;"></i> Détails de la consultation</h3>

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
                        <div class="info-label">Date & Heure</div>
                        <div class="info-value">
                            <?= date('d/m/Y', strtotime($dossier['book_date'])) ?>
                            à <?= substr($dossier['book_time'], 0, 5) ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Format</div>
                        <div class="info-value">
                            <?php if ($dossier['format'] === 'online'): ?>
                                <span style="color:#00d1ff;"><i class="bi bi-camera-video-fill"></i> Visioconférence</span>
                            <?php else: ?>
                                <span style="color:#28a745;"><i class="bi bi-building"></i> Présentiel</span>
                            <?php endif; ?>
                        </div>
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
                <div class="need-block" style="margin-top:8px;">
                    <div class="info-label">Description complémentaire</div>
                    <p><?= htmlspecialchars($dossier['appt_description']) ?></p>
                </div>
                <?php endif; ?>

                <?php if (!empty($dossier['meet_link'])): ?>
                <div style="margin-top:12px; background:rgba(0,209,255,.06); border:1px solid rgba(0,209,255,.2);
                    border-radius:10px; padding:11px 14px; font-size:.8rem; color:#00d1ff;">
                    <i class="bi bi-camera-video-fill"></i> <strong>Lien Meet :</strong>
                    <a href="<?= htmlspecialchars($dossier['meet_link']) ?>" target="_blank"
                       style="color:#00d1ff; word-break:break-all;">
                        <?= htmlspecialchars($dossier['meet_link']) ?>
                    </a>
                </div>
                <?php endif; ?>

                <?php if (!empty($dossier['contacted_at'])): ?>
                <div class="contact-log" style="margin-top:10px;">
                    <strong><i class="bi bi-check-circle-fill"></i> Client confirmé</strong>
                    le <?= date('d/m/Y à H:i', strtotime($dossier['contacted_at'])) ?>
                    via <?= $dossier['contact_method'] === 'online' ? 'Visio' : 'Présentiel' ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- 2. DIRECTIVES DE L'ADMIN -->
            <div class="section-card">
                <h3>
                    <i class="bi bi-megaphone-fill" style="color:#00d1ff;"></i>
                    Directives de l'admin
                    <?php if ($unread_dir > 0): ?>
                    <span style="margin-left:auto; background:rgba(255,68,68,.15); color:#ff4444;
                        font-size:.68rem; padding:2px 10px; border-radius:20px; font-weight:700;
                        display:inline-flex; align-items:center; gap:4px;">
                        <i class="bi bi-dot" style="font-size:1rem;"></i>
                        <?= $unread_dir ?> non lue<?= $unread_dir > 1 ? 's' : '' ?>
                    </span>
                    <?php else: ?>
                    <span style="margin-left:auto; color:#28a745; font-size:.72rem; font-weight:600;">
                        <i class="bi bi-check2-all"></i> Tout lu
                    </span>
                    <?php endif; ?>
                </h3>

                <?php if (empty($directives)): ?>
                <div class="dir-empty">
                    <i class="bi bi-inbox"></i>
                    <p>Aucune directive pour ce dossier.</p>
                </div>
                <?php else: ?>
                    <?php foreach ($directives as $dir): ?>
                    <div class="directive-item <?= $dir['is_received'] ? 'read' : 'unread' ?>"
                         id="dir-item-<?= $dir['id'] ?>">
                        <div class="dir-header">
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <i class="bi bi-<?= $dir['is_received'] ? 'check2-all' : 'exclamation-circle-fill' ?>"
                                   style="color:<?= $dir['is_received'] ? '#00d1ff' : '#ff4444' ?>; font-size:.9rem;"></i>
                                <span style="font-size:.72rem; font-weight:700;
                                    color:<?= $dir['is_received'] ? '#00d1ff' : '#ff4444' ?>;">
                                    <?= $dir['is_received'] ? 'Directive lue' : 'Nouvelle directive' ?>
                                </span>
                            </div>
                            <?php if (!$dir['is_received']): ?>
                            <span class="dir-badge-new" id="dir-badge-<?= $dir['id'] ?>">
                                <i class="bi bi-circle-fill" style="font-size:.45rem;"></i> NOUVEAU
                            </span>
                            <?php endif; ?>
                        </div>
                        <div class="directive-text"><?= htmlspecialchars($dir['instruction']) ?></div>
                        <div class="dir-foot">
                            <span class="dir-time">
                                <i class="bi bi-clock"></i>
                                <?= date('d/m/Y à H:i', strtotime($dir['created_at'])) ?>
                            </span>
                            <span id="dir-action-<?= $dir['id'] ?>">
                                <?php if (!$dir['is_received']): ?>
                                <button class="btn-marquer-lu" onclick="marquerLu(<?= $dir['id'] ?>)"
                                        id="btn-lu-<?= $dir['id'] ?>">
                                    <i class="bi bi-check2-circle"></i> Marquer comme lu
                                </button>
                                <?php else: ?>
                                <span class="dir-read-label"><i class="bi bi-check2-all"></i> Lu</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- 3. RAPPORT DU DOSSIER (soumis par le manager) -->
            <div class="section-card" id="reportSection">
                <h3>
                    <i class="bi bi-file-earmark-bar-graph-fill" style="color:#a855f7;"></i>
                    Mon rapport sur ce dossier
                    <span id="reportSavedBadge" style="
                        display:<?= $existing_report ? 'inline-flex' : 'none' ?>; margin-left:auto;
                        background:rgba(40,167,69,.1); color:#28a745;
                        border:1px solid rgba(40,167,69,.25);
                        font-size:.68rem; font-weight:700; padding:3px 10px; border-radius:20px;
                        text-transform:uppercase; letter-spacing:.05em; align-items:center; gap:4px;">
                        <i class="bi bi-check-circle"></i> Enregistré
                    </span>
                </h3>

                <!-- Avancement -->
                <div style="margin-bottom:18px;">
                    <label class="report-form-label">
                        <i class="bi bi-speedometer2" style="color:#a855f7;"></i>
                        Avancement global du dossier
                        <span id="advancementDisplay" style="color:#a855f7; font-weight:800; margin-left:6px;">
                            <?= $existing_report ? (int)$existing_report['advancement'] : 0 ?>%
                        </span>
                    </label>
                    <input type="range" id="advancement" min="0" max="100" step="5"
                           value="<?= $existing_report ? (int)$existing_report['advancement'] : 0 ?>"
                           style="width:100%; margin-top:8px; accent-color:#a855f7; height:6px; cursor:pointer;"
                           oninput="document.getElementById('advancementDisplay').textContent = this.value + '%'">
                    <div style="display:flex; justify-content:space-between; font-size:.65rem; color:#444; margin-top:4px;">
                        <span>0%</span><span>25%</span><span>50%</span><span>75%</span><span>100%</span>
                    </div>
                </div>

                <!-- Actions réalisées -->
                <div style="margin-bottom:14px;">
                    <label class="report-form-label">
                        <i class="bi bi-check2-circle" style="color:#28a745;"></i> Actions réalisées
                    </label>
                    <textarea id="actionsDone" class="report-textarea"
                              placeholder="Décrivez les actions effectuées sur ce dossier..."><?= htmlspecialchars($existing_report['actions_done'] ?? '') ?></textarea>
                </div>

                <!-- Problèmes rencontrés -->
                <div style="margin-bottom:14px;">
                    <label class="report-form-label">
                        <i class="bi bi-exclamation-triangle-fill" style="color:#ffc107;"></i> Problèmes rencontrés
                    </label>
                    <textarea id="problems" class="report-textarea"
                              placeholder="Signalez les difficultés rencontrés (laisser vide si aucun)..."><?= htmlspecialchars($existing_report['problems'] ?? '') ?></textarea>
                </div>

                <!-- Prochaines étapes -->
                <div style="margin-bottom:18px;">
                    <label class="report-form-label">
                        <i class="bi bi-arrow-right-circle-fill" style="color:#00d1ff;"></i> Prochaines étapes prévues
                    </label>
                    <textarea id="nextSteps" class="report-textarea"
                              placeholder="Indiquez ce que vous comptez faire prochainement..."><?= htmlspecialchars($existing_report['next_steps'] ?? '') ?></textarea>
                </div>

                <button onclick="submitReport()" class="btn-block btn-purple" id="reportSubmitBtn">
                    <i class="bi bi-send-fill"></i>
                    <?= $existing_report ? 'Mettre à jour le rapport' : 'Soumettre le rapport à l\'admin' ?>
                </button>

                <p style="color:#444; font-size:.72rem; text-align:center; margin-top:8px;">
                    <i class="bi bi-eye-slash"></i> Votre rapport est transmis directement à l'administrateur.
                </p>
            </div>

        </div><!-- /colonne gauche -->

        <!-- ════ COLONNE DROITE ════ -->
        <div>

            <!-- CONFIRMATION CLIENT -->
            <?php if (empty($dossier['contacted_at'])): ?>
            <div class="section-card">
                <h3><i class="bi bi-person-check" style="color:#28a745;"></i> Confirmer la prise en charge</h3>
                <p style="color:#888; font-size:.82rem; margin-bottom:14px;">
                    Informez le client que vous avez bien reçu son dossier.
                </p>
                <?php if ($dossier['format'] === 'online'): ?>
                <button onclick="confirmerPriseEnCharge()" class="btn-block btn-cyan">
                    <i class="bi bi-camera-video-fill"></i> Confirmer + Envoyer lien Meet
                </button>
                <?php else: ?>
                <button onclick="confirmerPriseEnCharge()" class="btn-block btn-green">
                    <i class="bi bi-building"></i> Confirmer + Envoyer adresse
                </button>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="section-card">
                <h3><i class="bi bi-check-circle" style="color:#28a745;"></i> Prise en charge confirmée</h3>
                <div class="contact-log">
                    <strong><i class="bi bi-check-circle-fill"></i> Client notifié</strong>
                    le <?= date('d/m/Y à H:i', strtotime($dossier['contacted_at'])) ?>
                    <?php if (!empty($dossier['meet_link'])): ?>
                    <br><a href="<?= htmlspecialchars($dossier['meet_link']) ?>" target="_blank"
                           style="color:#00d1ff; font-size:.78rem; word-break:break-all;
                                  display:inline-flex; align-items:center; gap:5px; margin-top:6px;">
                        <i class="bi bi-camera-video"></i> Voir lien Meet
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- RÉSUMÉ DIRECTIVES -->
            <div class="section-card">
                <h3><i class="bi bi-bar-chart-fill" style="color:#ffc107;"></i> Résumé directives</h3>
                <div class="stat-row">
                    <div class="stat-mini" style="border-color:rgba(255,68,68,.2);">
                        <div class="stat-mini-val" style="color:#ff4444;"><?= $unread_dir ?></div>
                        <div class="stat-mini-lbl">Non lues</div>
                    </div>
                    <div class="stat-mini" style="border-color:rgba(0,209,255,.2);">
                        <div class="stat-mini-val" style="color:#00d1ff;"><?= count($directives) - $unread_dir ?></div>
                        <div class="stat-mini-lbl">Lues</div>
                    </div>
                    <div class="stat-mini" style="border-color:rgba(255,193,7,.2);">
                        <div class="stat-mini-val" style="color:#ffc107;"><?= count($directives) ?></div>
                        <div class="stat-mini-lbl">Total</div>
                    </div>
                </div>
                <?php if ($unread_dir > 0): ?>
                <button onclick="marquerToutLu()" style="
                    width:100%; padding:10px; border-radius:10px; border:none;
                    background:linear-gradient(135deg,#00d1ff,#0099cc);
                    color:#0b0b0b; font-weight:700; font-family:inherit; font-size:.83rem;
                    cursor:pointer; display:flex; align-items:center; justify-content:center;
                    gap:7px; transition:all .2s;"
                    onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
                    <i class="bi bi-check2-all"></i> Tout marquer lu
                </button>
                <?php else: ?>
                <div style="text-align:center; color:#28a745; font-size:.82rem; padding:6px 0;">
                    <i class="bi bi-check2-all"></i> Toutes les directives sont lues
                </div>
                <?php endif; ?>
            </div>

            <!-- PAIEMENT -->
            <div class="section-card">
                <h3><i class="bi bi-credit-card" style="color:#ffc107;"></i> Paiement</h3>
                <div style="padding:10px 0;">
                    <?php if (!empty($dossier['is_free'])): ?>
                        <span style="background:rgba(0,209,255,.1); color:#00d1ff; padding:6px 16px; border-radius:20px; font-size:.8rem; font-weight:700;">
                            <i class="bi bi-gift-fill"></i> Consultation offerte
                        </span>
                    <?php elseif (!empty($dossier['is_paid'])): ?>
                        <span style="background:rgba(40,167,69,.1); color:#28a745; padding:6px 16px; border-radius:20px; font-size:.8rem; font-weight:700;">
                            <i class="bi bi-check-circle-fill"></i> Paiement validé
                        </span>
                    <?php else: ?>
                        <span style="background:rgba(255,193,7,.1); color:#ffc107; padding:6px 16px; border-radius:20px; font-size:.8rem; font-weight:700;">
                            <i class="bi bi-hourglass-split"></i> Paiement en attente
                        </span>
                    <?php endif; ?>
                </div>
            </div>

        </div><!-- /colonne droite -->
    </div><!-- /detail-layout -->

</main>

<!-- ══ JAVASCRIPT ══ -->
<script>
const FILE_ID    = <?= $file_id ?>;
const MANAGER_ID = <?= $manager_id ?>;
let unreadCount  = <?= $unread_dir ?>;

/* ── MARQUER UNE DIRECTIVE LUE ── */
function marquerLu(id) {
    const btn = document.getElementById('btn-lu-' + id);
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="bi bi-hourglass-split"></i> En cours...'; }

    fetch('backup/ack_directive.php', {
        method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`id=${id}`
    }).then(r=>r.json()).then(data=>{
        if (data.status === 'success') {
            const item   = document.getElementById('dir-item-' + id);
            const badge  = document.getElementById('dir-badge-' + id);
            const action = document.getElementById('dir-action-' + id);
            if (item) {
                item.classList.replace('unread','read');
                const ico = item.querySelector('.dir-header i');
                const lbl = item.querySelector('.dir-header span');
                if (ico) { ico.className = 'bi bi-check2-all'; ico.style.color = '#00d1ff'; }
                if (lbl) { lbl.textContent = 'Directive lue'; lbl.style.color = '#00d1ff'; }
            }
            if (badge)  badge.remove();
            if (action) action.innerHTML = `<span class="dir-read-label"><i class="bi bi-check2-all"></i> Lu</span>`;
            unreadCount = Math.max(0, unreadCount - 1);
            updateCounters();
            Swal.fire({ toast:true, position:'top-end', icon:'success',
                title:'Directive marquée comme lue',
                html:'<small style="color:#888;">L\'admin a été notifié</small>',
                showConfirmButton:false, timer:2000, background:'#1a1a1a', color:'#fff' });
        }
    }).catch(()=>{
        if (btn) { btn.disabled=false; btn.innerHTML='<i class="bi bi-check2-circle"></i> Marquer comme lu'; }
    });
}

/* ── MARQUER TOUT LU ── */
function marquerToutLu() {
    Swal.fire({
        title:'Tout marquer comme lu ?',
        html:'<p style="color:#999;font-size:.85rem;">L\'admin sera notifié.</p>',
        icon:'question', showCancelButton:true,
        confirmButtonColor:'#00d1ff',
        confirmButtonText:'<i class="bi bi-check2-all"></i> Confirmer',
        cancelButtonText:'Annuler',
        background:'#141414', color:'#fff'
    }).then(result=>{
        if (!result.isConfirmed) return;
        const unreads = document.querySelectorAll('.directive-item.unread');
        const promises = [...unreads].map(item=>{
            const id = item.id.replace('dir-item-','');
            return fetch('backup/ack_directive.php',{
                method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:`id=${id}`
            }).then(r=>r.json());
        });
        Promise.all(promises).then(()=>{
            Swal.fire({ icon:'success', title:'Toutes les directives sont lues !',
                background:'#141414', color:'#fff', timer:2000, showConfirmButton:false
            }).then(()=>location.reload());
        });
    });
}

/* ── MISE À JOUR COMPTEURS UI ── */
function updateCounters() {
    const pageBadge = document.querySelector('.page-title span[style*="ff4444"]');
    if (pageBadge) {
        if (unreadCount <= 0) pageBadge.remove();
        else pageBadge.textContent = `${unreadCount} directive${unreadCount>1?'s':''} non lue${unreadCount>1?'s':''}`;
    }
    const h3Badge = document.querySelector('.section-card h3 span[style*="ff4444"]');
    if (h3Badge) {
        if (unreadCount <= 0) h3Badge.innerHTML = '<i class="bi bi-check2-all"></i> Tout lu';
        else h3Badge.innerHTML = `<i class="bi bi-dot" style="font-size:1rem;"></i> ${unreadCount} non lue${unreadCount>1?'s':''}`;
    }
    const statVals = document.querySelectorAll('.stat-mini-val');
    if (statVals.length >= 2) {
        statVals[0].textContent = unreadCount;
        statVals[1].textContent = document.querySelectorAll('.directive-item').length - unreadCount;
    }
    if (unreadCount <= 0) {
        const btnAll = document.querySelector('button[onclick="marquerToutLu()"]');
        if (btnAll) btnAll.outerHTML = `<div style="text-align:center;color:#28a745;font-size:.82rem;padding:6px 0;">
            <i class="bi bi-check2-all"></i> Toutes les directives sont lues</div>`;
    }
}

/* ── SOUMETTRE LE RAPPORT ── */
function submitReport() {
    const advancement = document.getElementById('advancement').value;
    const actionsDone = document.getElementById('actionsDone').value.trim();
    const problems    = document.getElementById('problems').value.trim();
    const nextSteps   = document.getElementById('nextSteps').value.trim();

    const btn = document.getElementById('reportSubmitBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Envoi en cours...';

    const resetBtn = () => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-send-fill"></i> Soumettre le rapport à l\'admin';
    };

    /* Lire FILE_ID depuis l'URL si la constante JS est 0 (fallback sécurisé) */
    const effectiveFileId = FILE_ID > 0
        ? FILE_ID
        : parseInt(new URLSearchParams(window.location.search).get('id') || '0');

    fetch('backup/manager_report_action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: [
            'action=submit_report',
            `file_id=${effectiveFileId}`,
            `advancement=${encodeURIComponent(advancement)}`,
            `actions_done=${encodeURIComponent(actionsDone)}`,
            `problems=${encodeURIComponent(problems)}`,
            `next_steps=${encodeURIComponent(nextSteps)}`,
        ].join('&')
    })
    .then(r => {
        if (!r.ok) throw new Error(`HTTP ${r.status} — vérifiez que backup/manager_report_action.php existe et est accessible.`);
        return r.text();
    })
    .then(text => {
        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            // PHP a renvoyé du HTML (erreur fatale) au lieu de JSON
            const preview = text.replace(/<[^>]+>/g, '').trim().substring(0, 200);
            throw new Error('Erreur PHP : ' + (preview || 'réponse non-JSON'));
        }
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-send-fill"></i> Mettre à jour le rapport';
        if (data.success) {
            document.getElementById('reportSavedBadge').style.display = 'inline-flex';
            Swal.fire({
                icon: 'success', title: 'Rapport envoyé !',
                text: 'L\'administrateur peut maintenant consulter votre rapport.',
                background: '#1a1a1a', color: '#fff', timer: 2200, showConfirmButton: false
            });
        } else {
            Swal.fire({
                icon: 'error', title: 'Erreur',
                text: data.error || 'Une erreur est survenue.',
                background: '#1a1a1a', color: '#fff'
            });
        }
    })
    .catch(err => {
        resetBtn();
        Swal.fire({
            icon: 'error',
            title: 'Erreur',
            html: '<span style="font-size:.85rem;color:#ccc;">' + (err.message || 'Impossible de contacter le serveur.') + '</span>',
            background: '#1a1a1a', color: '#fff'
        });
    });
}

/* ── CONFIRMER PRISE EN CHARGE ── */
function confirmerPriseEnCharge() {
    const format  = '<?= $dossier['format'] ?>';
    const client  = '<?= addslashes($dossier['client_name']) ?>';
    const email   = '<?= addslashes($dossier['client_email']) ?>';
    const phone   = '<?= addslashes($dossier['phone'] ?? '') ?>';
    const date    = '<?= date('d/m/Y', strtotime($dossier['book_date'])) ?>';
    const time    = '<?= substr($dossier['book_time'], 0, 5) ?>';
    const company = '<?= addslashes($dossier['company'] ?? 'NS GROUP') ?>';
    const manager = '<?= addslashes($manager_name) ?>';

    const c = 'abcdefghijkmnpqrstuvwxyz';
    const s = n => Array.from({length:n}, ()=>c[Math.floor(Math.random()*c.length)]).join('');
    let meetLink = null, msgBody = '', previewHtml = '';

    if (format === 'online') {
        meetLink = `https://meet.google.com/${s(3)}-${s(4)}-${s(3)}`;
        msgBody  = `Bonjour ${client},\n\nVotre consultation NS GROUP est confirmee pour le ${date} à ${time}.\n\nFormat : Visioconference (Google Meet)\nLien : ${meetLink}\n\nMerci de vous connecter 5 minutes avant.\n\nCordialement,\n${manager} - NS GROUP`;
        previewHtml = `<div style="background:rgba(0,209,255,.07);border:1px solid rgba(0,209,255,.2);border-radius:9px;padding:10px 14px;margin:10px 0;font-size:.78rem;color:#00d1ff;"><i class="bi bi-camera-video-fill"></i> <strong>Lien Meet :</strong><br><span style="word-break:break-all;">${meetLink}</span></div>`;
    } else {
        const lieu = 'Rue 1110, C/ 358 P SENANDE Cotonou';
        msgBody  = `Bonjour ${client},\n\nVotre consultation NS GROUP est confirmee pour le ${date} à ${time}.\n\nFormat : Presentiel\nLieu : ${lieu}\n\nMerci de vous presenter 10 minutes avant.\n\nCordialement,\n${manager}  |  Consultant - NS GROUP`;
        previewHtml = `<div style="background:rgba(40,167,69,.07);border:1px solid rgba(40,167,69,.2);border-radius:9px;padding:10px 14px;margin:10px 0;font-size:.78rem;color:#28a745;"><i class="bi bi-geo-alt-fill"></i> <strong>Lieu :</strong> ${lieu}</div>`;
    }

    Swal.fire({
        title:`<i class="bi bi-person-check" style="color:#28a745;"></i> Confirmer au client`,
        html:`<p style="color:#999;font-size:.83rem;margin-bottom:8px;">Message envoyé à <strong style="color:#fff;">${client}</strong>.</p>${previewHtml}<div style="background:rgba(0,0,0,.3);border:1px solid #333;border-radius:9px;padding:13px;font-size:.78rem;color:#ccc;line-height:1.7;text-align:left;white-space:pre-wrap;max-height:150px;overflow-y:auto;">${msgBody}</div>`,
        showCancelButton:true,
        confirmButtonColor: format === 'online' ? '#00d1ff' : '#28a745',
        confirmButtonText:'<i class="bi bi-send-fill"></i> Envoyer',
        cancelButtonText:'Annuler',
        background:'#141414', color:'#fff', width:520
    }).then(result=>{
        if (!result.isConfirmed) return;
        const body = [
            `dossier_id=${FILE_ID}`,
            `format=${encodeURIComponent(format)}`,
            `meet_link=${encodeURIComponent(meetLink||'')}`,
            `message=${encodeURIComponent(msgBody)}`,
            `client_email=${encodeURIComponent(email)}`,
            `client_phone=${encodeURIComponent(phone)}`,
            `client_name=${encodeURIComponent(client)}`,
            `book_date=${encodeURIComponent(date)}`,
            `book_time=${encodeURIComponent(time)}`,
            `company=${encodeURIComponent(company)}`
        ].join('&');

        fetch('backup/contact_client.php', {
            method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body
        }).then(r=>r.json()).then(data=>{
            if (data.success) {
                Swal.fire({ icon:'success', title:'Client informé !',
                    html:'Confirmation envoyée avec succès.',
                    background:'#141414', color:'#fff', timer:2500, showConfirmButton:false
                }).then(()=>location.reload());
            } else {
                Swal.fire({ icon:'error', title:'Erreur', text:data.error||'Erreur inconnue',
                    background:'#141414', color:'#fff' });
            }
        }).catch(()=>{
            Swal.fire({ icon:'success', title:'Confirmation enregistrée',
                background:'#141414', color:'#fff', timer:2000, showConfirmButton:false
            }).then(()=>location.reload());
        });
    });
}
</script>
</body>
</html>