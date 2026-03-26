<?php
session_start();
require_once 'db_config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (!empty($email) && !empty($password)) {
        try {
            // Remplacé username par first_name et last_name
            $query = "SELECT id, first_name, last_name, password, role, status FROM users WHERE email = :email LIMIT 1";
            $stmt  = $conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (password_verify($password, $user['password'])) {

                    // Bloquer les comptes rejetés
                    if ($user['status'] === 'rejected') {
                        header("Location: ../login.php?error=rejected");
                        exit();
                    }

                    // Génération du token
                    $token  = bin2hex(random_bytes(32));
                    $update = $conn->prepare("UPDATE users SET token = :token WHERE id = :id");
                    $update->execute(['token' => $token, 'id' => $user['id']]);

                    // Session — on stocke first_name + last_name à la place de username
                    $_SESSION['user_id']    = $user['id'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name']  = $user['last_name'];
                    $_SESSION['username']   = $user['first_name'] . ' ' . $user['last_name']; // compatibilité affichage
                    $_SESSION['email']      = $email;
                    $_SESSION['user_token'] = $token;
                    $_SESSION['role']       = $user['role'];

                    // Redirection selon le rôle
                    if ($user['role'] === 'admin') {
                        header("Location: ../admin_dashboard.php");
                    } elseif ($user['role'] === 'manager') {
                        header("Location: ../manager_dashboard.php");
                    } else {
                        header("Location: ../dashboard.php");
                    }
                    exit();

                } else {
                    header("Location: ../login.php?error=password");
                    exit();
                }
            } else {
                header("Location: ../login.php?error=notfound");
                exit();
            }

        } catch (Exception $e) {
            // En dev : afficher l'erreur. En prod : remplacer par une redirection
            die("Erreur technique : " . $e->getMessage());
        }
    }
}