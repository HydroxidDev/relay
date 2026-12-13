<?php
// GIPHY proxy - called by JavaScript to search for GIFs
// The API key stays on the server, never sent to the browser

include 'db.php';
include 'classes.php';
include 'functions.php';
startSession();

header('Content-Type: application/json; charset=utf-8');

// Must be logged in
if (!currentUser()) {
    echo json_encode([]);
    exit;
}

// GIPHY key must be configured
if (!defined('GIPHY_KEY') || GIPHY_KEY === '') {
    echo json_encode([]);
    exit;
}

$query = trim($_GET['q'] ?? '');
if (!$query) {
    echo json_encode([]);
    exit;
}

// Call GIPHY API using cURL
$url = 'https://api.giphy.com/v1/gifs/search?' . http_build_query([
    'api_key' => GIPHY_KEY,
    'q'       => $query,
    'limit'   => 12,
    'rating'  => 'g'
]);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$response = curl_exec($ch);
curl_close($ch);

if (!$response) {
    echo json_encode([]);
    exit;
}

$data = json_decode($response, true);
if (!isset($data['data'])) {
    echo json_encode([]);
    exit;
}

// Return only the URLs we need
$gifs = [];
foreach ($data['data'] as $gif) {
    $gifs[] = [
        'url'     => $gif['images']['fixed_height']['url']       ?? '',
        'preview' => $gif['images']['fixed_height_small']['url'] ?? $gif['images']['fixed_height']['url'] ?? ''
    ];
}

echo json_encode($gifs);
