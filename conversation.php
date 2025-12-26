<?php
session_start();
include 'includes/db.php';

// ✅ Fonction utilitaire : récupère le profil utilisateur
function get_user_profile($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if (!$user) return null;

    if ($user['role'] === 'freelancer') {
        $stmt = $pdo->prepare("SELECT * FROM freelancer_profiles WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $profile = $stmt->fetch();
        $user['profile'] = $profile ?: [];
    } elseif ($user['role'] === 'client') {
        $stmt = $pdo->prepare("SELECT * FROM client_profiles WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $profile = $stmt->fetch();
        $user['profile'] = $profile ?: [];
    }
    return $user;
}

// Vérification de la session
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
$user_id = $_SESSION['user_id'];
$conv_id = $_GET['id'] ?? 0;

// Vérifier que la conversation existe et appartient à l'utilisateur
$stmt = $pdo->prepare("
    SELECT c.*, u1.role as role1, u2.role as role2,
           fp1.prenom as prenom1, fp1.nom as nom1, fp1.photo as photo1,
           fp2.prenom as prenom2, fp2.nom as nom2, fp2.photo as photo2,
           cp1.nom_entreprise as entreprise1,
           cp2.nom_entreprise as entreprise2
    FROM conversations c
    JOIN users u1 ON c.user1_id = u1.id
    JOIN users u2 ON c.user2_id = u2.id
    LEFT JOIN freelancer_profiles fp1 ON u1.id = fp1.user_id
    LEFT JOIN freelancer_profiles fp2 ON u2.id = fp2.user_id
    LEFT JOIN client_profiles cp1 ON u1.id = cp1.user_id
    LEFT JOIN client_profiles cp2 ON u2.id = cp2.user_id
    WHERE c.id = ? AND (c.user1_id = ? OR c.user2_id = ?)
");
$stmt->execute([$conv_id, $user_id, $user_id]);
$conv = $stmt->fetch();

if (!$conv) {
    http_response_code(404);
    die("<div style='padding:50px;text-align:center;color:#e74c3c;font-family:Segoe UI;'>Conversation introuvable.</div>");
}

// Déterminer l'autre utilisateur
if ($conv['user1_id'] == $user_id) {
    $other_id = $conv['user2_id'];
    $other_photo = $conv['photo2'] ?? 'default.jpg';
    $other_name = trim($conv['prenom2'] . ' ' . $conv['nom2']) ?: $conv['entreprise2'] ?: 'Utilisateur';
} else {
    $other_id = $conv['user1_id'];
    $other_photo = $conv['photo1'] ?? 'default.jpg';
    $other_name = trim($conv['prenom1'] . ' ' . $conv['nom1']) ?: $conv['entreprise1'] ?: 'Utilisateur';
}

// Marquer les messages comme lus
$pdo->prepare("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id = ? AND is_read = 0")
    ->execute([$conv_id, $other_id]);

// Charger les messages
$stmt = $pdo->prepare("
    SELECT m.*, u.role,
           fp.prenom, fp.nom, fp.photo,
           cp.nom_entreprise
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    LEFT JOIN freelancer_profiles fp ON u.id = fp.user_id
    LEFT JOIN client_profiles cp ON u.id = cp.user_id
    WHERE m.conversation_id = ?
    ORDER BY m.created_at ASC
");
$stmt->execute([$conv_id]);
$messages = $stmt->fetchAll();

// Gérer l'envoi de message
if ($_POST) {
    $content = trim($_POST['content'] ?? '');
    if ($content) {
        $stmt = $pdo->prepare("INSERT INTO messages (conversation_id, sender_id, content) VALUES (?, ?, ?)");
        $stmt->execute([$conv_id, $user_id, $content]);
        header("Location: conversation.php?id=$conv_id");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conversation — FreelancePro</title>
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
            padding-bottom: 80px;
        }
        .container {
            width: 90%;
            max-width: 800px;
            margin: 0 auto;
            padding: 0 15px;
        }
        header {
            background: white;
            padding: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .back-btn {
            color: var(--indigo);
            text-decoration: none;
            font-weight: 600;
        }
        .chat-user {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .chat-photo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--light-pink);
        }
        .chat-user h2 {
            color: var(--indigo);
            font-size: 1.2rem;
        }
        .chat-messages {
            padding-top: 100px;
            min-height: 60vh;
        }
        .message {
            display: flex;
            margin-bottom: 15px;
        }
        .message.received {
            justify-content: flex-start;
        }
        .message.sent {
            justify-content: flex-end;
        }
        .msg-photo {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 8px;
        }
        .msg-bubble {
            max-width: 70%;
            padding: 12px 16px;
            border-radius: 18px;
            position: relative;
        }
        .message.received .msg-bubble {
            background: #f0f2f5;
            color: var(--text);
        }
        .message.sent .msg-bubble {
            background: var(--sky-blue);
            color: var(--indigo);
        }
        .msg-sender {
            font-weight: 700;
            font-size: 0.85rem;
            margin-bottom: 4px;
        }
        .msg-time {
            font-size: 0.75rem;
            color: var(--gray);
            text-align: right;
            margin-top: 4px;
        }
        .chat-form {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            background: white;
            padding: 12px 15px;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
            display: flex;
            gap: 10px;
        }
        .chat-form textarea {
            flex: 1;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 24px;
            resize: none;
            height: 44px;
            font-size: 0.95rem;
        }
        .chat-form button {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--indigo);
            color: white;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .chat-form button:hover {
            background: #303f9f;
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
        <a href="messages.php" class="back-btn">&larr;</a>
        <div class="chat-user">
            <img src="uploads/<?= htmlspecialchars($other_photo) ?>" class="chat-photo">
            <h2><?= htmlspecialchars($other_name) ?></h2>
        </div>
    </header>

    <div class="container">
        <div class="chat-messages" id="chatMessages">
            <?php foreach ($messages as $msg): ?>
                <?php
                $is_me = ($msg['sender_id'] == $user_id);
                $sender_name = $is_me ? 'Vous' : (
                    trim(($msg['prenom'] ?? '') . ' ' . ($msg['nom'] ?? '')) 
                    ?: ($msg['nom_entreprise'] ?? 'Utilisateur')
                );
                // ✅ Utilisation sécurisée de get_user_profile()
                $profile_data = get_user_profile($pdo, $user_id);
                if ($is_me) {
                    if ($profile_data && isset($profile_data['profile'])) {
                        if ($_SESSION['role'] === 'freelancer') {
                            $sender_photo = $profile_data['profile']['photo'] ?? 'default.jpg';
                        } else {
                            $sender_photo = $profile_data['profile']['logo'] ?? 'default-logo.jpg';
                        }
                    } else {
                        $sender_photo = ($_SESSION['role'] === 'freelancer') ? 'default.jpg' : 'default-logo.jpg';
                    }
                } else {
                    $sender_photo = $msg['photo'] ?? 'default.jpg';
                }
                ?>
                <div class="message <?= $is_me ? 'sent' : 'received' ?>">
                    <?php if (!$is_me): ?>
                        <img src="uploads/<?= htmlspecialchars($sender_photo) ?>" class="msg-photo">
                    <?php endif; ?>
                    <div class="msg-bubble">
                        <div class="msg-sender"><?= htmlspecialchars($sender_name) ?></div>
                        <div class="msg-content"><?= nl2br(htmlspecialchars($msg['content'])) ?></div>
                        <div class="msg-time"><?= date('H:i', strtotime($msg['created_at'])) ?></div>
                    </div>
                    <?php if ($is_me): ?>
                        <img src="uploads/<?= htmlspecialchars($sender_photo) ?>" class="msg-photo">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <form method="POST" class="chat-form">
        <textarea name="content" placeholder="Tapez votre message..." required></textarea>
        <button type="submit"><i class="fas fa-paper-plane"></i></button>
    </form>

    <footer>
        <p>&copy; 2025 FreelancePro. Tous droits réservés.</p>
    </footer>

</body>
</html>