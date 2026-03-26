<?php
  if (session_status() === PHP_SESSION_NONE) {
      session_start();
  }

  // 1. Inclusion de ta configuration
  require_once 'backup/db_config.php'; 

  /**
   * Fonction pour garantir le minimum de 15 et ajouter un bonus aléatoire
   */
  function getDynamicStat($value) {
      $min_fixe = 15;
      $base = ($value < $min_fixe) ? $min_fixe : $value;
      return $base + rand(0, 5);
  }

  // 2. Récupération réelle des données (Exemple avec PDO)
  // J'adapte les noms de tables, à modifier selon ta base
  try {
      $stats_from_db = [
          // Compte le nombre de clients
          'clients'   => $conn->query("SELECT COUNT(*) FROM users")->fetchColumn(),
          
          // Compte le nombre de projets terminés
          'projects'  => $conn->query("SELECT COUNT(*) FROM appointments WHERE is_completed=1")->fetchColumn(),
          
          // Pour l'expertise/heures, on peut faire une somme ou un chiffre fixe en BDD
          'expertise' => $conn->query("SELECT SUM(heures_travaillees) FROM interventions")->fetchColumn() ?: 1400,
          
          // Compte les membres de l'équipe
          'team'      => $conn->query("SELECT COUNT(*) FROM team")->fetchColumn()
      ];
  } catch (Exception $e) {
      // Si la requête échoue (table inexistante etc.), on met des valeurs par défaut pour ne pas casser le site
      $stats_from_db = ['clients' => 20, 'projects' => 15, 'expertise' => 1500, 'team' => 15];
  }
?>


<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>NS Group</title>
  <meta name="description" content="">
  <meta name="keywords" content="">

  <!-- Favicons -->
  <link href="assets/img/logo_nsgroup.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&family=Montserrat:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Raleway:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">

  <!-- Main CSS File -->
  <link href="assets/css/main.css" rel="stylesheet">

  <!-- =======================================================
  * Template Name: Scout
  * Template URL: https://bootstrapmade.com/scout-bootstrap-multipurpose-template/
  * Updated: May 05 2025 with Bootstrap v5.3.5
  * Author: BootstrapMade.com
  * License: https://bootstrapmade.com/license/
  ======================================================== -->
</head>

<body class="index-page">

    <header id="header" class="header d-flex align-items-center sticky-top">
        <div class="container-fluid container-xl position-relative d-flex align-items-center">
            <a href="index.php" class="logo d-flex align-items-center me-auto">
                <img src="assets/img/logo_nsgroup.png" alt="NSgroup" class="img-fluid">
            </a>

            <nav id="navmenu" class="navmenu">
                <ul>
                    <li><a href="#hero" class="active">Accueil</a></li>
                    <li><a href="#about">A Propos</a></li>
                    <li><a href="#services">Pôles d'activité</a></li>
                    <li><a href="#team">Équipe</a></li>
                    <li><a href="#contact">Contact</a></li>
                </ul>
                <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
            </nav>

            <?php 
            // Test de débug local : décommente la ligne suivante si ça ne marche toujours pas
            // var_dump($_SESSION); 
            
            if (isset($_SESSION['user_id'])): ?>
                <div class="header-user-container">
                    <a href="dashboard.php" class="btn-dashboard-main">
                        <i class="bi bi-speedometer2"></i> Tableau de bord
                    </a>
                    <div class="user-dropdown-wrapper">
                        <div class="user-trigger-arrow" onclick="toggleDropdown()">
                            <div class="user-avatar-mini">
                                <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                            </div>
                            <i class="bi bi-chevron-down ms-1"></i>
                        </div>
                        <div id="userMenu" class="dropdown-content-chic">
                            <div class="dropdown-header">
                                <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
                                <span>Consultant NS GROUP</span>
                            </div>
                            <hr>
                            <a href="profile.php"><i class="bi bi-person-gear"></i> Mon Profil</a>
                            <a href="consultation.php"><i class="bi bi-calendar-check"></i> Mes RDV</a>
                            <hr>
                            <a href="logout.php" class="logout-link"><i class="bi bi-box-arrow-left"></i> Déconnexion</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <a class="btn-getstarted" href="login.php">Commencer</a>
            <?php endif; ?>
        </div>
    </header>

  <main class="main">
    <!-- Hero Section -->
    <section id="hero" class="hero section dark-background">
      <div class="container" data-aos="fade-up">
        <div class="row align-items-center">
          
          <div class="col-lg-6">
            <div class="hero-content">
              <div class="hero-tag">
                <i class="bi bi-rocket-takeoff"></i>
                <span>La stratégie comme culture</span>
              </div>
              <h1>Bâtir l'avenir de l'Afrique par <span class="highlight">l'Excellence Stratégique</span></h1>
              <p class="lead">NS GROUP est un écosystème panafricain qui vise à structurer, connecter et faire émerger des entreprises et leaders qui transforment le continent.</p>
              <div class="hero-cta">
                <a href="#about" class="btn btn-primary">Découvrir notre Vision</a>
                <a href="consultation.php" class="btn btn-link"><i class="bi bi-envelope"></i> Première consultation gratuite</a>
              </div>
            </div>
          </div>

          <div class="col-lg-6">
            <div id="heroCarousel" class="carousel slide carousel-fade hero-image-wrapper" data-bs-ride="carousel" data-bs-interval="2000">
              <div class="carousel-inner">      
                
                <div class="carousel-item active">
                  <img src="assets/img/images1.png" alt="NS GROUP Vision" class="hero-carousel-img">
                  <div class="stat-card top-right">
                    <div class="stat-value">NS GROUP</div>
                    <div class="stat-label">Bâtir l'avenir de l'Afrique</div>
                    <div class="stat-icon"><i class="bi bi-eye"></i></div>
                  </div>
                </div>

                <div class="carousel-item">
                  <img src="assets/img/images2.png" alt="NS GROUP Excellence" class="hero-carousel-img">
                  <div class="stat-card top-right">
                    <div class="stat-value">NS GROUP</div>
                    <div class="stat-label">Expertise Internationale</div>
                  </div>
                </div>

                <div class="carousel-item">
                  <img src="assets/img/images3.png" alt="NS GROUP Impact" class="hero-carousel-img">
                  <div class="stat-card top-right">
                    <div class="stat-value">NS GROUP</div>
                    <div class="stat-label">Réalités Africaines</div>
                  </div>
                </div>

                <div class="carousel-item">
                  <img src="assets/img/images4.png" alt="NS GROUP Écosystème" class="hero-carousel-img">
                  <div class="stat-card top-right">
                    <div class="stat-value">NS GROUP</div>
                    <div class="stat-label">Transformation</div>
                  </div>
                </div>

                <div class="carousel-item">
                  <img src="assets/img/images5.png" alt="NS GROUP Leadership" class="hero-carousel-img">
                  <div class="stat-card top-right">
                    <div class="stat-value">NS GROUP</div>
                    <div class="stat-label">Impact</div>
                  </div>
                </div>

              </div>

              <div class="stat-card bottom-right"> 
                <div class="stat-value">Panafricain</div>
                <div class="stat-label">Au service du continent</div>
                <div class="stat-icon"><i class="bi bi-globe-africa"></i></div>
              </div>

            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- /Hero Section -->

    <!-- About Section -->
    <section id="about" class="about section">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row justify-content-center mb-5">
          <div class="col-lg-8 text-center" data-aos="fade-up" data-aos-delay="200">
            <h2 class="section-heading">Vision&nbsp;-&nbsp;Valeurs&nbsp;-&nbsp;Raison </h2>
            <p class="lead">Bâtir un écosystème stratégique africain où émergent des entreprises audacieuses, des leaders éclairés et des idées transformatrices, portés par un idéal d’effort collectif et d’impact durable.</p>
          </div>
        </div>

        <div class="row g-4 mb-5 justify-content-center">
          <div class="col-md-4 col-lg-custom" data-aos="fade-up" data-aos-delay="100">
            <div class="feature-box">
              <div class="icon-container">
                <i class="bi bi-rocket-takeoff"></i>
              </div>
              <h4>Audace</h4>
              <p>Oser créer là où personne n’a encore imaginé. Refuser la médiocrité, même confortable.</p>
            </div>
          </div>

          <div class="col-md-4 col-lg-custom" data-aos="fade-up" data-aos-delay="200">
            <div class="feature-box">
              <div class="icon-container">
                <i class="bi bi-gem"></i>
              </div>
              <h4>Excellence</h4>
              <p>Travailler avec rigueur, constance et exigence. Refuser le superficiel.</p>
            </div>
          </div>

          <div class="col-md-4 col-lg-custom" data-aos="fade-up" data-aos-delay="300">
            <div class="feature-box">
              <div class="icon-container">
                <i class="bi bi-people-fill"></i>
              </div>
              <h4>Collectif</h4>
              <p>Bâtir ensemble, grandir ensemble, réussir ensemble. Aucune victoire ne se gagne seul.</p>
            </div>
          </div>

          <div class="col-md-4 col-lg-custom" data-aos="fade-up" data-aos-delay="400">
            <div class="feature-box">
              <div class="icon-container">
                <i class="bi bi-book-half"></i>
              </div>
              <h4>Transmission</h4>
              <p>Chaque savoir acquis devient une arme offerte à la génération suivante.</p>
            </div>
          </div>

          <div class="col-md-4 col-lg-custom" data-aos="fade-up" data-aos-delay="500">
            <div class="feature-box">
              <div class="icon-container">
                <i class="bi bi-patch-check-fill"></i>
              </div>
              <h4>Responsabilité</h4>
              <p>Être auteur, pas spectateur. Nous sommes responsables de notre impact.</p>
            </div>
          </div>
        </div>

        <div class="row align-items-center about-showcase">
          <div class="col-lg-6 order-lg-2" data-aos="fade-left" data-aos-delay="300">
            <div class="about-image-grid">
              <img src="assets/img/about/iimages.jpeg" class="img-grid-main" alt="Our company vision">
              <img src="assets/img/about/iimages2.jpeg" class="img-grid-secondary" alt="Our team">
              <img src="assets/img/about/iimages3.jpeg" class="img-grid-tertiary" alt="Our workspace">
              <img src="assets/img/about/iimages4.jpeg" class="img-grid-secondary" alt="Our Meet">
              <div class="experience-badge" data-aos="zoom-in" data-aos-delay="500">
                <span class="years">1+</span>
                <span class="text">Années d'Excellence</span>
              </div>
            </div>
          </div>
          <div class="col-lg-6 order-lg-1" data-aos="fade-right" data-aos-delay="200">
            <div class="about-content-box">
              <h3>NOTRE RAISON D’ÊTRE</h3>
              <p class="mb-4">Chez NS GROUP, nous croyons que l’Afrique ne manque pas de talents, mais d’écosystèmes capables de faire éclore ces talents de manière structurée, ambitieuse et durable. Nous existons pour unir les forces créatives, stratégiques et opérationnelles de ce continent dans un même mouvement de transformation.</p>
              <div class="progress-item">
                <div class="d-flex justify-content-between">
                  <span class="progress-title">STRATIX</span>
                  <span class="progress-percent">94%</span>
                </div>
                <div class="progress">
                  <div class="progress-bar" role="progressbar" style="width: 94%" aria-valuenow="94" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
              </div>

              <div class="progress-item">
                <div class="d-flex justify-content-between">
                  <span class="progress-title">INFLUXE</span>
                  <span class="progress-percent">87%</span>
                </div>
                <div class="progress">
                  <div class="progress-bar" role="progressbar" style="width: 87%" aria-valuenow="87" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
              </div>

              <div class="progress-item">
                <div class="d-flex justify-content-between">
                  <span class="progress-title">NS COMMUNICATION</span>
                  <span class="progress-percent">92%</span>
                </div>
                <div class="progress">
                  <div class="progress-bar" role="progressbar" style="width: 92%" aria-valuenow="92" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
              </div>

              <div class="progress-item">
                <div class="d-flex justify-content-between">
                  <span class="progress-title">NS ACADEMY</span>
                  <span class="progress-percent">50%</span>
                </div>
                <div class="progress">
                  <div class="progress-bar" role="progressbar" style="width: 50%" aria-valuenow="50" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
              </div>

              <a href="#" class="btn btn-discover mt-4">Découvrir</a>
            </div>
          </div>
        </div>

      </div>

    </section><!-- /About Section -->

    <!-- Stats Section -->
    <section id="stats" class="stats section light-background">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row gy-4">

          <div class="col-lg-6 col-md-12">
            <div class="stats-overview text-center text-lg-start" data-aos="fade-right" data-aos-delay="200">
              <h3>Notre croissance en chiffres</h3>
              <p>Découvrez les chiffres clés qui témoignent de notre succès et de notre impact sur le marché.</p>
            </div>
          </div>

          <div class="col-lg-6 col-md-12">
            <div class="stats-grid" data-aos="zoom-in" data-aos-delay="300">
              
              <div class="stats-card">
                <div class="stats-icon"><i class="bi bi-people-fill"></i></div>
                <div class="stats-content">
                  <div class="stats-number">
                    <span data-purecounter-start="0" 
                          data-purecounter-end="<?php echo getDynamicStat($stats_from_db['clients']); ?>" 
                          data-purecounter-duration="1" class="purecounter"></span><span class="plus">+</span>
                  </div>
                  <p>Clients Satisfaits</p>
                </div>
              </div>

              <div class="stats-card">
                <div class="stats-icon"><i class="bi bi-folder2-open"></i></div>
                <div class="stats-content">
                  <div class="stats-number">
                    <span data-purecounter-start="0" 
                          data-purecounter-end="<?php echo getDynamicStat($stats_from_db['projects']); ?>" 
                          data-purecounter-duration="1" class="purecounter"></span><span class="plus">+</span>
                  </div>
                  <p>Projets Réalisés</p>
                </div>
              </div>

              <div class="stats-card">
                <div class="stats-icon"><i class="bi bi-lightbulb-fill"></i></div>
                <div class="stats-content">
                  <div class="stats-number">
                    <span data-purecounter-start="0" 
                          data-purecounter-end="<?php echo getDynamicStat($stats_from_db['expertise']); ?>" 
                          data-purecounter-duration="1" class="purecounter"></span><span class="plus">+</span>
                  </div>
                  <p>Solutions Déployées</p>
                </div>
              </div>

              <div class="stats-card">
                <div class="stats-icon"><i class="bi bi-person-workspace"></i></div>
                <div class="stats-content">
                  <div class="stats-number">
                    <span data-purecounter-start="0" 
                          data-purecounter-end="<?php echo getDynamicStat($stats_from_db['team']); ?>" 
                          data-purecounter-duration="1" class="purecounter"></span><span class="plus">+</span>
                  </div>
                  <p>Experts Dédiés</p>
                </div>
              </div>

            </div>
          </div>
        </div>

      </div>

    </section><!-- /Stats Section -->

    <!-- Services Section -->
    <section id="services" class="services section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <h2>Pôles d'activité</h2>
        <p>Découvrez nos principaux domaines d'expertise et comment nous pouvons vous accompagner.</p>
      </div><!-- End Section Title -->

      <div class="container" data-aos="fade-up" data-aos-delay="100">
        <div class="services-row">
          <div class="row">
            <div class="col-lg-4">
              <div class="services-headline" data-aos="fade-up">
                <p class="services-subtitle">Notre écosystème synergique</p>
                <h2 class="services-title">Nos solutions</h2>
              </div>

              <div class="services-description" data-aos="fade-up" data-aos-delay="100">
                <p>Notre équipe propose des stratégies de pointe pour vous aider à atteindre vos objectifs. Découvrez comment nos services sur mesure peuvent bénéficier à votre entreprise.</p>
              </div>

              <div class="services-image-container" data-aos="fade-up" data-aos-delay="200">
                <div class="services-image">
                  <img src="assets/img/services/about.jpeg" alt="Services" class="img-fluid">
                </div>
              </div>
            </div>

            <div class="col-lg-8">
              <div class="services-grid">
                <div class="row gy-4">
                  <div class="col-md-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="service-card">
                      <div class="service-content text-center">
                        <div class="service-icon">
                          <i class="bi bi-compass"></i> 
                        </div>
                        <div class="service-info">
                          <h3><a href="#">STRATIX</a></h3>
                          <p>Conseil en stratégie, accompagnement des PME et développement des leaders.</p>
                          <div class="service-action">
                            <a href="service-details-stratix.html" class="read-more-btn">Détails <i class="bi bi-arrow-right"></i></a>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="col-md-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="service-card">
                      <div class="service-content text-center">
                        <div class="service-icon">
                          <i class="bi bi-lightning-charge"></i>
                        </div>
                        <div class="service-info">
                          <h3><a href="#">INFLUXE</a></h3>
                          <p>Marketing d’influence et branding émotionnel des marques africaines.</p>
                          <div class="service-action">
                            <a href="service-details-influxe.html" class="read-more-btn">Détails <i class="bi bi-arrow-right"></i></a>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="col-md-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="service-card">
                      <div class="service-content text-center">
                        <div class="service-icon">
                          <i class="bi bi-megaphone"></i>
                        </div>
                        <div class="service-info">
                          <h3><a href="#">SOS COMMUNICATION</a></h3>
                          <p>Bras opérationnel de mobilisation de NS GROUP, il accompagne dans la réalisation des projets de communication et événementiels d’impact.</p>
                          <div class="service-action">
                            <a href="service-details-sos-communication.html" class="read-more-btn">Détails <i class="bi bi-arrow-right"></i></a>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="col-md-6" data-aos="fade-up" data-aos-delay="400">
                    <div class="service-card">
                      <div class="service-content text-center">
                        <div class="service-icon">
                          <i class="bi bi-mortarboard"></i>
                        </div>
                        <div class="service-info">
                          <h3><a href="#">NS ACADEMY</a></h3>
                          <p>Formation et développement des compétences pour les professionnels et les entreprises.</p>
                          <div class="service-action">
                            <a href="service-details-ns-academy.html" class="read-more-btn">Détails <i class="bi bi-arrow-right"></i></a>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section><!-- /Services Section -->

    <!-- Clients Section -->
    <section id="clients" class="clients section">

      <div class="container-fluid" data-aos="fade-up" data-aos-delay="100">

        <div class="clients-slider">
          <div class="clients-track track-1" data-aos="fade-right" data-aos-delay="200">
            <div class="clients-slide">
              <img src="assets/img/clients/mardona_logo.png" class="img-fluid" alt="Client 1">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/sos1s.jpeg" class="img-fluid" alt="Client 2">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/stratixx.png" class="img-fluid" alt="Client 3">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/sl.jpeg" class="img-fluid" alt="Client 4">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/ns.jpeg" class="img-fluid" alt="Client 5">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/eco.jpeg" class="img-fluid" alt="Client 6">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/influx.png" class="img-fluid" alt="Client 7">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/fenou.jpeg" class="img-fluid" alt="Client 8">
            </div>

            <!-- Duplicate for seamless looping -->
            <div class="clients-slide">
              <img src="assets/img/clients/mardona_logo.png" class="img-fluid" alt="Client 1">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/sos1s.jpeg" class="img-fluid" alt="Client 2">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/stratixx.png" class="img-fluid" alt="Client 3">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/sl.jpeg" class="img-fluid" alt="Client 4">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/ns.jpeg" class="img-fluid" alt="Client 5">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/eco.jpeg" class="img-fluid" alt="Client 6">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/influx.png" class="img-fluid" alt="Client 7">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/fenou.jpeg" class="img-fluid" alt="Client 8">
            </div>
          </div>
        </div>

        <div class="clients-slider">
          <div class="clients-track track-2" data-aos="fade-left" data-aos-delay="300">
            <div class="clients-slide">
              <img src="assets/img/clients/fenou.jpeg" class="img-fluid" alt="Client 8">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/influx.png" class="img-fluid" alt="Client 7">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/eco.jpeg" class="img-fluid" alt="Client 6">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/ns.jpeg" class="img-fluid" alt="Client 5">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/sl.jpeg" class="img-fluid" alt="Client 4">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/stratixx.png" class="img-fluid" alt="Client 3">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/sos1s.jpeg" class="img-fluid" alt="Client 2">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/mardona_logo.png" class="img-fluid" alt="Client 1">
            </div>

            <!-- Duplicate for seamless looping -->
            <div class="clients-slide">
              <img src="assets/img/clients/fenou.jpeg" class="img-fluid" alt="Client 8">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/influx.png" class="img-fluid" alt="Client 7">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/eco.jpeg" class="img-fluid" alt="Client 6">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/ns.jpeg" class="img-fluid" alt="Client 5">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/sl.jpeg" class="img-fluid" alt="Client 4">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/stratixx.png" class="img-fluid" alt="Client 3">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/sos1s.jpeg" class="img-fluid" alt="Client 2">
            </div>
            <div class="clients-slide">
              <img src="assets/img/clients/mardona_logo.png" class="img-fluid" alt="Client 1">
            </div>
          </div>
        </div>

      </div>

    </section><!-- /Clients Section -->

    <!-- Testimonials Section -->
    <section id="testimonials" class="testimonials section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <h2>Témoignages</h2>
        <p>Ce que nos clients disent de nous</p>
      </div><!-- End Section Title -->

      <div class="container" data-aos="fade-up" data-aos-delay="100">

  <div class="row g-4">
    <div class="col-lg-6" data-aos="fade-up" data-aos-delay="100">
      <div class="testimonial-item">
        <div class="stars">
          <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
        </div>
        <p>"Une clarté stratégique que je n’avais jamais eue. Avant STRATIX, mon entreprise avançait sans réelle direction. Après le diagnostic, tout est devenu structuré : offre claire, priorités définies, objectifs chiffrés. En 6 mois, nous avons doublé notre chiffre d’affaires."</p>
        <div class="testimonial-footer">
          <div class="testimonial-author">
            <div class="avatar-circle" style="background: #ff5e14;">G</div>
            <div>
              <h5>Gérard A.</h5>
              <span>Fondateur d'Entreprise</span>
            </div>
          </div>
        </div>
      </div>
    </div> 

    <div class="col-lg-6" data-aos="fade-up" data-aos-delay="200">
      <div class="testimonial-item">
        <div class="stars">
          <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
        </div>
        <p>"Ils ont transformé mon projet en système. Je pensais avoir une bonne idée. STRATIX m’a montré que j’avais surtout besoin d’un modèle économique solide. Aujourd’hui, mon business est organisé, mes offres sont packagées et mon processus de vente est clair."</p>
        <div class="testimonial-footer">
          <div class="testimonial-author">
            <div class="avatar-circle" style="background: #00d1ff;">E</div>
            <div>
              <h5>Emilie D.</h5>
              <span>Consulting & Tech</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6" data-aos="fade-up" data-aos-delay="300">
      <div class="testimonial-item">
        <div class="stars">
          <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
        </div>
        <p>"Une approche stratégique de haut niveau. Ce qui m’a marqué, c’est leur exigence. Chaque décision est pensée, chaque action est alignée à une vision. Je suis sorti avec une feuille de route sur 12 mois précise. Pas de théorie inutile."</p>
        <div class="testimonial-footer">
          <div class="testimonial-author">
            <div class="avatar-circle" style="background: #555;">D</div>
            <div>
              <h5>David M.</h5>
              <span>Dirigeant d'entreprise</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6" data-aos="fade-up" data-aos-delay="400">
      <div class="testimonial-item">
        <div class="stars">
          <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
        </div>
        <p>"STRATIX m’a aidé à repositionner ma marque. Mon problème n’était pas le produit, mais le positionnement. Grâce au travail de clarification, nous avons redéfini notre cible et notre message. Résultat : meilleure conversion et image plus premium."</p>
        <div class="testimonial-footer">
          <div class="testimonial-author">
            <div class="avatar-circle" style="background: #ffc107;">C</div>
            <div>
              <h5>Caroline L.</h5>
              <span>CEO</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6" data-aos="fade-up" data-aos-delay="500">
      <div class="testimonial-item">
        <div class="stars">
          <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
        </div>
        <p>"Un véritable cabinet de structuration. Beaucoup conseillent, peu structurent réellement. STRATIX m’a aidé à passer du chaos organisationnel à une entreprise pilotée par des indicateurs clairs. Je prends enfin des décisions basées sur la stratégie."</p>
        <div class="testimonial-footer">
          <div class="testimonial-author">
            <div class="avatar-circle" style="background: #28a745;">S</div>
            <div>
              <h5>Stéphanie L.</h5>
              <span>Stratégie d'entreprise</span>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>

<style>
  .avatar-circle {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 1.2rem;
    margin-right: 15px;
    flex-shrink: 0;
  }
  .testimonial-item {
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
  }
</style>

    </section><!-- /Testimonials Section -->

    <!-- How We Work Section -->
    <!-- <section id="how-we-work" class="how-we-work section"> -->

      <!-- Section Title -->
      <!-- <div class="container section-title" data-aos="fade-up">
        <h2>How We Work</h2>
        <p>Necessitatibus eius consequatur ex aliquid fuga eum quidem sint consectetur velit</p>
      </div><!-- End Section Title -->

      <!-- <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="steps-wrapper">

          <div class="step-item" data-aos="fade-right" data-aos-delay="200">
            <div class="step-content">
              <div class="step-icon">
                <i class="bi bi-lightbulb"></i>
              </div>
              <div class="step-info">
                <span class="step-number">Step 01</span>
                <h3>Initial Consultation</h3>
                <p>Conducting thorough discovery sessions to understand your business requirements and objectives. Our expert team analyzes your needs to create a customized approach.</p>
              </div>
            </div>
          </div><!-- End Step Item -->

          <!-- <div class="step-item" data-aos="fade-left" data-aos-delay="300">
            <div class="step-content">
              <div class="step-icon">
                <i class="bi bi-gear"></i>
              </div>
              <div class="step-info">
                <span class="step-number">Step 02</span>
                <h3>Planning &amp; Strategy</h3>
                <p>Developing comprehensive strategies and detailed project plans based on the initial consultation. We create actionable roadmaps with clear milestones and deliverables.</p>
              </div>
            </div>
          </div><!-- End Step Item -->

          <!-- <div class="step-item" data-aos="fade-right" data-aos-delay="400">
            <div class="step-content">
              <div class="step-icon">
                <i class="bi bi-bar-chart"></i>
              </div>
              <div class="step-info">
                <span class="step-number">Step 03</span>
                <h3>Development Phase</h3>
                <p>Executing the planned strategies with precision and agility. Our team implements solutions while maintaining constant communication and progress updates.</p>
              </div>
            </div>
          </div><!-- End Step Item -->

          <!-- <div class="step-item" data-aos="fade-left" data-aos-delay="500">
            <div class="step-content">
              <div class="step-icon">
                <i class="bi bi-check2-circle"></i>
              </div>
              <div class="step-info">
                <span class="step-number">Step 04</span>
                <h3>Launch &amp; Support</h3>
                <p>Ensuring smooth deployment and providing ongoing support for implemented solutions. We monitor performance and make necessary adjustments for optimal results.</p>
              </div>
            </div>
          </div><!-- End Step Item -->

        </div>

      </div>

    </section> 
    <!-- /How We Work Section -->

    <!-- Faq Section -->
    <!-- <section id="faq" class="faq section"> -->

      <!-- Section Title -->
      <!-- <div class="container section-title" data-aos="fade-up">
        <h2>Frequently Asked Questions</h2>
        <p>Necessitatibus eius consequatur ex aliquid fuga eum quidem sint consectetur velit</p>
      </div><!-- End Section Title -->

      <!-- <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row justify-content-center">
          <div class="col-lg-10">

            <div class="faq-tabs mb-5">
              <ul class="nav nav-pills justify-content-center" id="faqTab" role="tablist">
                <li class="nav-item" role="presentation">
                  <button class="nav-link active" id="general-tab" data-bs-toggle="pill" data-bs-target="#faq-general" type="button" role="tab" aria-controls="general" aria-selected="true">
                    <i class="bi bi-question-circle me-2"></i>General
                  </button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="pricing-tab" data-bs-toggle="pill" data-bs-target="#faq-pricing" type="button" role="tab" aria-controls="pricing" aria-selected="false">
                    <i class="bi bi-credit-card me-2"></i>Pricing
                  </button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="support-tab" data-bs-toggle="pill" data-bs-target="#faq-support" type="button" role="tab" aria-controls="support" aria-selected="false">
                    <i class="bi bi-headset me-2"></i>Support
                  </button>
                </li>
              </ul>
            </div>

            <div class="tab-content" id="faqTabContent">
              <!-- General FAQs -->
              <!-- <div class="tab-pane fade show active" id="faq-general" role="tabpanel" aria-labelledby="general-tab">
                <div class="faq-list">

                  <div class="faq-item" data-aos="fade-up" data-aos-delay="200">
                    <h3>
                      <span class="num">1</span>
                      <span class="question">Lorem ipsum dolor sit amet, consectetur adipiscing elit?</span>
                      <i class="bi bi-plus-lg faq-toggle"></i>
                    </h3>
                    <div class="faq-content">
                      <p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Suspendisse varius enim in eros elementum tristique. Duis cursus, mi quis viverra ornare, eros dolor interdum nulla, ut commodo diam libero vitae erat.</p>
                    </div>
                  </div><!-- End FAQ Item -->

                  <!-- <div class="faq-item" data-aos="fade-up" data-aos-delay="300">
                    <h3>
                      <span class="num">2</span>
                      <span class="question">Feugiat scelerisque varius morbi enim nunc faucibus a pellentesque?</span>
                      <i class="bi bi-plus-lg faq-toggle"></i>
                    </h3>
                    <div class="faq-content">
                      <p>Dolor sit amet consectetur adipiscing elit pellentesque habitant morbi. Id interdum velit laoreet id donec ultrices. Fringilla phasellus faucibus scelerisque eleifend donec pretium. Est pellentesque elit ullamcorper dignissim.</p>
                      <p>Mauris ultrices eros in cursus turpis massa tincidunt dui. Pellentesque nec nam aliquam sem et tortor. Habitant morbi tristique senectus et netus et malesuada.</p>
                    </div>
                  </div><!-- End FAQ Item -->

                  <!-- <div class="faq-item" data-aos="fade-up" data-aos-delay="400">
                    <h3>
                      <span class="num">3</span>
                      <span class="question">Dolor sit amet consectetur adipiscing elit pellentesque?</span>
                      <i class="bi bi-plus-lg faq-toggle"></i>
                    </h3>
                    <div class="faq-content">
                      <p>Eleifend mi in nulla posuere sollicitudin aliquam ultrices sagittis orci. Faucibus pulvinar elementum integer enim. Sem nulla pharetra diam sit amet nisl suscipit. Rutrum tellus pellentesque eu tincidunt. Lectus urna duis convallis convallis tellus.</p>
                      <p>Mauris ultrices eros in cursus turpis massa tincidunt dui. Pellentesque nec nam aliquam sem et tortor. Habitant morbi tristique senectus et netus et malesuada.</p>
                    </div>
                  </div><!-- End FAQ Item -->
                </div>
              </div>

              <!-- Pricing FAQs -->
              <!-- <div class="tab-pane fade" id="faq-pricing" role="tabpanel" aria-labelledby="pricing-tab">
                <div class="faq-list">

                  <div class="faq-item" data-aos="fade-up" data-aos-delay="200">
                    <h3>
                      <span class="num">1</span>
                      <span class="question">Ac odio tempor orci dapibus ultrices in iaculis?</span>
                      <i class="bi bi-plus-lg faq-toggle"></i>
                    </h3>
                    <div class="faq-content">
                      <p>Molestie a iaculis at erat pellentesque adipiscing commodo. Dignissim suspendisse in est ante in. Nunc vel risus commodo viverra maecenas accumsan. Sit amet nisl suscipit adipiscing bibendum est. Purus gravida quis blandit turpis cursus in.</p>
                    </div>
                  </div><!-- End FAQ Item -->

                  <!-- <div class="faq-item" data-aos="fade-up" data-aos-delay="300">
                    <h3>
                      <span class="num">2</span>
                      <span class="question">Tempus quam pellentesque nec nam aliquam sem et tortor consequat?</span>
                      <i class="bi bi-plus-lg faq-toggle"></i>
                    </h3>
                    <div class="faq-content">
                      <p>Laoreet sit amet cursus sit amet dictum sit amet justo. Mauris vitae ultricies leo integer malesuada nunc vel. Tincidunt eget nullam non nisi est sit amet. Turpis nunc eget lorem dolor sed. Ut venenatis tellus in metus vulputate eu scelerisque.</p>
                      <p>Molestie a iaculis at erat pellentesque adipiscing commodo. Dignissim suspendisse in est ante in. Nunc vel risus commodo viverra maecenas accumsan.</p>
                    </div>
                  </div><!-- End FAQ Item -->

                  <!-- <div class="faq-item" data-aos="fade-up" data-aos-delay="400">
                    <h3>
                      <span class="num">3</span>
                      <span class="question">Varius vel pharetra vel turpis nunc eget lorem dolor?</span>
                      <i class="bi bi-plus-lg faq-toggle"></i>
                    </h3>
                    <div class="faq-content">
                      <p>Laoreet sit amet cursus sit amet dictum sit amet justo. Mauris vitae ultricies leo integer malesuada nunc vel. Tincidunt eget nullam non nisi est sit amet. Turpis nunc eget lorem dolor sed. Ut venenatis tellus in metus vulputate eu scelerisque.</p>
                    </div>
                  </div><!-- End FAQ Item -->

                </div>
              </div>

              <!-- Support FAQs -->
              <!-- <div class="tab-pane fade" id="faq-support" role="tabpanel" aria-labelledby="support-tab">
                <div class="faq-list">

                  <div class="faq-item" data-aos="fade-up" data-aos-delay="200">
                    <h3>
                      <span class="num">1</span>
                      <span class="question">Tortor vitae purus faucibus ornare suspendisse sed nisi lacus?</span>
                      <i class="bi bi-plus-lg faq-toggle"></i>
                    </h3>
                    <div class="faq-content">
                      <p>Feugiat pretium nibh ipsum consequat. Tempus iaculis urna id volutpat lacus laoreet non curabitur gravida. Venenatis lectus magna fringilla urna porttitor rhoncus dolor purus non.</p>
                      <p>Dignissim suspendisse in est ante in. Nunc vel risus commodo viverra maecenas accumsan. Sit amet nisl suscipit adipiscing bibendum est.</p>
                    </div>
                  </div><!-- End FAQ Item -->

                  <!-- <div class="faq-item" data-aos="fade-up" data-aos-delay="300">
                    <h3>
                      <span class="num">2</span>
                      <span class="question">Tortor dignissim convallis aenean et tortor at risus viverra?</span>
                      <i class="bi bi-plus-lg faq-toggle"></i>
                    </h3>
                    <div class="faq-content">
                      <p>In hac habitasse platea dictumst vestibulum rhoncus est pellentesque. Dictumst vestibulum rhoncus est pellentesque elit ullamcorper. Non diam phasellus vestibulum lorem sed. Platea dictumst quisque sagittis purus sit.</p>
                    </div>
                  </div><!-- End FAQ Item -->

                  <!-- <div class="faq-item" data-aos="fade-up" data-aos-delay="400">
                    <h3>
                      <span class="num">3</span>
                      <span class="question">Venenatis urna cursus eget nunc scelerisque viverra mauris in?</span>
                      <i class="bi bi-plus-lg faq-toggle"></i>
                    </h3>
                    <div class="faq-content">
                      <p>Mauris ultrices eros in cursus turpis massa tincidunt dui. Pellentesque nec nam aliquam sem et tortor. Habitant morbi tristique senectus et netus et malesuada.</p>
                      <p>Eleifend mi in nulla posuere sollicitudin aliquam ultrices sagittis orci. Faucibus pulvinar elementum integer enim. Sem nulla pharetra diam sit amet nisl suscipit.</p>
                    </div>
                  </div><!-- End FAQ Item -->

                </div>
              </div>
            </div>

            <!-- <div class="faq-cta text-center mt-5" data-aos="fade-up" data-aos-delay="300">
              <p>Still have questions? We're here to help!</p>
              <a href="#" class="btn btn-primary">Contact Support</a>
            </div>

          </div>
        </div>

      </div>

    </section><!-- /Faq Section -->

    <!-- Call To Action Section -->
    <section id="call-to-action" class="call-to-action section light-background">
      <div class="container" data-aos="fade-up" data-aos-delay="100">
        <div class="cta-wrapper">
          <div class="cta-content" data-aos="fade-right" data-aos-delay="200">
            <h2>Passe à la vitesse supérieure !</h2>
            <p>Analysez vos performances, identifiez vos points de blocage et obtenez une feuille de route claire avec nos experts en stratégie.</p>
            <div class="cta-buttons">
              <a href="consultation.php" class="btn-primary">Réserver mon diagnostic</a>
              <a href="#services" class="btn-outline">Découvrir nos solutions</a>
            </div>
          </div>
          <div class="cta-image" data-aos="fade-left" data-aos-delay="300">
            <img src="assets/img/illustration/ill.png" alt="Stratégie Business" class="img-fluid">
          </div>
        </div>
      </div>
    </section><!-- /Call To Action Section -->

    <!-- Team Section -->
    <section id="team" class="team section">
      <div class="container section-title" data-aos="fade-up">
        <h2>Notre Équipe d'Experts</h2>
        <p>Des consultants passionnés dédiés à la transformation et à la croissance de votre entreprise.</p>
      </div><div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row">
          <div class="col-lg-4 team-intro" data-aos="fade-right" data-aos-delay="200">
            <div class="team-intro-content">
              <h2>L'Excellence à votre service</h2>
              <p>Nos experts combinent analyse de données, vision stratégique et outils technologiques pour vous offrir des diagnostics précis et des solutions actionnables dès aujourd'hui.</p>
              <div class="team-navigation">
                <button class="team-nav-prev"><i class="bi bi-arrow-left"></i></button>
                <button class="team-nav-next"><i class="bi bi-arrow-right"></i></button>
              </div>
            </div>
          </div>

          <div class="col-lg-8 team-carousel-wrap">
            <div class="team-carousel swiper init-swiper">
              <script type="application/json" class="swiper-config">
                {
                  "loop": true,
                  "speed": 800,
                  "autoplay": {
                    "delay": 5000
                  },
                  "slidesPerView": 1,
                  "spaceBetween": 20,
                  "navigation": {
                    "nextEl": ".team-nav-next",
                    "prevEl": ".team-nav-prev"
                  },
                  "breakpoints": {
                    "576": { "slidesPerView": 2, "spaceBetween": 20 },
                    "992": { "slidesPerView": 2, "spaceBetween": 30 }
                  }
                }
              </script>
              <div class="swiper-wrapper">

                <div class="swiper-slide">
                  <div class="member-card">
                    <div class="member-image">
                      <img src="assets/img/person/sostt.jpeg" 
                      class="img-fluid" 
                      alt="Consultant Stratégique"
                      style="object-position: center 15%;">
                    </div>
                    <div class="member-info">
                      <h3>Sostène NAKOU</h3>
                      <span>Expert en marketing et stratégie de développement d'entreprises.</span>
                      <div class="member-social">
                        <a href="#"><i class="bi bi-linkedin"></i></a>
                      </div>
                      <div class="member-bio">
                        <p></p>
                      </div>
                    </div>
                  </div>
                </div><div class="swiper-slide">
                  <div class="member-card">
                    <div class="member-image">
                      <img src="assets/img/person/orlane.jpeg" 
                      class="img-fluid" 
                      alt="Analyste Financière"
                      style="object-position: center 1%;">
                    </div>
                    <div class="member-info">
                      <h3>Orlane ADJOVI</h3>
                      <span>Spécialiste en communication et développement philanthropique</span>
                      <div class="member-social">
                        <a href="#"><i class="bi bi-linkedin"></i></a>
                      </div>
                      <div class="member-bio">
                        <p></p>
                      </div>
                    </div>
                  </div>
                </div><div class="swiper-slide">
                  <div class="member-card">
                    <div class="member-image">
                      <img src="assets/img/person/amour.jpeg" 
                      class="img-fluid" 
                      alt="Expert Digital"
                      style="object-position: center 40%;">
                    </div>
                    <div class="member-info">
                      <h3>Amour LOKONON</h3>
                      <span>Project manager and Business Analyst</span>
                      <div class="member-social">
                        <a href="#"><i class="bi bi-linkedin"></i></a>
                      </div>
                      <div class="member-bio">
                        <p></p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="contact section">
      <div class="container section-title" data-aos="fade-up">
        <h2>Contact</h2>
        <p>Venez nous contacter pour toute demande d'information ou de collaboration.</p>
      </div>

      <div class="container" data-aos="fade-up" data-aos-delay="100">
        <div class="contact-main-wrapper">

          <div class="map-wrapper">
            <img src="assets/img/carte.jpeg" alt="Carte NSGroup">
            <div class="map-pin">
              <i class="bi bi-geo-alt-fill"></i>
              <div class="map-label">NSGroup</div>
            </div>
          </div>

          <div class="contact-info-box" data-aos="fade-up" data-aos-delay="300">

            <div class="contact-card">
              <div class="icon-box"><i class="bi bi-geo-alt"></i></div>
              <div class="contact-text">
                <h4>Location</h4>
                <p>Rue 1110 Akpakpa, Cotonou / BENIN</p>
              </div>
            </div>

            <div class="contact-card">
              <div class="icon-box"><i class="bi bi-envelope"></i></div>
              <div class="contact-text">
                <h4>Email</h4>
                <p>contactsnsgroup2@gmail.com</p>
              </div>
            </div>

            <div class="contact-card">
              <div class="icon-box"><i class="bi bi-telephone"></i></div>
              <div class="contact-text">
                <h4>Appel</h4>
                <p>+229 01 442 064 46</p>
              </div>
            </div>

            <div class="contact-card">
              <div class="icon-box"><i class="bi bi-clock"></i></div>
              <div class="contact-text">
                <h4>Heures d'Ouverture</h4>
                <p>Lundi – Vendredi : 09h – 18h</p>
              </div>
            </div>

          </div>

        </div>
      </div>
    </section>

  </main>

  <footer id="footer" class="footer position-relative">
    <div class="container footer-top">
        <div class="row gy-4">
            <div class="col-lg-4 col-md-6 footer-about">
                <a href="index.php" class="logo d-flex align-items-center">
                    <img src="assets/img/logo_nsgroup.png" alt="NS GROUP" class="footer-logo">
                </a>
                <div class="footer-contact pt-4">
                    <p>Siège Social, Avenue Panafricaine</p>
                    <p>Cotonou, Bénin</p>
                    <p class="mt-3"><strong>Phone:</strong> <span class="text-white">+229 01 442 064 46</span></p>
                    <p><strong>Email:</strong> <span class="text-white">contactsnsgroup2@gmail.com</span></p>
                </div>
                <div class="social-links d-flex mt-4">
                    <a href="#"><i class="bi bi-twitter-x"></i></a>
                    <a href="#"><i class="bi bi-facebook"></i></a>
                    <a href="#"><i class="bi bi-instagram"></i></a>
                    <a href="#"><i class="bi bi-linkedin"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 footer-links">
                <h4>Liens Utiles</h4>
                <ul>
                    <li><a href="#">Accueil</a></li>
                    <li><a href="#">À propos</a></li>
                    <li><a href="#">Nos Services</a></li>
                    <li><a href="#">Projets</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-3 footer-links">
                <h4>Nos Filiales</h4>
                <ul>
                    <li><a href="#">STRATIX</a></li>
                    <li><a href="#">INFLUXE</a></li>
                    <li><a href="#">SOS COMMUNICATION</a></li>
                    <li><a href="#">NS ACADEMY</a></li>
                </ul>
            </div>

            <div class="col-lg-4 col-md-12 footer-newsletter">
                <h4>Notre Newsletter</h4>
                <p class="newsletter-text">Restez informé des dernières innovations et impacts de NS GROUP.</p>
                <form action="#" method="post" class="php-email-form">
                    <div class="newsletter-form">
                        <input type="email" name="email" placeholder="Votre adresse email">
                        <input type="submit" value="S'abonner">
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="container copyright text-center mt-5">
        <p>© <span>Copyright</span> <strong class="px-1 sitename">NS GROUP</strong> <span>Tout droits réservés</span></p>
    </div>
</footer>
  <!-- Scroll Top -->
  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <!-- Vendor JS Files -->
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/php-email-form/validate.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/purecounter/purecounter_vanilla.js"></script>
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>

  <!-- Main JS File -->
  <script src="assets/js/main.js"></script>

  <script>
function toggleDropdown() {
    document.getElementById("userMenu").classList.toggle("show");
}

// Ferme le menu si on clique ailleurs sur la page
window.onclick = function(event) {
    if (!event.target.closest('.user-dropdown-wrapper')) {
        const menu = document.getElementById("userMenu");
        if (menu && menu.classList.contains('show')) {
            menu.classList.remove('show');
        }
    }
}
</script>
</body>

</html>