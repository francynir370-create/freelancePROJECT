<!-- includes/navbar.php -->
<nav class="navbar">
    <div class="container">
        <div class="navbar-brand">
            <a href="index.php">
                <span class="logo-text">Freelance<span>Pro</span></span>
            </a>
        </div>
        <ul class="nav-links" id="navLinks">
            <li><a href="index.php" <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'class="active"' : '' ?>>Accueil</a></li>
            <li><a href="freelancers.php" <?= basename($_SERVER['PHP_SELF']) === 'freelancers.php' ? 'class="active"' : '' ?>>Freelancers</a></li>
            <li><a href="offres.php" <?= basename($_SERVER['PHP_SELF']) === 'offres.php' ? 'class="active"' : '' ?>>Offres</a></li>
            <li><a href="a-propos.php" <?= basename($_SERVER['PHP_SELF']) === 'a-propos.php' ? 'class="active"' : '' ?>>À propos</a></li>
            <li><a href="services.php" <?= basename($_SERVER['PHP_SELF']) === 'services.php' ? 'class="active"' : '' ?>>Nos services</a></li>
            <li><a href="contact.php" <?= basename($_SERVER['PHP_SELF']) === 'contact.php' ? 'class="active"' : '' ?>>Nous contacter</a></li>
            
            <?php if ($is_logged): ?>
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
                    <a href="login.php" <?= in_array(basename($_SERVER['PHP_SELF']), ['login.php', 'register.php']) ? 'class="active"' : '' ?>>Connexion</a>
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