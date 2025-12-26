<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$is_logged = isset($_SESSION['user_id']);
$role = $_SESSION['role'] ?? null;

function is_active($pages) {
    $current = basename($_SERVER['PHP_SELF']);
    if (is_array($pages)) {
        return in_array($current, $pages) ? 'class="active"' : '';
    }
    return $current === $pages ? 'class="active"' : '';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'FreelancePro' ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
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

            <ul class="nav-links" id="navLinks">
                <li><a href="index.php" <?= is_active('index.php') ?>>Accueil</a></li>
                <li><a href="a-propos.php" <?= is_active('a-propos.php') ?>>À propos</a></li>
                <li><a href="services.php" <?= is_active('services.php') ?>>Nos services</a></li>
                <li><a href="contact.php" <?= is_active('contact.php') ?>>Nous contacter</a></li>
                
                <?php if ($is_logged): ?>
                    <li><a href="profil.php" <?= is_active('profil.php') ?>>Mon Profil</a></li>
                    <li><a href="messages.php" <?= is_active('messages.php') ?>>Messages</a></li>
                    <?php if ($role === 'client'): ?>
                        <li>
                            <a href="publier-offre.php" class="btn-publish">
                                <i class="fas fa-plus"></i> Publier une offre
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item-right">
                        <a href="logout.php" class="btn-logout">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item-right">
                        <a href="login.php" <?= is_active(['login.php', 'register.php']) ? 'class="active"' : '' ?>>Connexion</a>
                    </li>
                    <li class="nav-item-right">
                        <a href="register.php" class="btn-signup">Inscription</a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>