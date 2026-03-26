<?php
/* =============================================================
   header.php — En-tête universel (admin / manager / client)
   ============================================================= */

if (session_status() === PHP_SESSION_NONE) session_start();

$_db_path = file_exists(__DIR__ . '/backup/db_config.php')
    ? __DIR__ . '/backup/db_config.php'
    : __DIR__ . '/db_config.php';
require_once $_db_path;

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ── Récupération sans username ──
$_hStmt = $conn->prepare("
    SELECT id, first_name, last_name, email, role
    FROM users
    WHERE id = ?
    LIMIT 1
");
$_hStmt->execute([$_SESSION['user_id']]);
$_hUser = $_hStmt->fetch(PDO::FETCH_ASSOC);

if (!$_hUser) {
    session_destroy();
    header("Location: login.php?error=expired");
    exit();
}

// Nom complet pour l'affichage
$_hUser['full_name'] = $_hUser['first_name'] . ' ' . $_hUser['last_name'];
$_initial = strtoupper(substr($_hUser['first_name'], 0, 1));

// Synchronise la session
$_SESSION['first_name'] = $_hUser['first_name'];
$_SESSION['last_name']  = $_hUser['last_name'];
$_SESSION['username']   = $_hUser['full_name']; // compatibilité
$_SESSION['email']      = $_hUser['email'];
$_SESSION['role']       = $_hUser['role'];

// ── Notifications ──
$_nStmt = $conn->prepare("
    SELECT id, title, message, is_read,
           DATE_FORMAT(created_at, '%d/%m · %H:%i') AS created_fmt
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 20
");
$_nStmt->execute([$_hUser['id']]);
$_hNotifs     = $_nStmt->fetchAll(PDO::FETCH_ASSOC);
$_unreadCount = count(array_filter($_hNotifs, fn($n) => !$n['is_read']));

// ── Labels rôle ──
$_roleLabels = [
    'admin'   => 'Super Admin',
    'manager' => 'Manager',
    'client'  => 'Client',
];
$_roleLabel = $_roleLabels[$_hUser['role']] ?? ucfirst($_hUser['role']);

$_roleColors = [
    'admin'   => '#ff5e14',
    'manager' => '#ffc107',
    'client'  => '#00d1ff',
];
$_roleColor = $_roleColors[$_hUser['role']] ?? '#ff5e14';

$_dashLinks = [
    'admin'   => 'admin_dashboard.php',
    'manager' => 'manager_dashboard.php',
    'client'  => 'dashboard.php',
];
$_dashLink = $_dashLinks[$_hUser['role']] ?? 'dashboard.php';
?>

<style>
:root {
    --header-accent:  <?= $_roleColor ?>;
    --header-bg:      #0b0b0b;
    --header-surface: #1a1a1a;
    --header-border:  rgba(255,255,255,0.07);
    --header-text:    #f0f0f0;
    --header-muted:   #666;
}

.ns-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 35px;
    padding-bottom: 20px;
    border-bottom: 1px solid #222;
}
.ns-topbar-greeting h1 { font-size:1.55rem; font-weight:800; color:#fff; margin:0 0 4px; }
.ns-topbar-greeting h1 span { color: var(--header-accent); }
.ns-topbar-greeting p  { color: var(--header-muted); font-size:0.83rem; margin:0; }
.ns-topbar-right { display:flex; align-items:center; gap:14px; }

.ns-live-badge {
    display:flex; align-items:center; gap:7px;
    background:rgba(0,230,118,0.07); border:1px solid rgba(0,230,118,0.2);
    border-radius:50px; padding:6px 14px; font-size:0.75rem; color:#00e676; white-space:nowrap;
}
.ns-live-dot {
    width:7px; height:7px; border-radius:50%; background:#00e676;
    animation:nsLivePulse 1.8s ease-in-out infinite;
}
@keyframes nsLivePulse { 0%,100%{opacity:1;transform:scale(1);}50%{opacity:0.3;transform:scale(0.7);} }

.ns-notif-wrapper { position:relative; }
.ns-bell-btn {
    position:relative; width:44px; height:44px; border-radius:12px;
    background:var(--header-surface); border:1px solid #2a2a2a;
    display:flex; align-items:center; justify-content:center;
    cursor:pointer; font-size:1.15rem; color:#888; transition:all 0.25s; outline:none;
}
.ns-bell-btn:hover { background:rgba(255,94,20,0.08); border-color:var(--header-accent); color:var(--header-accent); }
.ns-bell-btn.ringing { color:#ffc107; border-color:rgba(255,193,7,0.35); background:rgba(255,193,7,0.06); animation:nsBellShake 2.5s ease-in-out infinite; }
@keyframes nsBellShake { 0%,100%{transform:rotate(0);}6%{transform:rotate(-17deg);}12%{transform:rotate(17deg);}18%{transform:rotate(-11deg);}24%{transform:rotate(11deg);}30%{transform:rotate(-6deg);}36%{transform:rotate(0);} }

.ns-notif-badge {
    position:absolute; top:-5px; right:-5px; background:#ff4444; color:#fff;
    font-size:0.58rem; font-weight:800; min-width:18px; height:18px;
    border-radius:50%; display:flex; align-items:center; justify-content:center;
    border:2px solid #0b0b0b; animation:nsBadgePulse 1.6s ease-in-out infinite;
}
@keyframes nsBadgePulse { 0%,100%{transform:scale(1);box-shadow:0 0 0 0 rgba(255,68,68,0.6);}50%{transform:scale(1.2);box-shadow:0 0 0 6px rgba(255,68,68,0);} }

.ns-notif-dropdown {
    position:absolute; top:calc(100% + 10px); right:0; width:320px;
    background:rgba(18,18,18,0.98); backdrop-filter:blur(16px);
    border:1px solid var(--header-border); border-radius:16px;
    box-shadow:0 24px 60px rgba(0,0,0,0.7); display:none; overflow:hidden; z-index:99999;
}
.ns-notif-dropdown.open { display:block; animation:nsSlideDown 0.22s ease; }
@keyframes nsSlideDown { from{opacity:0;transform:translateY(-8px);}to{opacity:1;transform:translateY(0);} }

.ns-notif-head {
    display:flex; align-items:center; justify-content:space-between;
    padding:14px 18px; border-bottom:1px solid var(--header-border);
    position:sticky; top:0; background:rgba(18,18,18,0.98); z-index:1;
}
.ns-notif-head-title { display:flex; align-items:center; gap:8px; font-size:0.84rem; font-weight:700; color:var(--header-accent); }
.ns-notif-count-pill { background:rgba(255,68,68,0.14); color:#ff4444; font-size:0.66rem; padding:2px 8px; border-radius:20px; font-weight:700; }
.ns-notif-clear { background:none; border:none; color:var(--header-muted); font-size:0.75rem; cursor:pointer; font-family:inherit; transition:color 0.2s; padding:0; }
.ns-notif-clear:hover { color:var(--header-accent); }

.ns-notif-list { max-height:360px; overflow-y:auto; }
.ns-notif-list::-webkit-scrollbar { width:4px; }
.ns-notif-list::-webkit-scrollbar-track { background:transparent; }
.ns-notif-list::-webkit-scrollbar-thumb { background:#333; border-radius:4px; }

.ns-notif-item { display:flex; align-items:flex-start; gap:12px; padding:13px 18px; border-bottom:1px solid rgba(255,255,255,0.04); cursor:pointer; transition:background 0.18s; }
.ns-notif-item:hover { background:rgba(255,255,255,0.03); }
.ns-notif-item:last-child { border-bottom:none; }
.ns-notif-item.unread { background:rgba(255,94,20,0.04); }

.ns-notif-dot { width:8px; height:8px; border-radius:50%; background:#333; margin-top:6px; flex-shrink:0; transition:background 0.2s; }
.ns-notif-dot.active { background:var(--header-accent); }

.ns-notif-body strong { display:block; font-size:0.83rem; color:#f0f0f0; margin-bottom:3px; }
.ns-notif-body p { font-size:0.78rem; color:#888; margin:0 0 4px; line-height:1.45; }
.ns-notif-time { font-size:0.68rem; color:#555; }
.ns-notif-empty { padding:30px 18px; text-align:center; color:#555; font-size:0.82rem; }
.ns-notif-empty i { font-size:1.6rem; display:block; margin-bottom:10px; color:#333; }

.ns-profile-wrapper { position:relative; }
.ns-profile-box {
    display:flex; align-items:center; gap:10px;
    background:var(--header-surface); border:1px solid #2a2a2a;
    border-radius:12px; padding:7px 12px 7px 7px;
    cursor:pointer; transition:all 0.25s; outline:none;
}
.ns-profile-box:hover { border-color:var(--header-accent); background:rgba(255,255,255,0.04); }

.ns-avatar {
    width:34px; height:34px; border-radius:10px;
    background:linear-gradient(135deg,var(--header-accent),rgba(255,255,255,0.05));
    display:flex; align-items:center; justify-content:center;
    font-size:0.85rem; font-weight:800; color:#fff; flex-shrink:0;
}
.ns-avatar.lg { width:44px; height:44px; border-radius:12px; font-size:1.1rem; }

.ns-profile-info { line-height:1.3; }
.ns-profile-name { display:block; font-size:0.82rem; font-weight:700; color:#f0f0f0; }
.ns-profile-role { display:block; font-size:0.68rem; color:var(--header-accent); font-weight:600; text-transform:uppercase; letter-spacing:0.04em; }
.ns-chevron { font-size:0.75rem; color:#555; transition:transform 0.25s; }
.ns-chevron.open { transform:rotate(180deg); }

.ns-profile-dropdown {
    position:absolute; top:calc(100% + 10px); right:0; width:240px;
    background:rgba(18,18,18,0.98); backdrop-filter:blur(16px);
    border:1px solid var(--header-border); border-radius:16px;
    box-shadow:0 24px 60px rgba(0,0,0,0.7); display:none; overflow:hidden; z-index:99999;
}
.ns-profile-dropdown.open { display:block; animation:nsSlideDown 0.22s ease; }

.ns-profile-dd-head { display:flex; align-items:center; gap:12px; padding:16px 16px 14px; border-bottom:1px solid var(--header-border); }
.ns-dd-username { font-size:0.87rem; font-weight:700; color:#f0f0f0; margin:0 0 2px; }
.ns-dd-email { font-size:0.72rem; color:#666; margin:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:140px; }
.ns-dd-role-badge { display:inline-block; font-size:0.62rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; padding:2px 8px; border-radius:4px; background:rgba(255,255,255,0.06); color:var(--header-accent); border:1px solid rgba(255,255,255,0.08); margin-top:4px; }
.ns-dd-divider { height:1px; background:var(--header-border); margin:4px 0; }
.ns-dd-item { display:flex; align-items:center; gap:10px; padding:10px 16px; font-size:0.83rem; color:#bbb; text-decoration:none; transition:all 0.18s; }
.ns-dd-item:hover { background:rgba(255,255,255,0.04); color:#fff; }
.ns-dd-item i { font-size:0.95rem; width:18px; color:#666; }
.ns-dd-item:hover i { color:var(--header-accent); }
.ns-dd-item.danger { color:#ff4444; }
.ns-dd-item.danger:hover { background:rgba(255,68,68,0.08); }
.ns-dd-item.danger i { color:#ff4444; }
</style>

<div class="ns-topbar">
    <div class="ns-topbar-greeting">
        <h1>Bonjour, <span><?= htmlspecialchars($_hUser['first_name']) ?></span> 👋</h1>
        <p>Bienvenue sur votre espace <?= $_roleLabel ?>.</p>
    </div>

    <div class="ns-topbar-right">

        <div class="ns-live-badge">
            <div class="ns-live-dot"></div>
            <span>En ligne</span>
        </div>

        <!-- Cloche -->
        <div class="ns-notif-wrapper" id="nsNotifWrapper">
            <button class="ns-bell-btn <?= $_unreadCount > 0 ? 'ringing' : '' ?>"
                    id="nsBellBtn"
                    onclick="nsToggleNotif(event)"
                    aria-label="Notifications">
                <i class="bi bi-bell-fill"></i>
                <?php if ($_unreadCount > 0): ?>
                    <span class="ns-notif-badge" id="nsBadge">
                        <?= $_unreadCount > 9 ? '9+' : $_unreadCount ?>
                    </span>
                <?php endif; ?>
            </button>

            <div class="ns-notif-dropdown" id="nsNotifDropdown">
                <div class="ns-notif-head">
                    <div class="ns-notif-head-title">
                        <i class="bi bi-bell"></i> Notifications
                        <?php if ($_unreadCount > 0): ?>
                            <span class="ns-notif-count-pill" id="nsCountPill">
                                <?= $_unreadCount ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($_hNotifs)): ?>
                    <button class="ns-notif-clear" onclick="nsClearAll()">Tout lire</button>
                    <?php endif; ?>
                </div>

                <div class="ns-notif-list" id="nsNotifList">
                    <?php if (empty($_hNotifs)): ?>
                    <div class="ns-notif-empty">
                        <i class="bi bi-bell-slash"></i>
                        Aucune notification
                    </div>
                    <?php else: ?>
                        <?php foreach ($_hNotifs as $_n): ?>
                        <div class="ns-notif-item <?= !$_n['is_read'] ? 'unread' : '' ?>"
                             id="nsNotif-<?= $_n['id'] ?>"
                             onclick="nsMarkRead(<?= $_n['id'] ?>)">
                            <div class="ns-notif-dot <?= !$_n['is_read'] ? 'active' : '' ?>"></div>
                            <div class="ns-notif-body">
                                <strong><?= htmlspecialchars($_n['title']) ?></strong>
                                <p><?= htmlspecialchars($_n['message']) ?></p>
                                <span class="ns-notif-time"><?= $_n['created_fmt'] ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Profil -->
        <div class="ns-profile-wrapper" id="nsProfileWrapper">
            <div class="ns-profile-box" onclick="nsToggleProfile(event)">
                <div class="ns-avatar"><?= $_initial ?></div>
                <div class="ns-profile-info">
                    <span class="ns-profile-name"><?= htmlspecialchars($_hUser['full_name']) ?></span>
                    <span class="ns-profile-role"><?= $_roleLabel ?></span>
                </div>
                <i class="bi bi-chevron-down ns-chevron" id="nsChevron"></i>
            </div>

            <div class="ns-profile-dropdown" id="nsProfileDropdown">
                <div class="ns-profile-dd-head">
                    <div class="ns-avatar lg"><?= $_initial ?></div>
                    <div>
                        <p class="ns-dd-username"><?= htmlspecialchars($_hUser['full_name']) ?></p>
                        <p class="ns-dd-email" title="<?= htmlspecialchars($_hUser['email']) ?>">
                            <?= htmlspecialchars($_hUser['email']) ?>
                        </p>
                        <span class="ns-dd-role-badge"><?= $_roleLabel ?></span>
                    </div>
                </div>

                <a href="<?= $_dashLink ?>" class="ns-dd-item"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="profile.php"       class="ns-dd-item"><i class="bi bi-person-circle"></i> Mon Profil</a>
                <a href="settings.php"      class="ns-dd-item"><i class="bi bi-gear"></i> Paramètres</a>
                <a href="security.php"      class="ns-dd-item"><i class="bi bi-shield-lock"></i> Sécurité</a>
                <div class="ns-dd-divider"></div>
                <a href="logout.php" class="ns-dd-item danger"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
            </div>
        </div>

    </div>
</div>

<script>
const NS_MARK_URL = 'backup/mark_notification.php';

function nsToggleNotif(e) {
    e.stopPropagation();
    document.getElementById('nsNotifDropdown').classList.toggle('open');
    document.getElementById('nsProfileDropdown').classList.remove('open');
    document.getElementById('nsChevron').classList.remove('open');
}

function nsToggleProfile(e) {
    e.stopPropagation();
    const dd     = document.getElementById('nsProfileDropdown');
    const chev   = document.getElementById('nsChevron');
    const isOpen = dd.classList.toggle('open');
    chev.classList.toggle('open', isOpen);
    document.getElementById('nsNotifDropdown').classList.remove('open');
}

document.addEventListener('click', () => {
    document.getElementById('nsNotifDropdown').classList.remove('open');
    document.getElementById('nsProfileDropdown').classList.remove('open');
    document.getElementById('nsChevron').classList.remove('open');
});

function nsMarkRead(id) {
    fetch(NS_MARK_URL, {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `id=${id}`
    }).then(r => r.json()).then(data => {
        if (!data.success) return;
        const item = document.getElementById(`nsNotif-${id}`);
        if (item) { item.classList.remove('unread'); const dot = item.querySelector('.ns-notif-dot'); if (dot) dot.classList.remove('active'); }
        nsUpdateBadge(-1);
    }).catch(() => {});
}

function nsClearAll() {
    fetch(NS_MARK_URL, {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'all=1'
    }).then(r => r.json()).then(data => {
        if (!data.success) return;
        document.querySelectorAll('.ns-notif-item').forEach(el => {
            el.classList.remove('unread');
            const dot = el.querySelector('.ns-notif-dot');
            if (dot) dot.classList.remove('active');
        });
        const badge = document.getElementById('nsBadge'); if (badge) badge.remove();
        const pill  = document.getElementById('nsCountPill'); if (pill) pill.remove();
        document.getElementById('nsBellBtn').classList.remove('ringing');
    }).catch(() => {});
}

function nsUpdateBadge(delta) {
    const bell  = document.getElementById('nsBellBtn');
    const badge = document.getElementById('nsBadge');
    const pill  = document.getElementById('nsCountPill');
    if (!badge) return;
    const current = parseInt(badge.textContent.replace('+','')) + delta;
    if (current <= 0) { badge.remove(); if (pill) pill.remove(); bell.classList.remove('ringing'); }
    else { const label = current > 9 ? '9+' : current; badge.textContent = label; if (pill) pill.textContent = label; }
}

setInterval(() => {
    fetch('backup/get_pending_count.php').then(r => r.json()).then(data => {
        const badge   = document.getElementById('nsBadge');
        const current = badge ? parseInt(badge.textContent.replace('+','')) : 0;
        if ((data.count || 0) > current) location.reload();
    }).catch(() => {});
}, 30000);
</script>