<?php
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    session_start();
    require_once 'backup/db_config.php';

    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php?error=restricted");
        exit();
    }

    $user_id    = $_SESSION['user_id'];
    $user_email = $_SESSION['email'] ?? '';

    // Récupérer first_name, last_name et email depuis la base
    $stmt_user = $conn->prepare("SELECT first_name, last_name, email FROM users WHERE id = ?");
    $stmt_user->execute([$user_id]);
    $user_data  = $stmt_user->fetch(PDO::FETCH_ASSOC);

    $first_name = $user_data['first_name'] ?? '';
    $last_name  = $user_data['last_name']  ?? '';
    $user_email = $user_data['email']      ?? $user_email;

    // Vérification éligibilité
    $check = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE user_id = ? AND is_free = 1");
    $check->execute([$user_id]);
    $has_free = $check->fetchColumn();

    if ($has_free > 0 && !isset($_GET['payment_verified'])) {
        header("Location: pricing.php?msg=limit_reached");
        exit();
    }

    // ── CRÉNEAUX DISPONIBLES (définis par l'admin) ──────────────────
    $minDate = date('Y-m-d', strtotime('+2 days'));

    // Vérifier si la table available_slots existe
    $tableExists = false;
    try {
        $conn->query("SELECT 1 FROM available_slots LIMIT 1");
        $tableExists = true;
    } catch (Exception $e) {
        $tableExists = false;
    }

    if ($tableExists) {
        $stmt_avail = $conn->prepare("
            SELECT slot_date, slot_time, label, type
            FROM available_slots
            WHERE slot_date >= :min
            ORDER BY slot_date ASC, slot_time ASC
        ");
        $stmt_avail->execute([':min' => $minDate]);
        $available_slots = $stmt_avail->fetchAll(PDO::FETCH_ASSOC);
        $use_dynamic_slots = true;
    } else {
        $available_slots   = [];
        $use_dynamic_slots = false;
    }

    // ── RDV DÉJÀ PRIS ───────────────────────────────────────────────
    $stmt_booked = $conn->prepare("SELECT book_date, book_time FROM appointments WHERE is_completed = 0");
    $stmt_booked->execute();
    $booked_events = $stmt_booked->fetchAll(PDO::FETCH_ASSOC);

    $available_slots_json = json_encode($available_slots);
    $booked_events_json   = json_encode($booked_events);
    $use_dynamic_slots_js = $use_dynamic_slots ? 'true' : 'false';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NS GROUP - Diagnostic Stratégique</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/css/intlTelInput.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css">
    <link rel="stylesheet" href="assets/css/style-consultation.css">
</head>
<body>

<div class="login-container">
    <div class="login-box">
        <aside class="side-info">
            <div class="brand">
                <a href="index.php"><img src="assets/img/logo_nsgroup.png" class="login-logo" alt="NS GROUP"></a>
            </div>
            <h2>Diagnostic <br><span class="text-accent">Stratégique</span></h2>
            <nav class="v-stepper">
                <div class="v-step active" id="vs1"><div class="num">01</div> <span>Identité</span></div>
                <div class="v-step" id="vs2"><div class="num">02</div> <span>Contact</span></div>
                <div class="v-step" id="vs3"><div class="num">03</div> <span>Projet</span></div>
                <div class="v-step" id="vs4"><div class="num">04</div> <span>Agenda</span></div>
            </nav>
        </aside>

        <main class="form-content">
            <form id="multiStepForm" action="backup/book_process.php" method="POST">

                <!-- ── ÉTAPE 1 : Identité ── -->
                <section class="step active" id="step1">
                    <h3 class="step-title">Vérifions vos informations</h3>
                    <div class="grid-inputs">
                        <div class="input-group">
                            <label>Nom</label>
                            <div class="field">
                                <i class="bi bi-person-fill"></i>
                                <input type="text" name="last_name"
                                    value="<?= htmlspecialchars($last_name ?? ''); ?>"
                                    placeholder="Votre nom" required>
                            </div>
                        </div>
                        <div class="input-group">
                            <label>Prénom</label>
                            <div class="field">
                                <i class="bi bi-person"></i>
                                <input type="text" name="first_name"
                                    value="<?= htmlspecialchars($first_name ?? ''); ?>"
                                    placeholder="Votre prénom" required>
                            </div>
                        </div>
                        <div class="input-group">
                            <label>Email de connexion</label>
                            <div class="field">
                                <i class="bi bi-envelope-check-fill"></i>
                                <input type="email" name="email"
                                    value="<?= htmlspecialchars($user_email); ?>"
                                    placeholder="Votre email" required>
                            </div>
                        </div>
                    </div>
                    <div class="actions">
                        <button type="button" class="btn-primary" onclick="changeStep(2)">Continuer <i class="bi bi-arrow-right"></i></button>
                    </div>
                </section>

                <!-- ── ÉTAPE 2 : Contact ── -->
                <section class="step" id="step2">
                    <h3 class="step-title">Comment vous joindre ?</h3>

                    <div class="type-selector">
                        <label class="type-option selected" id="label-pro">
                            <input type="radio" name="usage" value="professionnelle" checked onclick="toggleUsage('pro')"> Professionnel
                        </label>
                        <label class="type-option" id="label-perso">
                            <input type="radio" name="usage" value="personnelle" onclick="toggleUsage('perso')"> Personnel
                        </label>
                    </div>

                    <div class="contact-grid" id="group-pro">
                        <div class="input-group">
                            <label>Entreprise</label>
                            <div class="field">
                                <i class="bi bi-building"></i>
                                <input type="text" name="company" id="company_input"
                                    placeholder="NS GROUP SARL" required>
                            </div>
                        </div>
                        <div class="input-group">
                            <label>Téléphone</label>
                            <div class="field">
                                <input type="tel" id="phone_pro" placeholder="01 97 00 00 00">
                            </div>
                        </div>
                    </div>

                    <div class="contact-grid contact-grid-single" id="group-perso" style="display:none;">
                        <div class="input-group">
                            <label>Téléphone</label>
                            <div class="field">
                                <input type="tel" id="phone_perso" placeholder="01 97 00 00 00">
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="full_phone" id="full_phone">
                    <input type="hidden" name="company"    id="company_hidden" value="Particulier">

                    <div class="actions btn-group">
                        <button type="button" class="btn-secondary" onclick="changeStep(1)">Retour</button>
                        <button type="button" class="btn-primary"   onclick="validateStep2()">Suivant</button>
                    </div>
                </section>

                <!-- ── ÉTAPE 3 : Projet ── -->
                <section class="step" id="step3">
                    <h3 class="step-title">Votre besoin</h3>
                    <div class="grid-inputs">
                        <div class="input-group full-col">
                            <label>Objet de la demande (Un ou plusieurs choix)</label>
                            <div class="services-grid">
                                <?php
                                $services = [
                                    "Diagnostic stratégique", "Structuration d'entreprise", "Élaboration de plan d'affaires",
                                    "Organisation d'événement professionnel", "Lancement de produit ou de marque",
                                    "Campagne d'influence digitale", "Branding & repositionnement",
                                    "Stratégie marketing & acquisition", "Programme de formation / Bootcamp",
                                    "Autre demande spécifique"
                                ];
                                foreach ($services as $key => $service):
                                    $is_other = ($service == "Autre demande spécifique");
                                ?>
                                <label class="service-card" for="srv-<?= $key; ?>">
                                    <input type="checkbox" name="services[]" value="<?= $service; ?>" id="srv-<?= $key; ?>"
                                        <?= $is_other ? 'onchange="toggleOtherField(this)"' : ''; ?>>
                                    <div class="check-content">
                                        <span class="check-box"><i class="bi bi-check-lg"></i></span>
                                        <span class="service-name"><?= $service; ?></span>
                                    </div>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="input-group full-col" id="other-demand-group" style="display:none; animation:fadeInSlide 0.4s ease;">
                            <label>Précisez votre demande spécifique</label>
                            <div class="field"><i class="bi bi-pencil-square"></i>
                                <input type="text" name="other_need_details" id="other_need_input" placeholder="Décrivez votre besoin...">
                            </div>
                        </div>

                        <div class="input-group full-col">
                            <label>Format de séance</label>
                            <div class="field">
                                <i class="bi bi-broadcast"></i>
                                <select name="format" class="custom-select" required>
                                    <option value="online">💻 Visioconférence (Meet/Zoom)</option>
                                    <option value="onsite">🏢 Présentiel (Bureaux NS)</option>
                                </select>
                            </div>
                        </div>

                        <div class="input-group full-col">
                            <label>Description complémentaire (Optionnel)</label>
                            <div class="field">
                                <textarea name="description" placeholder="Informations utiles..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="actions btn-group">
                        <button type="button" class="btn-secondary" onclick="changeStep(2)">Retour</button>
                        <button type="button" class="btn-primary" onclick="if(validateStep3()) initCalendarStep()">Choisir une date</button>
                    </div>
                </section>

                <!-- ── ÉTAPE 4 : Agenda ── -->
                <section class="step" id="step4">
                    <h3 class="step-title">Planification</h3>

                    <p class="step-hint">
                        <i class="bi bi-info-circle" style="color:#ff5e14;"></i>
                        Choisissez une date <strong>au moins 48h à l'avance</strong> —
                        votre demande sera traitée dans ce délai.
                    </p>

                    <div id="calendar-container"></div>

                    <div id="time-slots-wrapper">
                        <h4 class="slots-title">
                            <i class="bi bi-clock"></i> Heures disponibles
                        </h4>
                        <div id="time-slots">
                            <p class="empty-msg">Sélectionnez une date pour voir les créneaux.</p>
                        </div>
                    </div>

                    <input type="hidden" name="book_date" id="final_date">
                    <input type="hidden" name="book_time" id="final_time">

                    <div class="actions btn-group">
                        <button type="button" class="btn-secondary" onclick="changeStep(3)">Retour</button>
                        <button type="button" class="btn-primary" id="submitBtn"
                                onclick="submitFinalForm()" disabled>
                            Confirmer le rendez-vous
                        </button>
                    </div>
                </section>

            </form>
        </main>
    </div>
</div>

<div id="global-loader"><div class="spinner"></div><p>Finalisation...</p></div>

<script src="https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/js/intlTelInput.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
/* =============================================================
   CONFIGURATION — SLOTS DYNAMIQUES OU FIXES
   ============================================================= */
const useDynamicSlots  = <?= $use_dynamic_slots_js ?>;
const availableSlots   = <?= $available_slots_json ?>;   // depuis available_slots (admin)
const bookedEvents     = <?= $booked_events_json ?>;     // RDV déjà pris

// Créneaux fixes de secours (si pas de table available_slots)
const FIXED_SLOTS = ["09:00","10:00","11:00","14:00","15:00","16:00"];

// Dates disponibles (depuis admin)
const availableDates = [...new Set(
    availableSlots
        .filter(s => s.type === 'available' && s.slot_time)
        .map(s => s.slot_date)
)];

// Jours bloqués par l'admin
const blockedDays = availableSlots
    .filter(s => s.type === 'blocked' && !s.slot_time)
    .map(s => s.slot_date);

const bookedDates = [...new Set(bookedEvents.map(e => e.book_date))];
let calendar;

/* =============================================================
   INTL TEL INPUT
   ============================================================= */
const itiConfig = {
    initialCountry:     "bj",
    preferredCountries: ["bj","fr","ci","sn","tg"],
    separateDialCode:   true,
    utilsScript: "https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/js/utils.js"
};

const inputPro   = document.querySelector("#phone_pro");
const inputPerso = document.querySelector("#phone_perso");
const itiPro     = inputPro   ? window.intlTelInput(inputPro,   itiConfig) : null;
const itiPerso   = inputPerso ? window.intlTelInput(inputPerso, itiConfig) : null;
window.itiPro    = itiPro;
window.itiPerso  = itiPerso;

function handleBeninPrefix(input, itiInstance) {
    if (!input || !itiInstance) return;
    input.addEventListener('input', function () {
        const country = itiInstance.getSelectedCountryData().iso2;
        if (country !== 'bj') return;
        let val = input.value.replace(/\D/g, '');
        if (val.length > 0 && !val.startsWith('01')) val = '01' + val;
        if (val.length > 10) val = val.substring(0, 10);
        input.value = val;
        const field = input.closest('.field');
        if (field) field.style.border = val.length === 10
            ? '1px solid #00e87a' : '1px solid var(--border-color)';
    });
    itiInstance.promise.then(() => {
        input.addEventListener('countrychange', () => {
            input.value = '';
            const field = input.closest('.field');
            if (field) field.style.border = '1px solid var(--border-color)';
        });
    });
}

handleBeninPrefix(inputPro,   itiPro);
handleBeninPrefix(inputPerso, itiPerso);

/* =============================================================
   UTILITAIRES
   ============================================================= */
function showToast(message) {
    Swal.fire({
        toast: true, position: 'top-end', icon: 'error',
        title: message, showConfirmButton: false, timer: 3000,
        background: '#1a1a1a', color: '#fff'
    });
}

/* =============================================================
   GESTION DES ÉTAPES
   ============================================================= */
function changeStep(s) {
    const currentStep = document.querySelector('.step.active');
    const currentNum  = parseInt(currentStep.id.replace('step', ''));

    if (s > currentNum) {
        if      (currentNum === 2) { if (!validateStep2Internal()) return; }
        else if (currentNum === 3) { if (!validateStep3())         return; }
        else                       { if (!validateCurrentStep(currentStep)) return; }
    }

    document.querySelectorAll('.step, .v-step').forEach(el => el.classList.remove('active'));
    document.getElementById('step' + s).classList.add('active');
    document.getElementById('vs'   + s).classList.add('active');
}

function validateCurrentStep(step) {
    let valid = true;
    step.querySelectorAll('input[required], select[required], textarea[required]').forEach(f => {
        if (f.closest('[style*="display: none"]') || f.closest('[style*="display:none"]')) return;
        let fieldValid;
        if (f.type === 'tel') {
            const itiInstance = (f.id === 'phone_pro') ? itiPro : (f.id === 'phone_perso') ? itiPerso : null;
            if (itiInstance) {
                const country = itiInstance.getSelectedCountryData().iso2;
                const digits  = f.value.replace(/\D/g, '');
                fieldValid = country === 'bj'
                    ? (digits.length === 10 && digits.startsWith('01'))
                    : itiInstance.isValidNumber();
            } else { fieldValid = f.value.trim() !== ''; }
        } else { fieldValid = f.value.trim() !== ''; }

        const fieldEl = f.closest('.field');
        if (fieldEl) fieldEl.style.border = fieldValid
            ? '1px solid var(--border-color)' : '1px solid #ff4444';
        if (!fieldValid) valid = false;
    });
    if (!valid) showToast("Veuillez remplir les champs obligatoires.");
    return valid;
}

function validateStep2Internal() {
    const mode    = document.querySelector('input[name="usage"]:checked').value;
    const isPro   = mode === 'professionnelle';
    const itiInst = isPro ? itiPro   : itiPerso;
    const input   = isPro ? inputPro : inputPerso;

    if (isPro) {
        const company = document.getElementById('company_input');
        if (!company.value.trim()) {
            company.closest('.field').style.border = '1px solid #ff4444';
            showToast("Veuillez renseigner le nom de l'entreprise.");
            return false;
        }
        company.closest('.field').style.border = '1px solid var(--border-color)';
    }

    const country = itiInst.getSelectedCountryData().iso2;
    const digits  = input.value.replace(/\D/g, '');
    const isValid = country === 'bj'
        ? (digits.length === 10 && digits.startsWith('01'))
        : itiInst.isValidNumber();

    if (!isValid) {
        input.closest('.field').style.border = '1px solid #ff4444';
        input.focus();
        showToast(country === 'bj'
            ? "Format Bénin : 01XXXXXXXX (10 chiffres)."
            : "Numéro de téléphone invalide.");
        return false;
    }

    input.closest('.field').style.border = '1px solid #00e87a';
    document.getElementById('full_phone').value = itiInst.getNumber();
    return true;
}

function validateStep2() {
    if (validateStep2Internal()) changeStep(3);
}

function validateStep3() {
    const hasService = document.querySelectorAll('input[name="services[]"]:checked').length > 0;
    if (!hasService) { showToast("Sélectionnez au moins un besoin."); return false; }
    return validateCurrentStep(document.getElementById('step3'));
}

function toggleUsage(mode) {
    const isPro         = mode === 'pro';
    const companyInput  = document.getElementById('company_input');
    const companyHidden = document.getElementById('company_hidden');

    document.getElementById('group-pro').style.display   = isPro ? 'grid' : 'none';
    document.getElementById('group-perso').style.display = isPro ? 'none' : 'grid';
    document.getElementById('label-pro').classList.toggle('selected',   isPro);
    document.getElementById('label-perso').classList.toggle('selected', !isPro);

    if (isPro) {
        companyInput.required = true;
        companyInput.value    = '';
        companyHidden.value   = '';
    } else {
        companyInput.required = false;
        companyInput.value    = 'Particulier';
        companyHidden.value   = 'Particulier';
    }
}

function toggleOtherField(checkbox) {
    const group = document.getElementById('other-demand-group');
    const input = document.getElementById('other_need_input');
    group.style.display = checkbox.checked ? 'block' : 'none';
    checkbox.checked
        ? input.setAttribute('required', 'required')
        : input.removeAttribute('required');
}

/* =============================================================
   CALENDRIER — DYNAMIQUE ou FIXE selon disponibilité de la table
   ============================================================= */
function initCalendarStep() {
    changeStep(4);
    if (calendar) return;

    Swal.fire({
        icon: 'info', title: '📅 Information importante',
        html: `<p style="color:#ccc;font-size:0.95rem;line-height:1.6;">
            Seules les <strong style="color:#28a745">dates vertes</strong> sont disponibles.<br>
            Notre équipe traitera votre demande dans les <strong style="color:#ff5e14">48h</strong>.
        </p>`,
        confirmButtonText: "J'ai compris",
        confirmButtonColor: '#ff5e14',
        background: '#1a1a1a', color: '#fff'
    });

    calendar = new FullCalendar.Calendar(document.getElementById('calendar-container'), {
        initialView:   'dayGridMonth',
        locale:        'fr',
        height:        'auto',
        headerToolbar: { left: 'prev', center: 'title', right: 'next' },

        dayCellDidMount: (info) => {
            const d       = info.date.toLocaleDateString('en-CA');
            const today   = new Date(); today.setHours(0,0,0,0);
            const minDate = new Date(today); minDate.setDate(minDate.getDate() + 2);
            const isPast  = info.date < today;
            const isTooSoon = (info.date >= today && info.date < minDate);

            const takenTimes = bookedEvents
                .filter(e => e.book_date === d)
                .map(e => e.book_time.substring(0,5));

            let isOccupied = isPast || isTooSoon;

            if (useDynamicSlots) {
                // Mode dynamique : vérifier si la date a des slots admin libres
                const isBlocked = blockedDays.includes(d);
                const slotsForDay = availableSlots
                    .filter(s => s.slot_date === d && s.type === 'available' && s.slot_time)
                    .map(s => s.slot_time.substring(0,5));
                const allTaken = slotsForDay.length > 0 && slotsForDay.every(t => takenTimes.includes(t));
                const hasNoSlots = !availableDates.includes(d);

                isOccupied = isOccupied || isBlocked || hasNoSlots || allTaken;

                if (!isOccupied) {
                    // Point vert sur les jours libres
                    const dot = document.createElement('div');
                    dot.style.cssText = 'width:6px;height:6px;border-radius:50%;background:#28a745;margin:2px auto 0;';
                    info.el.querySelector('.fc-daygrid-day-top')?.appendChild(dot);
                } else {
                    info.el.classList.add('day-occupied');
                    if (isBlocked) {
                        const icon = document.createElement('div');
                        icon.classList.add('day-full-icon');
                        icon.innerHTML = '🔒';
                        info.el.querySelector('.fc-daygrid-day-top')?.appendChild(icon);
                    }
                }
            } else {
                // Mode fixe : ancienne logique
                const fixedSlots = FIXED_SLOTS;
                const isFull = fixedSlots.every(s => takenTimes.includes(s));
                isOccupied = isOccupied || isFull;

                if (isOccupied) {
                    info.el.classList.add('day-occupied');
                    const icon = document.createElement('div');
                    icon.classList.add('day-full-icon');
                    icon.innerHTML = '🚫';
                    info.el.querySelector('.fc-daygrid-day-top')?.appendChild(icon);
                }
            }
        },

        dateClick: (info) => {
            const d       = info.dateStr;
            const clicked = new Date(d);
            const today   = new Date(); today.setHours(0,0,0,0);
            const minDate = new Date(today); minDate.setDate(minDate.getDate() + 2);

            if (!info.dayEl.classList.contains('day-occupied')) {
                document.querySelectorAll('.fc-daygrid-day').forEach(el => el.classList.remove('selected-day'));
                info.dayEl.classList.add('selected-day');
                document.getElementById('final_date').value = d;
                generateTimeSlots(d);
                document.getElementById('time-slots-wrapper')?.scrollIntoView({ behavior:'smooth', block:'start' });
                return;
            }

            // Message selon la raison du blocage
            if (clicked < minDate && clicked >= today) {
                showToast("Délai minimum de 48h requis pour traiter votre demande.");
            } else if (useDynamicSlots && blockedDays.includes(d)) {
                const bs = availableSlots.find(s => s.slot_date === d && s.type === 'blocked');
                showToast(bs?.label ? `Journée bloquée : ${bs.label}` : "Cette journée n'est pas disponible.");
            } else {
                showToast("Aucun créneau disponible pour cette date.");
            }
        }
    });

    calendar.render();
}

/* =============================================================
   CRÉNEAUX HORAIRES — DYNAMIQUES ou FIXES
   ============================================================= */
function generateTimeSlots(dateStr) {
    const container = document.getElementById('time-slots');
    container.innerHTML = '';

    const takenTimes = bookedEvents
        .filter(e => e.book_date === dateStr)
        .map(e => e.book_time.substring(0,5));

    let available = [];

    if (useDynamicSlots) {
        const adminSlots = availableSlots
            .filter(s => s.slot_date === dateStr && s.type === 'available' && s.slot_time)
            .map(s => s.slot_time.substring(0,5));
        available = adminSlots.filter(t => !takenTimes.includes(t));

        // Afficher le label du jour si défini
        const daySlot = availableSlots.find(s => s.slot_date === dateStr && s.type === 'available' && s.label && !s.slot_time);
        if (daySlot?.label) {
            const tag = document.createElement('div');
            tag.style.cssText = 'font-size:0.78rem;color:#ff9a60;margin-bottom:10px;display:flex;align-items:center;gap:5px;';
            tag.innerHTML = `<i class="bi bi-tag-fill"></i> ${daySlot.label}`;
            container.appendChild(tag);
        }
    } else {
        available = FIXED_SLOTS.filter(t => !takenTimes.includes(t));
    }

    if (!available.length) {
        container.innerHTML = '<p class="empty-msg" style="color:#ff5e14">Aucun créneau disponible.</p>';
        return;
    }

    available.sort().forEach(time => {
        const btn     = document.createElement('div');
        btn.className = 'time-btn';
        btn.innerText = time;
        btn.onclick   = () => {
            document.querySelectorAll('.time-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById('final_time').value   = time;
            document.getElementById('submitBtn').disabled = false;
        };
        container.appendChild(btn);
    });
}

/* =============================================================
   SOUMISSION FINALE
   ============================================================= */
function submitFinalForm() {
    document.getElementById('global-loader').style.display = 'flex';

    const existingHidden = document.querySelector('input[name="full_phone"]');
    if (!existingHidden || !existingHidden.value) {
        const mode    = document.querySelector('input[name="usage"]:checked')?.value;
        const itiInst = (mode === 'professionnelle') ? itiPro : itiPerso;
        if (itiInst) {
            const phoneHidden = document.createElement("input");
            phoneHidden.type  = "hidden";
            phoneHidden.name  = "full_phone";
            phoneHidden.value = itiInst.getNumber();
            document.getElementById('multiStepForm').appendChild(phoneHidden);
        }
    }

    setTimeout(() => document.getElementById('multiStepForm').submit(), 1000);
}
</script>

</body>
</html>