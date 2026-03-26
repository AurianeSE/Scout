<?php
/**
 * NS GROUP — Traitement des demandes consultant
 * Actions : send_rdv | approve | reject
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'db_config.php';

header('Content-Type: application/json; charset=UTF-8');

/* ============================================================
   1️⃣  SÉCURITÉ
   ============================================================ */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    jsonResponse(false, "Non autorisé");
}

/* ============================================================
   2️⃣  VALIDATION PARAMÈTRES
   ============================================================ */
$action = trim($_POST['action'] ?? '');
$id     = (int)($_POST['id'] ?? 0);

if ($action === '' || $id <= 0) {
    jsonResponse(false, "Paramètres manquants");
}

/* ============================================================
   3️⃣  RÉCUPÉRATION DEMANDE
   ============================================================ */
$stmt = $conn->prepare("SELECT * FROM consultant_requests WHERE id = ?");
$stmt->execute([$id]);
$req = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$req) {
    jsonResponse(false, "Demande introuvable");
}

/* ============================================================
   4️⃣  ROUTER D'ACTIONS
   ============================================================ */
switch ($action) {
    case 'send_rdv':
        sendRdv($conn, $req, $id);
        break;

    case 'approve':
        approveConsultant($conn, $req, $id);
        break;

    case 'reject':
        rejectConsultant($conn, $req, $id);
        break;

    default:
        jsonResponse(false, "Action inconnue");
}

/* ============================================================
   🔵 FONCTIONS
   ============================================================ */

/* ---------- Réponse JSON centralisée ---------- */
function jsonResponse($success, $message = '', $extra = []) {
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));
    exit;
}

/* ---------- Headers Email ---------- */
function getEmailHeaders() {
    return implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        'From: NS GROUP <no-reply@nsgroup.com>',
        'X-Mailer: PHP/' . phpversion(),
    ]);
}

/* ============================================================
   📅 SEND RDV
   ============================================================ */
function sendRdv($conn, $req, $id) {

    $rdv_date   = trim($_POST['rdv_date'] ?? '');
    $rdv_time   = trim($_POST['rdv_time'] ?? '');
    $rdv_format = trim($_POST['rdv_format'] ?? 'Visioconférence');
    $rdv_link   = trim($_POST['rdv_link'] ?? '');
    $rdv_msg    = trim($_POST['rdv_message'] ?? '');

    if ($rdv_date === '' || $rdv_time === '') {
        jsonResponse(false, "Date et heure requises");
    }

    $date_fr = date('d/m/Y', strtotime($rdv_date));

    $subject = "=?UTF-8?B?" . base64_encode("[NS GROUP] Invitation entretien") . "?=";

    $body = "
    <h2>Bonjour {$req['first_name']},</h2>
    <p>Votre entretien est prévu le <b>{$date_fr}</b> à <b>{$rdv_time}</b>.</p>
    <p>{$rdv_msg}</p>
    " . (!empty($rdv_link) ? "<p>Lien RDV : <a href='{$rdv_link}' target='_blank'>{$rdv_link}</a></p>" : "");

    $sent = mail($req['email'], $subject, $body, getEmailHeaders());

    $conn->prepare("
        UPDATE consultant_requests 
        SET status='pending_rdv', rdv_date=?, rdv_time=?, rdv_format=? 
        WHERE id=?
    ")->execute([$rdv_date, $rdv_time, $rdv_format, $id]);

    jsonResponse(true, "RDV envoyé", [
        'email_sent' => $sent,
        'rdv_date' => $rdv_date,
        'rdv_time' => $rdv_time,
        'rdv_format' => $rdv_format
    ]);
}

/* ============================================================
   ✅ APPROVE
   ============================================================ */
function approveConsultant($conn, $req, $id) {

    $temp_password = bin2hex(random_bytes(6));
    $hashed = password_hash($temp_password, PASSWORD_BCRYPT);

    // Vérifie si l'utilisateur existe
    $check = $conn->prepare("SELECT id FROM users WHERE email=?");
    $check->execute([$req['email']]);

    if ($check->fetch()) {
        // Met à jour l'utilisateur existant
        $conn->prepare("
            UPDATE users 
            SET role='manager', status='active', password=? 
            WHERE email=?
        ")->execute([$hashed, $req['email']]);
    } else {
        // Crée un nouvel utilisateur
        $conn->prepare("
            INSERT INTO users 
            (first_name,last_name,email,password,role,status) 
            VALUES (?,?,?,?, 'manager','active')
        ")->execute([
            $req['first_name'],
            $req['last_name'],
            $req['email'],
            $hashed
        ]);
    }

    // Met à jour le statut de la demande
    $conn->prepare("
        UPDATE consultant_requests 
        SET status='approved' 
        WHERE id=?
    ")->execute([$id]);

    // Mail de confirmation
    $subject = "=?UTF-8?B?" . base64_encode("[NS GROUP] Candidature acceptée") . "?=";
    $body = "
        <h2>Félicitations {$req['first_name']} 🎉</h2>
        <p>Email : {$req['email']}</p>
        <p>Mot de passe temporaire : <b>{$temp_password}</b></p>
    ";
    mail($req['email'], $subject, $body, getEmailHeaders());

    // JSON pour la console
    jsonResponse(true, "Consultant approuvé", [
        'temp_password' => $temp_password,
        'email' => $req['email'],
        'first_name' => $req['first_name'],
        'id' => $id
    ]);
}

/* ============================================================
   ❌ REJECT
   ============================================================ */
function rejectConsultant($conn, $req, $id) {

    $reason = htmlspecialchars(trim($_POST['reason'] ?? ''), ENT_QUOTES, 'UTF-8');

    $conn->prepare("
        UPDATE consultant_requests 
        SET status='rejected' 
        WHERE id=?
    ")->execute([$id]);

    $subject = "=?UTF-8?B?" . base64_encode("[NS GROUP] Candidature") . "?=";
    $body = "
        <h2>Bonjour {$req['first_name']},</h2>
        <p>Nous ne pouvons pas donner suite à votre candidature.</p>
        " . (!empty($reason) ? "<p>Motif : {$reason}</p>" : "");

    mail($req['email'], $subject, $body, getEmailHeaders());

    jsonResponse(true, "Consultant rejeté", [
        'email' => $req['email'],
        'first_name' => $req['first_name'],
        'reason' => $reason,
        'id' => $id
    ]);
}