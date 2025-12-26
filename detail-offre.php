<?php
$page_title = "Détail de l'offre — FreelancePro";
include 'includes/db.php';

session_start();
$is_logged = isset($_SESSION['user_id']);
$role = $_SESSION['role'] ?? null;
$user_id = $_SESSION['user_id'] ?? null;

$id = $_GET['id'] ?? 0;
if (!is_numeric($id) || $id <= 0) {
    header('Location: offres.php');
    exit();
}

$stmt = $pdo->prepare("
    SELECT o.*, u.id as client_id, u.email as client_email,
           cp.nom_entreprise, cp.secteur, cp.logo
    FROM offres o
    JOIN users u ON o.client_id = u.id
    LEFT JOIN client_profiles cp ON u.id = cp.user_id
    WHERE o.id = ? AND o.statut = 'ouvert'
");
$stmt->execute([$id]);
$offre = $stmt->fetch();

if (!$offre) {
    http_response_code(404);
    die("<div style='padding:50px;text-align:center;color:#e74c3c;'>Offre non trouvée ou fermée.</div>");
}

// Vérifier si le freelance a déjà postulé
$deja_postule = false;
if ($is_logged && $role === 'freelancer') {
    $stmt = $pdo->prepare("SELECT id FROM candidatures WHERE offre_id = ? AND freelancer_id = ?");
    $stmt->execute([$id, $user_id]);
    $deja_postule = (bool)$stmt->fetch();
}
?>

<?php include 'includes/header.php'; ?>

<main class="page-content">
    <div class="container">
        <a href="offres.php" class="back-link">&larr; Retour aux offres</a>

        <div class="offre-detail-card">
            <div class="offre-header">
                <div>
                    <h1><?= htmlspecialchars($offre['titre']) ?></h1>
                    <div class="entreprise-info">
                        <img src="uploads/<?= htmlspecialchars($offre['logo'] ?? 'default-logo.jpg') ?>" 
                             class="entreprise-logo">
                        <span><strong><?= htmlspecialchars($offre['nom_entreprise'] ?? 'Entreprise') ?></strong></span>
                        <?php if (!empty($offre['secteur'])): ?>
                            <span>• <?= htmlspecialchars($offre['secteur']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="offre-actions">
                    <?php if ($is_logged && $role === 'freelancer'): ?>
                        <?php if (!$deja_postule): ?>
                            <a href="postuler.php?offre_id=<?= $offre['id'] ?>" class="btn-apply">
                                <i class="fas fa-paper-plane"></i> Postuler
                            </a>
                        <?php else: ?>
                            <span class="btn-disabled">
                                <i class="fas fa-check"></i> Déjà postulé
                            </span>
                        <?php endif; ?>
                    <?php elseif (!$is_logged): ?>
                        <a href="login.php" class="btn-apply">
                            <i class="fas fa-sign-in-alt"></i> Connectez-vous pour postuler
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="offre-meta">
                <div class="meta-item">
                    <strong>Budget :</strong>
                    <span>
                        <?php if ($offre['budget']): ?>
                            <?= number_format($offre['budget'], 0, ',', ' ') ?> €
                        <?php else: ?>
                            Sur devis
                        <?php endif; ?>
                    </span>
                </div>
                <?php if (!empty($offre['deadline'])): ?>
                    <div class="meta-item">
                        <strong>Deadline :</strong>
                        <span><?= htmlspecialchars(date('d/m/Y', strtotime($offre['deadline']))) ?></span>
                    </div>
                <?php endif; ?>
                <div class="meta-item">
                    <strong>Publiée le :</strong>
                    <span><?= htmlspecialchars(date('d/m/Y', strtotime($offre['created_at']))) ?></span>
                </div>
            </div>

            <div class="offre-description">
                <h2>Description</h2>
                <div class="description-content">
                    <?= nl2br(htmlspecialchars($offre['description'])) ?>
                </div>
            </div>

            <?php if ($is_logged): ?>
                <div class="contact-section">
                    <h2>Contacter l'entreprise</h2>
                    <p>Pour toute question, vous pouvez envoyer un message à <?= htmlspecialchars($offre['nom_entreprise']) ?> via la messagerie.</p>
                    <a href="profil.php?id=<?= $offre['client_id'] ?>" class="btn-view-profile">
                        Voir le profil de l'entreprise
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<style>
.page-content {
    padding: 100px 0 60px;
}
.back-link {
    display: inline-block;
    margin-bottom: 25px;
    color: var(--indigo);
    text-decoration: none;
    font-weight: 600;
}
.back-link:hover {
    text-decoration: underline;
}
.offre-detail-card {
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}
.offre-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 30px;
    border-bottom: 1px solid #f0f0f0;
    flex-wrap: wrap;
    gap: 20px;
}
.offre-header h1 {
    color: var(--indigo);
    margin: 0 0 15px;
    font-size: 2rem;
}
.entreprise-info {
    display: flex;
    align-items: center;
    gap: 12px;
    color: var(--gray);
    flex-wrap: wrap;
}
.entreprise-logo {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    object-fit: cover;
    border: 1px solid #eee;
}
.offre-actions {
    display: flex;
    align-items: center;
}
.btn-apply {
    background: var(--light-pink);
    color: var(--indigo);
    padding: 12px 24px;
    border-radius: 30px;
    text-decoration: none;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: 2px solid var(--indigo);
}
.btn-apply:hover {
    background: #f48fb1;
}
.btn-disabled {
    background: #e0e0e0;
    color: #777;
    padding: 12px 24px;
    border-radius: 30px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.offre-meta {
    display: flex;
    gap: 25px;
    padding: 20px 30px;
    background: #f8f9ff;
    flex-wrap: wrap;
}
.meta-item {
    display: flex;
    flex-direction: column;
}
.meta-item strong {
    color: var(--indigo);
    font-size: 0.95rem;
}
.meta-item span {
    font-weight: 600;
    color: #333;
}

.offre-description {
    padding: 30px;
}
.offre-description h2 {
    color: var(--indigo);
    margin-bottom: 15px;
}
.description-content {
    line-height: 1.6;
    color: #444;
}

.contact-section {
    padding: 30px;
    border-top: 1px solid #f0f0f0;
    background: #fafbff;
}
.contact-section h2 {
    color: var(--indigo);
    margin-bottom: 10px;
}
.btn-view-profile {
    display: inline-block;
    margin-top: 10px;
    background: var(--indigo);
    color: white;
    padding: 10px 20px;
    border-radius: 30px;
    text-decoration: none;
    font-weight: 600;
}
.btn-view-profile:hover {
    background: #303f9f;
}

@media (max-width: 768px) {
    .offre-header {
        flex-direction: column;
        align-items: flex-start;
    }
    .offre-actions {
        width: 100%;
    }
    .btn-apply, .btn-disabled {
        width: 100%;
        justify-content: center;
    }
    .offre-meta {
        flex-direction: column;
        gap: 15px;
    }
}
</style>

<?php include 'includes/footer.php'; ?>