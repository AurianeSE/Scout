<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NS GROUP — Services & Offres</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style-login.css">
    <style>
        :root {
            --orange: #ff5e14;
            --orange-dim: rgba(255,94,20,0.12);
            --orange-glow: rgba(255,94,20,0.06);
            --dark: #0a0a0a;
            --dark2: #111;
            --border: rgba(255,255,255,0.07);
            --text-muted: #666;
            --text-mid: #999;
            --green:  #22c55e;
            --blue:   #3b82f6;
            --red:    #ef4444;
            --green-dim: rgba(34,197,94,0.1);
            --blue-dim:  rgba(59,130,246,0.1);
            --red-dim:   rgba(239,68,68,0.1);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: var(--dark);
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #e8e8e8;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* ── NOISE TEXTURE OVERLAY ── */
        body::before {
            content: '';
            position: fixed; inset: 0;
            background-image:
                linear-gradient(rgba(255,94,20,0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,94,20,0.03) 1px, transparent 1px);
            background-size: 80px 80px;
            pointer-events: none; z-index: 0;
        }

        /* ── TOP GLOW ── */
        .top-glow {
            position: fixed; top: -300px; left: 50%;
            transform: translateX(-50%);
            width: 1000px; height: 600px;
            background: radial-gradient(ellipse, rgba(255,94,20,0.08) 0%, transparent 65%);
            pointer-events: none; z-index: 0;
        }

        .page-wrapper {
            position: relative; z-index: 1;
            max-width: 1400px;
            margin: 0 auto;
            padding: 60px 28px 120px;
        }

        /* ══════════════════════════════
           HEADER
        ══════════════════════════════ */
        .site-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 80px;
        }
        .site-header img { height: 36px; }
        .btn-back-header {
            display: inline-flex; align-items: center; gap: 8px;
            color: var(--text-muted); text-decoration: none;
            font-size: 0.84rem; font-weight: 600;
            border: 1px solid var(--border);
            padding: 8px 18px; border-radius: 50px;
            transition: all 0.2s;
        }
        .btn-back-header:hover { color: white; border-color: rgba(255,255,255,0.2); background: rgba(255,255,255,0.04); }

        /* ══════════════════════════════
           HERO
        ══════════════════════════════ */
        .hero { text-align: center; margin-bottom: 100px; }

        .hero-eyebrow {
            display: inline-flex; align-items: center; gap: 8px;
            background: var(--orange-dim); border: 1px solid rgba(255,94,20,0.25);
            color: var(--orange); padding: 7px 20px; border-radius: 50px;
            font-size: 10px; font-weight: 800; letter-spacing: 3px;
            text-transform: uppercase; margin-bottom: 28px;
        }

        .hero h1 {
            font-family: 'Syne', sans-serif;
            font-size: clamp(2.6rem, 6vw, 5rem);
            font-weight: 800; line-height: 1.0;
            letter-spacing: -2px; margin-bottom: 22px;
        }
        .hero h1 em {
            font-style: normal;
            background: linear-gradient(135deg, #ff5e14 20%, #ff9a5c 80%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero-sub {
            color: var(--text-mid); font-size: 1.05rem;
            max-width: 560px; margin: 0 auto; line-height: 1.75;
        }

        /* ══════════════════════════════
           SECTION LABEL
        ══════════════════════════════ */
        .section-header {
            display: flex; align-items: center; gap: 20px;
            margin-bottom: 36px;
        }
        .section-label {
            display: flex; align-items: center; gap: 12px;
        }
        .section-number {
            font-family: 'Syne', sans-serif;
            font-size: 4rem; font-weight: 800;
            color: rgba(255,255,255,0.04);
            line-height: 1; user-select: none;
        }
        .section-title-block { }
        .section-service-name {
            font-family: 'Syne', sans-serif;
            font-size: 1.7rem; font-weight: 800;
            letter-spacing: -0.5px; line-height: 1;
        }
        .section-tagline {
            font-size: 0.82rem; color: var(--text-muted);
            margin-top: 3px; font-style: italic;
        }
        .section-line {
            flex: 1; height: 1px; background: var(--border);
        }

        .service-block { margin-bottom: 90px; }

        /* ══════════════════════════════
           PACKS GRID
        ══════════════════════════════ */
        .packs-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2px;
            border: 1px solid var(--border);
            border-radius: 24px;
            overflow: hidden;
        }

        .pack-card {
            background: var(--dark2);
            padding: 36px 30px;
            position: relative;
            display: flex; flex-direction: column;
            transition: background 0.3s;
        }
        .pack-card:hover { background: #161616; }

        /* Séparateurs verticaux */
        .pack-card:not(:last-child)::after {
            content: '';
            position: absolute; top: 0; right: -1px;
            width: 1px; height: 100%;
            background: var(--border);
        }

        /* ── Couleur tier ── */
        .tier-line {
            position: absolute; top: 0; left: 0; right: 0; height: 3px;
            border-radius: 0;
        }
        .tier-green  { background: var(--green); }
        .tier-blue   { background: var(--blue); }
        .tier-red    { background: linear-gradient(90deg, #ef4444, #ff8080); }

        /* ── Tier badge ── */
        .tier-badge {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: 9px; font-weight: 800; letter-spacing: 2px;
            text-transform: uppercase; padding: 4px 12px;
            border-radius: 50px; margin-bottom: 20px; width: fit-content;
        }
        .badge-green { background: var(--green-dim); color: var(--green); border: 1px solid rgba(34,197,94,0.25); }
        .badge-blue  { background: var(--blue-dim);  color: var(--blue);  border: 1px solid rgba(59,130,246,0.25); }
        .badge-red   { background: var(--red-dim);   color: var(--red);   border: 1px solid rgba(239,68,68,0.25); }

        .pack-name {
            font-family: 'Syne', sans-serif;
            font-size: 1.25rem; font-weight: 800;
            letter-spacing: -0.3px; margin-bottom: 6px;
        }
        .pack-target {
            font-size: 0.78rem; color: var(--text-muted);
            margin-bottom: 28px; line-height: 1.5;
        }

        .features-label {
            font-size: 9px; font-weight: 800; letter-spacing: 2.5px;
            text-transform: uppercase; color: var(--text-muted);
            margin-bottom: 14px;
        }

        .features-list { list-style: none; flex: 1; margin-bottom: 28px; }
        .features-list li {
            display: flex; align-items: flex-start; gap: 10px;
            font-size: 0.84rem; color: #aaa; margin-bottom: 9px;
            line-height: 1.45;
        }
        .features-list li i {
            font-size: 0.75rem; flex-shrink: 0; margin-top: 3px;
        }
        .fi-green { color: var(--green); }
        .fi-blue  { color: var(--blue); }
        .fi-red   { color: var(--red); }

        .pack-divider { height: 1px; background: var(--border); margin-bottom: 20px; }

        .pack-goal {
            font-size: 0.8rem; color: var(--text-muted);
            margin-bottom: 24px; line-height: 1.55;
            padding: 12px 14px;
            background: rgba(255,255,255,0.02);
            border-left: 2px solid;
            border-radius: 0 8px 8px 0;
        }
        .goal-green { border-color: var(--green); }
        .goal-blue  { border-color: var(--blue); }
        .goal-red   { border-color: var(--red); }
        .pack-goal strong { color: #ccc; }

        .btn-pack {
            display: flex; align-items: center; justify-content: center;
            gap: 8px; padding: 13px 20px; border-radius: 12px;
            font-weight: 700; font-size: 0.84rem;
            text-decoration: none; cursor: pointer;
            border: none; width: 100%; font-family: inherit;
            transition: all 0.25s; margin-top: auto;
        }
        .btn-outline-green {
            background: var(--green-dim); color: var(--green);
            border: 1px solid rgba(34,197,94,0.3);
        }
        .btn-outline-green:hover { background: rgba(34,197,94,0.2); transform: translateY(-1px); }
        .btn-outline-blue {
            background: var(--blue-dim); color: var(--blue);
            border: 1px solid rgba(59,130,246,0.3);
        }
        .btn-outline-blue:hover { background: rgba(59,130,246,0.2); transform: translateY(-1px); }
        .btn-solid-red {
            background: var(--red); color: white;
            border: 1px solid transparent;
            box-shadow: 0 8px 24px rgba(239,68,68,0.25);
        }
        .btn-solid-red:hover { background: #dc2626; transform: translateY(-2px); box-shadow: 0 12px 32px rgba(239,68,68,0.35); }

        /* ══════════════════════════════
           BOTTOM CTA
        ══════════════════════════════ */
        .bottom-cta {
            margin-top: 80px;
            display: flex; flex-direction: column; align-items: center; gap: 24px;
            text-align: center;
        }
        .bottom-cta h2 {
            font-family: 'Syne', sans-serif;
            font-size: 1.8rem; font-weight: 800;
            letter-spacing: -0.5px;
        }
        .bottom-cta p { color: var(--text-muted); font-size: 0.9rem; max-width: 440px; line-height: 1.7; }

        .cta-buttons { display: flex; gap: 12px; flex-wrap: wrap; justify-content: center; }

        .btn-cta-primary {
            display: inline-flex; align-items: center; gap: 10px;
            background: var(--orange); color: white;
            padding: 15px 32px; border-radius: 14px;
            font-weight: 700; font-size: 0.9rem;
            text-decoration: none;
            box-shadow: 0 12px 36px rgba(255,94,20,0.3);
            transition: all 0.3s;
        }
        .btn-cta-primary:hover { background: #e5540e; transform: translateY(-2px); box-shadow: 0 18px 48px rgba(255,94,20,0.4); }

        .btn-cta-ghost {
            display: inline-flex; align-items: center; gap: 8px;
            color: var(--text-muted); text-decoration: none;
            padding: 15px 28px; border-radius: 14px;
            border: 1px solid var(--border);
            font-size: 0.9rem; font-weight: 600;
            transition: all 0.2s;
        }
        .btn-cta-ghost:hover { color: white; border-color: rgba(255,255,255,0.2); background: rgba(255,255,255,0.04); }

        /* ══════════════════════════════
           RESPONSIVE
        ══════════════════════════════ */
        @media (max-width: 1024px) {
            .packs-grid { grid-template-columns: 1fr; gap: 0; }
            .pack-card:not(:last-child)::after { display: none; }
            .pack-card:not(:last-child) { border-bottom: 1px solid var(--border); }
            .section-number { font-size: 2.5rem; }
        }
        @media (max-width: 640px) {
            .page-wrapper { padding: 40px 16px 80px; }
            .hero h1 { font-size: 2.2rem; letter-spacing: -1px; }
            .site-header { flex-direction: column; gap: 20px; }
        }

        /* ══════════════════════════════
           ANIMATIONS
        ══════════════════════════════ */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .hero   { animation: fadeUp 0.6s ease both; }
        .service-block:nth-child(1) { animation: fadeUp 0.6s 0.1s ease both; }
        .service-block:nth-child(2) { animation: fadeUp 0.6s 0.2s ease both; }
        .service-block:nth-child(3) { animation: fadeUp 0.6s 0.3s ease both; }
    </style>
</head>
<body>
<div class="top-glow"></div>

<div class="page-wrapper">

    <!-- HEADER -->
    <header class="site-header">
        <img src="assets/img/logo_nsgroup.png" alt="NS GROUP">
        <a href="formules.php" class="btn-back-header">
            <i class="bi bi-arrow-left"></i> Retour aux formules
        </a>
    </header>

    <!-- HERO -->
    <div class="hero">
        <div class="hero-eyebrow"><i class="bi bi-grid-1x2-fill"></i> Nos Services</div>
        <h1>Trois expertises.<br><em>Une seule vision.</em></h1>
        <p class="hero-sub">Chaque service est structuré en 3 niveaux d'intensité. Choisissez le pack qui correspond à votre ambition.</p>
    </div>

    <!-- ══════════════════════════════
         1. STRATIX
    ══════════════════════════════ -->
    <div class="service-block">
        <div class="section-header">
            <div class="section-label">
                <span class="section-number">01</span>
                <div class="section-title-block">
                    <div class="section-service-name">STRATIX</div>
                    <div class="section-tagline">"Stratégie, Structure, Succès"</div>
                </div>
            </div>
            <div class="section-line"></div>
        </div>

        <div class="packs-grid">

            <!-- FONDATION -->
            <div class="pack-card">
                <div class="tier-line tier-green"></div>
                <span class="tier-badge badge-green"><i class="bi bi-circle-fill" style="font-size:5px;"></i> Fondation</span>
                <div class="pack-name">Pack Fondation</div>
                <div class="pack-target">Pour entrepreneurs et PME en clarification.</div>
                <div class="features-label">Inclus</div>
                <ul class="features-list">
                    <li><i class="bi bi-check2 fi-green"></i> Diagnostic stratégique complet</li>
                    <li><i class="bi bi-check2 fi-green"></i> Clarification vision & positionnement</li>
                    <li><i class="bi bi-check2 fi-green"></i> Structuration du business model</li>
                    <li><i class="bi bi-check2 fi-green"></i> Feuille de route 90 jours</li>
                    <li><i class="bi bi-check2 fi-green"></i> 2 sessions de suivi</li>
                </ul>
                <div class="pack-divider"></div>
                <div class="pack-goal goal-green">
                    <strong>Objectif :</strong> passer du flou à la clarté stratégique.
                </div>
                <a href="check_consultation.php?service=stratix&pack=fondation" class="btn-pack btn-outline-green">
                    <i class="bi bi-calendar-plus"></i> Réserver ce pack
                </a>
            </div>

            <!-- ACCÉLÉRATION -->
            <div class="pack-card">
                <div class="tier-line tier-blue"></div>
                <span class="tier-badge badge-blue"><i class="bi bi-circle-fill" style="font-size:5px;"></i> Accélération</span>
                <div class="pack-name">Pack Accélération</div>
                <div class="pack-target">Pour entreprises en croissance.</div>
                <div class="features-label">Inclus</div>
                <ul class="features-list">
                    <li><i class="bi bi-check2 fi-blue"></i> Audit avancé</li>
                    <li><i class="bi bi-check2 fi-blue"></i> Repositionnement stratégique</li>
                    <li><i class="bi bi-check2 fi-blue"></i> Tunnel de vente structuré</li>
                    <li><i class="bi bi-check2 fi-blue"></i> Offre premium & pricing stratégique</li>
                    <li><i class="bi bi-check2 fi-blue"></i> Plan marketing 6 mois</li>
                    <li><i class="bi bi-check2 fi-blue"></i> 4 sessions d'accompagnement</li>
                </ul>
                <div class="pack-divider"></div>
                <div class="pack-goal goal-blue">
                    <strong>Objectif :</strong> transformer l'activité en système rentable.
                </div>
                <a href="check_consultation.php?service=stratix&pack=acceleration" class="btn-pack btn-outline-blue">
                    <i class="bi bi-calendar-plus"></i> Réserver ce pack
                </a>
            </div>

            <!-- IMPÉRIAL -->
            <div class="pack-card">
                <div class="tier-line tier-red"></div>
                <span class="tier-badge badge-red"><i class="bi bi-circle-fill" style="font-size:5px;"></i> Impérial</span>
                <div class="pack-name">Pack Impérial</div>
                <div class="pack-target">Pour leaders ambitieux & projets à fort potentiel.</div>
                <div class="features-label">Inclus</div>
                <ul class="features-list">
                    <li><i class="bi bi-check2 fi-red"></i> Diagnostic profond (vision long terme)</li>
                    <li><i class="bi bi-check2 fi-red"></i> Architecture complète du modèle économique</li>
                    <li><i class="bi bi-check2 fi-red"></i> Structuration équipe & gouvernance</li>
                    <li><i class="bi bi-check2 fi-red"></i> Stratégie d'expansion</li>
                    <li><i class="bi bi-check2 fi-red"></i> Intégration INFLUXE + SOS si nécessaire</li>
                    <li><i class="bi bi-check2 fi-red"></i> Accompagnement 6 mois</li>
                </ul>
                <div class="pack-divider"></div>
                <div class="pack-goal goal-red">
                    <strong>Objectif :</strong> bâtir une entreprise pensée comme un empire.
                </div>
                <a href="check_consultation.php?service=stratix&pack=imperial" class="btn-pack btn-solid-red">
                    <i class="bi bi-shield-star"></i> Réserver ce pack
                </a>
            </div>

        </div>
    </div>

    <!-- ══════════════════════════════
         2. INFLUXE
    ══════════════════════════════ -->
    <div class="service-block">
        <div class="section-header">
            <div class="section-label">
                <span class="section-number">02</span>
                <div class="section-title-block">
                    <div class="section-service-name">INFLUXE</div>
                    <div class="section-tagline">"De l'attention à l'attraction."</div>
                </div>
            </div>
            <div class="section-line"></div>
        </div>

        <div class="packs-grid">

            <!-- VISIBILITÉ -->
            <div class="pack-card">
                <div class="tier-line tier-green"></div>
                <span class="tier-badge badge-green"><i class="bi bi-circle-fill" style="font-size:5px;"></i> Visibilité</span>
                <div class="pack-name">Pack Visibilité</div>
                <div class="pack-target">Pour marques émergentes.</div>
                <div class="features-label">Inclus</div>
                <ul class="features-list">
                    <li><i class="bi bi-check2 fi-green"></i> Audit d'image</li>
                    <li><i class="bi bi-check2 fi-green"></i> Définition storytelling</li>
                    <li><i class="bi bi-check2 fi-green"></i> 10 contenus stratégiques / mois</li>
                    <li><i class="bi bi-check2 fi-green"></i> Mini campagne influence (micro-influenceurs)</li>
                    <li><i class="bi bi-check2 fi-green"></i> Reporting simple</li>
                </ul>
                <div class="pack-divider"></div>
                <div class="pack-goal goal-green">
                    <strong>Objectif :</strong> exister et attirer.
                </div>
                <a href="check_consultation.php?service=influxe&pack=visibilite" class="btn-pack btn-outline-green">
                    <i class="bi bi-calendar-plus"></i> Réserver ce pack
                </a>
            </div>

            <!-- ATTRACTION -->
            <div class="pack-card">
                <div class="tier-line tier-blue"></div>
                <span class="tier-badge badge-blue"><i class="bi bi-circle-fill" style="font-size:5px;"></i> Attraction</span>
                <div class="pack-name">Pack Attraction</div>
                <div class="pack-target">Pour marques ambitieuses.</div>
                <div class="features-label">Inclus</div>
                <ul class="features-list">
                    <li><i class="bi bi-check2 fi-blue"></i> Stratégie d'influence complète</li>
                    <li><i class="bi bi-check2 fi-blue"></i> Sélection & gestion d'influenceurs</li>
                    <li><i class="bi bi-check2 fi-blue"></i> Production photo & vidéo</li>
                    <li><i class="bi bi-check2 fi-blue"></i> Campagne structurée multi-plateforme</li>
                    <li><i class="bi bi-check2 fi-blue"></i> Community management</li>
                    <li><i class="bi bi-check2 fi-blue"></i> Reporting analytique</li>
                </ul>
                <div class="pack-divider"></div>
                <div class="pack-goal goal-blue">
                    <strong>Objectif :</strong> créer engagement & conversion.
                </div>
                <a href="check_consultation.php?service=influxe&pack=attraction" class="btn-pack btn-outline-blue">
                    <i class="bi bi-calendar-plus"></i> Réserver ce pack
                </a>
            </div>

            <!-- DOMINATION -->
            <div class="pack-card">
                <div class="tier-line tier-red"></div>
                <span class="tier-badge badge-red"><i class="bi bi-circle-fill" style="font-size:5px;"></i> Domination</span>
                <div class="pack-name">Pack Domination</div>
                <div class="pack-target">Pour marques & leaders premium.</div>
                <div class="features-label">Inclus</div>
                <ul class="features-list">
                    <li><i class="bi bi-check2 fi-red"></i> Branding émotionnel avancé</li>
                    <li><i class="bi bi-check2 fi-red"></i> Personal branding dirigeant</li>
                    <li><i class="bi bi-check2 fi-red"></i> Campagnes d'influence à grande échelle</li>
                    <li><i class="bi bi-check2 fi-red"></i> Documentaire / capsules virales</li>
                    <li><i class="bi bi-check2 fi-red"></i> Relations presse digitale</li>
                    <li><i class="bi bi-check2 fi-red"></i> Stratégie d'autorité 6 mois</li>
                </ul>
                <div class="pack-divider"></div>
                <div class="pack-goal goal-red">
                    <strong>Objectif :</strong> devenir référence sur son marché.
                </div>
                <a href="check_consultation.php?service=influxe&pack=domination" class="btn-pack btn-solid-red">
                    <i class="bi bi-stars"></i> Réserver ce pack
                </a>
            </div>

        </div>
    </div>

    <!-- ══════════════════════════════
         3. SOS COMMUNICATION
    ══════════════════════════════ -->
    <div class="service-block">
        <div class="section-header">
            <div class="section-label">
                <span class="section-number">03</span>
                <div class="section-title-block">
                    <div class="section-service-name">SOS COMMUNICATION</div>
                    <div class="section-tagline">"Rassembler pour transformer."</div>
                </div>
            </div>
            <div class="section-line"></div>
        </div>

        <div class="packs-grid">

            <!-- CLASSIQUE -->
            <div class="pack-card">
                <div class="tier-line tier-green"></div>
                <span class="tier-badge badge-green"><i class="bi bi-circle-fill" style="font-size:5px;"></i> Classique</span>
                <div class="pack-name">Pack Classique</div>
                <div class="pack-target">Pour une exécution maîtrisée.</div>
                <div class="features-label">Inclus</div>
                <ul class="features-list">
                    <li><i class="bi bi-check2 fi-green"></i> Coordination logistique</li>
                    <li><i class="bi bi-check2 fi-green"></i> Gestion prestataires</li>
                    <li><i class="bi bi-check2 fi-green"></i> Supervision jour J</li>
                    <li><i class="bi bi-check2 fi-green"></i> Communication basique événementielle</li>
                </ul>
                <div class="pack-divider"></div>
                <div class="pack-goal goal-green">
                    <strong>Objectif :</strong> événement fluide & professionnel.
                </div>
                <a href="check_consultation.php?service=sos&pack=classique" class="btn-pack btn-outline-green">
                    <i class="bi bi-calendar-plus"></i> Réserver ce pack
                </a>
            </div>

            <!-- IMPACT -->
            <div class="pack-card">
                <div class="tier-line tier-blue"></div>
                <span class="tier-badge badge-blue"><i class="bi bi-circle-fill" style="font-size:5px;"></i> Impact</span>
                <div class="pack-name">Pack Impact</div>
                <div class="pack-target">Pour événements mémorables.</div>
                <div class="features-label">Inclus</div>
                <ul class="features-list">
                    <li><i class="bi bi-check2 fi-blue"></i> Concept créatif</li>
                    <li><i class="bi bi-check2 fi-blue"></i> Scénographie</li>
                    <li><i class="bi bi-check2 fi-blue"></i> Stratégie de communication</li>
                    <li><i class="bi bi-check2 fi-blue"></i> Couverture photo & vidéo</li>
                    <li><i class="bi bi-check2 fi-blue"></i> Activation digitale</li>
                </ul>
                <div class="pack-divider"></div>
                <div class="pack-goal goal-blue">
                    <strong>Objectif :</strong> créer une expérience marquante.
                </div>
                <a href="check_consultation.php?service=sos&pack=impact" class="btn-pack btn-outline-blue">
                    <i class="bi bi-calendar-plus"></i> Réserver ce pack
                </a>
            </div>

            <!-- SIGNATURE -->
            <div class="pack-card">
                <div class="tier-line tier-red"></div>
                <span class="tier-badge badge-red"><i class="bi bi-circle-fill" style="font-size:5px;"></i> Signature</span>
                <div class="pack-name">Pack Signature</div>
                <div class="pack-target">Pour événements stratégiques & institutionnels.</div>
                <div class="features-label">Inclus</div>
                <ul class="features-list">
                    <li><i class="bi bi-check2 fi-red"></i> Concept stratégique sur mesure</li>
                    <li><i class="bi bi-check2 fi-red"></i> Gestion VIP & protocole</li>
                    <li><i class="bi bi-check2 fi-red"></i> Recherche sponsors</li>
                    <li><i class="bi bi-check2 fi-red"></i> Relations presse</li>
                    <li><i class="bi bi-check2 fi-red"></i> Film récapitulatif premium</li>
                    <li><i class="bi bi-check2 fi-red"></i> Coordination multi-partenaire</li>
                </ul>
                <div class="pack-divider"></div>
                <div class="pack-goal goal-red">
                    <strong>Objectif :</strong> transformer un événement en levier d'influence.
                </div>
                <a href="check_consultation.php?service=sos&pack=signature" class="btn-pack btn-solid-red">
                    <i class="bi bi-trophy"></i> Réserver ce pack
                </a>
            </div>

        </div>
    </div>

    <!-- BOTTOM CTA -->
    <div class="bottom-cta">
        <h2>Pas sûr de votre choix ?</h2>
        <p>Réservez une première consultation gratuite pour identifier le service et le niveau d'accompagnement idéal pour votre projet.</p>
        <div class="cta-buttons">
            <a href="check_consultation.php" class="btn-cta-primary">
                <i class="bi bi-calendar-check-fill"></i>
                Prendre rendez-vous
                <i class="bi bi-arrow-right"></i>
            </a>
            <a href="formules.php" class="btn-cta-ghost">
                <i class="bi bi-arrow-left"></i>
                Voir les formules horaires
            </a>
        </div>
    </div>

</div>
</body>
</html>