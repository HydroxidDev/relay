<?php
// ============================================================
//  RELAY — logout.php
//  Déconnecte l'utilisateur et détruit la session.
//
//  Ce qui se passe :
//  1. On vérifie le token CSRF (sécurité — évite les déconnexions forcées)
//  2. On vide les données de session
//  3. On détruit la session PHP
//  4. On redirige vers la page de connexion
// ============================================================

require_once 'config.php';
require_once 'functions.php';

startSession();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
}

// Vider la session
$_SESSION = [];

// Supprimer le cookie de session
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

// Détruire la session côté serveur
session_destroy();

redirect('login.php');
