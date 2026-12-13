<?php
// Create a group conversation
include 'db.php';
include 'classes.php';
include 'functions.php';
startSession();
requireLogin();
header('Content-Type: text/html; charset=utf-8');

$user    = currentUser();
$allUsers = Utilisateur::getAllExcept($conn, $user['id']);
$errName = $errMembers = '';
$titre = '';

if (isset($_POST['submit'])) {
    checkCsrf();
    $titre   = post('titre');
    $userIds = $_POST['user_ids'] ?? [];

    if (!$titre)           $errName    = t('val_group_name');
    if (empty($userIds))   $errMembers = t('val_group_members');

    if (!$errName && !$errMembers) {
        $conv   = new Conversation('group', $titre);
        $convId = $conv->save($conn);
        // Add creator + selected members
        $members = array_unique(array_merge([$user['id']], array_map('intval', $userIds)));
        Conversation::addMembers($conn, $convId, $members);
        redirect('conversation.php?id=' . $convId);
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
    <title>RELAY - <?= t('create_group') ?></title>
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
<div class="container" style="max-width:580px;padding-top:2rem;">
    <a href="chat.php" class="text-muted text-decoration-none d-inline-flex align-items-center gap-1 mb-3">
        <i class="bi bi-arrow-left"></i> <?= t('back') ?>
    </a>
    <div class="card">
        <div class="card-body p-4">
            <h4 class="mb-4"><i class="bi bi-people-fill me-2"></i><?= t('create_group') ?></h4>
            <form method="POST">
                <?= csrfField() ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold"><?= t('group_name') ?></label>
                    <input type="text" name="titre" class="form-control <?= $errName ? 'is-invalid' : '' ?>"
                           value="<?= e($titre) ?>" placeholder="<?= t('group_name_placeholder') ?>" maxlength="150">
                    <?php if ($errName): ?><div class="invalid-feedback"><?= e($errName) ?></div><?php endif; ?>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold"><?= t('select_members') ?></label>
                    <?php if ($errMembers): ?><div class="text-danger small mb-2"><?= e($errMembers) ?></div><?php endif; ?>
                    <div class="row g-2">
                        <?php foreach ($allUsers as $u): ?>
                        <div class="col-12 col-sm-6">
                            <label class="d-flex align-items-center gap-2 p-2 rounded bg-body-secondary" style="cursor:pointer;">
                                <input type="checkbox" name="user_ids[]" value="<?= (int)$u['id'] ?>" class="form-check-input m-0">
                                <div class="avatar-circle <?= avatarColor($u['id']) ?>" style="width:26px;height:26px;font-size:.6rem;">
                                    <?= e(initials($u['prenom'], $u['nom'])) ?>
                                </div>
                                <span class="small text-truncate"><?= e($u['prenom'] . ' ' . $u['nom']) ?></span>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <button name="submit" type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-people-fill me-2"></i><?= t('create_group_btn') ?>
                </button>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
