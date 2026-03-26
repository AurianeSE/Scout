<?php
/* =============================================================
   get_next_dns.php
   Retourne la prochaine référence DNS disponible (ex: DNS00001)
   en cherchant le max existant dans la table client_files
   ============================================================= */
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

// On cherche le plus grand numéro DNS existant dans les titres
// Format attendu : DNS00001, DNS00002, etc.
$stmt = $conn->query("
    SELECT title FROM client_files
    WHERE title REGEXP '^DNS[0-9]{5}$'
    ORDER BY title DESC
    LIMIT 1
");
$last = $stmt->fetchColumn();

if ($last) {
    // Extraire le numéro et incrémenter
    $num  = (int) substr($last, 3); // 'DNS00042' → 42
    $next = $num + 1;
} else {
    $next = 1;
}

// Formater sur 5 chiffres avec le préfixe DNS
$ref = 'DNS' . str_pad($next, 5, '0', STR_PAD_LEFT);

echo json_encode(['ref' => $ref, 'next_num' => $next]);