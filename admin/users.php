<?php
session_start();
include '../includes/db.php';

// 🔒 Accès réservé aux admins
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Supprimer un utilisateur (si action demandée)
if (isset($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    if ($user_id !== $_SESSION['admin_id']) { // Empêche l'auto-suppression
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
    }
    header('Location: users.php');
    exit();
}

// Récupérer tous les utilisateurs
$stmt = $pdo->query("
    SELECT u.id, u.email, u.role, u.created_at,
           fp.nom, fp.prenom,
           cp.nom_entreprise
    FROM users u
    LEFT JOIN freelancer_profiles fp ON u.id = fp.user_id
    LEFT JOIN client_profiles cp ON u.id = cp.user_id
    ORDER BY u.created_at DESC
");
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name=" punitive viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilisateurs — Admin</title>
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
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 0.85rem; }
        .badge.freelancer { background: #f8bbd0; color: var(--indigo); }
        .badge.client { background: #81d4fa; color: var(--indigo); }
        .badge.admin { background: #c5cae9; color: var(--indigo); }
        .actions a { color: #d32f2f; text-decoration: none; margin-right: 10px; }
        .back { display: inline-block; margin-bottom: 20px; color: var(--indigo); text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back">&larr; Retour au dashboard</a>
        <div class="header">
            <h1>Utilisateurs</h1>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Email</th>
                    <th>Nom / Entreprise</th>
                    <th>Rôle</th>
                    <th>Inscrit le</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= $user['id'] ?></td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td>
                        <?php if ($user['role'] === 'freelancer'): ?>
                            <?= htmlspecialchars(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')) ?>
                        <?php elseif ($user['role'] === 'client'): ?>
                            <?= htmlspecialchars($user['nom_entreprise'] ?? '—') ?>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td><span class="badge <?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span></td>
                    <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                    <td class="actions">
                        <?php if ($user['role'] !== 'admin'): ?>
                            <a href="?delete=<?= $user['id'] ?>" 
                               onclick="return confirm('Supprimer cet utilisateur ?')">Supprimer</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>