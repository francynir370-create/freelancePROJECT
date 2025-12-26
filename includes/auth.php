<?php
session_start();

// Redirige vers login si non connecté
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
}

// Vérifie le rôle
function require_role($role) {
    require_login();
    if ($_SESSION['role'] !== $role && $_SESSION['role'] !== 'admin') {
        header('HTTP/1.1 403 Forbidden');
        exit('Accès refusé.');
    }
}

// Fonction utilitaire : obtenir le profil complet
function get_user_profile($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if (!$user) return null;

    if ($user['role'] === 'freelancer') {
        $stmt = $pdo->prepare("SELECT * FROM freelancer_profiles WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $profile = $stmt->fetch();
        $user['profile'] = $profile;
    } elseif ($user['role'] === 'client') {
        $stmt = $pdo->prepare("SELECT * FROM client_profiles WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $profile = $stmt->fetch();
        $user['profile'] = $profile;
    }
    return $user;
}
// Fonction pour démarrer ou récupérer une conversation entre deux utilisateurs
function get_or_create_conversation($pdo, $user1_id, $user2_id) {
    if ($user1_id == $user2_id) return null;

    // S'assurer que user1_id < user2_id pour l'unicité
    if ($user1_id > $user2_id) {
        [$user1_id, $user2_id] = [$user2_id, $user1_id];
    }

    // Chercher une conversation existante
    $stmt = $pdo->prepare("
        SELECT id FROM conversations 
        WHERE user1_id = ? AND user2_id = ?
    ");
    $stmt->execute([$user1_id, $user2_id]);
    $conv = $stmt->fetch();

    if ($conv) {
        return $conv['id'];
    } else {
        // Créer une nouvelle conversation
        $stmt = $pdo->prepare("
            INSERT INTO conversations (user1_id, user2_id) VALUES (?, ?)
        ");
        $stmt->execute([$user1_id, $user2_id]);
        return $pdo->lastInsertId();
    }
}
?>

