<?php
$page_title = "Profil — FreelancePro";
include 'includes/db.php';

session_start();
$is_logged = isset($_SESSION['user_id']);
$logged_user_id = $_SESSION['user_id'] ?? null;

// Fonction autonome : récupère utilisateur + profil selon rôle
function get_user_profile($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT id, email, role, created_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if (!$user) return null;

    if ($user['role'] === 'freelancer') {
        $stmt = $pdo->prepare("SELECT * FROM freelancer_profiles WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $profile = $stmt->fetch();
        $user['profile'] = $profile ?: [];
    } elseif ($user['role'] === 'client') {
        $stmt = $pdo->prepare("SELECT * FROM client_profiles WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $profile = $stmt->fetch();
        $user['profile'] = $profile ?: [];
    }
    return $user;
}

// Fonction : créer ou récupérer une conversation
function get_or_create_conversation($pdo, $user1_id, $user2_id) {
    if ($user1_id == $user2_id) return null;
    if ($user1_id > $user2_id) [$user1_id, $user2_id] = [$user2_id, $user1_id];
    $stmt = $pdo->prepare("SELECT id FROM conversations WHERE user1_id = ? AND user2_id = ?");
    $stmt->execute([$user1_id, $user2_id]);
    $conv = $stmt->fetch();
    if ($conv) return $conv['id'];
    $stmt = $pdo->prepare("INSERT INTO conversations (user1_id, user2_id) VALUES (?, ?)");
    $stmt->execute([$user1_id, $user2_id]);
    return $pdo->lastInsertId();
}

// Déterminer l'utilisateur à afficher
$user_id = $_GET['id'] ?? ($is_logged ? $logged_user_id : null);
if (!$user_id) {
    header('Location: index.php');
    exit();
}

$profile_user = get_user_profile($pdo, $user_id);
if (!$profile_user) {
    http_response_code(404);
    die("<div style='padding:50px;text-align:center;color:#e74c3c;'>Utilisateur introuvable.</div>");
}

$role = $profile_user['role'];
$profile = $profile_user['profile'] ?? [];
$is_owner = ($is_logged && $logged_user_id == $user_id);

// Traitement de la mise à jour du profil
if ($_POST && $is_owner) {
    try {
        if ($role === 'freelancer') {
            $nom = trim($_POST['nom'] ?? '');
            $prenom = trim($_POST['prenom'] ?? '');
            $biographie = trim($_POST['biographie'] ?? '');
            $competences = trim($_POST['competences'] ?? '');
            $portfolio = trim($_POST['portfolio'] ?? '');

            $photo = 'default.jpg';
            if (isset($profile['photo']) && $profile['photo'] !== 'default.jpg') {
                $photo = $profile['photo'];
            }
            if (!empty($_FILES['photo']['name'])) {
                $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                if (in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif'])) {
                    $photo = 'pdp_' . time() . '.' . strtolower($ext);
                    move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $photo);
                }
            }

            $stmt = $pdo->prepare("
                INSERT INTO freelancer_profiles (user_id, nom, prenom, photo, biographie, competences, portfolio)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                nom = VALUES(nom), prenom = VALUES(prenom), photo = VALUES(photo),
                biographie = VALUES(biographie), competences = VALUES(competences), portfolio = VALUES(portfolio)
            ");
            $stmt->execute([$user_id, $nom, $prenom, $photo, $biographie, $competences, $portfolio]);

        } else {
            $nom_entreprise = trim($_POST['nom_entreprise'] ?? '');
            $secteur = trim($_POST['secteur'] ?? '');
            $description = trim($_POST['description'] ?? '');

            $logo = 'default-logo.jpg';
            if (isset($profile['logo']) && $profile['logo'] !== 'default-logo.jpg') {
                $logo = $profile['logo'];
            }
            if (!empty($_FILES['logo']['name'])) {
                $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
                if (in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif'])) {
                    $logo = 'logo_' . time() . '.' . strtolower($ext);
                    move_uploaded_file($_FILES['logo']['tmp_name'], 'uploads/' . $logo);
                }
            }

            $stmt = $pdo->prepare("
                INSERT INTO client_profiles (user_id, nom_entreprise, secteur, description, logo)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                nom_entreprise = VALUES(nom_entreprise), secteur = VALUES(secteur),
                description = VALUES(description), logo = VALUES(logo)
            ");
            $stmt->execute([$user_id, $nom_entreprise, $secteur, $description, $logo]);
        }

        header('Location: ' . $_SERVER['REQUEST_URI'] . '?updated=1');
        exit();

    } catch (Exception $e) {
        $error = "Erreur lors de la mise à jour.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --light-pink: #f8bbd0;
            --indigo: #3f51b5;
            --sky-blue: #81d4fa;
            --bg: #f0f2f5;
            --text: #333;
            --gray: #666;
            --white: #ffffff;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg);
            color: var(--text);
            line-height: 1.6;
            padding-top: 80px;
        }
        .container {
            width: 90%;
            max-width: 1000px;
            margin: 0 auto;
            padding: 0 15px;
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
        }
        .navbar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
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
        }
        .nav-links a:hover,
        .nav-links a.active {
            color: var(--indigo);
        }
        .btn-signup {
            background: var(--sky-blue);
            color: var(--indigo) !important;
            padding: 6px 14px;
            border-radius: 30px;
            font-weight: 700;
            border: 2px solid var(--indigo);
            text-decoration: none;
        }
        .mobile-menu-btn { display: none; }

        /* ===== PROFIL ===== */
        .page-content { padding: 100px 0 60px; }
        .profile-header {
            display: flex;
            align-items: flex-start;
            gap: 30px;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        .avatar-img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--light-pink);
        }
        .avatar-img.company {
            border-radius: 12px;
        }
        .profile-info h1 {
            color: var(--indigo);
            font-size: 2.2rem;
            margin-bottom: 10px;
        }
        .profile-role {
            color: var(--gray);
            font-size: 1.1rem;
            margin-bottom: 20px;
        }
        .profile-actions {
            margin-top: 15px;
        }
        .btn-message {
            background: var(--indigo);
            color: white;
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-message:hover {
            background: #303f9f;
        }

        /* Formulaire */
        .profile-form {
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
            font-weight: 600;
            color: var(--indigo);
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
        }
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        .form-group small {
            color: var(--gray);
            font-size: 0.9rem;
        }
        .preview-img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-top: 10px;
            border: 2px solid #eee;
        }
        .company-logo {
            border-radius: 8px;
        }
        .btn-save {
            background: var(--indigo);
            color: white;
            padding: 12px 28px;
            border: none;
            border-radius: 30px;
            font-size: 1.05rem;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-save:hover {
            background: #303f9f;
        }

        /* Profil public */
        .public-profile {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        .profile-section {
            margin-bottom: 25px;
        }
        .profile-section h3 {
            color: var(--indigo);
            margin-bottom: 12px;
            font-size: 1.3rem;
        }
        .skills-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .skill-tag {
            background: #e8f0fe;
            color: var(--indigo);
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 0.95rem;
        }
        .portfolio-links a {
            display: block;
            color: var(--indigo);
            text-decoration: none;
            margin-bottom: 8px;
            padding: 8px;
            border-radius: 6px;
            transition: background 0.2s;
        }
        .portfolio-links a:hover {
            background: #f0f4ff;
        }

        /* Alertes */
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        .success {
            background: #e8f5e9;
            color: #2e7d32;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            .avatar-img {
                margin: 0 auto;
            }
            .profile-actions {
                margin-top: 20px;
            }
        }

        /* ===== FOOTER ===== */
        .footer {
            background: var(--indigo);
            color: white;
            padding: 40px 0 20px;
            margin-top: 80px;
        }
        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
        .footer-col h4 {
            margin-bottom: 20px;
            font-size: 1.1rem;
            position: relative;
            padding-bottom: 8px;
        }
        .footer-col h4::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 40px;
            height: 2px;
            background: var(--light-pink);
        }
        .footer-col ul {
            list-style: none;
        }
        .footer-col ul li {
            margin-bottom: 10px;
        }
        .footer-col a {
            color: #d0d9ff;
            text-decoration: none;
        }
        .footer-col a:hover {
            color: white;
        }
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.2);
            color: #bbb;
            font-size: 0.9rem;
        }
        .footer-bottom a {
            color: #d0d9ff;
            margin: 0 8px;
            text-decoration: none;
        }
        .footer-bottom a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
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
                <?php if ($is_logged): ?>
                    <li><a href="logout.php">Déconnexion</a></li>
                <?php else: ?>
                    <li><a href="login.php">Connexion</a></li>
                    <li><a href="register.php" class="btn-signup">Inscription</a></li>
                <?php endif; ?>
            </ul>
            <div class="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>

    <main class="page-content">
        <div class="container">
            <?php if (isset($_GET['updated'])): ?>
                <div class="alert success">Votre profil a été mis à jour avec succès !</div>
            <?php endif; ?>

            <div class="profile-header">
                <div class="profile-avatar">
                    <?php if ($role === 'freelancer'): ?>
                        <img src="uploads/<?= htmlspecialchars($profile['photo'] ?? 'default.jpg') ?>" 
                             alt="Photo de profil" class="avatar-img">
                    <?php else: ?>
                        <img src="uploads/<?= htmlspecialchars($profile['logo'] ?? 'default-logo.jpg') ?>" 
                             alt="Logo de l'entreprise" class="avatar-img company">
                    <?php endif; ?>
                </div>
                <div class="profile-info">
                    <h1>
                        <?php if ($role === 'freelancer'): ?>
                            <?= htmlspecialchars(($profile['prenom'] ?? '') . ' ' . ($profile['nom'] ?? '')) ?>
                        <?php else: ?>
                            <?= htmlspecialchars($profile['nom_entreprise'] ?? 'Entreprise') ?>
                        <?php endif; ?>
                    </h1>
                    <p class="profile-role">
                        <?= $role === 'freelancer' ? 'Freelancer' : 'Client / Entreprise' ?>
                    </p>
                    <?php if (!$is_owner && $is_logged): ?>
                        <div class="profile-actions">
                            <a href="conversation.php?id=<?= get_or_create_conversation($pdo, $logged_user_id, $user_id) ?>" 
                               class="btn-message">
                                <i class="fas fa-comment-dots"></i> Envoyer un message
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="profile-content">
                <?php if ($is_owner): ?>
                    <form method="POST" enctype="multipart/form-data" class="profile-form">
                        <?php if ($role === 'freelancer'): ?>
                            <div class="form-group">
                                <label>Prénom</label>
                                <input type="text" name="prenom" value="<?= htmlspecialchars($profile['prenom'] ?? '') ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Nom</label>
                                <input type="text" name="nom" value="<?= htmlspecialchars($profile['nom'] ?? '') ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Biographie</label>
                                <textarea name="biographie" placeholder="Parlez de vous..."><?= htmlspecialchars($profile['biographie'] ?? '') ?></textarea>
                            </div>
                            <div class="form-group">
                                <label>Compétences</label>
                                <textarea name="competences" placeholder="Ex: PHP, Laravel, Vue.js"><?= htmlspecialchars($profile['competences'] ?? '') ?></textarea>
                                <small>Séparez par des virgules</small>
                            </div>
                            <div class="form-group">
                                <label>Portfolio (liens)</label>
                                <textarea name="portfolio" placeholder="https://monsite.com, https://github.com/..."><?= htmlspecialchars($profile['portfolio'] ?? '') ?></textarea>
                            </div>
                            <div class="form-group">
                                <label>Photo de profil</label>
                                <input type="file" name="photo" accept="image/*">
                                <?php if (!empty($profile['photo']) && $profile['photo'] !== 'default.jpg'): ?>
                                    <img src="uploads/<?= htmlspecialchars($profile['photo']) ?>" class="preview-img">
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="form-group">
                                <label>Nom de l'entreprise</label>
                                <input type="text" name="nom_entreprise" value="<?= htmlspecialchars($profile['nom_entreprise'] ?? '') ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Secteur d'activité</label>
                                <input type="text" name="secteur" value="<?= htmlspecialchars($profile['secteur'] ?? '') ?>" placeholder="Ex: Tech, Marketing...">
                            </div>
                            <div class="form-group">
                                <label>Description</label>
                                <textarea name="description" placeholder="Présentez votre entreprise..."><?= htmlspecialchars($profile['description'] ?? '') ?></textarea>
                            </div>
                            <div class="form-group">
                                <label>Logo</label>
                                <input type="file" name="logo" accept="image/*">
                                <?php if (!empty($profile['logo']) && $profile['logo'] !== 'default-logo.jpg'): ?>
                                    <img src="uploads/<?= htmlspecialchars($profile['logo']) ?>" class="preview-img company-logo">
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <button type="submit" class="btn-save">Enregistrer les modifications</button>
                    </form>
                <?php else: ?>
                    <div class "public-profile">
                        <?php if ($role === 'freelancer'): ?>
                            <div class="profile-section">
                                <h3>À propos</h3>
                                <p><?= htmlspecialchars($profile['biographie'] ?? 'Aucune biographie.') ?></p>
                            </div>
                            <?php if (!empty($profile['competences'])): ?>
                                <div class="profile-section">
                                    <h3>Compétences</h3>
                                    <div class="skills-tags">
                                        <?php
                                        $skills = explode(',', $profile['competences']);
                                        foreach ($skills as $skill):
                                            $skill = trim($skill);
                                            if ($skill):
                                        ?>
                                            <span class="skill-tag"><?= htmlspecialchars($skill) ?></span>
                                        <?php
                                            endif;
                                        endforeach;
                                        ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($profile['portfolio'])): ?>
                                <div class="profile-section">
                                    <h3>Portfolio</h3>
                                    <div class="portfolio-links">
                                        <?php
                                        $links = explode(',', $profile['portfolio']);
                                        foreach ($links as $link):
                                            $link = trim($link);
                                            if ($link):
                                                $display = strlen($link) > 40 ? substr($link, 0, 37) . '...' : $link;
                                        ?>
                                            <a href="<?= htmlspecialchars($link) ?>" target="_blank" rel="noopener">
                                                <?= htmlspecialchars($display) ?> <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        <?php
                                            endif;
                                        endforeach;
                                        ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="profile-section">
                                <h3>À propos de l'entreprise</h3>
                                <p><?= htmlspecialchars($profile['description'] ?? 'Aucune description.') ?></p>
                            </div>
                            <?php if (!empty($profile['secteur'])): ?>
                                <div class="profile-section">
                                    <h3>Secteur</h3>
                                    <p><?= htmlspecialchars($profile['secteur']) ?></p>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h4>FreelancePro</h4>
                    <p>La plateforme de confiance pour faire matcher talents et projets.</p>
                </div>
                <div class="footer-col">
                    <h4>Liens</h4>
                    <ul>
                        <li><a href="index.php">Accueil</a></li>
                        <li><a href="freelancers.php">Freelancers</a></li>
                        <li><a href="offres.php">Offres</a></li>
                        <li><a href="a-propos.php">À propos</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="#">Aide & FAQ</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                &copy; 2025 FreelancePro. Tous droits réservés.
            </div>
        </div>
    </footer>

</body>
</html>