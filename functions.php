<?php
// RELAY - functions.php
// Small helper functions used across all pages.
// Same idea as the config.php from your school exercises - shared utilities.

// ---- Session helpers ----

// Start session if not started yet
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Get the logged-in user from session, or false if not logged in
function currentUser() {
    return $_SESSION['user'] ?? false;
}

// If user is not logged in, send them to login page
function requireLogin() {
    if (!currentUser()) {
        redirect('login.php');
    }
}

// If user is not an admin, show error and stop
function requireAdmin() {
    $user = currentUser();
    if (!$user || $user['role'] !== 'admin') {
        die('<p style="font-family:sans-serif;padding:2rem;">Access denied. <a href="chat.php">Go back</a></p>');
    }
}

// Save user data into the session (called after login or register)
function loginUser($row) {
    $_SESSION['user'] = [
        'id'       => (int)$row['id'],
        'prenom'   => $row['prenom'],
        'nom'      => $row['nom'],
        'email'    => $row['email'],
        'role'     => $row['role'],
        'bot_used' => (int)$row['bot_messages_used'],
        'initials' => Utilisateur::initials($row['prenom'], $row['nom'])
    ];
    session_regenerate_id(true);
}

// Reload the user data from the database into session
// (needed after changing bot count etc.)
function reloadUser($conn) {
    $user = currentUser();
    if (!$user) return;
    $row = Utilisateur::findById($conn, $user['id']);
    if ($row) loginUser($row);
}

// ---- Redirect ----

// Redirect to a URL and stop the script
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// ---- Security ----

// Always use this when printing user data in HTML (stops XSS attacks)
// Same idea as htmlspecialchars() - turns < into &lt; so it won't run as code
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// CSRF protection - generates a random token stored in session
// Forms use this token to prove they come from our site
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Returns a hidden input field with the CSRF token for use in forms
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

// Check that the submitted token matches - stops fake form submissions
function checkCsrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), $token)) {
        die('Invalid form token. Please go back and try again.');
    }
}

// ---- Language / Translation ----

// Get the active language code
function getLang() {
    return $_SESSION['lang'] ?? DEFAULT_LANG;
}

// Get a translated string by key, with optional replacements
// Example: t('hello', ['name' => 'Alice']) replaces :name with Alice
function t($key, $params = []) {
    static $data = null;
    static $loaded = null;

    $lang = getLang();
    if ($data === null || $loaded !== $lang) {
        $all    = include 'translations.php';
        $data   = $all[$lang] ?? $all['fr'] ?? [];
        $loaded = $lang;
    }

    $text = $data[$key] ?? $key;
    foreach ($params as $k => $v) {
        $text = str_replace(':' . $k, $v, $text);
    }
    return $text;
}

// ---- Input helpers ----

// Get a cleaned POST value (trims spaces)
function post($key, $default = '') {
    return trim($_POST[$key] ?? $default);
}

// Get a cleaned GET value
function get($key, $default = '') {
    return trim($_GET[$key] ?? $default);
}

// ---- Flash messages ----
// Flash messages show once then disappear (after a redirect)

function flash($type, $msg) {
    $_SESSION['flash'][$type] = $msg;
}

function getFlash($type) {
    $msg = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $msg;
}

// ---- File upload ----

// Validates and saves an uploaded file to the uploads/ folder
// Returns array with 'path' and 'type', or array with 'error'
function saveUpload($fileKey) {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $file   = $_FILES[$fileKey];
    $images = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
               'gif' => 'image/gif',  'webp' => 'image/webp'];
    $videos = ['mp4' => 'video/mp4', 'mov' => 'video/quicktime', 'webm' => 'video/webm'];
    $ok     = array_merge($images, $videos);

    // Check file size (max 20 MB)
    if ($file['size'] > 20 * 1024 * 1024) {
        return ['error' => 'File too big (max 20MB).'];
    }

    // Check extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!array_key_exists($ext, $ok)) {
        return ['error' => 'File type not allowed.'];
    }

    // Check real MIME type (not just the name) - stops fake .php files
    $realMime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($realMime, $ok)) {
        return ['error' => 'File type not allowed.'];
    }

    // Save with a random name so files don't overwrite each other
    $filename = bin2hex(random_bytes(8)) . '.' . $ext;
    move_uploaded_file($file['tmp_name'], __DIR__ . '/uploads/' . $filename);

    return [
        'path' => 'uploads/' . $filename,
        'type' => array_key_exists($ext, $images) ? 'image' : 'video'
    ];
}

// ---- Display helpers ----

// Get initials from first + last name
function initials($prenom, $nom) {
    return strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}

// Get CSS avatar color class based on user id (cycles through 5 colors)
function avatarColor($userId) {
    return 'avatar-' . ((int)$userId % 5);
}

// Format a datetime as "14:35"
function timeOnly($dt) {
    return $dt ? date('H:i', strtotime($dt)) : '';
}

// Format a datetime as today's time or date if older
function formatDate($dt) {
    if (!$dt) return '';
    $ts = strtotime($dt);
    return date('Y-m-d', $ts) === date('Y-m-d') ? date('H:i', $ts) : date('d/m', $ts);
}

// ---- Profanity filter ----

// Returns true if text has bad words (English, French, Arabic)
function hasProfanity($text) {
    $banned = [
        'fuck', 'shit', 'bitch', 'cunt', 'asshole', 'bastard', 'dick', 'cock', 'pussy',
        'nigger', 'nigga', 'faggot',
        'putain', 'merde', 'salope', 'connard', 'connasse', 'encule', 'batard', 'pede',
        'sharmouta', 'kol khara',
        'كس', 'عرص', 'شرموطة', 'متناك'
    ];
    $lower = mb_strtolower($text, 'UTF-8');
    foreach ($banned as $word) {
        if (mb_strpos($lower, $word) !== false) return true;
    }
    return false;
}
