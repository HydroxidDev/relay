<?php
// ============================================================
//  RELAY — register.php
//  Page d'inscription : crée un nouveau compte utilisateur.
//
//  Ce qui se passe ici :
//  1. Si l'utilisateur est déjà connecté, on le redirige vers chat.php
//  2. Si le formulaire est soumis (POST), on valide les données
//  3. On vérifie que l'email n'est pas déjà utilisé
//  4. On crée un objet Utilisateur (qui hache le mot de passe)
//  5. On insère l'utilisateur dans la base de données
//  6. On connecte l'utilisateur et on le redirige vers chat.php
// ============================================================

require_once 'config.php';
require_once 'db.php';
require_once 'classes.php';
require_once 'functions.php';

startSession();

// Déjà connecté → aller au chat
if (currentUser()) {
    redirect('chat.php');
}

$errors = [];
$prenom = $nom = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $prenom   = post('prenom');
    $nom      = post('nom');
    $email    = post('email');
    $password = post('password');
    $confirm  = post('password_confirmation');

    // Validation
    if (!$prenom) $errors['prenom']   = t('val_required');
    if (!$nom)    $errors['nom']      = t('val_required');
    if (!$email)  $errors['email']    = t('val_required');
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = t('val_email_invalid');
    if (!$password)              $errors['password'] = t('val_required');
    elseif (strlen($password) < 8) $errors['password'] = t('val_pass_min');
    if ($password !== $confirm)  $errors['confirm']  = t('val_pass_mismatch');

    // Vérifier que l'email n'est pas déjà pris
    if (empty($errors['email'])) {
        $existing = Utilisateur::findByEmail($pdo, $email);
        if ($existing) {
            $errors['email'] = t('val_email_taken');
        }
    }

    if (empty($errors)) {
        // Créer l'objet Utilisateur — le constructeur hache le mot de passe
        $user = new Utilisateur($prenom, $nom, $email, $password);
        $newId = $user->insertUtilisateur($pdo);

        // Recharger la ligne complète de la BD pour la session
        $row = Utilisateur::findById($pdo, $newId);
        loginUser($row);

        flash('success', t('flash_welcome', ['name' => $prenom]));
        redirect('chat.php');
    }
}
?>
<!DOCTYPE html>
<html lang="<?= getLang() ?>" data-bs-theme="dark"
      dir="<?= getLang() === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RELAY — <?= t('register') ?></title>
    <?php if (getLang() === 'ar'): ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <?php else: ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
    <script>
        // Applique le thème sauvegardé avant que la page s'affiche (évite le flash)
        (function() {
            var t = localStorage.getItem('relay-theme') || 'dark';
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 bg-body">

<div class="card shadow-sm" style="width:100%;max-width:420px;">
    <div class="card-body p-4">

        <!-- Logo -->
        <div class="text-center mb-4">
            <div class="mb-2" style="font-size:2.5rem;color:var(--bs-primary);">
                <i class="bi bi-chat-dots-fill"></i>
            </div>
            <h4 class="fw-bold mb-0">RELAY</h4>
            <small class="text-muted"><?= t('tagline') ?></small>
        </div>

        <h5 class="mb-3"><?= t('register') ?></h5>

        <form method="POST" action="register.php">
            <?= csrfField() ?>

            <!-- Prénom -->
            <div class="mb-3">
                <label class="form-label" for="prenom"><?= t('first_name') ?></label>
                <input type="text" id="prenom" name="prenom"
                       class="form-control <?= isset($errors['prenom']) ? 'is-invalid' : '' ?>"
                       value="<?= e($prenom) ?>" required>
                <?php if (isset($errors['prenom'])): ?>
                    <div class="invalid-feedback"><?= e($errors['prenom']) ?></div>
                <?php endif; ?>
            </div>

            <!-- Nom -->
            <div class="mb-3">
                <label class="form-label" for="nom"><?= t('last_name') ?></label>
                <input type="text" id="nom" name="nom"
                       class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
                       value="<?= e($nom) ?>" required>
                <?php if (isset($errors['nom'])): ?>
                    <div class="invalid-feedback"><?= e($errors['nom']) ?></div>
                <?php endif; ?>
            </div>

            <!-- Email -->
            <div class="mb-3">
                <label class="form-label" for="email"><?= t('email') ?></label>
                <input type="email" id="email" name="email"
                       class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                       value="<?= e($email) ?>" required>
                <?php if (isset($errors['email'])): ?>
                    <div class="invalid-feedback"><?= e($errors['email']) ?></div>
                <?php endif; ?>
            </div>

            <!-- Mot de passe -->
            <div class="mb-3">
                <label class="form-label" for="password"><?= t('password') ?></label>
                <input type="password" id="password" name="password"
                       class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                       required minlength="8">
                <?php if (isset($errors['password'])): ?>
                    <div class="invalid-feedback"><?= e($errors['password']) ?></div>
                <?php endif; ?>
            </div>

            <!-- Confirmation mot de passe -->
            <div class="mb-4">
                <label class="form-label" for="password_confirmation"><?= t('confirm_password') ?></label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       class="form-control <?= isset($errors['confirm']) ? 'is-invalid' : '' ?>"
                       required>
                <?php if (isset($errors['confirm'])): ?>
                    <div class="invalid-feedback"><?= e($errors['confirm']) ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary w-100"><?= t('register') ?></button>
        </form>

        <p class="text-center mt-3 mb-0 small">
            <?= t('already_account') ?>
            <a href="login.php"><?= t('sign_in_link') ?></a>
        </p>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
