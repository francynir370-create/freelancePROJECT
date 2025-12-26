<?php
$page_title = "Nos services";
include 'includes/header.php';
?>

<main class="page-content">
    <div class="container">
        <h1>Nos services</h1>
        <div class="services-grid">
            <div class="service-card">
                <div class="service-icon"><i class="fas fa-user-tie"></i></div>
                <h3>Pour les freelancers</h3>
                <p>Créez un profil professionnel, postulez à des offres ciblées, gérez vos candidatures et collaborez en toute sécurité.</p>
            </div>
            <div class="service-card">
                <div class="service-icon"><i class="fas fa-building"></i></div>
                <h3>Pour les entreprises</h3>
                <p>Publiez vos besoins, recevez des candidatures qualifiées, comparez les profils et recrutez le bon talent en quelques clics.</p>
            </div>
            <div class="service-card">
                <div class="service-icon"><i class="fas fa-comments"></i></div>
                <h3>Messagerie sécurisée</h3>
                <p>Échangez directement avec vos interlocuteurs dans un espace privé, sans partager vos coordonnées avant d’être prêt.</p>
            </div>
            <div class="service-card">
                <div class="service-icon"><i class="fas fa-shield-alt"></i></div>
                <h3>Confiance & sécurité</h3>
                <p>Profils vérifiés, système de notation, et modération active pour une expérience fiable et professionnelle.</p>
            </div>
        </div>
    </div>
</main>

<style>
.page-content { padding: 60px 0; }
.services-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 30px;
    margin-top: 30px;
}
.service-card {
    background: white;
    padding: 30px;
    border-radius: 14px;
    text-align: center;
    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
    transition: transform 0.3s;
}
.service-card:hover {
    transform: translateY(-6px);
}
.service-icon {
    font-size: 2.5rem;
    color: var(--indigo);
    margin-bottom: 20px;
}
.service-card h3 {
    color: var(--indigo);
    margin-bottom: 15px;
}
</style>

<?php include 'includes/footer.php'; ?>