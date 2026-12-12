<?php
// ============================================================
//  RELAY — send_message.php
//  Traite l'envoi d'un message (texte, GIF, ou fichier uploadé).
//
//  Ce fichier ne génère PAS de page HTML.
//  Il traite le formulaire POST et redirige vers conversation.php.
//
//  3 cas possibles :
//  1. Fichier uploadé (media_file présent dans $_FILES)
//  2. GIF (gif_url rempli dans $_POST)
//  3. Texte normal (contenu dans $_POST)
// ============================================================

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

// Vérifier que l'utilisateur appartient à cette conversation
$conv = Conversation::findForUser($pdo, $convId, $user['id']);
if (!$conv) {
    redirect('chat.php');
}

// ── Cas 1 : Upload de fichier ─────────────────────────────
if (!empty($_FILES['media_file']['name'])) {

    $result = handleUpload('media_file');

    if (isset($result['error'])) {
        flash('error', $result['error']);
        redirect('conversation.php?id=' . $convId);
    }

    $caption = post('contenu'); // Légende optionnelle
    $msg = new Message($convId, $user['id'], $caption, 'media', $result['path'], $result['type']);
    $msg->insertMessage($pdo);

// ── Cas 2 : GIF ───────────────────────────────────────────
} elseif (!empty($_POST['gif_url'])) {

    $gifUrl = post('gif_url');

    // Validation de l'URL (sécurité — on vérifie que c'est bien une URL)
    if (!filter_var($gifUrl, FILTER_VALIDATE_URL) || strlen($gifUrl) > 500) {
        flash('error', 'URL de GIF invalide.');
        redirect('conversation.php?id=' . $convId);
    }

    $msg = new Message($convId, $user['id'], $gifUrl, 'gif');
    $msg->insertMessage($pdo);

// ── Cas 3 : Texte ─────────────────────────────────────────
} else {

    $contenu = post('contenu');

    if (!$contenu || strlen($contenu) > 5000) {
        flash('error', 'Message vide ou trop long (max 5000 caractères).');
        redirect('conversation.php?id=' . $convId);
    }

    $msg = new Message($convId, $user['id'], $contenu, 'text');
    $msg->insertMessage($pdo);
}

// Mettre à jour la date de la conversation (fait remonter dans la liste)
Conversation::touch($pdo, $convId);

redirect('conversation.php?id=' . $convId);
