<?php
// ============================================================
//  RELAY — poll_messages.php
//  Endpoint JSON pour le polling des nouveaux messages.
//
//  JavaScript appelle ce fichier toutes les 2 secondes.
//  Ce fichier retourne uniquement les NOUVEAUX messages en JSON.
//
//  Paramètres GET attendus :
//    conversation_id  → ID de la conversation
//    after            → Datetime du dernier message connu (ISO 8601 ou MySQL format)
//
//  Réponse : tableau JSON de messages
//  Chaque message contient : id, contenu, type, envoye_le, envoye_le_h,
//                            is_mine, auteur, initiales, user_id,
//                            media_url (si type=media), media_type
// ============================================================

require_once 'config.php';
require_once 'db.php';
require_once 'classes.php';
require_once 'functions.php';

startSession();

// Répondre en JSON uniquement
header('Content-Type: application/json; charset=utf-8');

$user = currentUser();
if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

$convId = (int)($_GET['conversation_id'] ?? 0);
if (!$convId) {
    http_response_code(400);
    echo json_encode(['error' => 'conversation_id manquant']);
    exit;
}

// Vérification d'autorisation
$conv = Conversation::findForUser($pdo, $convId, $user['id']);
if (!$conv) {
    http_response_code(403);
    echo json_encode(['error' => 'Accès refusé']);
    exit;
}

// Timestamp du dernier message connu
$after = $_GET['after'] ?? '';

if ($after) {
    $messages = Message::selectAfter($pdo, $convId, $after);
} else {
    $messages = Message::selectForConversation($pdo, $convId);
}

// Construire le tableau de réponse JSON
$result = [];
foreach ($messages as $m) {
    $isMine   = (int)$m['user_id'] === $user['id'];
    $initials = $m['prenom'] ? avatarInitials($m['prenom'], $m['nom'] ?? '') : 'N';

    $item = [
        'id'          => (int)$m['id'],
        'contenu'     => $m['contenu'],
        'type'        => $m['type'],
        'envoye_le'   => $m['envoye_le'],           // Utilisé pour le prochain "after"
        'envoye_le_h' => formatTime($m['envoye_le']), // "14:35" pour affichage
        'is_mine'     => $isMine,
        'auteur'      => $m['prenom'] ? trim($m['prenom'] . ' ' . $m['nom']) : 'NOVA',
        'initiales'   => $initials,
        'user_id'     => $m['user_id'] ? (int)$m['user_id'] : null,
    ];

    // Ajouter les infos média si c'est un fichier uploadé
    if ($m['type'] === 'media') {
        $item['media_url']  = Message::getMediaUrl($m['media_path']);
        $item['media_type'] = $m['media_type'];
    }

    $result[] = $item;
}

echo json_encode($result);
