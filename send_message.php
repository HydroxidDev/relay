<?php
// Handles sending a message (text, GIF, or file upload)
// No HTML output - just processes the form and redirects

include 'db.php';
include 'classes.php';
include 'functions.php';
startSession();
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('chat.php');
checkCsrf();

$user   = currentUser();
$convId = (int)post('conversation_id');
if (!$convId) redirect('chat.php');

// Security check: user must be a member of this conversation
$conv = Conversation::getForUserById($conn, $convId, $user['id']);
if (!$conv) redirect('chat.php');

// Case 1: file upload (image or video)
if (!empty($_FILES['media_file']['name'])) {
    $result = saveUpload('media_file');
    if (isset($result['error'])) {
        flash('error', $result['error']);
        redirect('conversation.php?id=' . $convId);
    }
    $caption = post('contenu');
    $msg = new Message($convId, $user['id'], $caption, 'media', $result['path'], $result['type']);
    $msg->save($conn);

// Case 2: GIF from GIPHY
} elseif (!empty($_POST['gif_url'])) {
    $gifUrl = post('gif_url');
    if (!filter_var($gifUrl, FILTER_VALIDATE_URL) || strlen($gifUrl) > 500) {
        flash('error', 'Invalid GIF URL.');
        redirect('conversation.php?id=' . $convId);
    }
    $msg = new Message($convId, $user['id'], $gifUrl, 'gif');
    $msg->save($conn);

// Case 3: plain text message
} else {
    $text = post('contenu');
    if (!$text || strlen($text) > 5000) {
        flash('error', 'Message is empty or too long.');
        redirect('conversation.php?id=' . $convId);
    }
    if (hasProfanity($text)) {
        flash('error', 'Your message contains inappropriate language.');
        redirect('conversation.php?id=' . $convId);
    }
    $msg = new Message($convId, $user['id'], $text, 'text');
    $msg->save($conn);
}

// Move conversation to top of list
Conversation::touch($conn, $convId);
redirect('conversation.php?id=' . $convId);
