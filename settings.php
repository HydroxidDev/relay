<?php
// Account settings - change password or delete account

include 'db.php';
include 'classes.php';
include 'functions.php';
startSession();
requireLogin();
header('Content-Type: text/html; charset=utf-8');

$user   = currentUser();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = post('action');

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $row = Utilisateur::findById($conn, $user['id']);

        if (!password_verify($current, $row['password'])) {
            $errors['current'] = t('flash_pass_wrong');
        } elseif (strlen($new) < 8) {
            $errors['new'] = t('val_pass_min');
        } elseif ($new !== $confirm) {
            $errors['confirm'] = t('flash_pass_mismatch');
        } else {
            Utilisateur::changePassword($conn, $user['id'], $new);
            flash('success', t('flash_pass_updated'));
            redirect('settings.php');
        }

    } elseif ($action === 'delete_account') {
        $confirmPw = $_POST['confirm_delete_password'] ?? '';
        $row       = Utilisateur::findById($conn, $user['id']);

        if (!password_verify($confirmPw, $row['password'])) {
            $errors['delete'] = t('flash_pass_wrong');
        } else {
            Utilisateur::delete($conn, $user['id']);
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
    <title>RELAY - <?= t('settings_title') ?></title>
    <?php if ($isRtl): ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <?php else: ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
    <script>var saved=localStorage.getItem('relay-theme')||'dark';document.documentElement.setAttribute('data-bs-theme',saved);</script>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container py-4" style="max-width:560px;">

    <?php foreach (['success','error'] as $type):
        $msg = getFlash($type);
        if ($msg): ?>
        <div class="alert alert-<?= $type === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show">
            <?= e($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; endforeach; ?>

    <h2 class="mb-4"><i class="bi bi-gear-fill me-2"></i><?= t('settings_title') ?></h2>

    <!-- Profile card -->
    <div class="card mb-4">
        <div class="card-body d-flex align-items-center gap-3">
            <div class="avatar-circle <?= avatarColor($user['id']) ?>" style="width:50px;height:50px;font-size:1rem;">
                <?= e($user['initials']) ?>
            </div>
            <div>
                <div class="fw-semibold"><?= e($user['prenom'] . ' ' . $user['nom']) ?></div>
                <div class="text-muted small"><?= e($user['email']) ?></div>
                <span class="badge <?= $user['role'] === 'admin' ? 'bg-danger' : 'bg-secondary' ?> mt-1"><?= e($user['role']) ?></span>
            </div>
        </div>
    </div>

    <!-- Change password -->
    <div class="card mb-4">
        <div class="card-header fw-semibold"><i class="bi bi-key-fill me-2"></i><?= t('settings_change_pass') ?></div>
        <div class="card-body">
            <form method="POST" action="settings.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="mb-3">
                    <label class="form-label"><?= t('settings_current_pass') ?></label>
                    <input type="password" name="current_password" class="form-control <?= isset($errors['current']) ? 'is-invalid' : '' ?>" required>
                    <?php if (isset($errors['current'])): ?><div class="invalid-feedback"><?= e($errors['current']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label"><?= t('settings_new_pass') ?></label>
                    <input type="password" name="new_password" class="form-control <?= isset($errors['new']) ? 'is-invalid' : '' ?>" required minlength="8">
                    <?php if (isset($errors['new'])): ?><div class="invalid-feedback"><?= e($errors['new']) ?></div><?php endif; ?>
                </div>
                <div class="mb-4">
                    <label class="form-label"><?= t('settings_confirm_pass') ?></label>
                    <input type="password" name="confirm_password" class="form-control <?= isset($errors['confirm']) ? 'is-invalid' : '' ?>" required>
                    <?php if (isset($errors['confirm'])): ?><div class="invalid-feedback"><?= e($errors['confirm']) ?></div><?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary"><?= t('settings_save') ?></button>
            </form>
        </div>
    </div>

    <!-- Delete account -->
    <div class="card border-danger">
        <div class="card-header fw-semibold text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= t('settings_delete_title') ?></div>
        <div class="card-body">
            <p class="text-muted small mb-3"><?= t('settings_delete_warn') ?></p>
            <?php if (isset($errors['delete'])): ?>
                <div class="alert alert-danger"><?= e($errors['delete']) ?></div>
            <?php endif; ?>
            <button type="button" class="btn btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#delete-form">
                <?= t('settings_delete_btn') ?>
            </button>
            <div class="collapse mt-3" id="delete-form">
                <form method="POST" action="settings.php" onsubmit="return confirm('<?= e(t('settings_delete_confirm')) ?>')">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete_account">
                    <div class="mb-3">
                        <label class="form-label small"><?= t('password') ?> (confirmation)</label>
                        <input type="password" name="confirm_delete_password" class="form-control" required>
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
