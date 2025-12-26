<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
// ... reste du code


// Inclure la BDD (chemin relatif correct)
include '../includes/db.php';

$error = '';

if ($_POST) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Requête admin uniquement
    $stmt = $pdo->prepare("SELECT id, email, password FROM users WHERE email = ? AND role = 'admin'");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        // 🔑 REDIRECTION ABSOLUE VERS admin/index.php
        header('Location: index.php');
        exit(); // ⚠️ Toujours exit() après header()
    } else {
        $error = "Email ou mot de passe incorrect.";
    }
}
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — Connexion</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --light-pink: #f8bbd0;
            --indigo: #3f51b5;
            --sky-blue: #81d4fa;
            --bg: #f0f2f5;
            --text: #333;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: linear-gradient(135deg, var(--bg) 0%, #e8eaf6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: 'Segoe UI', sans-serif;
        }
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(63, 81, 181, 0.2);
            width: 100%;
            max-width: 400px;
            text-align: center;
            border-top: 4px solid var(--indigo);
        }
        h2 {
            color: var(--indigo);
            margin-bottom: 25px;
            font-size: 1.8rem;
        }
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 1rem;
        }
        button {
            width: 100%;
            padding: 12px;
            background: var(--indigo);
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 1.05rem;
            font-weight: 700;
            cursor: pointer;
        }
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .back-home {
            margin-top: 20px;
            display: block;
            color: var(--indigo);
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Administration</h2>
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label for="email">Email admin</label>
                <input type="email" id="email" name="email" value="admin@freelancepro.fr" required>
            </div>
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" value="password" required>
            </div>
            <button type="submit">Se connecter</button>
        </form>
        <a href="../index.php" class="back-home">&larr; Retour au site</a>
    </div>
</body>
</html>