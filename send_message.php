<?php

// Handle message form POST (text, GIF, or file upload).
require_once 'config.php';
require_once 'db.php';
require_once 'classes.php';
require_once 'functions.php';

startSession();
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('chat.php');
}

verifyCsrf();

$user   = currentUser();
$convId = (int)post('conversation_id');

if (!$convId) {
    redirect('chat.php');
}

// verify membership
$conv = Conversation::findForUser($pdo, $convId, $user['id']);
if (!$conv) {
    redirect('chat.php');
}


if (!empty($_FILES['media_file']['name'])) {

    $result = handleUpload('media_file');

    if (isset($result['error'])) {
        flash('error', $result['error']);
        redirect('conversation.php?id=' . $convId);
    }

    $caption = post('contenu'); // Légende optionnelle
    $msg = new Message($convId, $user['id'], $caption, 'media', $result['path'], $result['type']);
    $msg->insertMessage($pdo);


} elseif (!empty($_POST['gif_url'])) {

    $gifUrl = post('gif_url');

    // validate
    if (!filter_var($gifUrl, FILTER_VALIDATE_URL) || strlen($gifUrl) > 500) {
        flash('error', 'URL de GIF invalide.');
        redirect('conversation.php?id=' . $convId);
    }

    $msg = new Message($convId, $user['id'], $gifUrl, 'gif');
    $msg->insertMessage($pdo);

// Case 3: plain text
} else {
    $contenu = post('contenu');
    if (!$contenu || strlen($contenu) > 5000) {
        flash('error', 'Message empty or too long (max 5000 chars).');
        redirect('conversation.php?id=' . $convId);
    }
    // Block profanity
    if (containsProfanity($contenu)) {
        flash('error', 'Your message contains inappropriate language and was not sent.');
        redirect('conversation.php?id=' . $convId);
    }
    $msg = new Message($convId, $user['id'], $contenu, 'text');
    $msg->insertMessage($pdo);
}

// update
Conversation::touch($pdo, $convId);

redirect('conversation.php?id=' . $convId);
