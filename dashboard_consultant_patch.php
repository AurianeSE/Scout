<?php
/**
 * ═══════════════════════════════════════════════════════════════
 * PATCH À INTÉGRER DANS admin_dashboard.php
 * ═══════════════════════════════════════════════════════════════
 * 
 * ÉTAPE 1 — En haut du fichier PHP, après les requêtes existantes,
 *            ajoutez cette requête consultant :
 * ═══════════════════════════════════════════════════════════════
 */

// --- COLLER APRÈS la requête $pending_appointments ---

$pending_consultants = $conn->query("
    SELECT * FROM consultant_requests WHERE status = 'pending' ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
$pending_consultants_count = count($pending_consultants);

// Mettre à jour le total notif
$total_notif = $pending_count + $pending_appointments_count + $pending_consultants_count;

// ═══════════════════════════════════════════════════════════════
// ÉTAPE 2 — Dans la section "DEMANDES À TRAITER", remplacez
//            le bloc complet par celui-ci :
// ═══════════════════════════════════════════════════════════════
?>

    <!-- ── DEMANDES À TRAITER ── -->
    <?php if ($total_notif > 0): ?>
    <div class="section-card alert-pending">
        <h3 style="color:#ffc107;"><i class="bi bi-exclamation-triangle-fill"></i> Demandes à Traiter
            <span style="margin-left:8px;background:rgba(255,193,7,0.15);border:1px solid rgba(255,193,7,0.3);color:#ffc107;font-size:.7rem;padding:2px 10px;border-radius:20px;"><?= $total_notif ?></span>
        </h3>
        <div style="overflow-x:auto;">
            <table class="dash-table">
                <thead>
                    <tr>
                        <th>Nom</th><th>Email</th><th>Type</th><th>Détail</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Managers en attente -->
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

                    <!-- RDV en attente -->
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

                    <!-- ✅ NOUVEAU : Consultants en attente -->
                    <?php foreach ($pending_consultants as $c): ?>
                    <?php
                    $exp_labels = ['strategie'=>"Stratégie d'ent.",'finance'=>'Finance','digital'=>'Digital','rh'=>'RH','marketing'=>'Marketing','juridique'=>'Juridique','autre'=>'Autre'];
                    $exp_label  = $exp_labels[$c['expertise']] ?? $c['expertise'];
                    ?>
                    <tr id="consultantRow<?= $c['id'] ?>">
                        <td><strong><?= htmlspecialchars($c['first_name'].' '.$c['last_name']) ?></strong></td>
                        <td style="color:#888;"><?= htmlspecialchars($c['email']) ?></td>
                        <td><span class="status-pill" style="background:rgba(201,169,110,0.1);color:#C9A96E;border:1px solid rgba(201,169,110,0.2);">Consultant</span></td>
                        <td style="color:#666;"><?= htmlspecialchars($exp_label) ?> · <?= htmlspecialchars($c['experience']) ?> ans</td>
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


<?php
/**
 * ═══════════════════════════════════════════════════════════════
 * ÉTAPE 3 — Ajoutez ce MODAL consultant AVANT la balise </main>
 * ═══════════════════════════════════════════════════════════════
 */
?>

    <!-- Modal Consultant -->
    <div id="consultantModal" class="modal-overlay">
        <div class="modal-content" style="width:640px;">
            <button class="close-btn" onclick="closeConsultantModal()"><i class="bi bi-x-lg"></i></button>

            <div style="display:flex;align-items:center;gap:14px;margin-bottom:24px;">
                <div style="width:46px;height:46px;border-radius:14px;background:rgba(201,169,110,0.12);border:1px solid rgba(201,169,110,0.25);display:flex;align-items:center;justify-content:center;font-size:1.2rem;color:#C9A96E;flex-shrink:0;">
                    <i class="bi bi-briefcase-fill"></i>
                </div>
                <div>
                    <h3 style="margin:0;font-size:1rem;font-weight:800;">Demande Consultant</h3>
                    <p style="margin:3px 0 0;color:#555;font-size:.78rem;">Examinez le profil et choisissez une action</p>
                </div>
            </div>

            <!-- Infos profil -->
            <div id="consultantProfileInfo"></div>

            <!-- Tabs actions -->
            <div style="display:flex;gap:8px;margin:20px 0 16px;">
                <button onclick="setConsultantTab('rdv')" id="tabRdv" class="btn-sm" style="flex:1;justify-content:center;background:rgba(0,209,255,0.1);color:#00d1ff;border:1px solid rgba(0,209,255,0.25);">
                    <i class="bi bi-calendar-event"></i> Inviter à un RDV
                </button>
                <button onclick="setConsultantTab('approve')" id="tabApprove" class="btn-sm" style="flex:1;justify-content:center;background:rgba(40,167,69,0.1);color:#28a745;border:1px solid #28a745;">
                    <i class="bi bi-check-circle"></i> Valider directement
                </button>
                <button onclick="setConsultantTab('reject')" id="tabReject" class="btn-sm" style="flex:1;justify-content:center;background:rgba(220,53,69,0.1);color:#dc3545;border:1px solid #dc3545;">
                    <i class="bi bi-x-circle"></i> Refuser
                </button>
            </div>

            <!-- Panel RDV -->
            <div id="panelRdv" style="display:none;">
                <div style="background:rgba(0,209,255,0.04);border:1px solid rgba(0,209,255,0.15);border-radius:12px;padding:20px;margin-bottom:12px;">
                    <div class="modal-grid" style="margin-bottom:12px;">
                        <div>
                            <label style="font-size:.72rem;color:#555;text-transform:uppercase;letter-spacing:1px;display:block;margin-bottom:6px;">Date du RDV</label>
                            <input type="date" id="rdvDate" style="width:100%;background:#0d0d0d;border:1px solid #2a2a2a;border-radius:8px;padding:10px 12px;color:#e0e0e0;font-family:inherit;font-size:.85rem;outline:none;">
                        </div>
                        <div>
                            <label style="font-size:.72rem;color:#555;text-transform:uppercase;letter-spacing:1px;display:block;margin-bottom:6px;">Heure</label>
                            <input type="time" id="rdvTime" style="width:100%;background:#0d0d0d;border:1px solid #2a2a2a;border-radius:8px;padding:10px 12px;color:#e0e0e0;font-family:inherit;font-size:.85rem;outline:none;">
                        </div>
                    </div>
                    <div style="margin-bottom:10px;">
                        <label style="font-size:.72rem;color:#555;text-transform:uppercase;letter-spacing:1px;display:block;margin-bottom:6px;">Format</label>
                        <select id="rdvFormat" style="width:100%;background:#0d0d0d;border:1px solid #2a2a2a;border-radius:8px;padding:10px 12px;color:#e0e0e0;font-family:inherit;font-size:.85rem;outline:none;appearance:none;">
                            <option value="Visioconférence">Visioconférence</option>
                            <option value="Téléphone">Téléphone</option>
                            <option value="Présentiel">Présentiel</option>
                        </select>
                    </div>
                    <div style="margin-bottom:10px;">
                        <label style="font-size:.72rem;color:#555;text-transform:uppercase;letter-spacing:1px;display:block;margin-bottom:6px;">Lien / Adresse (optionnel)</label>
                        <input type="text" id="rdvLink" placeholder="https://meet.google.com/..." style="width:100%;background:#0d0d0d;border:1px solid #2a2a2a;border-radius:8px;padding:10px 12px;color:#e0e0e0;font-family:inherit;font-size:.85rem;outline:none;box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="font-size:.72rem;color:#555;text-transform:uppercase;letter-spacing:1px;display:block;margin-bottom:6px;">Message personnalisé (optionnel)</label>
                        <textarea id="rdvMessage" rows="3" placeholder="Ajoutez un message pour le candidat..." style="width:100%;background:#0d0d0d;border:1px solid #2a2a2a;border-radius:8px;padding:10px 12px;color:#e0e0e0;font-family:inherit;font-size:.85rem;outline:none;resize:none;box-sizing:border-box;"></textarea>
                    </div>
                </div>
                <button onclick="sendConsultantRdv()" class="btn-sm" style="width:100%;justify-content:center;background:#00d1ff;color:#000;border:none;padding:12px;font-size:.88rem;">
                    <i class="bi bi-send-fill"></i> Envoyer l'invitation par email
                </button>
            </div>

            <!-- Panel Approuver -->
            <div id="panelApprove" style="display:none;">
                <div style="background:rgba(40,167,69,0.06);border:1px solid rgba(40,167,69,0.2);border-radius:12px;padding:20px;margin-bottom:12px;">
                    <p style="color:#888;font-size:.88rem;line-height:1.6;margin:0 0 14px;">
                        Un compte <strong style="color:#28a745;">Manager</strong> sera créé automatiquement avec un mot de passe temporaire envoyé par email au candidat.
                    </p>
                    <div style="display:flex;align-items:center;gap:8px;background:rgba(255,193,7,0.06);border:1px solid rgba(255,193,7,0.15);border-radius:8px;padding:10px 14px;font-size:.82rem;color:#ffc107;">
                        <i class="bi bi-info-circle-fill"></i>
                        Le candidat recevra un email avec ses identifiants de connexion.
                    </div>
                </div>
                <button onclick="approveConsultant()" class="btn-sm btn-approve" style="width:100%;justify-content:center;padding:12px;font-size:.88rem;">
                    <i class="bi bi-check-circle-fill"></i> Confirmer la validation
                </button>
            </div>

            <!-- Panel Refuser -->
            <div id="panelReject" style="display:none;">
                <div style="background:rgba(220,53,69,0.05);border:1px solid rgba(220,53,69,0.2);border-radius:12px;padding:20px;margin-bottom:12px;">
                    <label style="font-size:.72rem;color:#555;text-transform:uppercase;letter-spacing:1px;display:block;margin-bottom:8px;">Motif du refus (optionnel)</label>
                    <textarea id="rejectReason" rows="3" placeholder="Profil ne correspond pas aux besoins actuels..." style="width:100%;background:#0d0d0d;border:1px solid #2a2a2a;border-radius:8px;padding:10px 12px;color:#e0e0e0;font-family:inherit;font-size:.85rem;outline:none;resize:none;box-sizing:border-box;"></textarea>
                </div>
                <button onclick="rejectConsultant()" class="btn-sm btn-reject" style="width:100%;justify-content:center;padding:12px;font-size:.88rem;">
                    <i class="bi bi-x-circle-fill"></i> Confirmer le refus
                </button>
            </div>

        </div>
    </div>


<?php
/**
 * ═══════════════════════════════════════════════════════════════
 * ÉTAPE 4 — Ajoutez ce bloc JAVASCRIPT avant la balise </script>
 *            finale du dashboard (dans le bloc <script> existant)
 * ═══════════════════════════════════════════════════════════════
 */
?>
<script>
/* ════════════════════════════════════════════
   CONSULTANT MODAL
   ════════════════════════════════════════════ */
let currentConsultantId = null;

const expertiseLabels = {
    strategie: "Stratégie d'entreprise", finance: "Finance & Investissement",
    digital: "Transformation Digitale", rh: "Ressources Humaines",
    marketing: "Marketing & Communication", juridique: "Juridique & Conformité", autre: "Autre"
};
const experienceLabels = {
    '1-3': '1 – 3 ans', '3-5': '3 – 5 ans', '5-10': '5 – 10 ans', '10+': '10 ans et plus'
};

function showConsultantDetails(id) {
    // Les données sont déjà dans le PHP — on va les fetcher via un endpoint simple
    fetch(`backup/get_consultant_request.php?id=${id}`)
        .then(r => r.json())
        .then(data => {
            if (data.error) { Swal.fire({ icon: 'error', title: data.error, background: '#1a1a1a', color: '#fff' }); return; }
            currentConsultantId = id;

            const expertise  = expertiseLabels[data.expertise]  || data.expertise;
            const experience = experienceLabels[data.experience] || data.experience;
            const phone      = data.phone || 'Non renseigné';
            const date       = new Date(data.created_at).toLocaleDateString('fr-FR', { day: '2-digit', month: 'long', year: 'numeric' });

            document.getElementById('consultantProfileInfo').innerHTML = `
                <div class="modal-grid">
                    <div class="modal-info-card">
                        <div class="modal-info-icon" style="background:rgba(201,169,110,0.12);"><i class="bi bi-person-fill" style="color:#C9A96E;"></i></div>
                        <div><span class="modal-info-label">Candidat</span><span class="modal-info-value">${data.first_name} ${data.last_name}</span></div>
                    </div>
                    <div class="modal-info-card">
                        <div class="modal-info-icon"><i class="bi bi-envelope"></i></div>
                        <div><span class="modal-info-label">Email</span><span class="modal-info-value" style="font-size:.82rem;">${data.email}</span></div>
                    </div>
                    <div class="modal-info-card">
                        <div class="modal-info-icon"><i class="bi bi-briefcase"></i></div>
                        <div><span class="modal-info-label">Expertise</span><span class="modal-info-value">${expertise}</span></div>
                    </div>
                    <div class="modal-info-card">
                        <div class="modal-info-icon"><i class="bi bi-calendar3"></i></div>
                        <div><span class="modal-info-label">Expérience</span><span class="modal-info-value">${experience}</span></div>
                    </div>
                    <div class="modal-info-card">
                        <div class="modal-info-icon"><i class="bi bi-telephone"></i></div>
                        <div><span class="modal-info-label">Téléphone</span><span class="modal-info-value">${phone}</span></div>
                    </div>
                    <div class="modal-info-card">
                        <div class="modal-info-icon"><i class="bi bi-clock-history"></i></div>
                        <div><span class="modal-info-label">Reçue le</span><span class="modal-info-value">${date}</span></div>
                    </div>
                </div>
                <div class="modal-description-block">
                    <span class="modal-info-label">Message de présentation</span>
                    <p class="modal-description-text">${data.message}</p>
                </div>
            `;

            // Reset tabs
            setConsultantTab(null);
            document.getElementById('consultantModal').classList.add('active');
        })
        .catch(() => Swal.fire({ icon: 'error', title: 'Erreur de connexion', background: '#1a1a1a', color: '#fff' }));
}

function closeConsultantModal() {
    document.getElementById('consultantModal').classList.remove('active');
    currentConsultantId = null;
}

function setConsultantTab(tab) {
    ['rdv', 'approve', 'reject'].forEach(t => {
        document.getElementById(`panel${t.charAt(0).toUpperCase()+t.slice(1)}`).style.display = (tab === t) ? 'block' : 'none';
    });
}

function sendConsultantRdv() {
    const date    = document.getElementById('rdvDate').value;
    const time    = document.getElementById('rdvTime').value;
    const format  = document.getElementById('rdvFormat').value;
    const link    = document.getElementById('rdvLink').value;
    const message = document.getElementById('rdvMessage').value;

    if (!date || !time) { Swal.fire({ icon: 'warning', title: 'Veuillez renseigner la date et l\'heure', background: '#1a1a1a', color: '#fff' }); return; }

    Swal.fire({ title: 'Envoi en cours...', allowOutsideClick: false, background: '#1a1a1a', color: '#fff', didOpen: () => Swal.showLoading() });

    const body = `action=send_rdv&id=${currentConsultantId}&rdv_date=${date}&rdv_time=${time}&rdv_format=${encodeURIComponent(format)}&rdv_link=${encodeURIComponent(link)}&rdv_message=${encodeURIComponent(message)}`;
    fetch('backup/process_consultant.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                Swal.fire({ icon: 'success', title: 'Invitation envoyée !', text: 'Le candidat a reçu l\'email d\'invitation au RDV.', background: '#1a1a1a', color: '#fff' })
                .then(() => { closeConsultantModal(); document.getElementById(`consultantRow${currentConsultantId}`)?.remove(); refreshNotifBadge(); refreshNotifList(); });
            } else {
                Swal.fire({ icon: 'error', title: 'Erreur', text: data.error, background: '#1a1a1a', color: '#fff' });
            }
        });
}

function approveConsultant() {
    Swal.fire({ title: 'Valider ce consultant ?', text: 'Un compte Manager sera créé et les identifiants envoyés par email.', icon: 'question', showCancelButton: true, confirmButtonText: '<i class="bi bi-check-circle"></i> Confirmer', cancelButtonText: 'Annuler', confirmButtonColor: '#28a745', background: '#1a1a1a', color: '#fff' })
    .then(result => {
        if (!result.isConfirmed) return;
        Swal.fire({ title: 'Traitement...', allowOutsideClick: false, background: '#1a1a1a', color: '#fff', didOpen: () => Swal.showLoading() });
        fetch('backup/process_consultant.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: `action=approve&id=${currentConsultantId}` })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                Swal.fire({ icon: 'success', title: 'Consultant validé !', text: 'Le compte a été créé et les identifiants envoyés.', confirmButtonColor: '#28a745', background: '#1a1a1a', color: '#fff' })
                .then(() => { closeConsultantModal(); document.getElementById(`consultantRow${currentConsultantId}`)?.remove(); refreshNotifBadge(); refreshNotifList(); });
            } else {
                Swal.fire({ icon: 'error', title: 'Erreur', text: data.error, background: '#1a1a1a', color: '#fff' });
            }
        });
    });
}

function rejectConsultant() {
    const reason = document.getElementById('rejectReason').value;
    Swal.fire({ title: 'Refuser cette candidature ?', icon: 'warning', showCancelButton: true, confirmButtonText: '<i class="bi bi-x-circle"></i> Refuser', cancelButtonText: 'Annuler', confirmButtonColor: '#dc3545', background: '#1a1a1a', color: '#fff' })
    .then(result => {
        if (!result.isConfirmed) return;
        Swal.fire({ title: 'Traitement...', allowOutsideClick: false, background: '#1a1a1a', color: '#fff', didOpen: () => Swal.showLoading() });
        fetch('backup/process_consultant.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: `action=reject&id=${currentConsultantId}&reason=${encodeURIComponent(reason)}` })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                Swal.fire({ icon: 'info', title: 'Candidature refusée', text: 'Le candidat a été notifié par email.', confirmButtonColor: '#dc3545', background: '#1a1a1a', color: '#fff' })
                .then(() => { closeConsultantModal(); document.getElementById(`consultantRow${currentConsultantId}`)?.remove(); refreshNotifBadge(); refreshNotifList(); });
            } else {
                Swal.fire({ icon: 'error', title: 'Erreur', text: data.error, background: '#1a1a1a', color: '#fff' });
            }
        });
    });
}
</script>