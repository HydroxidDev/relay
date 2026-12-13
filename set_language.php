<?php
// Switch the app language
include 'config.php';
include 'functions.php';
startSession();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $lang = post('lang');
    if (in_array($lang, ['fr', 'en', 'ar'])) {
        $_SESSION['lang'] = $lang;
    }
}

// Go back to the previous page
$back = $_SERVER['HTTP_REFERER'] ?? 'chat.php';
redirect($back);
