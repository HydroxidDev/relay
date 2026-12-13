<?php
// Polling endpoint - called by JavaScript every 2 seconds
// Returns new messages as JSON (not HTML)
// If no new messages, returns empty array []

include 'db.php';
include 'classes.php';
include 'functions.php';
startSession();

header('Content-Type: application/json; charset=utf-8');

$user = currentUser();
if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$convId = (int)($_GET['conversation_id'] ?? 0);
if (!$convId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing conversation_id']);
    exit;
}

// Security: user must be a member
$conv = Conversation::getForUserById($conn, $convId, $user['id']);
if (!$conv) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

// Get messages after the last timestamp (or all if no timestamp)
$after    = $_GET['after'] ?? '';
$messages = $after
    ? Message::getAfter($conn, $convId, $after)
    : Message::getAll($conn, $convId);

// Build JSON response
$result = [];
foreach ($messages as $m) {
    $isMine = (int)$m['user_id'] === $user['id'];
    $item = [
        'id'        => (int)$m['id'],
        'contenu'   => $m['contenu'],
        'type'      => $m['type'],
        'envoye_le' => $m['envoye_le'],           // used by JS as next 'after'
        'time'      => timeOnly($m['envoye_le']),  // "14:35" for display
        'is_mine'   => $isMine,
        'author'    => $m['prenom'] ? trim($m['prenom'] . ' ' . $m['nom']) : 'NOVA',
        'initials'  => $m['prenom'] ? initials($m['prenom'], $m['nom'] ?? '') : 'N',
        'user_id'   => $m['user_id'] ? (int)$m['user_id'] : null
    ];
    if ($m['type'] === 'media') {
        $item['media_url']  = Message::mediaUrl($m['media_path']);
        $item['media_type'] = $m['media_type'];
    }
    $result[] = $item;
}

echo json_encode($result);
