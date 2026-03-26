<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NS GROUP — Formules de Consultation</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style-login.css">
    <style>
        :root {
            --orange: #ff5e14;
            --orange-glow: rgba(255, 94, 20, 0.15);
            --dark: #0d0d0d;
            --card-bg: rgba(255,255,255,0.03);
            --border: rgba(255,255,255,0.08);
            --text-muted: #888;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: var(--dark);
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: white;
            min-height: 100vh;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(255,94,20,0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,94,20,0.04) 1px, transparent 1px);
            background-size: 60px 60px;
            pointer-events: none;
            z-index: 0;
        }

        body::after {
            content: '';
            position: fixed;
            top: -200px; left: 50%;
            transform: translateX(-50%);
            width: 800px; height: 400px;
            background: radial-gradient(ellipse, rgba(255,94,20,0.12) 0%, transparent 70%);
            pointer-events: none;
            z-index: 0;
        }

        .page-wrapper {
            position: relative;
            z-index: 1;
            max-width: 1300px;
            margin: 0 auto;
            padding: 60px 24px 100px;
        }

        .page-header { text-align: center; margin-bottom: 60px; }

        .logo-wrap {
            display: flex; align-items: center; justify-content: center;
            gap: 14px; margin-bottom: 32px;
        }
        .logo-wrap img { height: 40px; }

        .badge-label {
            display: inline-flex; align-items: center; gap: 6px;
            background: var(--orange-glow);
            border: 1px solid rgba(255,94,20,0.3);
            color: var(--orange);
            padding: 6px 16px; border-radius: 50px;
            font-size: 11px; font-weight: 700;
            letter-spacing: 2px; text-transform: uppercase;
            margin-bottom: 20px;
        }

        .page-header h1 {
            font-size: clamp(2rem, 5vw, 3.2rem);
            font-weight: 900; line-height: 1.1;
            margin-bottom: 16px; letter-spacing: -1px;
        }
        .page-header h1 span {
            background: linear-gradient(135deg, #ff5e14, #ff9a60);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .page-header p {
            color: var(--text-muted); font-size: 1.05rem;
            max-width: 520px; margin: 0 auto; line-height: 1.7;
        }

        .promo-banner {
            display: flex; align-items: center; justify-content: center;
            gap: 10px;
            background: linear-gradient(135deg, rgba(255,94,20,0.15), rgba(255,154,96,0.08));
            border: 1px solid rgba(255,94,20,0.3);
            border-radius: 14px; padding: 14px 28px;
            font-size: 0.9rem; color: #ffbf99;
            max-width: 600px; margin: 0 auto 50px;
        }
        .promo-banner i { color: var(--orange); font-size: 1.2rem; }
        .promo-banner strong { color: white; }

        /* GRID */
        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px; margin-bottom: 50px;
            align-items: start;
        }

        .pack-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 24px; padding: 28px 22px;
            position: relative; overflow: hidden;
            display: flex; flex-direction: column;
            transition: transform 0.3s, border-color 0.3s, box-shadow 0.3s;
            animation: fadeUp 0.5s ease both;
        }
        .pack-card:nth-child(1) { animation-delay: 0.05s; }
        .pack-card:nth-child(2) { animation-delay: 0.1s; }
        .pack-card:nth-child(3) { animation-delay: 0.15s; }
        .pack-card:nth-child(4) { animation-delay: 0.2s; }

        .pack-card::before {
            content: ''; position: absolute;
            top: 0; left: 0; right: 0; height: 2px;
            background: var(--border); transition: background 0.3s;
        }
        .pack-card:hover {
            transform: translateY(-6px);
            border-color: rgba(255,94,20,0.3);
            box-shadow: 0 20px 60px rgba(255,94,20,0.1);
        }
        .pack-card:hover::before {
            background: linear-gradient(90deg, transparent, var(--orange), transparent);
        }

        .pack-card.featured {
            border-color: rgba(255,94,20,0.5);
            background: rgba(255,94,20,0.06);
            box-shadow: 0 0 0 1px rgba(255,94,20,0.2), 0 20px 60px rgba(255,94,20,0.12);
            transform: scale(1.03);
        }
        .pack-card.featured::before {
            background: linear-gradient(90deg, transparent, var(--orange), transparent);
        }
        .pack-card.featured:hover { transform: scale(1.03) translateY(-6px); }

        .pack-badge {
            position: absolute; top: -1px; left: 50%;
            transform: translateX(-50%);
            background: var(--orange); color: white;
            font-size: 9px; font-weight: 800;
            letter-spacing: 2px; text-transform: uppercase;
            padding: 5px 18px; border-radius: 0 0 12px 12px;
            white-space: nowrap;
        }

        .discount-badge {
            display: inline-flex; align-items: center; gap: 4px;
            background: rgba(40,167,69,0.15);
            border: 1px solid rgba(40,167,69,0.3);
            color: #5adb80; font-size: 10px; font-weight: 700;
            padding: 3px 10px; border-radius: 50px; margin-bottom: 14px;
        }

        .pack-icon {
            width: 48px; height: 48px; border-radius: 14px;
            background: var(--orange-glow);
            border: 1px solid rgba(255,94,20,0.2);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; color: var(--orange); margin-bottom: 20px;
        }

        .pack-name { font-size: 1.1rem; font-weight: 800; margin-bottom: 4px; }
        .pack-hours {
            color: var(--text-muted); font-size: 0.82rem;
            margin-bottom: 20px;
            display: flex; align-items: center; gap: 5px;
        }
        .pack-hours i { color: var(--orange); }

        .price-block { display: flex; align-items: flex-end; gap: 6px; margin-bottom: 6px; }
        .price-main { font-size: 2.4rem; font-weight: 900; color: var(--orange); line-height: 1; letter-spacing: -1px; }
        .price-currency { font-size: 1rem; font-weight: 700; color: var(--orange); margin-bottom: 6px; }
        .price-per-hour { font-size: 0.78rem; color: var(--text-muted); margin-bottom: 8px; }
        .price-original { font-size: 0.8rem; color: #555; text-decoration: line-through; margin-bottom: 20px; }

        .pack-features { list-style: none; flex: 1; margin-bottom: 28px; }
        .pack-features li {
            display: flex; align-items: flex-start; gap: 10px;
            font-size: 0.85rem; color: #bbb;
            margin-bottom: 10px; line-height: 1.4;
        }
        .pack-features li i { color: var(--orange); font-size: 0.9rem; flex-shrink: 0; margin-top: 1px; }
        .pack-features li.muted i { color: #444; }
        .pack-features li.muted { color: #555; text-decoration: line-through; }

        .pack-divider { height: 1px; background: var(--border); margin-bottom: 20px; }
        .session-info { font-size: 0.78rem; color: #666; text-align: center; margin-bottom: 20px; }
        .session-info strong { color: #999; }

        .btn-pack {
            display: flex; align-items: center; justify-content: center;
            gap: 8px; padding: 14px 20px; border-radius: 14px;
            font-weight: 700; font-size: 0.88rem;
            text-decoration: none; transition: all 0.3s;
            cursor: pointer; border: none; width: 100%;
        }
        .btn-pack-outline {
            background: transparent;
            border: 1px solid rgba(255,255,255,0.12); color: white;
        }
        .btn-pack-outline:hover { background: rgba(255,255,255,0.05); border-color: rgba(255,255,255,0.25); }
        .btn-pack-primary { background: var(--orange); color: white; box-shadow: 0 8px 24px rgba(255,94,20,0.35); }
        .btn-pack-primary:hover { background: #e5540e; transform: translateY(-2px); box-shadow: 0 12px 32px rgba(255,94,20,0.45); }

        .section-separator {
            text-align: center; position: relative; margin: 50px 0 40px;
        }
        .section-separator::before {
            content: ''; position: absolute;
            left: 0; right: 0; top: 50%; height: 1px; background: var(--border);
        }
        .section-separator span {
            position: relative; background: var(--dark);
            padding: 0 20px; color: var(--text-muted);
            font-size: 0.8rem; letter-spacing: 2px; text-transform: uppercase;
        }

        .bottom-actions {
            display: flex; flex-direction: column;
            align-items: center; gap: 20px; margin-top: 20px;
        }
        .btn-services {
            display: inline-flex; align-items: center; gap: 10px;
            background: linear-gradient(135deg, var(--orange), #ff8c4a);
            color: white; padding: 16px 36px; border-radius: 14px;
            font-weight: 700; font-size: 1rem; text-decoration: none;
            box-shadow: 0 12px 36px rgba(255,94,20,0.3); transition: 0.3s;
        }
        .btn-services:hover { transform: translateY(-3px); box-shadow: 0 18px 48px rgba(255,94,20,0.4); }
        .btn-back {
            display: inline-flex; align-items: center; gap: 8px;
            color: var(--text-muted); text-decoration: none;
            font-size: 0.9rem; transition: color 0.3s;
        }
        .btn-back:hover { color: white; }

        .trust-strip {
            display: flex; justify-content: center;
            gap: 40px; margin-top: 60px; flex-wrap: wrap;
        }
        .trust-item { display: flex; align-items: center; gap: 8px; font-size: 0.82rem; color: #555; }
        .trust-item i { color: var(--orange); }

        @media (max-width: 1024px) {
            .pricing-grid { grid-template-columns: repeat(2, 1fr); }
            .pack-card.featured { transform: none; }
            .pack-card.featured:hover { transform: translateY(-6px); }
        }
        @media (max-width: 600px) {
            .pricing-grid { grid-template-columns: 1fr; }
            .trust-strip { gap: 20px; }
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(24px); }
            to   { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
<div class="page-wrapper">

    <!-- HEADER -->
    <div class="page-header">
        <div class="logo-wrap">
            <img src="assets/img/logo_nsgroup.png" alt="NS GROUP">
        </div>
        <div class="badge-label"><i class="bi bi-stars"></i> Packs Consultation</div>
        <h1>Investissez dans votre<br><span>croissance</span></h1>
        <p>Des formules flexibles adaptées à vos besoins. Plus vous vous engagez, plus vous économisez.</p>
    </div>

    <!-- PROMO BANNER -->
    <div class="promo-banner">
        <i class="bi bi-lightning-charge-fill"></i>
        <span>Économisez jusqu'à <strong>35%</strong> avec nos packs multi-heures — tarif horaire dégressif garanti · Prix en FCFA</span>
    </div>

    <!-- PRICING GRID -->
    <div class="pricing-grid">

        <!-- PACK 1H -->
        <div class="pack-card">
            <div class="pack-icon"><i class="bi bi-clock"></i></div>
            <div class="pack-name">Starter</div>
            <div class="pack-hours"><i class="bi bi-hourglass-split"></i> 1 heure de consultation</div>
            <div class="price-block">
                <span class="price-main" style="font-size:1.8rem;">49 999</span>
            </div>
            <div class="price-currency" style="font-size:0.8rem;color:#ff5e14;font-weight:700;margin-bottom:6px;">FCFA</div>
            <div class="price-per-hour">49 999 FCFA / heure · Sans engagement</div>
            <div style="height:24px;"></div>
            <ul class="pack-features">
                <li><i class="bi bi-check2-circle"></i> 1 session stratégique (60 min)</li>
                <li><i class="bi bi-check2-circle"></i> Diagnostic de votre situation</li>
                <li><i class="bi bi-check2-circle"></i> Plan d'action personnalisé</li>
                <li><i class="bi bi-check2-circle"></i> Format visio ou présentiel</li>
                <li class="muted"><i class="bi bi-x-circle"></i> Suivi post-session</li>
                <li class="muted"><i class="bi bi-x-circle"></i> Consultant dédié</li>
            </ul>
            <div class="pack-divider"></div>
            <div class="session-info">Idéal pour <strong>un premier diagnostic</strong></div>
            <a href="check_consultation.php?pack=starter" class="btn-pack btn-pack-outline">
                <i class="bi bi-calendar-plus"></i> Réserver
            </a>
        </div>

        <!-- PACK 3H -->
        <div class="pack-card">
            <div class="discount-badge"><i class="bi bi-tag-fill"></i> −10%</div>
            <div class="pack-icon"><i class="bi bi-collection"></i></div>
            <div class="pack-name">Essentiel</div>
            <div class="pack-hours"><i class="bi bi-hourglass-split"></i> 3 heures de consultation</div>
            <div class="price-block">
                <span class="price-main" style="font-size:1.8rem;">265 500</span>
            </div>
            <div class="price-currency" style="font-size:0.8rem;color:#ff5e14;font-weight:700;margin-bottom:6px;">FCFA</div>
            <div class="price-per-hour">88 500 FCFA / heure · Économie de 29 500 FCFA</div>
            <div class="price-original">Valeur normale : 295 000 FCFA</div>
            <ul class="pack-features">
                <li><i class="bi bi-check2-circle"></i> 3 sessions de 60 min</li>
                <li><i class="bi bi-check2-circle"></i> Diagnostic approfondi</li>
                <li><i class="bi bi-check2-circle"></i> Feuille de route détaillée</li>
                <li><i class="bi bi-check2-circle"></i> Format visio ou présentiel</li>
                <li><i class="bi bi-check2-circle"></i> Suivi email entre les sessions</li>
                <li class="muted"><i class="bi bi-x-circle"></i> Consultant dédié</li>
            </ul>
            <div class="pack-divider"></div>
            <div class="session-info">Idéal pour <strong>lancer un projet</strong></div>
            <a href="check_consultation.php?pack=essentiel" class="btn-pack btn-pack-outline">
                <i class="bi bi-calendar-plus"></i> Réserver
            </a>
        </div>

        <!-- PACK 6H — FEATURED -->
        <div class="pack-card featured">
            <div class="pack-badge"><i class="bi bi-fire"></i> &nbsp;Le plus populaire</div>
            <div class="discount-badge"><i class="bi bi-tag-fill"></i> −20%</div>
            <div class="pack-icon" style="background:rgba(255,94,20,0.2);border-color:rgba(255,94,20,0.4);">
                <i class="bi bi-rocket-takeoff"></i>
            </div>
            <div class="pack-name">Croissance</div>
            <div class="pack-hours"><i class="bi bi-hourglass-split"></i> 6 heures de consultation</div>
            <div class="price-block">
                <span class="price-main" style="font-size:1.8rem;">472 000</span>
            </div>
            <div class="price-currency" style="font-size:0.8rem;color:#ff5e14;font-weight:700;margin-bottom:6px;">FCFA</div>
            <div class="price-per-hour">78 700 FCFA / heure · Économie de 118 000 FCFA</div>
            <div class="price-original">Valeur normale : 590 000 FCFA</div>
            <ul class="pack-features">
                <li><i class="bi bi-check2-circle"></i> 6 sessions de 60 min</li>
                <li><i class="bi bi-check2-circle"></i> Stratégie complète sur mesure</li>
                <li><i class="bi bi-check2-circle"></i> Analyse concurrentielle</li>
                <li><i class="bi bi-check2-circle"></i> Format visio ou présentiel</li>
                <li><i class="bi bi-check2-circle"></i> Suivi prioritaire entre sessions</li>
                <li><i class="bi bi-check2-circle"></i> Consultant dédié</li>
            </ul>
            <div class="pack-divider"></div>
            <div class="session-info">Idéal pour <strong>accélérer votre développement</strong></div>
            <a href="check_consultation.php?pack=croissance" class="btn-pack btn-pack-primary">
                <i class="bi bi-rocket-takeoff-fill"></i> Choisir ce pack
            </a>
        </div>

        <!-- PACK 12H -->
        <div class="pack-card">
            <div class="discount-badge"><i class="bi bi-tag-fill"></i> −35%</div>
            <div class="pack-icon"><i class="bi bi-shield-star"></i></div>
            <div class="pack-name">Élite</div>
            <div class="pack-hours"><i class="bi bi-hourglass-split"></i> 12 heures de consultation</div>
            <div class="price-block">
                <span class="price-main" style="font-size:1.8rem;">767 000</span>
            </div>
            <div class="price-currency" style="font-size:0.8rem;color:#ff5e14;font-weight:700;margin-bottom:6px;">FCFA</div>
            <div class="price-per-hour">63 900 FCFA / heure · Économie de 413 000 FCFA</div>
            <div class="price-original">Valeur normale : 1 180 000 FCFA</div>
            <ul class="pack-features">
                <li><i class="bi bi-check2-circle"></i> 12 sessions de 60 min</li>
                <li><i class="bi bi-check2-circle"></i> Accompagnement complet 360°</li>
                <li><i class="bi bi-check2-circle"></i> Analyse marché & positionnement</li>
                <li><i class="bi bi-check2-circle"></i> Accès WhatsApp direct expert</li>
                <li><i class="bi bi-check2-circle"></i> Rapport de synthèse mensuel</li>
                <li><i class="bi bi-check2-circle"></i> Consultant senior dédié</li>
            </ul>
            <div class="pack-divider"></div>
            <div class="session-info">Idéal pour une <strong>transformation durable</strong></div>
            <a href="check_consultation.php?pack=elite" class="btn-pack btn-pack-outline">
                <i class="bi bi-shield-star"></i> Réserver
            </a>
        </div>

    </div>

    <!-- SEPARATOR -->
    <div class="section-separator">
        <span>ou découvrez nos services</span>
    </div>

    <!-- BOTTOM ACTIONS -->
    <div class="bottom-actions">
        <a href="services.php" class="btn-services">
            <i class="bi bi-grid-1x2-fill"></i>
            Voir tous nos services &amp; tarifs
            <i class="bi bi-arrow-right"></i>
        </a>
        <a href="dashboard.php" class="btn-back">
            <i class="bi bi-arrow-left"></i> Retour au Dashboard
        </a>
    </div>

    <!-- TRUST STRIP -->
    <div class="trust-strip">
        <div class="trust-item"><i class="bi bi-shield-check"></i> Paiement sécurisé</div>
        <div class="trust-item"><i class="bi bi-arrow-repeat"></i> Sessions replanifiables</div>
        <div class="trust-item"><i class="bi bi-calendar2-check"></i> Validité 12 mois</div>
        <div class="trust-item"><i class="bi bi-headset"></i> Support 7j/7</div>
        <div class="trust-item"><i class="bi bi-person-badge"></i> Experts certifiés</div>
    </div>

</div>
</body>
</html>