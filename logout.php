<?php

// Destroy the session and redirect to login.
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
