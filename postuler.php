<?php
session_start();
include 'includes/db.php';

// Accès réservé aux freelancers connectés
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'freelancer') {
    header('Location: login.php');
    exit();
}

$freelancer_id = $_SESSION['user_id'];
$offre_id = $_GET['offre_id'] ?? 0;

// Vérifier que l'offre existe et est ouverte
$stmt = $pdo->prepare("
    SELECT o.id, o.titre, o.budget, cp.nom_entreprise
    FROM offres o
    JOIN users u ON o.client_id = u.id
    LEFT JOIN client_profiles cp ON u.id = cp.user_id
    WHERE o.id = ? AND o.statut = 'ouvert'
");
$stmt->execute([$offre_id]);
$offre = $stmt->fetch();

if (!$offre) {
    http_response_code(404);
    echo "<div style='padding:50px;text-align:center;color:#e74c3c;font-family:Segoe UI;font-size:1.2rem;'>Offre non trouvée.</div>";
    exit();
}

// Vérifier si déjà postulé
$stmt = $pdo->prepare("SELECT id FROM candidatures WHERE offre_id = ? AND freelancer_id = ?");
$stmt->execute([$offre_id, $freelancer_id]);
if ($stmt->fetch()) {
    echo "<div style='padding:50px;text-align:center;color:#e74c3c;font-family:Segoe UI;font-size:1.2rem;'>Vous avez déjà postulé à cette offre.</div>";
    exit();
}

$error = '';
$success = '';

// Traitement du formulaire
if ($_POST) {
    $cv = $_FILES['cv']['name'] ?? '';
    $lettre_motivation = trim($_POST['lettre_motivation'] ?? '');
    $disponibilite = trim($_POST['disponibilite'] ?? '');
    $tarif_journalier = trim($_POST['tarif_journalier'] ?? '');
    $experience = trim($_POST['experience'] ?? '');

    // Validation
    if (empty($cv) || empty($lettre_motivation) || empty($disponibilite) || empty($tarif_journalier) || empty($experience)) {
        $error = "Tous les champs sont obligatoires.";
    } elseif (!is_numeric($tarif_journalier) || $tarif_journalier <= 0) {
        $error = "Le tarif journalier doit être un nombre supérieur à 0.";
    } elseif ($_FILES['cv']['size'] > 5 * 1024 * 1024) {
        $error = "Le CV ne doit pas dépasser 5 Mo.";
    } else {
        $allowed = ['pdf', 'doc', 'docx'];
        $ext = strtolower(pathinfo($_FILES['cv']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $error = "Le CV doit être au format PDF, DOC ou DOCX.";
        } else {
            $cv_filename = 'cv_' . $freelancer_id . '_' . time() . '.' . $ext;
            $cv_path = 'uploads/' . $cv_filename;
            if (move_uploaded_file($_FILES['cv']['tmp_name'], $cv_path)) {
                $stmt = $pdo->prepare("INSERT INTO candidatures (offre_id, freelancer_id, message_motivation, statut) VALUES (?, ?, ?, 'en_attente')");
                $stmt->execute([$offre_id, $freelancer_id, $lettre_motivation]);
                $success = "Votre candidature a été envoyée avec succès !";
            } else {
                $error = "Erreur lors de l'envoi du CV.";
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
    <title>Postuler à l'offre — FreelancePro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== VARIABLES & RESET ===== */
        :root {
            --light-pink: #f8bbd0;
            --indigo: #3f51b5;
            --sky-blue: #81d4fa;
            --bg: #f0f2f5;
            --text: #333;
            --gray: #666;
            --white: #ffffff;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            background-color: var(--bg);
            color: var(--text);
            line-height: 1.6;
            padding-top: 80px; /* ← Compense le navbar fixe */
        }

        /* ===== NAVBAR ===== */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            background: var(--white);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
            height: 60px; /* ← Hauteur fixe pour l'espacement */
        }
        .navbar .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 15px;
        }
        .navbar-brand a {
            text-decoration: none;
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--indigo);
        }
        .logo-text span {
            color: var(--light-pink);
        }
        .nav-links {
            display: flex;
            list-style: none;
            gap: 20px;
            align-items: center;
        }
        .nav-links a {
            text-decoration: none;
            color: var(--text);
            font-weight: 600;
            transition: color 0.3s;
        }
        .nav-links a:hover,
        .nav-links a.active {
            color: var(--indigo);
        }
        .btn-publish {
            background: var(--light-pink);
            color: var(--indigo) !important;
            padding: 6px 14px;
            border-radius: 30px;
            font-weight: 700;
            border: 2px solid var(--indigo);
            text-decoration: none;
        }
        .btn-publish:hover {
            background: #f48fb1;
        }
        .mobile-menu-btn {
            display: none;
        }

        /* ===== CONTENU ===== */
        .container {
            width: 90%;
            max-width: 800px;
            margin: 0 auto;
            padding: 0 15px;
        }
        .page-content {
            padding: 20px 0 60px;
        }
        .page-header {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        .page-header h1 {
            color: var(--indigo);
            margin-bottom: 10px;
            font-size: 1.8rem;
        }
        .offre-info {
            color: var(--gray);
            font-size: 0.95rem;
        }
        .offre-info strong {
            color: var(--indigo);
        }
        .application-form {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
            color: var(--indigo);
            font-size: 1.05rem;
        }
        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 1rem;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--indigo);
            box-shadow: 0 0 0 3px rgba(63, 81, 181, 0.15);
        }
        textarea.form-control {
            min-height: 140px;
            resize: vertical;
        }
        .file-input {
            padding: 8px;
            border: 1px dashed #ccc;
            border-radius: 8px;
            background: #fafafa;
        }
        .btn-submit {
            background: var(--indigo);
            color: white;
            padding: 14px 28px;
            border: none;
            border-radius: 30px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
        }
        .btn-submit:hover {
            background: #303f9f;
        }
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .alert.error {
            background: #ffebee;
            color: #c62828;
        }
        .alert.success {
            background: #e8f5e9;
            color: #2e7d32;
        }
        .required {
            color: #c62828;
        }
        a {
            color: var(--indigo);
            text-decoration: none;
            font-weight: 600;
        }
        a:hover {
            text-decoration: underline;
        }

        /* ===== FOOTER ===== */
        .footer {
            background: var(--indigo);
            color: white;
            padding: 40px 0 20px;
            margin-top: 60px;
            text-align: center;
        }
        .footer-bottom {
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.2);
            color: #bbb;
            font-size: 0.9rem;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .nav-links {
                flex-direction: column;
                gap: 10px;
            }
            .btn-submit {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>

    <!-- NAVBAR FIXE -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="index.php">
                    <span class="logo-text">Freelance<span>Pro</span></span>
                </a>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Accueil</a></li>
                <li><a href="freelancers.php">Freelancers</a></li>
                <li><a href="offres.php">Offres</a></li>
                <li><a href="a-propos.php">À propos</a></li>
                <li><a href="services.php">Nos services</a></li>
                <li><a href="contact.php">Nous contacter</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role'] === 'client'): ?>
                        <li>
                            <a href="publier-offre.php" class="btn-publish">
                                <i class="fas fa-plus"></i> Publier une offre
                            </a>
                        </li>
                    <?php endif; ?>
                    <li><a href="logout.php">Déconnexion</a></li>
                <?php else: ?>
                    <li><a href="login.php">Connexion</a></li>
                    <li><a href="register.php">Inscription</a></li>
                <?php endif; ?>
            </ul>
            <div class="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>

    <!-- CONTENU -->
    <main class="page-content">
        <div class="container">
            <?php if ($success): ?>
                <div class="alert success"><?= htmlspecialchars($success) ?></div>
                <div style="text-align:center; margin-top:20px;">
                    <a href="offres.php" style="display:inline-block; background:#303f9f; color:white; padding:12px 24px; border-radius:30px; text-decoration:none; font-weight:700;">Retour aux offres</a>
                </div>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="alert error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <div class="page-header">
                    <h1>Postuler à l'offre</h1>
                    <p class="offre-info">
                        <strong><?= htmlspecialchars($offre['titre']) ?></strong> 
                        chez <?= htmlspecialchars($offre['nom_entreprise'] ?? 'une entreprise') ?> 
                        (Budget : <?= number_format($offre['budget'], 0, ',', ' ') ?> €)
                    </p>
                </div>

                <form method="POST" enctype="multipart/form-data" class="application-form">
                    <div class="form-group">
                        <label for="cv">CV <span class="required">*</span></label>
                        <input type="file" id="cv" name="cv" class="form-control file-input" accept=".pdf,.doc,.docx" required>
                        <small style="color: var(--gray); font-size: 0.9rem;">Formats acceptés : PDF, DOC, DOCX (max 5 Mo)</small>
                    </div>

                    <div class="form-group">
                        <label for="lettre_motivation">Lettre de motivation <span class="required">*</span></label>
                        <textarea id="lettre_motivation" name="lettre_motivation" class="form-control" placeholder="Expliquez pourquoi vous êtes le bon candidat..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="experience">Expérience pertinente <span class="required">*</span></label>
                        <textarea id="experience" name="experience" class="form-control" placeholder="Projets similaires, technologies, résultats..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="tarif_journalier">Tarif journalier (en €) <span class="required">*</span></label>
                        <input type="number" id="tarif_journalier" name="tarif_journalier" class="form-control" min="1" step="0.01" placeholder="Ex: 350" required>
                    </div>

                    <div class="form-group">
                        <label for="disponibilite">Disponibilité <span class="required">*</span></label>
                        <select id="disponibilite" name="disponibilite" class="form-control" required>
                            <option value="">-- Sélectionnez --</option>
                            <option value="Immédiate">Disponible immédiatement</option>
                            <option value="1 semaine">Disponible dans 1 semaine</option>
                            <option value="2 semaines">Disponible dans 2 semaines</option>
                            <option value="1 mois">Disponible dans 1 mois</option>
                            <option value="Autre">Autre</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Soumettre ma candidature
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-bottom">
                &copy; 2025 FreelancePro. Tous droits réservés.
            </div>
        </div>
    </footer>

</body>
</html>