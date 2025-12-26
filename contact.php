<?php
$page_title = "Nous contacter";
include 'includes/header.php';

$message = '';
if ($_POST) {
    // Ici, vous pourriez envoyer un email ou enregistrer dans une table `contacts`
    $message = "Merci pour votre message ! Nous vous répondrons dans les plus brefs délais.";
}
?>

<main class="page-content">
    <div class="container">
        <h1>Nous contacter</h1>
        <div class="contact-section">
            <?php if ($message): ?>
                <div class="alert success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            
            <div class="contact-layout">
                <div class="contact-form">
                    <form method="POST">
                        <input type="text" name="nom" placeholder="Votre nom" required>
                        <input type="email" name="email" placeholder="Votre email" required>
                        <input type="text" name="sujet" placeholder="Sujet" required>
                        <textarea name="message" placeholder="Votre message" rows="6" required></textarea>
                        <button type="submit" class="btn-submit">Envoyer le message</button>
                    </form>
                </div>
                <div class="contact-info">
                    <h3>Coordonnées</h3>
                    <p><i class="fas fa-map-marker-alt"></i> Paris, France</p>
                    <p><i class="fas fa-envelope"></i> contact@freelancepro.fr</p>
                    <p><i class="fas fa-phone"></i> +33 1 23 45 67 89</p>
                    <h3>Horaires</h3>
                    <p>Lun – Ven : 9h – 18h</p>
                    <p>Support technique 7j/7</p>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.page-content { padding: 60px 0; }
.contact-section { background: white; padding: 30px; border-radius: 14px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
.contact-layout {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    margin-top: 20px;
}
.contact-form input,
.contact-form textarea {
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    border: 1px solid #ddd;
    border-radius: 8px;
}
.contact-form button {
    background: var(--indigo);
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 30px;
    cursor: pointer;
    font-weight: 600;
    margin-top: 10px;
}
.contact-form button:hover {
    background: #303f9f;
}
.contact-info h3 {
    color: var(--indigo);
    margin: 20px 0 15px;
}
.contact-info p {
    margin: 10px 0;
    display: flex;
    align-items: center;
    gap: 10px;
}
.contact-info i {
    color: var(--indigo);
    width: 20px;
    text-align: center;
}
.alert {
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 20px;
}
.success {
    background: #e8f5e9;
    color: #2e7d32;
}
.btn-submit {
    background: var(--indigo);
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 30px;
    cursor: pointer;
    font-weight: 600;
    width: auto;
}
@media (max-width: 768px) {
    .contact-layout {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include 'includes/footer.php'; ?>