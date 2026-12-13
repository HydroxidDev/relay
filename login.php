<?php
// Login page - exactly like login.php from class but with real DB check

include 'db.php';
include 'classes.php';
include 'functions.php';
startSession();
header('Content-Type: text/html; charset=utf-8');

if (currentUser()) redirect('chat.php');

$error = '';
$email = '';

if (isset($_POST['submit'])) {
    checkCsrf();

    $email    = post('email');
    $password = post('password');

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        // Find the user by email, same as selectClientById() from class
        $row = Utilisateur::findByEmail($conn, $email);

        // password_verify() checks the password against the stored hash
        if ($row && password_verify($password, $row['password'])) {
            loginUser($row);
            flash('success', 'Welcome back, ' . $row['prenom'] . '!');
            redirect('chat.php');
        } else {
            $error = 'Wrong email or password.';
        }
    }
}

$lang  = getLang();
$isRtl = $lang === 'ar';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" data-bs-theme="dark" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RELAY - Login</title>
    <?php if ($isRtl): ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <?php else: ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
    <script>
        var saved = localStorage.getItem('relay-theme') || 'dark';
        document.documentElement.setAttribute('data-bs-theme', saved);
    </script>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100">

<div class="card shadow" style="width:100%;max-width:400px;">
    <div class="card-body p-4">

        <div class="text-center mb-4">
            <i class="bi bi-chat-dots-fill fs-1 text-primary"></i>
            <h4 class="fw-bold mt-1">RELAY</h4>
            <small class="text-muted"><?= t('tagline') ?></small>
        </div>

        <h5 class="mb-3"><?= t('login') ?></h5>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?= csrfField() ?>

            <div class="mb-3">
                <label class="form-label"><?= t('email') ?></label>
                <input type="email" name="email" class="form-control" value="<?= e($email) ?>" autofocus>
            </div>

            <div class="mb-4">
                <label class="form-label"><?= t('password') ?></label>
                <input type="password" name="password" class="form-control">
            </div>

            <button name="submit" type="submit" class="btn btn-primary w-100"><?= t('login') ?></button>
        </form>

        <p class="text-center mt-3 mb-0 small">
            <?= t('no_account') ?> <a href="register.php"><?= t('register_link') ?></a>
        </p>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
