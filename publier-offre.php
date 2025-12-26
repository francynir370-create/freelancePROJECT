<?php
include 'includes/auth.php';
include 'includes/db.php';
require_role('client');

if ($_POST) {
    $titre = trim($_POST['titre']);
    $desc = trim($_POST['description']);
    $budget = !empty($_POST['budget']) ? (float)$_POST['budget'] : null;
    $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;
    $categorie = trim($_POST['categorie'] ?? '');

    // ✅ Vérification du budget
    if (!$titre || !$desc || !$categorie || $budget === null || $budget <= 0) {
        $error = "Tous les champs sont obligatoires. Le budget doit être supérieur à 0.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO offres (client_id, titre, description, categorie, budget, deadline)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$_SESSION['user_id'], $titre, $desc, $categorie, $budget, $deadline]);
        header('Location: offres.php?published=1');
        exit();
    }
}

$categories = [
    'Développement Web',
    'Design Graphique',
    'Rédaction & Traduction',
    'Marketing Digital',
    'Data & IA',
    'Montage Vidéo'
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publier une offre — FreelancePro</title>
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
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body {
            background-color: var(--bg);
            padding-top: 80px;
        }
        .container {
            width: 90%;
            max-width: 700px;
            margin: 0 auto;
            padding: 20px;
        }
        header {
            background: white;
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
        }
        header .container {
            display: flex;
            align-items: center;
        }
        header h1 {
            color: var(--indigo);
            font-size: 1.4rem;
        }
        .form-card {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin-top: 20px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--indigo);
        }
        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
        }
        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }
        .btn-submit {
            background: var(--indigo);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 30px;
            font-weight: 700;
            cursor: pointer;
            font-size: 1.05rem;
        }
        .btn-submit:hover {
            background: #303f9f;
        }
        .alert {
            background: #ffebee;
            color: #c62828;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .form-note {
            text-align: center;
            color: var(--gray);
            font-size: 0.95rem;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px dashed #eee;
        }
        footer {
            text-align: center;
            padding: 20px;
            color: var(--gray);
            font-size: 0.9rem;
            margin-top: 30px;
        }
    </style>
</head>
<body>

    <header>
        <div class="container">
            <h1><i class="fas fa-briefcase"></i> Publier une offre</h1>
        </div>
    </header>

    <div class="container">
        <div class="form-card">
            <?php if (isset($error)): ?>
                <div class="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="titre">Titre de l'offre *</label>
                    <input type="text" id="titre" name="titre" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea name="description" class="form-control" required></textarea>
                </div>
                <div class="form-group">
                    <label for="categorie">Catégorie *</label>
                    <select name="categorie" class="form-control" required>
                        <option value="">-- Sélectionnez --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="budget">Budget (en €) *</label>
                    <input type="number" name="budget" class="form-control" step="0.01" min="0.01" required>
                    <small style="color: var(--gray); font-size: 0.9rem;">Montant minimum : 0,01 €</small>
                </div>
                <div class="form-group">
                    <label for="deadline">Date limite (optionnel)</label>
                    <input type="date" name="deadline" class="form-control">
                </div>
                <button type="submit" class="btn-submit">Publier l'offre</button>
            </form>
            <div class="form-note">
                <p>Tous les champs marqués * sont obligatoires.</p>
            </div>
        </div>
    </div>

    <footer>
        <p>&copy; 2025 FreelancePro</p>
    </footer>

</body>
</html>