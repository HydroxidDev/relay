<?php
// Serve uploaded files securely
// User must be logged in - stops random people downloading files

include 'functions.php';
startSession();
requireLogin();

// Get the filename from the URL, basename() strips any path tricks like ../
$filename = basename($_GET['file'] ?? '');
if (!$filename) {
    http_response_code(400);
    exit('No file specified.');
}

$filepath = __DIR__ . '/uploads/' . $filename;

if (!file_exists($filepath)) {
    http_response_code(404);
    exit('File not found.');
}

// Check the real MIME type
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($filepath);
$allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp',
            'video/mp4', 'video/quicktime', 'video/webm'];

if (!in_array($mime, $allowed)) {
    http_response_code(403);
    exit('File type not allowed.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: private, max-age=86400');
readfile($filepath);
