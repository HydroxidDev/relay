<?php
// ============================================================
//  RELAY — functions.php
//  Fonctions utilitaires utilisées dans toute l'application.
//
//  Pourquoi ce fichier existe ?
//  Certaines opérations sont répétées partout (vérifier la session,
//  échapper du HTML, générer un token CSRF…). On les regroupe ici
//  pour ne pas réécrire le même code dans chaque page.
//
//  Tous les fichiers PHP incluent functions.php.
// ============================================================

// ── Session ─────────────────────────────────────────────────

// Démarre la session PHP si elle n'est pas déjà démarrée.
// On l'appelle une seule fois au début de chaque page.
function startSession()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Retourne l'utilisateur connecté depuis la session, ou false.
function currentUser()
{
    return $_SESSION['user'] ?? false;
}

// Vérifie que l'utilisateur est connecté.
// Si non, le redirige vers la page de connexion.
function requireLogin()
{
    if (!currentUser()) {
        redirect('login.php');
    }
}

// Vérifie que l'utilisateur est un administrateur.
// Si non, affiche une erreur 403.
function requireAdmin()
{
    $user = currentUser();
    if (!$user || $user['role'] !== 'admin') {
        http_response_code(403);
        die(renderError('403 — Accès refusé', 'Vous n\'avez pas les droits pour accéder à cette page.'));
    }
}

// Connecte un utilisateur (enregistre son tableau dans la session).
function loginUser($userRow)
{
    $_SESSION['user'] = [
        'id'                => (int)$userRow['id'],
        'prenom'            => $userRow['prenom'],
        'nom'               => $userRow['nom'],
        'email'             => $userRow['email'],
        'role'              => $userRow['role'],
        'bot_messages_used' => (int)$userRow['bot_messages_used'],
        'initials'          => Utilisateur::getInitials($userRow['prenom'], $userRow['nom']),
        'full_name'         => Utilisateur::getFullName($userRow['prenom'], $userRow['nom']),
    ];
    // Régénère l'ID de session pour éviter la fixation de session
    session_regenerate_id(true);
}

// Rafraîchit les données de l'utilisateur dans la session depuis la BD.
// Utile après une modification du profil ou du compteur bot.
function refreshSession($pdo)
{
    $user = currentUser();
    if (!$user) return;
    $row = Utilisateur::findById($pdo, $user['id']);
    if ($row) loginUser($row);
}

// ── Redirections ─────────────────────────────────────────────

// Redirige vers une URL et arrête le script.
function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

// ── Sécurité HTML ─────────────────────────────────────────────

// Échappe une valeur pour l'afficher en HTML sans risque de XSS.
// Utilisez TOUJOURS cette fonction quand vous affichez des données venant
// d'un utilisateur (noms, messages, etc.)
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ── CSRF ──────────────────────────────────────────────────────

// Génère et stocke un token CSRF dans la session.
// Le token est un identifiant aléatoire unique qui protège les formulaires.
function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Génère le champ HTML caché pour le CSRF.
// À inclure dans chaque formulaire : csrfField() dans un echo.
function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

// Vérifie que le token CSRF soumis est valide.
// À appeler au début de chaque traitement POST.
function verifyCsrf()
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), $submitted)) {
        http_response_code(403);
        die('Token CSRF invalide. Revenez en arrière et réessayez.');
    }
}

// ── Traductions ───────────────────────────────────────────────

// Retourne la langue active (depuis la session ou la config par défaut).
function getLang()
{
    return $_SESSION['lang'] ?? DEFAULT_LANG;
}

// Traduit une clé avec la langue active.
// Exemple : t('login') → 'Se connecter'
function t($key, $params = [])
{
    static $translations = null;

    if ($translations === null) {
        $lang = getLang();
        $file = __DIR__ . '/translations.php';
        $all  = require $file;
        $translations = $all[$lang] ?? $all['fr'] ?? [];
    }

    $value = $translations[$key] ?? $key; // Si clé manquante, retourne la clé elle-même

    // Remplacement de paramètres : t('hello', ['name' => 'Alice']) → 'Bonjour Alice'
    foreach ($params as $placeholder => $replacement) {
        $value = str_replace(':' . $placeholder, $replacement, $value);
    }

    return $value;
}

// ── Validation ────────────────────────────────────────────────

// Nettoie et retourne une valeur POST (ou '' si absente).
function post($key, $default = '')
{
    return trim($_POST[$key] ?? $default);
}

// Nettoie et retourne une valeur GET (ou '' si absente).
function get($key, $default = '')
{
    return trim($_GET[$key] ?? $default);
}

// ── Flash messages ────────────────────────────────────────────

// Enregistre un message à afficher une seule fois (après redirection).
function flash($type, $message)
{
    $_SESSION['flash'][$type] = $message;
}

// Récupère et supprime les flash messages.
function getFlash($type)
{
    $msg = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $msg;
}

// ── Upload de fichiers ────────────────────────────────────────

// Valide et déplace un fichier uploadé vers uploads/.
// Retourne ['path' => 'uploads/xyz.jpg', 'type' => 'image'] ou false en cas d'erreur.
function handleUpload($fileKey)
{
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $file = $_FILES[$fileKey];

    // Extensions et MIME types autorisés
    $allowedImages = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
                      'gif' => 'image/gif',  'webp' => 'image/webp'];
    $allowedVideos = ['mp4' => 'video/mp4', 'mov' => 'video/quicktime', 'webm' => 'video/webm'];
    $allowed       = array_merge($allowedImages, $allowedVideos);

    // Vérifier la taille (20 Mo maximum)
    if ($file['size'] > 20 * 1024 * 1024) {
        return ['error' => 'Le fichier est trop grand (max 20 Mo).'];
    }

    // Vérifier l'extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!array_key_exists($ext, $allowed)) {
        return ['error' => 'Type de fichier non autorisé.'];
    }

    // Vérifier le MIME type réel (pas juste l'extension du nom)
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $realMime = $finfo->file($file['tmp_name']);
    if (!in_array($realMime, $allowed)) {
        return ['error' => 'Type MIME non autorisé.'];
    }

    // Générer un nom de fichier unique pour éviter les collisions
    $filename = bin2hex(random_bytes(8)) . '.' . $ext;
    $destDir  = __DIR__ . '/uploads/';
    $destPath = $destDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['error' => 'Échec du déplacement du fichier.'];
    }

    // Déterminer le type de média
    $mediaType = array_key_exists($ext, $allowedImages) ? 'image' : 'video';

    return [
        'path' => 'uploads/' . $filename,
        'type' => $mediaType,
    ];
}

// ── Helpers d'affichage ───────────────────────────────────────

// Génère les initiales à afficher dans un avatar.
function avatarInitials($prenom, $nom)
{
    return strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}

// Retourne la classe CSS de couleur d'avatar en fonction de l'ID utilisateur.
// Même logique que le projet Laravel original (id % 5)
function avatarColor($userId)
{
    return 'avatar-' . ((int)$userId % 5);
}

// Formate une date MySQL en "HH:MM" pour l'affichage dans les bulles.
function formatTime($datetime)
{
    return $datetime ? date('H:i', strtotime($datetime)) : '';
}

// Formate une date complète (pour les listes de conversations).
function formatDate($datetime)
{
    if (!$datetime) return '';
    $ts   = strtotime($datetime);
    $today = date('Y-m-d');
    $date  = date('Y-m-d', $ts);
    if ($date === $today) return date('H:i', $ts);
    return date('d/m', $ts);
}

// Retourne un message d'erreur HTML simple.
function renderError($title, $message)
{
    return "<!DOCTYPE html><html><head><title>{$title}</title></head>
            <body style='font-family:sans-serif;padding:2rem;'>
            <h2>{$title}</h2><p>{$message}</p>
            <a href='chat.php'>Retour</a></body></html>";
}
