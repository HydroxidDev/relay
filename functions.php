<?php
// Shared utility functions used by every page.

// --- Session ---

function startSession()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function currentUser()
{
    return $_SESSION['user'] ?? false;
}

// Redirect to login if not logged in.
function requireLogin()
{
    if (!currentUser()) {
        redirect('login.php');
    }
}

// Return 403 if user is not an admin.
function requireAdmin()
{
    $user = currentUser();
    if (!$user || $user['role'] !== 'admin') {
        http_response_code(403);
        die(renderError('403 — Access denied', 'You do not have permission to view this page.'));
    }
}

// Store user data in the session after a successful login.
function loginUser($userRow)
{
    $_SESSION['user'] = [
        'id'                => (int)$userRow['id'],
        'prenom'            => $userRow['prenom'],
        'nom'               => $userRow['nom'],
        'email'             => $userRow['email'],
        'role'              => $userRow['role'],
        'bot_messages_used' => (int)$userRow['bot_messages_used'],
        'bot_reset_date'    => $userRow['bot_reset_date'] ?? null,
        'initials'          => Utilisateur::getInitials($userRow['prenom'], $userRow['nom']),
        'full_name'         => Utilisateur::getFullName($userRow['prenom'], $userRow['nom']),
    ];
    session_regenerate_id(true);
}

// Reload user data from the DB into the session.
function refreshSession($pdo)
{
    $user = currentUser();
    if (!$user) return;
    $row = Utilisateur::findById($pdo, $user['id']);
    if ($row) loginUser($row);
}

// --- Redirects ---

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

// --- HTML escaping ---

// Always use e() when printing user-supplied data to prevent XSS.
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// --- CSRF protection ---

function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Returns the hidden <input> field to place inside every form.
function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

// Die with 403 if the submitted token doesn't match.
function verifyCsrf()
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), $submitted)) {
        http_response_code(403);
        die('Invalid CSRF token. Please go back and try again.');
    }
}

// --- Translations ---

function getLang()
{
    return $_SESSION['lang'] ?? DEFAULT_LANG;
}

// Return the translated string for $key in the active language.
// Supports :placeholder substitution: t('hello', ['name' => 'Alice'])
function t($key, $params = [])
{
    static $translations = null;
    static $loadedLang   = null;

    $lang = getLang();
    // Reload if the language changed (e.g. user switched language)
    if ($translations === null || $loadedLang !== $lang) {
        $all  = require __DIR__ . '/translations.php';
        $translations = $all[$lang] ?? $all['fr'] ?? [];
        $loadedLang   = $lang;
    }
    $value = $translations[$key] ?? $key;
    foreach ($params as $k => $v) {
        $value = str_replace(':' . $k, $v, $value);
    }
    return $value;
}

// --- Input helpers ---

function post($key, $default = '')
{
    return trim($_POST[$key] ?? $default);
}

function get($key, $default = '')
{
    return trim($_GET[$key] ?? $default);
}

// --- Flash messages ---

function flash($type, $message)
{
    $_SESSION['flash'][$type] = $message;
}

function getFlash($type)
{
    $msg = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $msg;
}

// --- File uploads ---

// Validate and move an uploaded file to uploads/.
// Returns ['path' => 'uploads/xyz.jpg', 'type' => 'image'] or ['error' => '...'].
function handleUpload($fileKey)
{
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $file          = $_FILES[$fileKey];
    $allowedImages = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
                      'gif' => 'image/gif',  'webp' => 'image/webp'];
    $allowedVideos = ['mp4' => 'video/mp4', 'mov' => 'video/quicktime', 'webm' => 'video/webm'];
    $allowed       = array_merge($allowedImages, $allowedVideos);

    if ($file['size'] > 20 * 1024 * 1024) {
        return ['error' => 'File too large (max 20 MB).'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!array_key_exists($ext, $allowed)) {
        return ['error' => 'File type not allowed.'];
    }

    // Check real MIME type, not just the filename extension.
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $realMime = $finfo->file($file['tmp_name']);
    if (!in_array($realMime, $allowed)) {
        return ['error' => 'MIME type not allowed.'];
    }

    $filename = bin2hex(random_bytes(8)) . '.' . $ext;
    $destPath = __DIR__ . '/uploads/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['error' => 'Failed to save file.'];
    }

    return [
        'path' => 'uploads/' . $filename,
        'type' => array_key_exists($ext, $allowedImages) ? 'image' : 'video',
    ];
}

// --- Display helpers ---

function avatarInitials($prenom, $nom)
{
    return strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}

// Returns 'avatar-N' CSS class based on user id % 5.
function avatarColor($userId)
{
    return 'avatar-' . ((int)$userId % 5);
}

function formatTime($datetime)
{
    return $datetime ? date('H:i', strtotime($datetime)) : '';
}

function formatDate($datetime)
{
    if (!$datetime) return '';
    $ts = strtotime($datetime);
    return date('Y-m-d', $ts) === date('Y-m-d') ? date('H:i', $ts) : date('d/m', $ts);
}

function renderError($title, $message)
{
    return "<!DOCTYPE html><html><head><title>{$title}</title></head>
            <body style='font-family:sans-serif;padding:2rem;'>
            <h2>{$title}</h2><p>{$message}</p>
            <a href='chat.php'>Back</a></body></html>";
}

// --- Profanity filter ---
// Returns true if text contains banned words (multilingual basic list).
// Checks are case-insensitive and match whole words inside other words too.
function containsProfanity($text)
{
    // Keep this list reasonable for a school project.
    // Words are stored as regex fragments to handle common letter substitutions.
    $banned = [
        // English
        'fuck', 'f+u+c+k', 'fck', 'sh+it', 'sh1t', 'bitch', 'b1tch', 'cunt', 'ass+hole',
        'bastard', 'dick', 'cock', 'pussy', 'nigger', 'nigga', 'faggot', 'fag',
        // French
        'putain', 'merde', 'salope', 'connard', 'connasse', 'enculé', 'encule',
        'fils de pute', 'ta gueule', 'bâtard', 'batard', 'pédé', 'pede',
        // Arabic (romanized + arabic script basics)
        'kol khara', 'yel3an', 'sharmouta', 'ibn el sharmouta',
        'كس', 'عرص', 'شرموطة', 'متناك',
    ];

    $text = mb_strtolower($text, 'UTF-8');
    foreach ($banned as $word) {
        if (preg_match('/' . $word . '/ui', $text)) {
            return true;
        }
    }
    return false;
}

// Returns the text with banned words replaced by asterisks.
function censorText($text)
{
    $banned = [
        'fuck', 'shit', 'bitch', 'cunt', 'asshole', 'bastard', 'dick', 'cock', 'pussy',
        'nigger', 'nigga', 'faggot', 'putain', 'merde', 'salope', 'connard', 'connasse',
        'enculé', 'encule', 'bâtard', 'batard', 'pédé', 'pede',
    ];
    foreach ($banned as $word) {
        $stars = str_repeat('*', mb_strlen($word));
        $text  = preg_replace('/' . preg_quote($word, '/') . '/iu', $stars, $text);
    }
    return $text;
}
