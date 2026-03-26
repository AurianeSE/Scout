<?php
// Paramètres de connexion
$host     = "localhost";
$db_name  = "mardona_transfert";
$username = "root";
$password = ""; // Par défaut vide sur XAMPP/WAMP rethyce@1234

try {
    // Création de l'instance PDO
    $conn = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8", $username, $password);
    
    // Activation du mode d'erreur pour le débogage
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
} catch(PDOException $exception) {
    // Si la connexion échoue, on renvoie une erreur JSON propre
    header("Content-Type: application/json");
    echo json_encode(["status" => "error", "message" => "Erreur de connexion : " . $exception->getMessage()]);
    exit();
}
?>