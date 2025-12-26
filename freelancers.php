<?php
$page_title = "Freelancers — FreelancePro";
include 'includes/db.php';

session_start();
$is_logged = isset($_SESSION['user_id']);
$logged_user_id = $_SESSION['user_id'] ?? null;
?>

<?php
$stmt = $pdo->prepare("
    SELECT u.id, fp.nom, fp.prenom, fp.photo, fp.biographie, fp.competences
    FROM users u
    JOIN freelancer_profiles fp ON u.id = fp.user_id
    WHERE u.role = 'freelancer'
    ORDER BY u.created_at DESC
");
$stmt->execute();
$freelancers = $stmt->fetchAll();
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
            padding-top: 80px;
        }
        .container {
            width: 90%;
            max-width: 1200px;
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
            transition: color 0.3s;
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
        .btn-signup:hover {
            background: #4fc3f7;
        }

        /* ===== CONTENU ===== */
        .page-content {
            padding: 20px 0 60px;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .page-header h1 {
            color: var(--indigo);
            font-size: 1.8rem;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
        }
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #d0d0d0;
        }
        .empty-state a {
            color: var(--indigo);
            text-decoration: none;
            font-weight: 700;
        }
        .empty-state a:hover {
            text-decoration: underline;
        }

        /* Grille de freelancers */
        .freelancers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }
        .freelancer-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            text-align: center;
        }
        .freelancer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(63, 81, 181, 0.15);
        }
        .freelancer-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin: -50px auto 15px;
            border: 4px solid var(--white);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .freelancer-info h3 {
            color: var(--indigo);
            margin-bottom: 8px;
            font-size: 1.3rem;
        }
        .freelancer-role {
            color: var(--gray);
            font-size: 0.95rem;
            margin-bottom: 15px;
        }
        .biographie {
            color: #444;
            padding: 0 15px 15px;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        .competences {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            padding: 0 15px 15px;
        }
        .competence-tag {
            background: #e8f0fe;
            color: var(--indigo);
            padding: 6px 12px;
            border-radius: 30px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .freelancer-footer {
            padding: 0 15px 20px;
        }
        .btn-view {
            background: var(--indigo);
            color: white;
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
            transition: background 0.3s;
        }
        .btn-view:hover {
            background: #303f9f;
        }

        /* ===== FOOTER ===== */
        .footer {
            background: var(--indigo);
            color: white;
            padding: 40px 0 20px;
            margin-top: 60px;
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

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .freelancers-grid {
                grid-template-columns: 1fr;
            }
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
                <li><a href="freelancers.php" class="active">Freelancers</a></li>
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
        </div>
    </nav>

    <!-- CONTENU -->
    <main class="page-content">
        <div class="container">
            <div class="page-header">
                <h1>Nos freelancers</h1>
            </div>

            <?php if (empty($freelancers)): ?>
                <div class="empty-state">
                    <i class="fas fa-user-tie"></i>
                    <p>Aucun freelancer inscrit pour le moment.</p>
                    <?php if (!$is_logged): ?>
                        <p><a href="register.php?role=client">Publiez une offre</a> et attirez des talents !</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="freelancers-grid">
                    <?php foreach ($freelancers as $f): ?>
                        <div class="freelancer-card">
                            <img src="uploads/<?= htmlspecialchars($f['photo'] ?? 'default.jpg') ?>" 
                                 alt="<?= htmlspecialchars($f['prenom'] . ' ' . $f['nom']) ?>"
                                 class="freelancer-photo">
                            <div class="freelancer-info">
                                <h3><?= htmlspecialchars($f['prenom'] . ' ' . $f['nom']) ?></h3>
                                <p class="freelancer-role">Freelancer</p>
                            </div>
                            <div class="biographie">
                                <?= htmlspecialchars(substr($f['biographie'] ?? '', 0, 120)) ?>...
                            </div>
                            <?php if (!empty($f['competences'])): ?>
                                <div class="competences">
                                    <?php
                                    $tags = array_slice(explode(',', $f['competences']), 0, 4);
                                    foreach ($tags as $tag):
                                        $tag = trim($tag);
                                        if ($tag):
                                    ?>
                                        <span class="competence-tag"><?= htmlspecialchars($tag) ?></span>
                                    <?php
                                        endif;
                                    endforeach;
                                    ?>
                                </div>
                            <?php endif; ?>
                            <div class="freelancer-footer">
                                <a href="profil.php?id=<?= $f['id'] ?>" class="btn-view">Voir le profil</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h4>FreelancePro</h4>
                    <p>La plateforme de mise en relation entre freelancers et entreprises.</p>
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
                        <li><a href="#">Aide</a></li>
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