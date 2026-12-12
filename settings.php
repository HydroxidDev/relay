<?php
// ============================================================
//  RELAY — settings.php
//  Paramètres du compte utilisateur.
//
//  Fonctionnalités :
//  1. Changer son mot de passe
//  2. Supprimer son compte
//
//  Cette page n'existait pas dans la version Laravel originale —
//  c'est une amélioration apportée dans la version native PHP.
// ============================================================

require_once 'config.php';
require_once 'db.php';
require_once 'classes.php';
require_once 'functions.php';

startSession();
requireLogin();

$user   = currentUser();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action = post('action');

    // ── Changer le mot de passe ────────────────────────────
    if ($action === 'change_password') {

        $currentPw = $_POST['current_password'] ?? '';
        $newPw     = $_POST['new_password']     ?? '';
        $confirm   = $_POST['confirm_password'] ?? '';

        // Recharger l'utilisateur depuis la BD pour avoir le hash actuel
        $row = Utilisateur::findById($pdo, $user['id']);

        if (!password_verify($currentPw, $row['password'])) {
            $errors['current_password'] = t('flash_pass_wrong');
        } elseif (strlen($newPw) < 8) {
            $errors['new_password'] = t('val_pass_min');
        } elseif ($newPw !== $confirm) {
            $errors['confirm_password'] = t('flash_pass_mismatch');
        } else {
            Utilisateur::updatePassword($pdo, $user['id'], $newPw);
            flash('success', t('flash_pass_updated'));
            redirect('settings.php');
        }

    // ── Supprimer le compte ────────────────────────────────
    } elseif ($action === 'delete_account') {

        $confirmPw = $_POST['confirm_delete_password'] ?? '';
        $row       = Utilisateur::findById($pdo, $user['id']);

        if (!password_verify($confirmPw, $row['password'])) {
            $errors['delete'] = t('flash_pass_wrong');
        } else {
            Utilisateur::deleteById($pdo, $user['id']);

            // Déconnecter l'utilisateur
            $_SESSION = [];
            session_destroy();
            redirect('login.php');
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
    <title>RELAY — <?= t('settings_title') ?></title>
    <?php if ($isRtl): ?>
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
<body>

<?php include 'navbar.php'; ?>

<div class="container py-4" style="max-width:580px;">

    <!-- Flash messages -->
    <?php foreach (['success','error'] as $ftype): ?>
        <?php $fmsg = getFlash($ftype); ?>
        <?php if ($fmsg): ?>
            <div class="alert alert-<?= $ftype === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show">
                <?= e($fmsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <h2 class="mb-4">
        <i class="bi bi-gear-fill me-2"></i><?= t('settings_title') ?>
    </h2>

    <!-- Infos du compte -->
    <div class="card mb-4">
        <div class="card-body d-flex align-items-center gap-3">
            <div class="avatar-circle <?= avatarColor($user['id']) ?>" style="width:52px;height:52px;font-size:1.1rem;">
                <?= e($user['initials']) ?>
            </div>
            <div>
                <div class="fw-semibold fs-5"><?= e($user['full_name']) ?></div>
                <div class="text-muted small"><?= e($user['email']) ?></div>
                <span class="badge <?= $user['role'] === 'admin' ? 'bg-danger' : 'bg-secondary' ?> mt-1">
                    <?= e($user['role']) ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Changer le mot de passe -->
    <div class="card mb-4">
        <div class="card-header fw-semibold">
            <i class="bi bi-key-fill me-2"></i><?= t('settings_change_pass') ?>
        </div>
        <div class="card-body">
            <form method="POST" action="settings.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="change_password">

                <div class="mb-3">
                    <label class="form-label" for="current_password"><?= t('settings_current_pass') ?></label>
                    <input type="password" id="current_password" name="current_password"
                           class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>"
                           required>
                    <?php if (isset($errors['current_password'])): ?>
                        <div class="invalid-feedback"><?= e($errors['current_password']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="new_password"><?= t('settings_new_pass') ?></label>
                    <input type="password" id="new_password" name="new_password"
                           class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>"
                           required minlength="8">
                    <?php if (isset($errors['new_password'])): ?>
                        <div class="invalid-feedback"><?= e($errors['new_password']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <label class="form-label" for="confirm_password"><?= t('settings_confirm_pass') ?></label>
                    <input type="password" id="confirm_password" name="confirm_password"
                           class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                           required>
                    <?php if (isset($errors['confirm_password'])): ?>
                        <div class="invalid-feedback"><?= e($errors['confirm_password']) ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary"><?= t('settings_save') ?></button>
            </form>
        </div>
    </div>

    <!-- Supprimer le compte -->
    <div class="card border-danger">
        <div class="card-header fw-semibold text-danger">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= t('settings_delete_title') ?>
        </div>
        <div class="card-body">
            <p class="text-muted small mb-3"><?= t('settings_delete_warn') ?></p>

            <?php if (isset($errors['delete'])): ?>
                <div class="alert alert-danger"><?= e($errors['delete']) ?></div>
            <?php endif; ?>

            <button type="button" class="btn btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#delete-form">
                <?= t('settings_delete_btn') ?>
            </button>

            <div class="collapse mt-3" id="delete-form">
                <form method="POST" action="settings.php"
                      onsubmit="return confirm('<?= e(t('settings_delete_confirm')) ?>')">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete_account">
                    <div class="mb-3">
                        <label class="form-label small" for="confirm_delete_password">
                            <?= t('password') ?> (confirmation)
                        </label>
                        <input type="password" id="confirm_delete_password" name="confirm_delete_password"
                               class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-danger"><?= t('settings_delete_btn') ?></button>
                </form>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
