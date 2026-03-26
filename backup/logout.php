<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once 'db_config.php';

// Récupération du token (soit via Headers, soit via JSON)
$headers = apache_request_headers();
$token = isset($headers['Authorization']) ? $headers['Authorization'] : null;

if (!$token) {
    $data = json_decode(file_get_contents("php://input"));
    $token = isset($data->token) ? $data->token : null;
}

if (!empty($token)) {
    try {
        // On supprime le token de la base de données pour déconnecter l'utilisateur
        $query = "UPDATE users SET token = NULL WHERE token = :token";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(":token", $token);
        $stmt->execute();

        // Même si le token n'existait pas, on confirme la sortie
        echo json_encode([
            "status" => "success",
            "message" => "Déconnexion réussie."
        ]);

    } catch(Exception $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Erreur lors de la déconnexion."]);
    }
} else {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Token manquant."]);
}
?>