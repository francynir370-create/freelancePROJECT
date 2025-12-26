<?php
session_start();
include '../includes/db.php';

// 🔒 Vérification stricte : session admin uniquement
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Statistiques
$stats = [
    'freelancers' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'freelancer'")->fetchColumn(),
    'clients' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn(),
    'offres' => $pdo->query("SELECT COUNT(*) FROM offres")->fetchColumn(),
    'candidatures' => $pdo->query("SELECT COUNT(*) FROM candidatures")->fetchColumn(),
];

// Derniers utilisateurs
$stmt = $pdo->query("
    SELECT id, email, role, created_at FROM users 
    ORDER BY created_at DESC LIMIT 5
");
$latest_users = $stmt->fetchAll();

// Dernières offres
$stmt = $pdo->query("
    SELECT o.id, o.titre, o.statut, u.email as client_email, o.created_at
    FROM offres o
    JOIN users u ON o.client_id = u.id
    ORDER BY o.created_at DESC LIMIT 5
");
$latest_offres = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin — FreelancePro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --light-pink: #f8bbd0;
            --indigo: #3f51b5;
            --sky-blue: #81d4fa;
            --bg: #f0f2f5;
            --text: #333;
            --white: #ffffff;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: var(--bg);
            color: var(--text);
        }
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 250px;
            background: var(--indigo);
            color: white;
            padding: 20px 0;
        }
        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 1.4rem;
        }
        .sidebar ul {
            list-style: none;
        }
        .sidebar ul li {
            padding: 12px 20px;
        }
        .sidebar ul li a {
            color: #d0d9ff;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }
        .sidebar ul li a:hover, .sidebar ul li a.active {
            color: white;
            background: rgba(255,255,255,0.15);
        }
        .main-content {
            flex: 1;
            padding: 30px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .header h1 {
            color: var(--indigo);
        }
        .btn-logout {
            background: #d32f2f;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            text-align: center;
        }
        .stat-card .number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--indigo);
        }
        .stat-card .label {
            color: var(--gray);
            font-size: 0.95rem;
        }
        .section {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        .section h2 {
            color: var(--indigo);
            margin-bottom: 15px;
            font-size: 1.3rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            color: var(--indigo);
            font-weight: 700;
        }
        tr:hover {
            background: #f8f9ff;
        }
        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .badge.freelancer { background: var(--light-pink); color: var(--indigo); }
        .badge.client { background: var(--sky-blue); color: var(--indigo); }
        .badge.ouvert { background: #c8e6c9; color: #2e7d32; }
        .badge.ferme { background: #ffcdd2; color: #c62828; }
        .actions a {
            margin-right: 10px;
            color: var(--indigo);
            text-decoration: none;
        }
        .actions a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="admin-container">
    <div class="sidebar">
        <h2>Admin Panel</h2>
        <ul>
            <li><a href="index.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="users.php"><i class="fas fa-users"></i> Utilisateurs</a></li>
            <li><a href="offres.php"><i class="fas fa-briefcase"></i> Offres</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Dashboard</h1>
            <form method="POST" action="logout.php" style="display:inline;">
                <button type="submit" class="btn-logout">Déconnexion</button>
            </form>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="number"><?= $stats['freelancers'] ?></div>
                <div class="label">Freelancers</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $stats['clients'] ?></div>
                <div class="label">Clients</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $stats['offres'] ?></div>
                <div class="label">Offres</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $stats['candidatures'] ?></div>
                <div class="label">Candidatures</div>
            </div>
        </div>

        <div class="section">
            <h2>Derniers utilisateurs</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Inscrit le</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($latest_users as $user): ?>
                    <tr>
                        <td><?= $user['id'] ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><span class="badge <?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span></td>
                        <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                        <td class="actions">
                            <a href="?delete_user=<?= $user['id'] ?>" 
                               onclick="return confirm('Supprimer ?')">
                                <i class="fas fa-trash"></i> Supprimer
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="section">
            <h2>Dernières offres</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Titre</th>
                        <th>Client</th>
                        <th>Statut</th>
                        <th>Créée le</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($latest_offres as $offre): ?>
                    <tr>
                        <td><?= $offre['id'] ?></td>
                        <td><?= htmlspecialchars($offre['titre']) ?></td>
                        <td><?= htmlspecialchars($offre['client_email']) ?></td>
                        <td><span class="badge <?= $offre['statut'] ?>"><?= ucfirst($offre['statut']) ?></span></td>
                        <td><?= date('d/m/Y', strtotime($offre['created_at'])) ?></td>
                        <td class="actions">
                            <a href="?close_offre=<?= $offre['id'] ?>">Fermer</a>
                            <a href="?open_offre=<?= $offre['id'] ?>">Ouvrir</a>
                            <a href="?delete_offre=<?= $offre['id'] ?>" 
                               onclick="return confirm('Supprimer ?')">
                                Supprimer
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
// Gestion des actions (optionnel - à compléter si besoin)
if (isset($_GET['delete_user'])) {
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$_GET['delete_user']]);
    header('Location: index.php');
    exit();
}
if (isset($_GET['close_offre'])) {
    $pdo->prepare("UPDATE offres SET statut = 'ferme' WHERE id = ?")->execute([$_GET['close_offre']]);
    header('Location: index.php');
    exit();
}
if (isset($_GET['open_offre'])) {
    $pdo->prepare("UPDATE offres SET statut = 'ouvert' WHERE id = ?")->execute([$_GET['open_offre']]);
    header('Location: index.php');
    exit();
}
if (isset($_GET['delete_offre'])) {
    $pdo->prepare("DELETE FROM offres WHERE id = ?")->execute([$_GET['delete_offre']]);
    header('Location: index.php');
    exit();
}
?>

</body>
</html>