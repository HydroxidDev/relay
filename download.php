<?php
// ============================================================
//  RELAY — download.php
//  Permet de télécharger un fichier uploadé de manière sécurisée.
//
//  Pourquoi ce fichier ?
//  Sans ce fichier, les fichiers dans uploads/ seraient accessibles
//  directement par URL à n'importe qui.
//  Ici on vérifie que l'utilisateur est connecté avant de servir le fichier.
//
//  Paramètre GET :
//    file → nom du fichier dans uploads/ (ex: abc123def456.jpg)
//           JAMAIS un chemin complet (sécurité)
// ============================================================

require_once 'config.php';
require_once 'functions.php';

startSession();
requireLogin();

$filename = basename($_GET['file'] ?? ''); // basename() retire tout chemin parent (sécurité)

if (!$filename) {
    http_response_code(400);
    exit('Fichier non spécifié.');
}

$filepath = __DIR__ . '/uploads/' . $filename;

// Vérifier que le fichier existe dans le dossier uploads/
if (!file_exists($filepath) || !is_file($filepath)) {
    http_response_code(404);
    exit('Fichier introuvable.');
}

// Détecter le type MIME du fichier réel
$finfo    = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($filepath);

// N'autoriser que les types de médias attendus
$allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp',
            'video/mp4', 'video/quicktime', 'video/webm'];

if (!in_array($mimeType, $allowed)) {
    http_response_code(403);
    exit('Type de fichier non autorisé.');
}

// Envoyer le fichier
header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($filepath));
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Cache-Control: private, max-age=86400');

readfile($filepath);
exit;
