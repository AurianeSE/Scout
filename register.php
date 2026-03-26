<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NS GROUP - Inscription</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style-login.css">

    <style>
    /* ═══════════════════════════════════════════
       PHONE INPUT — INDICATIF PAYS
    ═══════════════════════════════════════════ */

    /* Wrapper global — pas de changement visuel sur .field */
    .phone-wrap {
        position: relative;
    }

    /* Le .field existant : on ajuste juste le padding-left pour laisser la place à l'indicatif */
    .phone-wrap .field {
        padding: 0;
        overflow: visible;
    }
    .phone-wrap .field input {
        padding: 14px 14px 14px 106px;
        width: 100%;
        box-sizing: border-box;
        background: transparent;
        border: none;
        outline: none;
        color: #e0e0e0;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: .88rem;
    }

    /* Bouton indicatif — flotte à gauche dans le .field */
    .phone-dial-btn {
        position: absolute;
        left: 0; top: 0; bottom: 0;
        display: flex;
        align-items: center;
        gap: 5px;
        padding: 0 10px 0 14px;
        border-right: 1px solid rgba(255,255,255,0.08);
        border-radius: 12px 0 0 12px;
        cursor: pointer;
        user-select: none;
        z-index: 3;
        min-width: 92px;
        justify-content: space-between;
        transition: background .2s;
        background: rgba(255,255,255,0.03);
    }
    .phone-dial-btn:hover {
        background: rgba(255,94,20,0.08);
        border-right-color: rgba(255,94,20,0.25);
    }
    .phone-dial-btn .pd-flag  { font-size: 1.1rem; line-height: 1; }
    .phone-dial-btn .pd-code  { font-size: .75rem; font-weight: 700; color: #bbb; white-space: nowrap; }
    .phone-dial-btn .pd-caret { font-size: .58rem; color: #555; transition: transform .2s; }
    .phone-dial-btn.open .pd-caret { transform: rotate(180deg); }

    /* Dropdown pays */
    .phone-dd {
        position: absolute;
        top: calc(100% + 6px);
        left: 0; right: 0;
        background: #181818;
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 14px;
        box-shadow: 0 20px 50px rgba(0,0,0,0.75);
        z-index: 9999;
        overflow: hidden;
        opacity: 0;
        visibility: hidden;
        transform: translateY(-8px) scale(.97);
        transition: all .2s cubic-bezier(.34,1.2,.64,1);
        max-height: 260px;
        display: flex;
        flex-direction: column;
    }
    .phone-dd.open {
        opacity: 1;
        visibility: visible;
        transform: translateY(0) scale(1);
    }

    /* Barre de recherche */
    .phone-dd-search {
        padding: 9px 10px;
        border-bottom: 1px solid rgba(255,255,255,0.06);
        flex-shrink: 0;
        position: relative;
    }
    .phone-dd-search i {
        position: absolute;
        left: 20px; top: 50%;
        transform: translateY(-50%);
        color: #444; font-size: .75rem;
        pointer-events: none;
    }
    .phone-dd-search input {
        width: 100%;
        background: rgba(255,255,255,0.04);
        border: 1px solid rgba(255,255,255,0.07);
        border-radius: 8px;
        padding: 6px 10px 6px 26px;
        color: #ddd;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: .79rem;
        outline: none;
        box-sizing: border-box;
        transition: border-color .2s;
    }
    .phone-dd-search input:focus    { border-color: rgba(255,94,20,.4); }
    .phone-dd-search input::placeholder { color: #3a3a3a; }

    /* Liste */
    .phone-dd-list { overflow-y: auto; flex: 1; }
    .phone-dd-list::-webkit-scrollbar       { width: 4px; }
    .phone-dd-list::-webkit-scrollbar-track { background: transparent; }
    .phone-dd-list::-webkit-scrollbar-thumb { background: #2a2a2a; border-radius: 4px; }

    .phone-dd-item {
        display: flex; align-items: center; gap: 10px;
        padding: 8px 14px;
        cursor: pointer; font-size: .8rem;
        transition: background .13s;
    }
    .phone-dd-item:hover            { background: rgba(255,94,20,.06); }
    .phone-dd-item.is-selected      { background: rgba(255,94,20,.1); }
    .phone-dd-item.is-benin .c-name { color: #fff; font-weight: 700; }
    .phone-dd-item .c-flag          { font-size: 1rem; width: 22px; flex-shrink: 0; text-align: center; }
    .phone-dd-item .c-name          { flex: 1; color: #bbb; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .phone-dd-item .c-dial          { color: #555; font-size: .73rem; font-weight: 700; flex-shrink: 0; }

    /* Hint de validation live */
    .phone-hint {
        display: flex; align-items: center; gap: 5px;
        font-size: .69rem; margin-top: 5px;
        min-height: 16px; padding: 0 2px;
        transition: color .2s;
    }
    .phone-hint i       { font-size: .65rem; flex-shrink: 0; }
    .hint-neutral       { color: #383838; }
    .hint-valid         { color: #28a745; }
    .hint-invalid       { color: #dc3545; }
    .hint-warn          { color: #ffc107; }

    /* Badge Bénin dans le hint */
    .bj-badge {
        display: inline-flex; align-items: center; gap: 3px;
        background: rgba(255,193,7,0.08);
        border: 1px solid rgba(255,193,7,0.2);
        border-radius: 4px;
        padding: 1px 5px;
        font-size: .62rem; font-weight: 700;
        color: #ffc107;
    }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">

            <!-- Logo -->
            <div class="brand-section">
                <div class="logo-img-wrapper">
                    <a href="index.php">
                        <img src="assets/img/logo_nsgroup.png" alt="NS GROUP" class="login-logo">
                    </a>
                </div>
                <p>Rejoignez l'excellence stratégique</p>
            </div>

            <!-- Alertes -->
            <?php if (isset($_GET['error'])): ?>
                <div class="alert-chic error">
                    <i class="bi bi-exclamation-circle"></i>
                    <span>
                        <?php
                        if($_GET['error'] == 'empty') echo "Tous les champs sont requis.";
                        elseif($_GET['error'] == 'exists') echo "Cet email est déjà utilisé.";
                        else echo "Une erreur est survenue.";
                        ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['success']) && $_GET['success'] == 'consultant'): ?>
                <div class="alert-chic success">
                    <i class="bi bi-check-circle"></i>
                    <span>Votre demande a été transmise à l'administration. Nous reviendrons vers vous rapidement.</span>
                </div>
            <?php endif; ?>

            <!-- Formulaire inscription client -->
            <form action="backup/register.php" method="POST">

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="input-group">
                        <label>Nom</label>
                        <div class="field">
                            <i class="bi bi-person-fill"></i>
                            <input type="text" name="last_name" placeholder="Dupont" required>
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Prénom</label>
                        <div class="field">
                            <i class="bi bi-person"></i>
                            <input type="text" name="first_name" placeholder="Jean" required>
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <label>Email Professionnel</label>
                    <div class="field">
                        <i class="bi bi-envelope"></i>
                        <input type="email" name="email" placeholder="nom@nsgroup.com" required>
                    </div>
                </div>

                <div class="input-group">
                    <label>Mot de passe</label>
                    <div class="field">
                        <i class="bi bi-lock"></i>
                        <input type="password" name="password" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit">Créer mon compte</button>
            </form>

            <!-- Séparateur -->
            <div style="display:flex; align-items:center; gap:14px; margin:28px 0; color:#a0a0a0; font-size:11px; letter-spacing:2px; text-transform:uppercase;">
                <div style="flex:1; height:1px; background:rgba(255,255,255,0.08);"></div>
                Vous êtes un professionnel ?
                <div style="flex:1; height:1px; background:rgba(255,255,255,0.08);"></div>
            </div>

            <!-- Bannière Consultant -->
            <div onclick="openConsultantModal()"
                style="background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.1); border-radius:14px; padding:20px 22px; display:flex; align-items:center; justify-content:space-between; gap:16px; cursor:pointer; transition:all 0.3s cubic-bezier(0.4,0,0.2,1);"
                onmouseover="this.style.borderColor='#ff5e14'; this.style.background='rgba(255,94,20,0.04)';"
                onmouseout="this.style.borderColor='rgba(255,255,255,0.1)'; this.style.background='rgba(255,255,255,0.03)';">
                <div>
                    <div style="font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#ff5e14; margin-bottom:4px;">Opportunité</div>
                    <div style="font-size:16px; font-weight:700; color:#fff; margin-bottom:4px;">Rejoignez-nous en tant que Consultant</div>
                    <div style="font-size:12px; color:#a0a0a0;">Experts, consultants, managers — soumettez votre candidature.</div>
                </div>
                <div style="width:42px; height:42px; border-radius:50%; background:rgba(255,94,20,0.1); border:1px solid rgba(255,94,20,0.2); display:flex; align-items:center; justify-content:center; color:#ff5e14; font-size:18px; flex-shrink:0;">
                    <i class="bi bi-briefcase"></i>
                </div>
            </div>

            <div class="footer-links" style="margin-top:28px;">
                <span>Déjà un compte ? <a href="login.php">Se connecter</a></span>
            </div>

        </div>
    </div>

    <!-- ═══════════════════════════════════════
         MODAL CONSULTANT
    ═══════════════════════════════════════ -->
    <div id="consultantModal"
        style="position:fixed; inset:0; background:rgba(0,0,0,0.75); backdrop-filter:blur(6px); display:flex; align-items:center; justify-content:center; z-index:1000; padding:20px; opacity:0; pointer-events:none; transition:opacity 0.3s ease;">
        <div style="background:#1a1a1a; border:1px solid rgba(255,255,255,0.08); border-radius:20px; padding:40px 36px; width:100%; max-width:520px; max-height:90vh; overflow-y:auto; position:relative; transform:scale(0.95) translateY(16px); transition:transform 0.3s ease;" id="modalBox">

            <div style="position:absolute; top:0; left:0; right:0; height:2px; background:linear-gradient(90deg,transparent,#ff5e14,transparent); border-radius:20px 20px 0 0;"></div>

            <button onclick="closeConsultantModal()" style="position:absolute; top:16px; right:18px; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:8px; color:#a0a0a0; cursor:pointer; width:32px; height:32px; display:flex; align-items:center; justify-content:center; font-size:16px; padding:0;">
                <i class="bi bi-x"></i>
            </button>

            <div style="display:inline-flex; align-items:center; gap:6px; background:rgba(255,94,20,0.1); border:1px solid rgba(255,94,20,0.2); border-radius:20px; padding:4px 14px; font-size:11px; color:#ff8a5e; letter-spacing:1px; text-transform:uppercase; margin-bottom:14px;">
                <i class="bi bi-send"></i> Demande de collaboration
            </div>

            <div style="font-size:22px; font-weight:800; color:#fff; margin-bottom:6px;">Devenir Consultant NS GROUP</div>
            <div style="font-size:13px; color:#a0a0a0; line-height:1.6; margin-bottom:22px;">Remplissez ce formulaire pour soumettre votre candidature. Notre équipe examinera votre profil et vous contactera dans les meilleurs délais.</div>

            <div style="display:flex; align-items:flex-start; gap:10px; background:rgba(255,94,20,0.06); border:1px solid rgba(255,94,20,0.15); border-radius:12px; padding:12px 14px; font-size:12px; color:#ffb38a; line-height:1.5; margin-bottom:22px;">
                <i class="bi bi-info-circle-fill" style="color:#ff5e14; margin-top:1px; flex-shrink:0;"></i>
                <span>Votre demande sera examinée par un super-administrateur. Vous recevrez une réponse par email sous 48–72h ouvrées.</span>
            </div>

            <form action="backup/consultant_request.php" method="POST" id="consultantForm" onsubmit="return validatePhoneOnSubmit()">

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="input-group">
                        <label>Nom</label>
                        <div class="field">
                            <i class="bi bi-person-fill"></i>
                            <input type="text" name="last_name" placeholder="Dupont" required>
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Prénom</label>
                        <div class="field">
                            <i class="bi bi-person"></i>
                            <input type="text" name="first_name" placeholder="Jean" required>
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <label>Email Professionnel</label>
                    <div class="field">
                        <i class="bi bi-envelope"></i>
                        <input type="email" name="email" placeholder="jean.dupont@email.com" required>
                    </div>
                </div>

                <!-- ══════════════════════════════════════
                     CHAMP TÉLÉPHONE AVEC INDICATIF PAYS
                ══════════════════════════════════════ -->
                <div class="input-group">
                    <label>Téléphone</label>

                    <div class="phone-wrap">

                        <!-- Bouton indicatif -->
                        <div class="phone-dial-btn" id="phoneBtn" onclick="toggleDD(event)">
                            <span class="pd-flag" id="pdFlag">🇧🇯</span>
                            <span class="pd-code" id="pdCode">+229</span>
                            <i class="bi bi-chevron-down pd-caret" id="pdCaret"></i>
                        </div>

                        <!-- Input numéro (dans un .field pour hériter du style existant) -->
                        <div class="field">
                            <input
                                type="tel"
                                id="phoneInput"
                                placeholder="01 23 45 67 89"
                                autocomplete="off"
                                oninput="onPhoneInput(this)"
                            >
                        </div>

                        <!-- Valeur complète envoyée au backend -->
                        <input type="hidden" name="phone" id="phoneHidden">

                        <!-- Dropdown -->
                        <div class="phone-dd" id="phoneDD">
                            <div class="phone-dd-search">
                                <i class="bi bi-search"></i>
                                <input type="text" id="ddSearch" placeholder="Rechercher…"
                                       oninput="filterDD(this.value)"
                                       onclick="event.stopPropagation()">
                            </div>
                            <div class="phone-dd-list" id="ddList"></div>
                        </div>
                    </div>

                    <!-- Message de validation temps réel -->
                    <div class="phone-hint hint-neutral" id="phoneHint">
                        <i class="bi bi-info-circle" id="hintIcon"></i>
                        <span id="hintMsg">Sélectionnez votre pays puis entrez votre numéro</span>
                    </div>
                </div>
                <!-- ══ FIN TÉLÉPHONE ══ -->

                <div class="input-group">
                    <label>Domaine d'expertise</label>
                    <div class="field">
                        <i class="bi bi-briefcase"></i>
                        <select name="expertise" required style="background:transparent; border:none; color:white; width:100%; padding:14px 12px; outline:none; appearance:none;">
                            <option value="" disabled selected style="background:#1a1a1a;">Sélectionnez un domaine</option>
                            <option value="strategie" style="background:#1a1a1a;">Stratégie d'entreprise</option>
                            <option value="finance" style="background:#1a1a1a;">Finance & Investissement</option>
                            <option value="digital" style="background:#1a1a1a;">Transformation Digitale</option>
                            <option value="rh" style="background:#1a1a1a;">Ressources Humaines</option>
                            <option value="marketing" style="background:#1a1a1a;">Marketing & Communication</option>
                            <option value="juridique" style="background:#1a1a1a;">Juridique & Conformité</option>
                            <option value="autre" style="background:#1a1a1a;">Autre</option>
                        </select>
                    </div>
                </div>

                <div class="input-group">
                    <label>Années d'expérience</label>
                    <div class="field">
                        <i class="bi bi-calendar3"></i>
                        <select name="experience" required style="background:transparent; border:none; color:white; width:100%; padding:14px 12px; outline:none; appearance:none;">
                            <option value="" disabled selected style="background:#1a1a1a;">Sélectionnez</option>
                            <option value="1-3" style="background:#1a1a1a;">1 – 3 ans</option>
                            <option value="3-5" style="background:#1a1a1a;">3 – 5 ans</option>
                            <option value="5-10" style="background:#1a1a1a;">5 – 10 ans</option>
                            <option value="10+" style="background:#1a1a1a;">10 ans et plus</option>
                        </select>
                    </div>
                </div>

                <div class="input-group">
                    <label>Message de présentation</label>
                    <div class="field" style="align-items:flex-start; padding-top:14px;">
                        <i class="bi bi-chat-text" style="margin-top:2px;"></i>
                        <textarea name="message" placeholder="Décrivez brièvement votre profil, vos expertises et vos motivations à rejoindre NS GROUP..." required></textarea>
                    </div>
                </div>

                <button type="submit" style="background:linear-gradient(135deg,#e04a00,#ff5e14);">
                    <i class="bi bi-send"></i> &nbsp;Envoyer ma candidature
                </button>
            </form>
        </div>
    </div>

    <!-- ═══════════════════════════════════════
         SCRIPTS
    ═══════════════════════════════════════ -->
    <script>
    /* ── Modal ── */
    setTimeout(() => {
        const a = document.querySelector('.alert-chic');
        if (a) { a.style.opacity = '0'; setTimeout(() => a.remove(), 600); }
    }, 5000);

    function openConsultantModal() {
        const o = document.getElementById('consultantModal');
        const b = document.getElementById('modalBox');
        o.style.opacity = '1'; o.style.pointerEvents = 'all';
        b.style.transform = 'scale(1) translateY(0)';
        document.body.style.overflow = 'hidden';
    }
    function closeConsultantModal() {
        const o = document.getElementById('consultantModal');
        const b = document.getElementById('modalBox');
        o.style.opacity = '0'; o.style.pointerEvents = 'none';
        b.style.transform = 'scale(0.95) translateY(16px)';
        document.body.style.overflow = '';
    }
    document.getElementById('consultantModal').addEventListener('click', function(e) {
        if (e.target === this) closeConsultantModal();
    });

    /* ══════════════════════════════════════════
       PHONE INPUT LOGIC
    ══════════════════════════════════════════ */

    /*  Pays disponibles — Bénin toujours en premier (défaut)
        prefix : chiffres obligatoires en début (Bénin = '01')
        max    : nombre total de chiffres attendu
        mask   : '#' = chiffre, autres = séparateurs visuels         */
    const COUNTRIES = [
        { code:'BJ', flag:'🇧🇯', name:'Bénin',               dial:'+229', max:10, prefix:'01', mask:'## ## ## ## ##' },
        { code:'SN', flag:'🇸🇳', name:'Sénégal',             dial:'+221', max:9,              mask:'## ### ## ##'   },
        { code:'CI', flag:'🇨🇮', name:"Côte d'Ivoire",       dial:'+225', max:10,             mask:'## ## ## ## ##' },
        { code:'TG', flag:'🇹🇬', name:'Togo',                dial:'+228', max:8,              mask:'## ## ## ##'    },
        { code:'GH', flag:'🇬🇭', name:'Ghana',               dial:'+233', max:9,              mask:'## ### ####'    },
        { code:'NG', flag:'🇳🇬', name:'Nigeria',             dial:'+234', max:10,             mask:'### ### ####'   },
        { code:'ML', flag:'🇲🇱', name:'Mali',                dial:'+223', max:8,              mask:'## ## ## ##'    },
        { code:'BF', flag:'🇧🇫', name:'Burkina Faso',        dial:'+226', max:8,              mask:'## ## ## ##'    },
        { code:'NE', flag:'🇳🇪', name:'Niger',               dial:'+227', max:8,              mask:'## ## ## ##'    },
        { code:'GN', flag:'🇬🇳', name:'Guinée',              dial:'+224', max:9,              mask:'### ## ## ##'   },
        { code:'CM', flag:'🇨🇲', name:'Cameroun',            dial:'+237', max:9,              mask:'# ## ## ## ##'  },
        { code:'CD', flag:'🇨🇩', name:'Congo (RDC)',          dial:'+243', max:9,              mask:'### ### ###'    },
        { code:'GA', flag:'🇬🇦', name:'Gabon',               dial:'+241', max:8,              mask:'## ## ## ##'    },
        { code:'MA', flag:'🇲🇦', name:'Maroc',               dial:'+212', max:9,              mask:'## ## ## ## ##' },
        { code:'DZ', flag:'🇩🇿', name:'Algérie',             dial:'+213', max:9,              mask:'### ## ## ##'   },
        { code:'TN', flag:'🇹🇳', name:'Tunisie',             dial:'+216', max:8,              mask:'## ### ###'     },
        { code:'FR', flag:'🇫🇷', name:'France',              dial:'+33',  max:9,              mask:'# ## ## ## ##'  },
        { code:'BE', flag:'🇧🇪', name:'Belgique',            dial:'+32',  max:9,              mask:'### ## ## ##'   },
        { code:'CH', flag:'🇨🇭', name:'Suisse',              dial:'+41',  max:9,              mask:'## ### ## ##'   },
        { code:'DE', flag:'🇩🇪', name:'Allemagne',           dial:'+49',  max:11,             mask:'### ########'   },
        { code:'GB', flag:'🇬🇧', name:'Royaume-Uni',         dial:'+44',  max:10,             mask:'#### ######'    },
        { code:'US', flag:'🇺🇸', name:'États-Unis',          dial:'+1',   max:10,             mask:'(###) ###-####' },
        { code:'CA', flag:'🇨🇦', name:'Canada',              dial:'+1',   max:10,             mask:'(###) ###-####' },
    ];

    let sel       = COUNTRIES[0]; // Bénin par défaut
    let ddOpen    = false;

    /* ── Init ── */
    document.addEventListener('DOMContentLoaded', () => {
        renderList(COUNTRIES);
        setHint('neutral', 'Entrez votre numéro (ex\u00a0: 01\u00a023\u00a045\u00a067\u00a089)', 'bi-info-circle');
    });

    /* ── Toggle dropdown ── */
    function toggleDD(e) {
        e.stopPropagation();
        ddOpen = !ddOpen;
        document.getElementById('phoneDD').classList.toggle('open', ddOpen);
        document.getElementById('phoneBtn').classList.toggle('open', ddOpen);
        if (ddOpen) {
            setTimeout(() => document.getElementById('ddSearch').focus(), 30);
        } else {
            resetSearch();
        }
    }

    /* Clic en dehors → fermer */
    document.addEventListener('click', (e) => {
        if (!document.querySelector('.phone-wrap').contains(e.target) && ddOpen) {
            ddOpen = false;
            document.getElementById('phoneDD').classList.remove('open');
            document.getElementById('phoneBtn').classList.remove('open');
            resetSearch();
        }
    });

    function resetSearch() {
        document.getElementById('ddSearch').value = '';
        renderList(COUNTRIES);
    }

    /* ── Sélection d'un pays ── */
    function pickCountry(code) {
        sel = COUNTRIES.find(c => c.code === code);

        /* Mettre à jour l'indicatif affiché */
        document.getElementById('pdFlag').textContent = sel.flag;
        document.getElementById('pdCode').textContent = sel.dial;

        /* Fermer dropdown */
        ddOpen = false;
        document.getElementById('phoneDD').classList.remove('open');
        document.getElementById('phoneBtn').classList.remove('open');
        resetSearch();

        /* Reset input */
        const inp = document.getElementById('phoneInput');
        inp.value = '';
        document.getElementById('phoneHidden').value = '';
        inp.focus();

        /* Placeholder adapté */
        if (sel.code === 'BJ') {
            inp.placeholder = '01 23 45 67 89';
            setHint('warn',
                '🇧🇯 Bénin\u00a0: 10 chiffres commençant par 01',
                'bi-exclamation-triangle-fill');
        } else {
            inp.placeholder = sel.mask ? sel.mask.replace(/#/g, '0') : 'Numéro local';
            setHint('neutral',
                sel.name + ' (' + sel.dial + ')',
                'bi-info-circle');
        }
    }

    /* ── Rendu liste ── */
    function renderList(list) {
        const c = document.getElementById('ddList');
        if (!list.length) {
            c.innerHTML = '<div style="padding:16px;text-align:center;color:#444;font-size:.78rem;">Aucun pays trouvé</div>';
            return;
        }
        c.innerHTML = list.map(p => `
            <div class="phone-dd-item ${p.code==='BJ'?'is-benin':''} ${sel.code===p.code?'is-selected':''}"
                 onclick="pickCountry('${p.code}')">
                <span class="c-flag">${p.flag}</span>
                <span class="c-name">${p.name}</span>
                <span class="c-dial">${p.dial}</span>
            </div>`).join('');
    }

    /* ── Recherche ── */
    function filterDD(q) {
        q = q.toLowerCase().trim();
        renderList(!q ? COUNTRIES : COUNTRIES.filter(p =>
            p.name.toLowerCase().includes(q) ||
            p.dial.includes(q) ||
            p.code.toLowerCase().includes(q)
        ));
    }

    /* ── Saisie numéro ── */
    function onPhoneInput(inp) {
        /* 1. Extraire uniquement les chiffres */
        let digits = inp.value.replace(/\D/g, '');

        /* 2. Limiter au max du pays */
        if (digits.length > sel.max) digits = digits.slice(0, sel.max);

        /* 3. Formater avec le masque */
        inp.value = applyMask(digits, sel.mask);

        /* 4. Mettre à jour champ caché */
        document.getElementById('phoneHidden').value =
            digits.length ? sel.dial + digits : '';

        /* 5. Valider */
        validatePhone(digits);
    }

    /* ── Masque visuel ── */
    function applyMask(digits, mask) {
        if (!mask) return digits;
        let out = '', d = 0;
        for (let i = 0; i < mask.length && d < digits.length; i++) {
            if (mask[i] === '#') { out += digits[d++]; }
            else if (d < digits.length) { out += mask[i]; }
        }
        return out;
    }

    /* ── Validation live ── */
    function validatePhone(digits) {
        if (!digits) {
            setHint('neutral', 'Entrez votre numéro local (sans indicatif)', 'bi-info-circle');
            return true;
        }

        /* ══ BÉNIN — règles ARCEP 2024 ══
           ✅  10 chiffres exactement
           ✅  Commence impérativement par 01
           ❌  Anciens numéros 8 chiffres → refusés                    */
        if (sel.code === 'BJ') {
            if (digits.length >= 2 && !digits.startsWith('01')) {
                setHint('invalid',
                    'Format invalide — le numéro béninois doit commencer par 01',
                    'bi-x-circle-fill');
                return false;
            }
            if (digits.length < 2) {
                setHint('warn', '🇧🇯 Commencez par taper 01…', 'bi-exclamation-triangle-fill');
                return false;
            }
            if (digits.length < 10) {
                const r = 10 - digits.length;
                setHint('warn',
                    `Encore ${r} chiffre${r > 1 ? 's' : ''} (10 requis pour le Bénin)`,
                    'bi-exclamation-triangle-fill');
                return false;
            }
            /* ✅ Valide */
            const fmt = digits.replace(/(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})/, '$1 $2 $3 $4 $5');
            setHint('valid',
                `✓ +229 ${fmt} — Numéro béninois valide`,
                'bi-check-circle-fill');
            return true;
        }

        /* ══ Autres pays — validation générique ══ */
        if (digits.length < 7) {
            setHint('warn', `Numéro incomplet`, 'bi-exclamation-triangle-fill');
            return false;
        }
        if (digits.length > sel.max) {
            setHint('invalid', `Numéro trop long (max ${sel.max} chiffres)`, 'bi-x-circle-fill');
            return false;
        }
        setHint('valid',
            `✓ ${sel.dial} ${document.getElementById('phoneInput').value}`,
            'bi-check-circle-fill');
        return true;
    }

    /* ── Mise à jour hint ── */
    function setHint(type, msg, iconCls) {
        const wrap = document.getElementById('phoneHint');
        const icon = document.getElementById('hintIcon');
        const text = document.getElementById('hintMsg');
        wrap.className = `phone-hint hint-${type}`;
        icon.className = `bi ${iconCls}`;
        text.textContent = msg;
    }

    /* ── Validation avant envoi du formulaire ── */
    function validatePhoneOnSubmit() {
        const digits = document.getElementById('phoneInput').value.replace(/\D/g, '');

        /* Champ optionnel : OK si vide */
        if (!digits) {
            document.getElementById('phoneHidden').value = '';
            return true;
        }

        if (sel.code === 'BJ') {
            if (!digits.startsWith('01') || digits.length !== 10) {
                setHint('invalid',
                    'Numéro béninois invalide — 10 chiffres commençant par 01 requis (ex\u00a0: 01 23 45 67 89)',
                    'bi-x-circle-fill');
                /* Scroller vers le champ */
                document.getElementById('phoneInput').scrollIntoView({ behavior:'smooth', block:'center' });
                document.getElementById('phoneInput').focus();
                return false;  /* Bloque la soumission */
            }
        } else {
            if (digits.length < 7 || digits.length > sel.max) {
                setHint('invalid',
                    `Numéro invalide pour ${sel.name} (${sel.max} chiffres attendus)`,
                    'bi-x-circle-fill');
                document.getElementById('phoneInput').focus();
                return false;
            }
        }

        /* Mettre à jour le champ caché final */
        document.getElementById('phoneHidden').value =
            sel.dial + document.getElementById('phoneInput').value;
        return true;
    }
    </script>
</body>
</html>