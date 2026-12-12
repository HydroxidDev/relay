<?php
// ============================================================
//  RELAY — set_language.php
//  Change la langue de l'interface.
//  Stocke le choix dans la session PHP.
//
//  Paramètre POST :
//    lang → 'fr', 'en', ou 'ar'
// ============================================================

require_once 'config.php';
require_once 'functions.php';

startSession();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $lang = post('lang');
    $allowed = ['fr', 'en', 'ar'];

    if (in_array($lang, $allowed)) {
        $_SESSION['lang'] = $lang;
    }
}

// Retourner à la page précédente (ou chat.php si pas de référent)
$back = $_SERVER['HTTP_REFERER'] ?? 'chat.php';

// Sécurité : n'autoriser que les URLs locales
if (!str_starts_with($back, APP_URL) && !str_starts_with($back, 'http://localhost')) {
    $back = 'chat.php';
}

redirect($back);
