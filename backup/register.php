<?php
require_once 'db_config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $last_name  = htmlspecialchars(trim($_POST['last_name']  ?? ''));
    $first_name = htmlspecialchars(trim($_POST['first_name'] ?? ''));
    $email      = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $password   = password_hash(trim($_POST['password']), PASSWORD_BCRYPT);
    $role       = $_POST['role'] ?? 'client';

    // Validation champs vides
    if (empty($last_name) || empty($first_name) || empty($email) || empty($_POST['password'])) {
        header("Location: ../register.php?error=empty");
        exit();
    }

    // Sécurité : seuls 'client' et 'manager' autorisés
    if (!in_array($role, ['client', 'manager'])) { $role = 'client'; }

    // Statut : actif pour client, en attente pour manager
    $status = ($role === 'manager') ? 'pending' : 'active';

    try {
        // Vérifier si l'email existe déjà
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);

        if ($check->rowCount() > 0) {
            header("Location: ../register.php?error=exists");
            exit();
        }

        // Insertion SANS username (colonne supprimée de la table)
        $sql  = "INSERT INTO users (first_name, last_name, email, password, role, status) 
                 VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if ($stmt->execute([$first_name, $last_name, $email, $password, $role, $status])) {
            if ($role === 'manager') {
                header("Location: ../login.php?success=pending");
            } else {
                header("Location: ../login.php?success=registered");
            }
            exit();
        }
    } catch (Exception $e) {
        // Afficher l'erreur en dev — à désactiver en production
        header("Location: ../register.php?error=db&msg=" . urlencode($e->getMessage()));
        exit();
    }
}