<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Actions
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM offres WHERE id = ?")->execute([$_GET['delete']]);
    header('Location: offres.php');
    exit();
}
if (isset($_GET['close'])) {
    $pdo->prepare("UPDATE offres SET statut = 'ferme' WHERE id = ?")->execute([$_GET['close']]);
    header('Location: offres.php');
    exit();
}
if (isset($_GET['open'])) {
    $pdo->prepare("UPDATE offres SET statut = 'ouvert' WHERE id = ?")->execute([$_GET['open']]);
    header('Location: offres.php');
    exit();
}

// Récupérer toutes les offres
$stmt = $pdo->query("
    SELECT o.id, o.titre, o.description, o.budget, o.statut, o.created_at,
           u.email as client_email,
           cp.nom_entreprise
    FROM offres o
    JOIN users u ON o.client_id = u.id
    LEFT JOIN client_profiles cp ON u.id = cp.user_id
    ORDER BY o.created_at DESC
");
$offres = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offres — Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --indigo: #3f51b5; --bg: #f0f2f5; --text: #333; }
        body { font-family: Arial, sans-serif; background: var(--bg); margin: 0; }
        .container { padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .header h1 { color: var(--indigo); }
        table { width: 100%; border-collapse: collapse; background: white; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { color: var(--indigo); }
        .badge.ouvert { background: #c8e6c9; color: #2e7d32; padding: 4px 10px; border-radius: 20px; }
        .badge.ferme { background: #ffcdd2; color: #c62828; padding: 4px 10px; border-radius: 20px; }
        .actions a { color: var(--indigo); text-decoration: none; margin-right: 10px; }
        .actions a.delete { color: #d32f2f; }
        .back { display: inline-block; margin-bottom: 20px; color: var(--indigo); text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back">&larr; Retour au dashboard</a>
        <div class="header">
            <h1>Offres</h1>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Titre</th>
                    <th>Client</th>
                    <th>Budget</th>
                    <th>Statut</th>
                    <th>Créée le</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($offres as $offre): ?>
                <tr>
                    <td><?= $offre['id'] ?></td>
                    <td><?= htmlspecialchars($offre['titre']) ?></td>
                    <td><?= htmlspecialchars($offre['nom_entreprise'] ?? $offre['client_email']) ?></td>
                    <td><?= $offre['budget'] ? number_format($offre['budget'], 0, ',', ' ') . ' €' : '—' ?></td>
                    <td>
                        <?php if ($offre['statut'] === 'ouvert'): ?>
                            <span class="badge ouvert">Ouverte</span>
                        <?php else: ?>
                            <span class="badge ferme">Fermée</span>
                        <?php endif; ?>
                    </td>
                    <td><?= date('d/m/Y', strtotime($offre['created_at'])) ?></td>
                    <td class="actions">
                        <?php if ($offre['statut'] === 'ouvert'): ?>
                            <a href="?close=<?= $offre['id'] ?>">Fermer</a>
                        <?php else: ?>
                            <a href="?open=<?= $offre['id'] ?>">Ouvrir</a>
                        <?php endif; ?>
                        <a href="?delete=<?= $offre['id'] ?>" class="delete" onclick="return confirm('Supprimer ?')">Supprimer</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>