<?php
/**
 * NS GROUP — Traitement des demandes de consultation
 * Enregistre la demande en base de données et notifie le super-admin par email
 */

// ─── Configuration ────────────────────────────────────────────────────────────
define('ADMIN_EMAIL', 'superadmin@nsgroup.com');   // ← Email du super-admin
define('SITE_NAME',   'NS GROUP');
define('SITE_URL',    'https://nsgroup.com');       // ← URL de votre site

// ─── Connexion BDD — utilise $conn fourni par db_config.php ──────────────────
require_once 'db_config.php';
// $conn est maintenant disponible (PDO initialisé dans db_config.php)

// ─── Sécurité : POST uniquement ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.php');
    exit;
}

// ─── Récupération & nettoyage des données ─────────────────────────────────────
function clean(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

$last_name  = clean($_POST['last_name']  ?? '');
$first_name = clean($_POST['first_name'] ?? '');
$email      = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$phone      = clean($_POST['phone']      ?? '');
$expertise  = clean($_POST['expertise']  ?? '');
$experience = clean($_POST['experience'] ?? '');
$message    = clean($_POST['message']    ?? '');

// ─── Validation ───────────────────────────────────────────────────────────────
$errors = [];
if (empty($last_name))  $errors[] = 'Le nom est requis.';
if (empty($first_name)) $errors[] = 'Le prénom est requis.';
if (!$email)            $errors[] = 'Adresse email invalide.';
if (empty($expertise))  $errors[] = "Le domaine d'expertise est requis.";
if (empty($experience)) $errors[] = "Les années d'expérience sont requises.";
if (empty($message))    $errors[] = 'Le message de présentation est requis.';

if (!empty($errors)) {
    $err = urlencode(implode(' | ', $errors));
    header("Location: ../register.php?error_consultant=$err");
    exit;
}

// ─── Création de la table si elle n'existe pas ────────────────────────────────
try {
    $conn->exec("
        CREATE TABLE IF NOT EXISTS consultant_requests (
            id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            last_name   VARCHAR(100)  NOT NULL,
            first_name  VARCHAR(100)  NOT NULL,
            email       VARCHAR(255)  NOT NULL,
            phone       VARCHAR(30)   DEFAULT NULL,
            expertise   VARCHAR(100)  NOT NULL,
            experience  VARCHAR(20)   NOT NULL,
            message     TEXT          NOT NULL,
            status      ENUM('pending','reviewed','approved','rejected') DEFAULT 'pending',
            created_at  DATETIME      DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
} catch (Exception $e) {
    error_log('[NS GROUP] Table creation failed: ' . $e->getMessage());
    header('Location: ../register.php?error=db');
    exit;
}

// ─── Vérifier si une demande est déjà en attente pour cet email ───────────────
$stmt = $conn->prepare("SELECT id, status FROM consultant_requests WHERE email = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$email]);
$existing = $stmt->fetch();

if ($existing && in_array($existing['status'], ['pending', 'approved'])) {
    header('Location: ../register.php?error_consultant=already_sent');
    exit;
}

// ─── Insertion en base ────────────────────────────────────────────────────────
try {
    $insert = $conn->prepare("
        INSERT INTO consultant_requests (last_name, first_name, email, phone, expertise, experience, message)
        VALUES (:last_name, :first_name, :email, :phone, :expertise, :experience, :message)
    ");
    $insert->execute([
        ':last_name'  => $last_name,
        ':first_name' => $first_name,
        ':email'      => $email,
        ':phone'      => $phone,
        ':expertise'  => $expertise,
        ':experience' => $experience,
        ':message'    => $message,
    ]);
    $request_id = $conn->lastInsertId();
} catch (Exception $e) {
    error_log('[NS GROUP] Insert failed: ' . $e->getMessage());
    header('Location: ../register.php?error=db&msg=' . urlencode($e->getMessage()));
    exit;
}

// ─── Labels lisibles ──────────────────────────────────────────────────────────
$expertise_labels = [
    'strategie' => "Stratégie d'entreprise",
    'finance'   => 'Finance & Investissement',
    'digital'   => 'Transformation Digitale',
    'rh'        => 'Ressources Humaines',
    'marketing' => 'Marketing & Communication',
    'juridique' => 'Juridique & Conformité',
    'autre'     => 'Autre',
];
$expertise_label = $expertise_labels[$expertise] ?? $expertise;

$experience_labels = [
    '1-3'  => '1 – 3 ans',
    '3-5'  => '3 – 5 ans',
    '5-10' => '5 – 10 ans',
    '10+'  => '10 ans et plus',
];
$experience_label = $experience_labels[$experience] ?? $experience;

// ─── Email au super-admin ─────────────────────────────────────────────────────
$admin_subject = "[NS GROUP] Nouvelle demande consultant — $first_name $last_name";
$admin_body = "<!DOCTYPE html><html lang='fr'><head><meta charset='UTF-8'>
<style>
  body{font-family:Arial,sans-serif;background:#f5f5f5;margin:0;padding:20px}
  .container{background:#fff;max-width:600px;margin:auto;border-radius:10px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08)}
  .header{background:#0D0D0D;padding:28px 32px;text-align:center}
  .header h1{color:#C9A96E;font-size:22px;margin:0;letter-spacing:2px}
  .header p{color:#888;font-size:12px;margin:6px 0 0}
  .badge{display:inline-block;background:#ff5e1420;color:#ff5e14;border:1px solid #ff5e1440;border-radius:20px;padding:4px 14px;font-size:11px;letter-spacing:1px;text-transform:uppercase;margin:20px 32px 0}
  .content{padding:16px 32px 32px}
  .field{margin-bottom:18px}
  .field label{display:block;font-size:11px;color:#999;text-transform:uppercase;letter-spacing:1px;margin-bottom:4px}
  .field span{display:block;font-size:15px;color:#222;font-weight:600}
  .message-box{background:#f9f9f9;border-left:3px solid #C9A96E;border-radius:4px;padding:14px 16px;font-size:14px;color:#444;line-height:1.7;margin-top:6px}
  .btn{display:inline-block;background:#C9A96E;color:#0D0D0D;text-decoration:none;padding:12px 26px;border-radius:8px;font-weight:700;font-size:14px;margin-top:24px}
  .footer{background:#f0f0f0;padding:16px 32px;font-size:11px;color:#aaa;text-align:center}
  hr{border:none;border-top:1px solid #eee;margin:20px 0}
</style></head><body>
<div class='container'>
  <div class='header'><h1>NS GROUP</h1><p>Nouvelle demande de collaboration</p></div>
  <div class='badge'>🔔 Demande en attente de validation</div>
  <div class='content'>
    <p style='color:#555;font-size:14px;margin-bottom:24px;margin-top:12px;'>Un professionnel souhaite rejoindre NS GROUP en tant que consultant.</p>
    <hr>
    <div class='field'><label>Identité</label><span>$first_name $last_name</span></div>
    <div class='field'><label>Email</label><span><a href='mailto:$email' style='color:#C9A96E'>$email</a></span></div>"
    . (!empty($phone) ? "<div class='field'><label>Téléphone</label><span>$phone</span></div>" : "") .
    "<div class='field'><label>Domaine d'expertise</label><span>$expertise_label</span></div>
    <div class='field'><label>Expérience</label><span>$experience_label</span></div>
    <div class='field'><label>Message</label><div class='message-box'>$message</div></div>
    <hr>
    <p style='font-size:12px;color:#aaa'>Réf : <strong>#$request_id</strong> — " . date('d/m/Y à H:i') . "</p>
    <a href='" . SITE_URL . "/admin/consultant_requests.php' class='btn'>Voir dans l'administration →</a>
  </div>
  <div class='footer'>© " . date('Y') . " NS GROUP</div>
</div></body></html>";

// ─── Email candidat ───────────────────────────────────────────────────────────
$candidate_subject = "[NS GROUP] Votre demande a bien été reçue";
$candidate_body = "<!DOCTYPE html><html lang='fr'><head><meta charset='UTF-8'>
<style>
  body{font-family:Arial,sans-serif;background:#f5f5f5;margin:0;padding:20px}
  .container{background:#fff;max-width:600px;margin:auto;border-radius:10px;overflow:hidden}
  .header{background:#0D0D0D;padding:28px 32px;text-align:center}
  .header h1{color:#C9A96E;font-size:22px;margin:0;letter-spacing:2px}
  .content{padding:32px}
  .content h2{color:#0D0D0D;font-size:20px;margin-bottom:12px}
  .content p{color:#555;font-size:14px;line-height:1.7;margin-bottom:14px}
  .highlight{background:#fdf8f0;border-left:3px solid #C9A96E;padding:14px 16px;border-radius:4px;font-size:13px;color:#666}
  .footer{background:#f0f0f0;padding:16px 32px;font-size:11px;color:#aaa;text-align:center}
</style></head><body>
<div class='container'>
  <div class='header'><h1>NS GROUP</h1></div>
  <div class='content'>
    <h2>Bonjour $first_name,</h2>
    <p>Nous avons bien reçu votre demande de collaboration en tant que consultant au sein de NS GROUP.</p>
    <p>Notre équipe examinera votre profil et vous répondra sous <strong>48 à 72 heures ouvrées</strong>.</p>
    <div class='highlight'>
      <strong>Récapitulatif :</strong><br><br>
      Domaine : <strong>$expertise_label</strong><br>
      Expérience : <strong>$experience_label</strong><br>
      Référence : <strong>#$request_id</strong>
    </div>
    <p style='margin-top:20px'>Contact : <a href='mailto:" . ADMIN_EMAIL . "' style='color:#C9A96E'>" . ADMIN_EMAIL . "</a></p>
    <p>Cordialement,<br><strong>L'équipe NS GROUP</strong></p>
  </div>
  <div class='footer'>© " . date('Y') . " NS GROUP — Tous droits réservés.</div>
</div></body></html>";

// ─── Envoi emails ─────────────────────────────────────────────────────────────
$headers = implode("\r\n", [
    'MIME-Version: 1.0',
    'Content-type: text/html; charset=UTF-8',
    'From: NS GROUP <no-reply@nsgroup.com>',
    'X-Mailer: PHP/' . phpversion(),
]);

mail(ADMIN_EMAIL, $admin_subject, $admin_body, $headers);
mail($email, $candidate_subject, $candidate_body, $headers);

// ─── Redirection succès ───────────────────────────────────────────────────────
header('Location: ../register.php?success=consultant');
exit;