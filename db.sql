DROP DATABASE IF EXISTS freelancepro;
CREATE DATABASE freelancepro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE freelancepro;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('freelancer', 'client', 'admin') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE freelancer_profiles (
    user_id INT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    photo VARCHAR(255) DEFAULT 'default.jpg',
    biographie TEXT,
    competences TEXT,
    portfolio TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE client_profiles (
    user_id INT PRIMARY KEY,
    nom_entreprise VARCHAR(150) NOT NULL,
    secteur VARCHAR(100),
    description TEXT,
    logo VARCHAR(255) DEFAULT 'default-logo.jpg',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE offres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    titre VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    budget DECIMAL(10,2),
    deadline DATE,
    statut ENUM('ouvert', 'ferme') DEFAULT 'ouvert',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE candidatures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    offre_id INT NOT NULL,
    freelancer_id INT NOT NULL,
    message_motivation TEXT,
    statut ENUM('en_attente', 'acceptee', 'rejetee') DEFAULT 'en_attente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (offre_id) REFERENCES offres(id) ON DELETE CASCADE,
    FOREIGN KEY (freelancer_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE(offre_id, freelancer_id)
);

CREATE TABLE conversations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user1_id INT NOT NULL,
    user2_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user1_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (user2_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE(user1_id, user2_id)
);

CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    sender_id INT NOT NULL,
    content TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Conversations (une par paire d'utilisateurs)
CREATE TABLE IF NOT EXISTS conversations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user1_id INT NOT NULL,
    user2_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user1_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (user2_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE(user1_id, user2_id)
);

-- Messages
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    sender_id INT NOT NULL,
    content TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT INTO users (email, password, role) 
VALUES ('admin@freelancepro.fr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- =============== FREELANCERS ===============
INSERT INTO users (email, password, role, created_at) VALUES
('freelance1@freelancepro.fr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'freelancer', NOW() - INTERVAL 5 DAY),
('freelance2@freelancepro.fr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'freelancer', NOW() - INTERVAL 3 DAY);

-- Récupérer les ID (simulés ici : 2 et 3, mais adaptez si nécessaire)
INSERT INTO freelancer_profiles (user_id, nom, prenom, photo, biographie, competences, portfolio) VALUES
(2, 'Dupont', 'Jean', 'default.jpg', 'Développeur web passionné avec 5 ans d\'expérience en Laravel et Vue.js.', 'PHP, Laravel, Vue.js, MySQL, API REST', 'https://github.com/jeandupont, https://jeandupont.dev'),
(3, 'Martin', 'Clara', 'default.jpg', 'Designer UX/UI spécialisée dans les interfaces mobiles et l\'accessibilité.', 'Figma, Adobe XD, UI Design, Prototypage, Accessibilité', 'https://dribbble.com/claramartin, https://clara-portfolio.fr');

-- =============== CLIENTS ===============
INSERT INTO users (email, password, role, created_at) VALUES
('techstartup@freelancepro.fr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', NOW() - INTERVAL 4 DAY),
('agence-digitale@freelancepro.fr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', NOW() - INTERVAL 2 DAY);

INSERT INTO client_profiles (user_id, nom_entreprise, secteur, description, logo) VALUES
(4, 'TechStartup', 'Technologie', 'Startup innovante spécialisée dans les applications mobiles pour la santé.', 'default-logo.jpg'),
(5, 'Agence Pixel', 'Marketing Digital', 'Agence de marketing digital offrant des solutions complètes en web et réseaux sociaux.', 'default-logo.jpg');

-- =============== OFFRES ===============
INSERT INTO offres (client_id, titre, description, budget, deadline, statut, created_at) VALUES
(4, 'Développeur Laravel Senior', 'Nous recherchons un développeur expérimenté pour finaliser notre API REST et améliorer la sécurité de notre application.', 4500.00, DATE_ADD(NOW(), INTERVAL 30 DAY), 'ouvert', NOW() - INTERVAL 2 DAY),
(4, 'Refonte UI/UX Application Mobile', 'Refonte complète de l\'interface utilisateur de notre application santé. Maquettes Figma fournies.', 3200.00, DATE_ADD(NOW(), INTERVAL 21 DAY), 'ouvert', NOW() - INTERVAL 1 DAY),
(5, 'Création site e-commerce Shopify', 'Développement d\'un site e-commerce performant sur Shopify avec intégration paiement et CRM.', 2800.00, DATE_ADD(NOW(), INTERVAL 14 DAY), 'ouvert', NOW()),
(5, 'Campagne Google Ads', 'Gestion d\'une campagne Google Ads pour le lancement d\'un nouveau service.', NULL, DATE_ADD(NOW(), INTERVAL 7 DAY), 'ouvert', NOW() - INTERVAL 1 HOUR);

-- =============== CANDIDATURES ===============
INSERT INTO candidatures (offre_id, freelancer_id, message_motivation, statut, created_at) VALUES
(1, 2, 'Bonjour, je suis très intéressé par cette offre. J\'ai travaillé sur des projets similaires avec Laravel 10 et API sécurisées.', 'en_attente', NOW() - INTERVAL 1 DAY),
(2, 3, 'Je propose mes services pour cette refonte UI. Voici mon portfolio : https://clara-portfolio.fr', 'acceptee', NOW() - INTERVAL 5 HOUR),
(1, 3, 'Je suis designer mais je collabore souvent avec des devs Laravel. Je peux aider sur l\'UI.', 'rejetee', NOW() - INTERVAL 3 HOUR);