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

    $user_id = $_SESSION['user_id'];
    $username = $_SESSION['username'] ?? 'Client';
    $user_email = $_SESSION['email'] ?? '';

    // Vérification éligibilité
    $check = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE user_id = ? AND is_free = 1");
    $check->execute([$user_id]);
    $has_free = $check->fetchColumn();

    if ($has_free > 0 && !isset($_GET['payment_verified'])) {
        header("Location: pricing.php?msg=limit_reached");
        exit();
    }

    // Extraction des rdv pour le calendrier
    $stmt = $conn->prepare("SELECT book_date, book_time FROM appointments WHERE is_completed = 0");
    $stmt->execute();
    $booked_events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $events_json = json_encode($booked_events);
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

                    <!-- MODE PRO : grille 2 colonnes -->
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

                    <!-- MODE PERSO : téléphone pleine largeur -->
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

                <section class="step" id="step3">
                    <h3 class="step-title">Votre besoin</h3>
                    <div class="grid-inputs">
                        <div class="input-group full-col">
                            <label>Objet de la demande (Un ou plusieurs choix)</label>
                            <div class="services-grid">
                                <?php 
                                $services = [
                                    "Diagnostic stratégique", "Structuration d’entreprise", "Élaboration de plan d'affaires",
                                    "Organisation d’événement professionnel", "Lancement de produit ou de marque",
                                    "Campagne d’influence digitale", "Branding & repositionnement",
                                    "Stratégie marketing & acquisition", "Programme de formation / Bootcamp",
                                    "Autre demande spécifique"
                                ];
                                foreach($services as $key => $service): 
                                    $is_other = ($service == "Autre demande spécifique");
                                ?>
                                <label class="service-card" for="srv-<?= $key; ?>">
                                    <input type="checkbox" name="services[]" value="<?= $service; ?>" id="srv-<?= $key; ?>" <?= $is_other ? 'onchange="toggleOtherField(this)"' : ''; ?>>
                                    <div class="check-content">
                                        <span class="check-box"><i class="bi bi-check-lg"></i></span>
                                        <span class="service-name"><?= $service; ?></span>
                                    </div>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="input-group full-col" id="other-demand-group" style="display: none; animation: fadeInSlide 0.4s ease;">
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

                <section class="step" id="step4">
                    <h3 class="step-title">Planification</h3>

                    <p class="step-hint">
                        <i class="bi bi-info-circle" style="color:#ff5e14;"></i>
                        Choisissez une date <strong>au moins 48h à l'avance</strong> — 
                        votre demande sera traitée dans ce délai.
                    </p>

                    <!-- Calendrier grand format -->
                    <div id="calendar-container"></div>

                    <!-- Créneaux juste en dessous -->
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
   CONFIGURATION INITIALE
   ============================================================= */
const bookedEvents = <?= $events_json; ?>;
const bookedDates  = [...new Set(bookedEvents.map(e => e.book_date))];
let calendar;

/* =============================================================
   INTL TEL INPUT
   ============================================================= */
const itiConfig = {
    initialCountry:     "bj",
    preferredCountries: ["bj", "fr", "ci", "sn", "tg"],
    separateDialCode:   true,
    utilsScript: "https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/js/utils.js"
};

const inputPro   = document.querySelector("#phone_pro");
const inputPerso = document.querySelector("#phone_perso");
const itiPro     = inputPro   ? window.intlTelInput(inputPro,   itiConfig) : null;
const itiPerso   = inputPerso ? window.intlTelInput(inputPerso, itiConfig) : null;

window.itiPro   = itiPro;
window.itiPerso = itiPerso;

/* Préfixe "01" + limite 10 chiffres pour le Bénin */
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
        if (field) {
            field.style.border = val.length === 10
                ? '1px solid #00e87a'
                : '1px solid var(--border-color)';
        }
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
   UTILITAIRES UI
   ============================================================= */
function showToast(message) {
    Swal.fire({
        toast:             true,
        position:          'top-end',
        icon:              'error',
        title:             message,
        showConfirmButton: false,
        timer:             3000,
        background:        '#1a1a1a',
        color:             '#fff'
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

/* =============================================================
   VALIDATION GÉNÉRIQUE
   ============================================================= */
function validateCurrentStep(step) {
    let valid = true;

    step.querySelectorAll('input[required], select[required], textarea[required]').forEach(f => {
        if (f.closest('[style*="display: none"]') ||
            f.closest('[style*="display:none"]')) return;

        let fieldValid;

        if (f.type === 'tel') {
            const itiInstance = (f.id === 'phone_pro')
                ? itiPro : (f.id === 'phone_perso')
                ? itiPerso : null;

            if (itiInstance) {
                const country = itiInstance.getSelectedCountryData().iso2;
                const digits  = f.value.replace(/\D/g, '');
                fieldValid = country === 'bj'
                    ? (digits.length === 10 && digits.startsWith('01'))
                    : itiInstance.isValidNumber();
            } else {
                fieldValid = f.value.trim() !== '';
            }
        } else {
            fieldValid = f.value.trim() !== '';
        }

        const fieldEl = f.closest('.field');
        if (fieldEl) {
            fieldEl.style.border = fieldValid
                ? '1px solid var(--border-color)'
                : '1px solid #ff4444';
        }
        if (!fieldValid) valid = false;
    });

    if (!valid) showToast("Veuillez remplir les champs obligatoires.");
    return valid;
}

/* =============================================================
   VALIDATION STEP 2 — interne
   ============================================================= */
function validateStep2Internal() {
    const mode    = document.querySelector('input[name="usage"]:checked').value;
    const isPro   = mode === 'professionnelle';
    const itiInst = isPro ? itiPro   : itiPerso;
    const input   = isPro ? inputPro : inputPerso;

    // Vérifie entreprise en mode pro
    if (isPro) {
        const company = document.getElementById('company_input');
        if (!company.value.trim()) {
            company.closest('.field').style.border = '1px solid #ff4444';
            showToast("Veuillez renseigner le nom de l'entreprise.");
            return false;
        }
        company.closest('.field').style.border = '1px solid var(--border-color)';
    }

    // Vérifie le numéro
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
            : "Numéro de téléphone invalide."
        );
        return false;
    }

    input.closest('.field').style.border = '1px solid #00e87a';
    document.getElementById('full_phone').value = itiInst.getNumber();
    return true;
}

/* =============================================================
   VALIDATION STEP 2 — publique (bouton)
   ============================================================= */
function validateStep2() {
    if (validateStep2Internal()) changeStep(3);
}

/* =============================================================
   VALIDATION STEP 3
   ============================================================= */
function validateStep3() {
    const hasService = document.querySelectorAll('input[name="services[]"]:checked').length > 0;
    if (!hasService) {
        showToast("Sélectionnez au moins un besoin.");
        return false;
    }
    return validateCurrentStep(document.getElementById('step3'));
}

/* =============================================================
   TOGGLE PRO / PERSO
   ============================================================= */
function toggleUsage(mode) {
    const isPro         = mode === 'pro';
    const companyInput  = document.getElementById('company_input');
    const companyHidden = document.getElementById('company_hidden');

    document.getElementById('group-pro').style.display    = isPro ? 'grid' : 'none';
    document.getElementById('group-perso').style.display  = isPro ? 'none' : 'grid';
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
   CALENDRIER
   ============================================================= */
function initCalendarStep() {
    changeStep(4);
    if (calendar) return;

    // Message d'info 48h
    Swal.fire({
        icon:              'info',
        title:             '📅 Information importante',
        html:              `
            <p style="color:#ccc; font-size:0.95rem; line-height:1.6;">
                Veuillez choisir une date <strong style="color:#ff5e14">au moins 48h à l'avance</strong>
                afin que notre équipe puisse traiter et confirmer votre demande dans les meilleurs délais.
            </p>`,
        confirmButtonText: 'J\'ai compris',
        confirmButtonColor: '#ff5e14',
        background:        '#1a1a1a',
        color:             '#fff',
    });

    calendar = new FullCalendar.Calendar(document.getElementById('calendar-container'), {
        initialView:   'dayGridMonth',
        locale:        'fr',
        height:        'auto',
        headerToolbar: { left: 'prev', center: 'title', right: 'next' },

        dayCellDidMount: (info) => {
            const d      = info.date.toLocaleDateString('en-CA');
            const today  = new Date();
            today.setHours(0, 0, 0, 0);

            const minDate = new Date(today);
            minDate.setDate(minDate.getDate() + 2);

            const isPast    = info.date < today;
            const isTooSoon = info.date >= today && info.date < minDate;

            // Vérifie si TOUTES les heures de la journée sont prises
            const slots       = ["09:00", "10:00", "11:00", "14:00", "15:00", "16:00"];
            const takenOnDay  = bookedEvents
                .filter(e => e.book_date === d)
                .map(e => e.book_time.substring(0, 5));
            const isFull = slots.every(s => takenOnDay.includes(s));

            if (isPast || isTooSoon || isFull) {
                info.el.classList.add('day-occupied');

                // Icône 🚫 sur les jours complets ET trop proches
                if (isFull || isTooSoon || isPast) {
                    const icon = document.createElement('div');
                    icon.classList.add('day-full-icon');
                    icon.innerHTML = '🚫';
                    info.el.querySelector('.fc-daygrid-day-top')?.appendChild(icon);
                }
            }
        },

        dateClick: (info) => {
            if (!info.dayEl.classList.contains('day-occupied')) {
                document.querySelectorAll('.fc-daygrid-day').forEach(el => el.classList.remove('selected-day'));
                info.dayEl.classList.add('selected-day');
                document.getElementById('final_date').value = info.dateStr;
                generateTimeSlots(info.dateStr);

                // Scroll automatique vers les créneaux
                document.getElementById('time-slots-wrapper')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return;
            }

            // Message adapté selon la raison
            const clicked = new Date(info.dateStr);
            const minDate = new Date();
            minDate.setHours(0, 0, 0, 0);
            minDate.setDate(minDate.getDate() + 2);

            const slots      = ["09:00", "10:00", "11:00", "14:00", "15:00", "16:00"];
            const takenOnDay = bookedEvents
                .filter(e => e.book_date === info.dateStr)
                .map(e => e.book_time.substring(0, 5));
            const isFull = slots.every(s => takenOnDay.includes(s));

            if (isFull) {
                showToast("Journée complète — toutes les heures sont prises.");
            } else if (clicked < minDate) {
                showToast("Délai minimum de 48h requis pour traiter votre demande.");
            }
        }
    });

    calendar.render();
}

/* =============================================================
   CRÉNEAUX HORAIRES
   ============================================================= */
function generateTimeSlots(dateStr) {
    const container = document.getElementById('time-slots');
    container.innerHTML = '';

    const slots     = ["09:00", "10:00", "11:00", "14:00", "15:00", "16:00"];
    const taken     = bookedEvents
        .filter(e => e.book_date === dateStr)
        .map(e => e.book_time.substring(0, 5));
    const available = slots.filter(s => !taken.includes(s));

    if (available.length === 0) {
        container.innerHTML = '<p class="empty-msg" style="color:#ff5e14">Journée complète.</p>';
        return;
    }

    available.forEach(time => {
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