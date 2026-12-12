<?php
// ============================================================
//  RELAY — Fichier de configuration EXEMPLE
//  NE PAS UTILISER DIRECTEMENT.
//  Copiez ce fichier et renommez la copie "config.php"
//  puis remplissez vos vraies valeurs.
//  config.php est dans .gitignore — il ne sera jamais publié.
// ============================================================

// --- Base de données MySQL (XAMPP) -------------------------
define('DB_HOST',     'localhost');   // Serveur MySQL (presque toujours localhost avec XAMPP)
define('DB_NAME',     'relay');       // Nom de la base de données (créée depuis database.sql)
define('DB_USER',     'root');        // Utilisateur MySQL (root par défaut avec XAMPP)
define('DB_PASS',     '');            // Mot de passe MySQL (vide par défaut avec XAMPP)
define('DB_CHARSET',  'utf8mb4');     // Encodage (supporte les emojis et l'arabe)

// --- URL de base de l'application --------------------------
// Pour XAMPP : http://localhost/relayv2
// Utilisé pour construire les URLs des fichiers uploadés.
define('APP_URL',     'http://localhost/relayv2');

// --- Clé API GIPHY (GIFs) ----------------------------------
// Obtenez une clé gratuite sur : https://developers.giphy.com/
// Laissez vide ('') pour désactiver les GIFs.
define('GIPHY_KEY',   '');

// --- Clé API OpenRouter (NOVA AI) --------------------------
// Obtenez une clé sur : https://openrouter.ai/
// Laissez vide ('') pour désactiver NOVA.
define('OPENROUTER_KEY',   '');

// --- Modèle IA OpenRouter (NOVA) ---------------------------
// Modèle gratuit recommandé : liquid/lfm-3-1.7b:free
// Consultez https://openrouter.ai/models?q=:free pour d'autres modèles gratuits.
define('NOVA_MODEL',  'liquid/lfm-3-1.7b:free');

// --- Langue par défaut -------------------------------------
// Valeurs possibles : 'en', 'fr', 'ar'
define('DEFAULT_LANG', 'fr');
