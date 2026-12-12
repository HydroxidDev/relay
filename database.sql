-- ============================================================
--  RELAY — Base de données MySQL/MariaDB
--  Importez ce fichier dans phpMyAdmin : Importer → Choisir ce fichier
--  Toutes les tables sont commentées pour expliquer leur rôle.
-- ============================================================

CREATE DATABASE IF NOT EXISTS relay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE relay;

-- ------------------------------------------------------------
-- TABLE : utilisateurs
-- Stocke tous les comptes utilisateurs de RELAY.
-- Colonnes importantes :
--   role            → 'user' (normal) ou 'admin' (droits étendus)
--   password        → jamais en clair, toujours hashé avec password_hash()
--   bot_messages_used → compteur NOVA : limité à 10 messages par compte
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilisateurs (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom                VARCHAR(100)  NOT NULL,
    prenom             VARCHAR(100)  NOT NULL,
    email              VARCHAR(255)  NOT NULL UNIQUE,
    password           VARCHAR(255)  NOT NULL,
    role               ENUM('user','admin') NOT NULL DEFAULT 'user',
    avatar             VARCHAR(255)  NULL,
    bot_messages_used  INT UNSIGNED  NOT NULL DEFAULT 0,
    bot_reset_date     DATE          NULL,                       -- Last daily reset date
    created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLE : conversations
-- Une conversation peut être privée (2 personnes) ou de groupe (N personnes).
-- Colonnes importantes :
--   type  → 'private' ou 'group'
--   titre → NULL pour les conversations privées, nom du groupe sinon
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS conversations (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type       ENUM('private','group') NOT NULL DEFAULT 'private',
    titre      VARCHAR(150) NULL,                                -- Nom du groupe (NULL si privé)
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLE : conversation_user  (table pivot — relation N:N)
-- Relie les utilisateurs aux conversations.
-- Un utilisateur peut appartenir à plusieurs conversations.
-- Une conversation peut avoir plusieurs utilisateurs.
-- C'est la relation "appartient à" du MCD.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS conversation_user (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED NOT NULL,
    user_id         INT UNSIGNED NOT NULL,
    rejoint_le      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP, -- Date d'entrée dans la conversation
    UNIQUE KEY uq_conv_user (conversation_id, user_id),              -- Pas de doublon
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)         REFERENCES utilisateurs(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLE : messages
-- Stocke tous les messages envoyés dans les conversations.
-- Colonnes importantes :
--   type       → 'text', 'gif', ou 'media' (image/vidéo uploadée)
--   contenu    → texte du message OU URL du GIF
--   media_path → chemin relatif du fichier uploadé (ex: uploads/abc123.jpg)
--   media_type → 'image' ou 'video' (NULL si type ≠ 'media')
--   user_id    → NULL autorisé (utilisé par NOVA AI dans le futur si besoin)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS messages (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED  NOT NULL,
    user_id         INT UNSIGNED  NULL,                          -- NULL = message système/bot
    contenu         TEXT          NOT NULL,                      -- Texte ou URL GIF
    type            ENUM('text','gif','media') NOT NULL DEFAULT 'text',
    media_path      VARCHAR(500)  NULL,                          -- Chemin fichier uploadé
    media_type      ENUM('image','video') NULL,                  -- Type du média
    envoye_le       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)         REFERENCES utilisateurs(id)  ON DELETE SET NULL,
    INDEX idx_conv_time (conversation_id, envoye_le)             -- Index pour le polling
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- NOVA conversation history (persists across browser sessions)
CREATE TABLE IF NOT EXISTS nova_history (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    role       ENUM('user','assistant') NOT NULL,
    content    TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    INDEX idx_nova_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- friend_requests
-- Gère les demandes d'amitié entre utilisateurs.
-- Colonnes importantes :
--   status → 'pending' (en attente), 'accepted' (acceptée)
--   Une demande refusée est simplement supprimée de la table.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS friend_requests (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT UNSIGNED NOT NULL,                           -- Qui a envoyé la demande
    receiver_id INT UNSIGNED NOT NULL,                           -- Qui reçoit la demande
    status      ENUM('pending','accepted') NOT NULL DEFAULT 'pending',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_friend_pair (sender_id, receiver_id),          -- Pas de doublon dans un sens
    FOREIGN KEY (sender_id)   REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Données de démonstration (optionnel — supprimez si vous voulez démarrer vide)
-- Mot de passe pour tous les comptes de démo : Demo1234
-- Le hash ci-dessous correspond à password_hash('Demo1234', PASSWORD_DEFAULT)
-- ------------------------------------------------------------
INSERT INTO utilisateurs (nom, prenom, email, password, role) VALUES
    ('Admin',    'Super',  'admin@relay.local',  '$2y$10$XsomhpF8v/w2.hNBm30K6.BtNUwr4PxT8ztoRAkJIlxZ6c6V8PUZi', 'admin'),
    ('Dupont',   'Alice',  'alice@relay.local',  '$2y$10$XsomhpF8v/w2.hNBm30K6.BtNUwr4PxT8ztoRAkJIlxZ6c6V8PUZi', 'user'),
    ('Martin',   'Bob',    'bob@relay.local',    '$2y$10$XsomhpF8v/w2.hNBm30K6.BtNUwr4PxT8ztoRAkJIlxZ6c6V8PUZi', 'user');
