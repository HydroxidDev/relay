<?php
// ============================================================
//  RELAY — giphy.php
//  Proxy côté serveur pour l'API GIPHY.
//
//  Pourquoi un proxy ?
//  La clé API GIPHY NE DOIT PAS être dans le JavaScript (côté client),
//  car elle serait visible dans le code source de la page.
//  Le JavaScript appelle ce fichier PHP, qui lui appelle GIPHY
//  avec la clé secrète stockée dans config.php.
//
//  Paramètre GET attendu :
//    q → terme de recherche (ex: "chat", "funny", "bravo")
//
//  Réponse : tableau JSON de GIFs [ { url, preview }, ... ]
// ============================================================

require_once 'config.php';
require_once 'functions.php';

startSession();

header('Content-Type: application/json; charset=utf-8');

// Vérifier que l'utilisateur est connecté
if (!currentUser()) {
    http_response_code(401);
    echo json_encode([]);
    exit;
}

// Vérifier que la clé GIPHY est configurée
if (!defined('GIPHY_KEY') || GIPHY_KEY === '') {
    echo json_encode([]);
    exit;
}

$query = trim($_GET['q'] ?? '');
if (!$query) {
    echo json_encode([]);
    exit;
}

// Appel à l'API GIPHY avec cURL
// (cURL est aussi utilisé pour NOVA : sur Windows, file_get_contents en HTTPS
//  échoue souvent à cause de la vérification des certificats CA.)
$url = 'https://api.giphy.com/v1/gifs/search?' . http_build_query([
    'api_key' => GIPHY_KEY,
    'q'       => $query,
    'limit'   => 12,
    'rating'  => 'g',   // Contenu adapté à tous
]);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
]);
$response = curl_exec($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false || $httpCode !== 200) {
    echo json_encode([]);
    exit;
}

$data = json_decode($response, true);

if (!isset($data['data']) || !is_array($data['data'])) {
    echo json_encode([]);
    exit;
}

// Extraire seulement les URLs dont on a besoin
$gifs = [];
foreach ($data['data'] as $gif) {
    $gifs[] = [
        'url'     => $gif['images']['fixed_height']['url']       ?? '',
        'preview' => $gif['images']['fixed_height_small']['url'] ?? $gif['images']['fixed_height']['url'] ?? '',
    ];
}

echo json_encode($gifs);
