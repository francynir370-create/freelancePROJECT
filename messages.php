<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT 
        c.id AS conv_id,
        u1.id AS user1_id, u2.id AS user2_id,
        fp1.prenom AS prenom1, fp1.nom AS nom1, fp1.photo AS photo1,
        fp2.prenom AS prenom2, fp2.nom AS nom2, fp2.photo AS photo2,
        cp1.nom_entreprise AS entreprise1, cp2.nom_entreprise AS entreprise2,
        m.content AS last_message,
        m.created_at AS last_message_at,
        m.sender_id,
        m.is_read
    FROM conversations c
    JOIN users u1 ON c.user1_id = u1.id
    JOIN users u2 ON c.user2_id = u2.id
    LEFT JOIN messages m ON m.id = (
        SELECT id FROM messages 
        WHERE conversation_id = c.id 
        ORDER BY created_at DESC 
        LIMIT 1
    )
    LEFT JOIN freelancer_profiles fp1 ON u1.id = fp1.user_id
    LEFT JOIN freelancer_profiles fp2 ON u2.id = fp2.user_id
    LEFT JOIN client_profiles cp1 ON u1.id = cp1.user_id
    LEFT JOIN client_profiles cp2 ON u2.id = cp2.user_id
    WHERE c.user1_id = ? OR c.user2_id = ?
    ORDER BY m.created_at DESC
");
$stmt->execute([$user_id, $user_id]);
$conversations = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messagerie — FreelancePro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --light-pink: #f8bbd0;
            --indigo: #3f51b5;
            --sky-blue: #81d4fa;
            --bg: #f0f2f5;
            --text: #333;
            --gray: #666;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body {
            background-color: var(--bg);
            padding-top: 80px;
        }
        .container {
            width: 90%;
            max-width: 900px;
            margin: 0 auto;
            padding: 20px;
        }
        header {
            background: white;
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
        }
        header .container {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        header h1 {
            color: var(--indigo);
            font-size: 1.4rem;
        }
        .conversations-list {
            margin-top: 100px;
        }
        .conversation-item {
            display: flex;
            gap: 15px;
            padding: 15px;
            background: white;
            border-radius: 12px;
            text-decoration: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 12px;
            position: relative;
        }
        .conversation-item.unread {
            border-left: 4px solid var(--indigo);
        }
        .conv-photo {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--light-pink);
        }
        .conv-info {
            flex: 1;
        }
        .conv-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        .conv-header h2 {
            color: var(--indigo);
            font-size: 1.1rem;
        }
        .conv-time {
            color: var(--gray);
            font-size: 0.85rem;
        }
        .conv-preview {
            color: var(--gray);
            font-size: 0.95rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .unread-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            width: 10px;
            height: 10px;
            background: var(--indigo);
            border-radius: 50%;
        }
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: var(--gray);
        }
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #d0d0d0;
        }
        footer {
            text-align: center;
            padding: 20px;
            color: var(--gray);
            font-size: 0.9rem;
            margin-top: 30px;
        }
    </style>
</head>
<body>

    <header>
        <div class="container">
            <h1><i class="fas fa-comments"></i> Messagerie</h1>
        </div>
    </header>

    <div class="container">
        <?php if (empty($conversations)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h2>Pas de conversations</h2>
                <p>Commencez par postuler à une offre ou publier un projet !</p>
            </div>
        <?php else: ?>
            <div class="conversations-list">
                <?php foreach ($conversations as $conv): ?>
                    <?php
                    if ($conv['user1_id'] == $user_id) {
                        $other_id = $conv['user2_id'];
                        $other_photo = $conv['photo2'] ?? 'default.jpg';
                        $other_name = trim($conv['prenom2'] . ' ' . $conv['nom2']) ?: $conv['entreprise2'] ?: 'Utilisateur';
                    } else {
                        $other_id = $conv['user1_id'];
                        $other_photo = $conv['photo1'] ?? 'default.jpg';
                        $other_name = trim($conv['prenom1'] . ' ' . $conv['nom1']) ?: $conv['entreprise1'] ?: 'Utilisateur';
                    }
                    $is_unread = ($conv['sender_id'] != $user_id && $conv['is_read'] == 0);
                    ?>
                    <a href="conversation.php?id=<?= htmlspecialchars($conv['conv_id']) ?>" class="conversation-item <?= $is_unread ? 'unread' : '' ?>">
                        <img src="uploads/<?= htmlspecialchars($other_photo) ?>" class="conv-photo">
                        <div class="conv-info">
                            <div class="conv-header">
                                <h2><?= htmlspecialchars($other_name) ?></h2>
                                <?php if ($conv['last_message_at']): ?>
                                    <span class="conv-time"><?= date('d/m', strtotime($conv['last_message_at'])) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($conv['last_message']): ?>
                                <div class="conv-preview"><?= htmlspecialchars(substr($conv['last_message'], 0, 60)) ?>...</div>
                            <?php endif; ?>
                        </div>
                        <?php if ($is_unread): ?>
                            <span class="unread-badge"></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; 2025 FreelancePro</p>
    </footer>

</body>
</html>