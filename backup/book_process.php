<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'db_config.php';

// ---------------------------------------------------------------
// SÉCURITÉ — Vérification session et méthode
// ---------------------------------------------------------------
if (!isset($_SESSION['user_id']) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ---------------------------------------------------------------
// CHARGEMENT DOMPDF (optionnel)
// ---------------------------------------------------------------
$autoload_path = '../dompdf/dompdf-3.1.4/dompdf/autoload.inc.php';
if (file_exists($autoload_path)) {
    require_once $autoload_path;
}

use Dompdf\Dompdf;
use Dompdf\Options;


// Récupère les services cochés et les joint
$services_raw = $_POST['services'] ?? [];
$other_detail = htmlspecialchars($_POST['other_need_details'] ?? '');

// Si "Autre demande spécifique" est coché et qu'un détail est fourni, on le remplace
$services_clean = array_map('htmlspecialchars', $services_raw);
if (in_array('Autre demande spécifique', $services_clean) && !empty($other_detail)) {
    $services_clean = array_map(function($s) use ($other_detail) {
        return $s === 'Autre demande spécifique' ? $other_detail : $s;
    }, $services_clean);
}
// ---------------------------------------------------------------
// RÉCUPÉRATION ET NETTOYAGE DES DONNÉES POST
// ---------------------------------------------------------------
$last_name   = trim(htmlspecialchars($_POST['last_name']  ?? ''));
$first_name  = trim(htmlspecialchars($_POST['first_name'] ?? ''));
$user_email  = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
$phone       = htmlspecialchars($_POST['full_phone']    ?? '');
$company     = htmlspecialchars($_POST['company']       ?? 'Particulier');
$need = !empty($services_clean) ? implode(', ', $services_clean) : 'Diagnostic Stratégique';
$format      = htmlspecialchars($_POST['format']        ?? 'online');
$description = htmlspecialchars($_POST['description']   ?? '');
$book_date   = $_POST['book_date'] ?? '';
$book_time   = $_POST['book_time'] ?? '';

// Recompose le nom complet
$display_username = trim($first_name . ' ' . $last_name);
if (empty($display_username)) {
    $display_username = 'Client';
}

// ---------------------------------------------------------------
// VALIDATION DES CHAMPS OBLIGATOIRES
// ---------------------------------------------------------------
if (empty($phone) || empty($need) || empty($book_date) || empty($book_time)) {
    header("Location: ../consultation.php?error=empty_fields");
    exit();
}

// ---------------------------------------------------------------
// TRAITEMENT PRINCIPAL
// ---------------------------------------------------------------
try {

    // 1. Mise à jour du profil utilisateur (nom, prénom, email)
    $stmt_profile = $conn->prepare("
        UPDATE users 
        SET first_name = ?, last_name = ?, email = ? 
        WHERE id = ?
    ");
    $stmt_profile->execute([$first_name, $last_name, $user_email, $user_id]);

    // Met à jour la session
    $_SESSION['username'] = $display_username;

    // 2. Vérification si premier RDV (gratuit)
    $check = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE user_id = ? AND is_free = 1");
    $check->execute([$user_id]);
    $is_free = ($check->fetchColumn() == 0) ? 1 : 0;
    $is_paid = ($is_free == 0) ? 1 : 0;

    // 3. Enregistrement du rendez-vous
    $stmt_appt = $conn->prepare("
        INSERT INTO appointments 
            (user_id, company, phone, need, format, description, book_date, book_time, is_free, is_paid, is_completed)
        VALUES 
            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)
    ");
    $stmt_appt->execute([
        $user_id, $company, $phone, $need,
        $format, $description, $book_date, $book_time,
        $is_free, $is_paid
    ]);

    // 4. Lien Google Calendar
    $clean_date = str_replace('-', '', $book_date);
    $clean_time = str_replace(':', '', $book_time);
    $dt_start   = $clean_date . 'T' . $clean_time . '00';
    $gcal_link  = "https://www.google.com/calendar/render?action=TEMPLATE"
                . "&text="    . urlencode("Diagnostic NS GROUP")
                . "&dates=$dt_start/$dt_start"
                . "&details=" . urlencode($need);

    // 5. Génération PDF (si dompdf disponible)
    $pdf_content = null;
    if (class_exists('DOMDocument') && class_exists('Dompdf\Dompdf')) {
        try {
            $options = new Options();
            $options->set('isRemoteEnabled', true);
            $dompdf = new Dompdf($options);

            $html_pdf = "
                <h1>NS GROUP</h1>
                <p>Confirmation pour $display_username</p>
                <p>RDV le $book_date à $book_time</p>
                <p>Besoin : $need</p>
                <p>Format : $format</p>
            ";
            $dompdf->loadHtml($html_pdf);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $pdf_content = $dompdf->output();
        } catch (Exception $e) {
            $pdf_content = null; // Échec silencieux
        }
    }

    // 6. Envoi de l'email de confirmation
    $boundary = md5(time());
    $headers  = "From: NS GROUP <contact@nsgroup.bj>\r\n";

    if ($pdf_content) {
        // Email avec PDF en pièce jointe
        $headers .= "MIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"$boundary\"";
        $msg  = "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n";
        $msg .= "
            <h2>Félicitations $display_username !</h2>
            <p>Votre RDV est confirmé. Retrouvez le récapitulatif en pièce jointe.</p>
            <p><strong>Date :</strong> $book_date à $book_time</p>
            <p><strong>Besoin :</strong> $need</p>
            <a href='$gcal_link'>📅 Ajouter à mon agenda Google</a>
        \r\n";
        $msg .= "--$boundary\r\n";
        $msg .= "Content-Type: application/pdf; name=\"Recap_NSGroup.pdf\"\r\n";
        $msg .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $msg .= chunk_split(base64_encode($pdf_content)) . "\r\n";
        $msg .= "--$boundary--";
    } else {
        // Email simple sans PDF
        $headers .= "Content-Type: text/html; charset=UTF-8";
        $msg = "
            <h2>Félicitations $display_username !</h2>
            <p>Votre RDV est confirmé pour le <strong>$book_date</strong> à <strong>$book_time</strong>.</p>
            <p><strong>Besoin :</strong> $need</p>
            <a href='$gcal_link'>📅 Ajouter à mon agenda Google</a>
        ";
    }

    mail($user_email, "Confirmation de Diagnostic - NS GROUP", $msg, $headers);

    // 7. Redirection succès
    header("Location: ../dashboard.php?booking=success");
    exit();

} catch (Exception $e) {
    header("Location: ../consultation.php?error=db&msg=" . urlencode($e->getMessage()));
    exit();
}
?>