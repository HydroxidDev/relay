<?php
// ============================================================
//  RELAY — login.php
//  Page de connexion : vérifie l'email et le mot de passe.
//
//  Ce qui se passe ici :
//  1. Si déjà connecté, redirection vers chat.php
//  2. Si formulaire POST : on trouve l'utilisateur par email
//  3. On vérifie le mot de passe avec password_verify()
//  4. Si OK : on enregistre l'utilisateur dans la session → chat.php
//  5. Si erreur : on réaffiche le formulaire avec un message d'erreur
// ============================================================

require_once 'config.php';
require_once 'db.php';
require_once 'classes.php';
require_once 'functions.php';

startSession();

if (currentUser()) {
    redirect('chat.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $email    = post('email');
    $password = post('password');

    if (!$email || !$password) {
        $error = t('val_required');
    } else {
        // Chercher l'utilisateur par email
        $row = Utilisateur::findByEmail($pdo, $email);

        // Vérifier le mot de passe avec password_verify() — sécurisé contre les attaques timing
        if ($row && password_verify($password, $row['password'])) {
            loginUser($row);
            flash('success', t('flash_welcome', ['name' => $row['prenom']]));
            redirect('chat.php');
        } else {
            // Message volontairement vague pour ne pas donner d'infos aux attaquants
            $error = 'Email ou mot de passe incorrect.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= getLang() ?>" data-bs-theme="dark"
      dir="<?= getLang() === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RELAY — <?= t('login') ?></title>
    <?php if (getLang() === 'ar'): ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <?php else: ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
    <script>
        (function() {
            var t = localStorage.getItem('relay-theme') || 'dark';
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 bg-body">

<div class="card shadow-sm" style="width:100%;max-width:400px;">
    <div class="card-body p-4">

        <div class="text-center mb-4">
            <div class="mb-2" style="font-size:2.5rem;color:var(--bs-primary);">
                <i class="bi bi-chat-dots-fill"></i>
            </div>
            <h4 class="fw-bold mb-0">RELAY</h4>
            <small class="text-muted"><?= t('tagline') ?></small>
        </div>

        <h5 class="mb-3"><?= t('login') ?></h5>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <?= csrfField() ?>

            <div class="mb-3">
                <label class="form-label" for="email"><?= t('email') ?></label>
                <input type="email" id="email" name="email"
                       class="form-control"
                       value="<?= e($email) ?>" required autofocus>
            </div>

            <div class="mb-4">
                <label class="form-label" for="password"><?= t('password') ?></label>
                <input type="password" id="password" name="password"
                       class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary w-100"><?= t('login') ?></button>
        </form>

        <p class="text-center mt-3 mb-0 small">
            <?= t('no_account') ?>
            <a href="register.php"><?= t('register_link') ?></a>
        </p>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
