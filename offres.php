<?php
$page_title = "Offres disponibles — FreelancePro";
include 'includes/db.php';

session_start();
$is_logged = isset($_SESSION['user_id']);
$role = $_SESSION['role'] ?? null;

// Récupérer la catégorie depuis l'URL
$categorie = trim($_GET['categorie'] ?? '');

// Préparer la requête
if (!empty($categorie)) {
    $stmt = $pdo->prepare("
        SELECT o.id, o.titre, o.description, o.budget, o.deadline, o.created_at,
               u.id as client_id,
               COALESCE(cp.nom_entreprise, 'Entreprise') AS nom_entreprise,
               cp.logo,
               o.categorie
        FROM offres o
        JOIN users u ON o.client_id = u.id
        LEFT JOIN client_profiles cp ON u.id = cp.user_id
        WHERE o.statut = 'ouvert'
          AND o.categorie = ?
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$categorie]);
} else {
    $stmt = $pdo->prepare("
        SELECT o.id, o.titre, o.description, o.budget, o.deadline, o.created_at,
               u.id as client_id,
               COALESCE(cp.nom_entreprise, 'Entreprise') AS nom_entreprise,
               cp.logo,
               o.categorie
        FROM offres o
        JOIN users u ON o.client_id = u.id
        LEFT JOIN client_profiles cp ON u.id = cp.user_id
        WHERE o.statut = 'ouvert'
        ORDER BY o.created_at DESC
    ");
    $stmt->execute();
}
$offres = $stmt->fetchAll();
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
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
        .btn-publish-small {
            background: var(--light-pink);
            color: var(--indigo) !important;
            padding: 6px 14px;
            border-radius: 30px;
            font-weight: 700;
            border: 2px solid var(--indigo);
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }
        .btn-publish-small:hover {
            background: #f48fb1;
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
        .filter-badge {
            background: #e8f0fe;
            padding: 8px 16px;
            border-radius: 30px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 25px;
            color: var(--indigo);
            font-weight: 600;
            width: fit-content;
        }
        .filter-badge a {
            color: #d32f2f;
            text-decoration: none;
            margin-left: 12px;
            font-weight: 700;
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

        .offres-list {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }
        .offre-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .offre-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(63, 81, 181, 0.15);
        }
        .offre-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        .entreprise-info {
            display: flex;
            gap: 15px;
            align-items: flex-start;
        }
        .entreprise-logo {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            object-fit: cover;
            border: 1px solid #eee;
        }
        .entreprise-nom {
            color: var(--gray);
            font-size: 0.95rem;
            margin-top: 4px;
        }
        .categorie-tag {
            display: inline-block;
            background: #e8f0fe;
            color: var(--indigo);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            margin-top: 6px;
            font-weight: 600;
        }
        .budget-tag {
            background: var(--sky-blue);
            color: var(--indigo);
            padding: 6px 14px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 1rem;
            white-space: nowrap;
        }
        .offre-body {
            padding: 0 20px 15px;
        }
        .description {
            color: #444;
            line-height: 1.5;
            margin-bottom: 15px;
        }
        .offre-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            color: var(--gray);
            font-size: 0.9rem;
        }
        .meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .offre-footer {
            padding: 0 20px 20px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .btn-view {
            background: var(--indigo);
            color: white;
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.3s;
        }
        .btn-view:hover {
            background: #303f9f;
        }
        .btn-apply {
            background: var(--light-pink);
            color: var(--indigo);
            padding: 10px 16px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            border: 2px solid var(--indigo);
        }
        .btn-apply:hover {
            background: #f48fb1;
        }
        .btn-disabled {
            background: #e0e0e0;
            color: #777;
            padding: 10px 16px;
            border-radius: 30px;
            font-weight: 600;
            display: inline-block;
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
            .offre-header {
                flex-direction: column;
                gap: 15px;
            }
            .budget-tag {
                align-self: flex-start;
            }
            .offre-footer {
                flex-direction: column;
            }
            .btn-view, .btn-apply, .btn-disabled {
                width: 100%;
                text-align: center;
            }
            .nav-links {
                display: none;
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
                <li><a href="freelancers.php">Freelancers</a></li>
                <li><a href="offres.php" class="active">Offres</a></li>
                <li><a href="a-propos.php">À propos</a></li>
                <li><a href="services.php">Nos services</a></li>
                <li><a href="contact.php">Nous contacter</a></li>
                <?php if ($is_logged): ?>
                    <?php if ($role === 'client'): ?>
                        <li><a href="publier-offre.php" class="btn-publish-small"><i class="fas fa-plus"></i> Publier</a></li>
                    <?php endif; ?>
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
                <h1>Offres disponibles</h1>
                <?php if ($is_logged && $role === 'client'): ?>
                    <a href="publier-offre.php" class="btn-publish-small">
                        <i class="fas fa-plus"></i> Publier une offre
                    </a>
                <?php endif; ?>
            </div>

            <?php if (!empty($categorie)): ?>
                <div class="filter-badge">
                    <i class="fas fa-filter"></i> Catégorie : <strong><?= htmlspecialchars($categorie) ?></strong>
                    <a href="offres.php">× Réinitialiser</a>
                </div>
            <?php endif; ?>

            <?php if (empty($offres)): ?>
                <div class="empty-state">
                    <?php if (!empty($categorie)): ?>
                        <i class="fas fa-folder-open"></i>
                        <p>Aucune offre dans la catégorie <strong><?= htmlspecialchars($categorie) ?></strong>.</p>
                        <a href="offres.php">Voir toutes les offres</a>
                    <?php else: ?>
                        <i class="fas fa-briefcase"></i>
                        <p>Aucune offre disponible pour le moment.</p>
                        <?php if (!$is_logged): ?>
                            <p><a href="register.php?role=freelancer">Créez un compte</a> pour être alerté dès la publication de nouvelles missions !</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="offres-list">
                    <?php foreach ($offres as $offre): ?>
                        <div class="offre-card">
                            <div class="offre-header">
                                <div class="entreprise-info">
                                    <img src="uploads/<?= htmlspecialchars($offre['logo'] ?? 'default-logo.jpg') ?>" 
                                         alt="<?= htmlspecialchars($offre['nom_entreprise']) ?>"
                                         class="entreprise-logo">
                                    <div>
                                        <h3><?= htmlspecialchars($offre['titre']) ?></h3>
                                        <p class="entreprise-nom"><?= htmlspecialchars($offre['nom_entreprise']) ?></p>
                                        <?php if (!empty($offre['categorie'])): ?>
                                            <p class="categorie-tag"><?= htmlspecialchars($offre['categorie']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if ($offre['budget']): ?>
                                    <div class="budget-tag">
                                        <?= number_format($offre['budget'], 0, ',', ' ') ?> €
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="offre-body">
                                <p class="description"><?= htmlspecialchars(substr($offre['description'], 0, 200)) ?>...</p>
                                <div class="offre-meta">
                                    <?php if ($offre['deadline']): ?>
                                        <span class="meta-item">
                                            <i class="far fa-calendar-alt"></i>
                                            Deadline : <?= htmlspecialchars(date('d/m/Y', strtotime($offre['deadline']))) ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="meta-item">
                                        <i class="far fa-clock"></i>
                                        Publié le <?= htmlspecialchars(date('d/m/Y', strtotime($offre['created_at']))) ?>
                                    </span>
                                </div>
                            </div>

                            <div class="offre-footer">
                                <a href="detail-offre.php?id=<?= $offre['id'] ?>" class="btn-view">
                                    Voir les détails
                                </a>
                                <?php if ($is_logged && $role === 'freelancer'): ?>
                                    <?php
                                    $stmt2 = $pdo->prepare("SELECT id FROM candidatures WHERE offre_id = ? AND freelancer_id = ?");
                                    $stmt2->execute([$offre['id'], $_SESSION['user_id']]);
                                    $deja_postule = $stmt2->fetch();
                                    ?>
                                    <?php if (!$deja_postule): ?>
                                        <a href="postuler.php?offre_id=<?= $offre['id'] ?>" class="btn-apply">
                                            Postuler
                                        </a>
                                    <?php else: ?>
                                        <span class="btn-disabled">Déjà postulé</span>
                                    <?php endif; ?>
                                <?php endif; ?>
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
                        <li><a href="offres.php">Offres</a></li>
                        <li><a href="freelancers.php">Freelancers</a></li>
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