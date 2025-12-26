<?php
include 'includes/db.php';
$error = '';

if ($_POST) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email invalide.";
    } elseif (strlen($password) < 6) {
        $error = "Mot de passe trop court (min 6 caractères).";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Cet email est déjà utilisé.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("INSERT INTO users (email, password, role) VALUES (?, ?, ?)");
                $stmt->execute([$email, $hash, $role]);
                $user_id = $pdo->lastInsertId();

                if ($role === 'freelancer') {
                    $pdo->prepare("INSERT INTO freelancer_profiles (user_id, nom, prenom) VALUES (?, '', '')")
                        ->execute([$user_id]);
                } elseif ($role === 'client') {
                    $pdo->prepare("INSERT INTO client_profiles (user_id, nom_entreprise) VALUES (?, '')")
                        ->execute([$user_id]);
                }

                $pdo->commit();
                header('Location: login.php?registered=1');
                exit();
            } catch (Exception $e) {
                $pdo->rollback();
                $error = "Erreur lors de l'inscription.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription — FreelancePro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --light-pink: #f8bbd0;
            --indigo: #3f51b5;
            --sky-blue: #81d4fa;
            --bg: #f0f2f5;
            --text: #333;
            --gray: #666;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--bg) 0%, #e8eaf6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .auth-container {
            background: white;
            width: 100%;
            max-width: 450px;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(63, 81, 181, 0.2);
            text-align: center;
            border-top: 4px solid var(--indigo);
        }
        .auth-container h2 {
            color: var(--indigo);
            margin-bottom: 25px;
            font-size: 2rem;
        }
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text);
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 12px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--indigo);
            box-shadow: 0 0 0 3px rgba(63, 81, 181, 0.15);
        }
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: var(--sky-blue);
            color: var(--indigo);
            border: 2px solid var(--indigo);
            border-radius: 50px;
            font-size: 1.05rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-submit:hover {
            background: #4fc3f7;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(63, 81, 181, 0.2);
        }
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .auth-links {
            margin-top: 25px;
            font-size: 0.95rem;
            color: var(--gray);
        }
        .auth-links a {
            color: var(--indigo);
            text-decoration: none;
            font-weight: 700;
            margin: 0 4px;
        }
        .auth-links a:hover {
            text-decoration: underline;
        }
        .logo {
            color: var(--indigo);
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 15px;
        }
        .logo span {
            color: var(--light-pink);
        }
        @media (max-width: 480px) {
            .auth-container {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="logo">Freelance<span>Pro</span></div>
        <h2>Inscription</h2>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="role">Je suis :</label>
                <select id="role" name="role" required>
                    <option value="">-- Sélectionnez --</option>
                    <option value="freelancer">Freelancer</option>
                    <option value="client">Client (Entreprise)</option>
                </select>
            </div>
            <button type="submit" class="btn-submit">Créer mon compte</button>
        </form>

        <div class="auth-links">
            Déjà inscrit ? <a href="login.php">Se connecter</a>
        </div>
    </div>
</body>
</html>