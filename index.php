<?php
$page_title = "FreelancePro — Trouvez des talents ou décrochez des projets";
include 'includes/db.php';
include 'includes/header.php';

// --- RECHERCHE ---
$q = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? 'offre'; // 'offre', 'freelance', 'client'

// --- RÉCUPÉRER DONNÉES POUR AFFICHAGE PAR DÉFAUT (sans recherche) ---
$recent_offres = [];
$top_freelancers = [];

if (empty($q)) {
    // Offres récentes
    $stmt = $pdo->prepare("
        SELECT o.id, o.titre, o.description, o.budget, o.created_at,
               COALESCE(cp.nom_entreprise, 'Entreprise') AS nom_entreprise
        FROM offres o
        JOIN users u ON o.client_id = u.id
        LEFT JOIN client_profiles cp ON u.id = cp.user_id
        WHERE o.statut = 'ouvert'
        ORDER BY o.created_at DESC
        LIMIT 6
    ");
    $stmt->execute();
    $recent_offres = $stmt->fetchAll();

    // Freelancers populaires (exemple : 3 premiers avec photo)
    $stmt = $pdo->prepare("
        SELECT u.id, fp.nom, fp.prenom, fp.photo, fp.biographie, fp.competences
        FROM users u
        JOIN freelancer_profiles fp ON u.id = fp.user_id
        WHERE u.role = 'freelancer'
        ORDER BY u.created_at DESC
        LIMIT 6
    ");
    $stmt->execute();
    $top_freelancers = $stmt->fetchAll();
}
?>

<main>
    <!-- BARRE DE RECHERCHE PRINCIPALE -->
    <section class="search-section">
        <div class="container">
            <div class="search-box">
                <h2>Trouvez des talents ou des opportunités</h2>
                <form action="" method="GET" class="search-form">
                    <div class="search-input-group">
                        <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" 
                               placeholder="Mots-clés, compétences, nom, titre de mission..." required>
                        <button type="submit"><i class="fas fa-search"></i></button>
                    </div>
                    <div class="search-filters">
                        <label>
                            <input type="radio" name="type" value="offre" <?= $type === 'offre' ? 'checked' : '' ?>>
                            <i class="fas fa-briefcase"></i> Offres
                        </label>
                        <label>
                            <input type="radio" name="type" value="freelance" <?= $type === 'freelance' ? 'checked' : '' ?>>
                            <i class="fas fa-user-tie"></i> Freelances
                        </label>
                        <label>
                            <input type="radio" name="type" value="client" <?= $type === 'client' ? 'checked' : '' ?>>
                            <i class="fas fa-building"></i> Clients
                        </label>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <?php if ($q): ?>
        <!-- RÉSULTATS DE RECHERCHE -->
        <section class="results-section">
            <div class="container">
                <h3>Résultats pour : <em><?= htmlspecialchars($q) ?></em> (<?= ucfirst($type) ?>s)</h3>
                <div class="results-grid">
                    <?php if ($type === 'offre'): ?>
                        <?php
                        $stmt = $pdo->prepare("
                            SELECT o.id, o.titre, o.description, o.budget, o.created_at,
                                   COALESCE(cp.nom_entreprise, 'Entreprise') AS nom_entreprise
                            FROM offres o
                            JOIN users u ON o.client_id = u.id
                            LEFT JOIN client_profiles cp ON u.id = cp.user_id
                            WHERE o.statut = 'ouvert'
                              AND (o.titre LIKE ? OR o.description LIKE ? OR cp.nom_entreprise LIKE ?)
                            ORDER BY o.created_at DESC
                        ");
                        $like = "%$q%";
                        $stmt->execute([$like, $like, $like]);
                        $results = $stmt->fetchAll();
                        if ($results):
                            foreach ($results as $r):
                        ?>
                            <div class="result-card">
                                <h4><?= htmlspecialchars($r['titre']) ?></h4>
                                <p class="meta"><?= htmlspecialchars($r['nom_entreprise']) ?></p>
                                <p class="desc"><?= htmlspecialchars(substr($r['description'], 0, 120)) ?>...</p>
                                <?php if ($r['budget']): ?>
                                    <p class="budget">Budget : <?= number_format($r['budget'], 0, ',', ' ') ?> €</p>
                                <?php endif; ?>
                                <a href="detail-offre.php?id=<?= $r['id'] ?>">Voir l'offre</a>
                            </div>
                        <?php
                            endforeach;
                        else:
                            echo "<p class='no-results'>Aucune offre trouvée.</p>";
                        endif;
                        ?>

                    <?php elseif ($type === 'freelance'): ?>
                        <?php
                        $stmt = $pdo->prepare("
                            SELECT u.id, fp.nom, fp.prenom, fp.photo, fp.biographie, fp.competences
                            FROM users u
                            JOIN freelancer_profiles fp ON u.id = fp.user_id
                            WHERE u.role = 'freelancer'
                              AND (fp.nom LIKE ? OR fp.prenom LIKE ? OR fp.competences LIKE ? OR fp.biographie LIKE ?)
                            ORDER BY u.created_at DESC
                        ");
                        $like = "%$q%";
                        $stmt->execute([$like, $like, $like, $like]);
                        $results = $stmt->fetchAll();
                        if ($results):
                            foreach ($results as $r):
                        ?>
                            <div class="result-card freelancer">
                                <img src="uploads/<?= htmlspecialchars($r['photo'] ?? 'default.jpg') ?>" 
                                     alt="<?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?>"
                                     class="result-photo">
                                <h4><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?></h4>
                                <p class="desc"><?= htmlspecialchars(substr($r['biographie'] ?? '', 0, 100)) ?>...</p>
                                <a href="profil.php?id=<?= $r['id'] ?>">Voir le profil</a>
                            </div>
                        <?php
                            endforeach;
                        else:
                            echo "<p class='no-results'>Aucun freelance trouvé.</p>";
                        endif;
                        ?>

                    <?php else: // client ?>
                        <?php
                        $stmt = $pdo->prepare("
                            SELECT u.id, cp.nom_entreprise, cp.secteur, cp.description, cp.logo
                            FROM users u
                            JOIN client_profiles cp ON u.id = cp.user_id
                            WHERE u.role = 'client'
                              AND (cp.nom_entreprise LIKE ? OR cp.secteur LIKE ? OR cp.description LIKE ?)
                            ORDER BY u.created_at DESC
                        ");
                        $like = "%$q%";
                        $stmt->execute([$like, $like, $like]);
                        $results = $stmt->fetchAll();
                        if ($results):
                            foreach ($results as $r):
                        ?>
                            <div class="result-card client">
                                <img src="uploads/<?= htmlspecialchars($r['logo'] ?? 'default-logo.jpg') ?>" 
                                     alt="<?= htmlspecialchars($r['nom_entreprise']) ?>"
                                     class="result-logo">
                                <h4><?= htmlspecialchars($r['nom_entreprise']) ?></h4>
                                <p class="meta"><?= htmlspecialchars($r['secteur'] ?? 'Non spécifié') ?></p>
                                <a href="profil.php?id=<?= $r['id'] ?>">Voir l'entreprise</a>
                            </div>
                        <?php
                            endforeach;
                        else:
                            echo "<p class='no-results'>Aucun client trouvé.</p>";
                        endif;
                        ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

    <?php else: ?>
        <!-- AFFICHAGE PAR DÉFAUT (sans recherche) -->

        <!-- OFFRES PAR CATÉGORIE -->
        <section class="section">
            <div class="container">
                <h2 class="section-title">Offres par catégorie</h2>
                <div class="categories-grid">
                    <?php
                    $categories = [
                        ['nom' => 'Développement Web', 'icone' => 'fas fa-code'],
                        ['nom' => 'Design Graphique', 'icone' => 'fas fa-palette'],
                        ['nom' => 'Rédaction & Traduction', 'icone' => 'fas fa-pen-fancy'],
                        ['nom' => 'Marketing Digital', 'icone' => 'fas fa-bullhorn'],
                        ['nom' => 'Data & IA', 'icone' => 'fas fa-brain'],
                        ['nom' => 'Montage Vidéo', 'icone' => 'fas fa-film'],
                    ];
                    foreach ($categories as $cat):
                    ?>
                        <a href="offres.php?categorie=<?= urlencode($cat['nom']) ?>" class="category-card">
                            <i class="<?= $cat['icone'] ?>"></i>
                            <span><?= htmlspecialchars($cat['nom']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- OFFRES RÉCENTES -->
        <?php if ($recent_offres): ?>
        <section class="section">
            <div class="container">
                <h2 class="section-title">Offres récentes</h2>
                <div class="offres-grid">
                    <?php foreach ($recent_offres as $offre): ?>
                        <div class="offre-preview">
                            <h3><?= htmlspecialchars($offre['titre']) ?></h3>
                            <p class="entreprise"><?= htmlspecialchars($offre['nom_entreprise']) ?></p>
                            <p class="desc"><?= htmlspecialchars(substr($offre['description'], 0, 120)) ?>...</p>
                            <?php if ($offre['budget']): ?>
                                <div class="budget">Budget : <?= number_format($offre['budget'], 0, ',', ' ') ?> €</div>
                            <?php endif; ?>
                            <a href="detail-offre.php?id=<?= $offre['id'] ?>" class="btn-small">Voir l'offre</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- FREELANCERS POPULAIRES -->
        <?php if ($top_freelancers): ?>
        <section class="section" style="background: #f8f9ff;">
            <div class="container">
                <h2 class="section-title">Freelancers à découvrir</h2>
                <div class="freelancers-grid">
                    <?php foreach ($top_freelancers as $f): ?>
                        <div class="freelancer-card">
                            <img src="uploads/<?= htmlspecialchars($f['photo'] ?? 'default.jpg') ?>" 
                                 alt="<?= htmlspecialchars($f['prenom']) ?>" class="freelancer-photo">
                            <h3><?= htmlspecialchars($f['prenom'] . ' ' . $f['nom']) ?></h3>
                            <p class="skills"><?= htmlspecialchars(substr($f['competences'] ?? '', 0, 50)) ?>...</p>
                            <a href="profil.php?id=<?= $f['id'] ?>" class="btn-outline">Voir le profil</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

    <?php endif; ?>
</main>

<!-- CSS intégré pour l'accueil -->
<style>
.search-section {
    padding: 60px 0 40px;
    background: linear-gradient(135deg, #f0f2f5 0%, #e8eaf6 100%);
}
.search-box {
    max-width: 800px;
    margin: 0 auto;
    text-align: center;
}
.search-box h2 {
    color: var(--indigo);
    margin-bottom: 25px;
    font-size: 1.8rem;
}
.search-form {
    background: white;
    padding: 25px;
    border-radius: 20px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.08);
    border-top: 4px solid var(--light-pink);
}
.search-input-group {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}
.search-input-group input {
    flex: 1;
    padding: 14px 20px;
    border: 1px solid #ddd;
    border-radius: 50px;
    font-size: 1rem;
    outline: none;
}
.search-input-group input:focus {
    border-color: var(--indigo);
}
.search-input-group button {
    background: var(--indigo);
    color: white;
    border: none;
    width: 50px;
    border-radius: 50px;
    cursor: pointer;
    font-size: 1.1rem;
}
.search-filters {
    display: flex;
    justify-content: center;
    gap: 25px;
    flex-wrap: wrap;
}
.search-filters label {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    font-weight: 600;
    color: var(--gray);
    padding: 8px 16px;
    border-radius: 30px;
    background: #f0f2f5;
    transition: all 0.3s;
}
.search-filters input[type="radio"] {
    display: none;
}
.search-filters input[type="radio"]:checked + i {
    color: var(--indigo);
}
.search-filters label:hover {
    background: #e0e5f0;
}
.search-filters i {
    font-size: 1.2rem;
    color: var(--gray);
}

/* Résultats */
.results-section {
    padding: 40px 0;
}
.results-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 25px;
    margin-top: 20px;
}
.result-card {
    background: white;
    padding: 20px;
    border-radius: 14px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
    border-left: 4px solid var(--sky-blue);
}
.result-card.freelancer,
.result-card.client {
    text-align: center;
}
.result-photo,
.result-logo {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    object-fit: cover;
    margin: 0 auto 15px;
    border: 2px solid var(--light-pink);
}
.result-card h4 {
    color: var(--indigo);
    margin-bottom: 10px;
}
.result-card .meta {
    color: var(--gray);
    font-size: 0.95rem;
    margin-bottom: 10px;
}
.result-card .desc {
    color: #555;
    font-size: 0.95rem;
    margin-bottom: 12px;
}
.result-card a {
    display: inline-block;
    margin-top: 10px;
    color: var(--indigo);
    font-weight: 600;
    text-decoration: none;
}
.result-card a:hover {
    text-decoration: underline;
}

.no-results {
    text-align: center;
    color: var(--gray);
    font-style: italic;
    grid-column: 1 / -1;
}

/* Catégories */
.categories-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 20px;
    margin-top: 20px;
}
.category-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: white;
    padding: 25px 15px;
    border-radius: 16px;
    text-decoration: none;
    color: var(--indigo);
    font-weight: 600;
    text-align: center;
    transition: all 0.3s;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
}
.category-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 8px 20px rgba(63, 81, 181, 0.15);
    background: #f0f4ff;
}
.category-card i {
    font-size: 2rem;
    margin-bottom: 12px;
    color: var(--indigo);
}

/* Freelancers */
.freelancers-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 25px;
    margin-top: 20px;
}
.freelancer-card {
    background: white;
    padding: 25px;
    border-radius: 16px;
    text-align: center;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}
.freelancer-photo {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    margin: 0 auto 15px;
    border: 3px solid var(--light-pink);
}
.freelancer-card h3 {
    color: var(--indigo);
    margin-bottom: 10px;
}
.skills {
    color: var(--gray);
    font-size: 0.9rem;
    margin-bottom: 15px;
}

/* Boutons */
.btn-small {
    padding: 8px 16px;
    background: var(--indigo);
    color: white;
    text-decoration: none;
    border-radius: 30px;
    font-size: 0.95rem;
    display: inline-block;
}
.btn-outline {
    padding: 8px 16px;
    border: 2px solid var(--indigo);
    color: var(--indigo);
    text-decoration: none;
    border-radius: 30px;
    font-size: 0.95rem;
    display: inline-block;
}
.btn-outline:hover {
    background: var(--indigo);
    color: white;
}

/* Responsive */
@media (max-width: 768px) {
    .search-input-group {
        flex-direction: column;
    }
    .search-input-group input,
    .search-input-group button {
        width: 100%;
        border-radius: 12px;
    }
    .search-filters {
        gap: 15px;
    }
    .categories-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<?php include 'includes/footer.php'; ?>