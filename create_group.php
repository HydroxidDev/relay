<?php
// ============================================================
//  RELAY — create_group.php
//  Formulaire de création d'une conversation de groupe.
//
//  Ce qui se passe :
//  1. On affiche le formulaire (nom du groupe + sélection membres)
//  2. Sur POST : on valide, on crée la conversation, on ajoute les membres
//  3. On redirige vers la nouvelle conversation
// ============================================================

require_once 'config.php';
require_once 'db.php';
require_once 'classes.php';
require_once 'functions.php';

startSession();
requireLogin();

$user   = currentUser();
$errors = [];
$titre  = '';

// Tous les autres utilisateurs (sélectionnables comme membres)
$allUsers = Utilisateur::selectAllExcept($pdo, $user['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $titre    = post('titre');
    $userIds  = $_POST['user_ids'] ?? [];

    if (!$titre) {
        $errors['titre'] = t('val_group_name');
    } elseif (mb_strlen($titre) > 150) {
        $errors['titre'] = 'Le nom du groupe ne peut pas dépasser 150 caractères.';
    }

    if (empty($userIds)) {
        $errors['members'] = t('val_group_members');
    }

    if (empty($errors)) {
        // Créer la conversation de groupe
        $conv = new Conversation('group', $titre);
        $convId = $conv->insertConversation($pdo);

        // Ajouter le créateur + les membres sélectionnés (sans doublons)
        $members = array_unique(array_merge([$user['id']], array_map('intval', $userIds)));
        Conversation::addMembers($pdo, $convId, $members);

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
    <title>RELAY — <?= t('create_group') ?></title>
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

<div class="container" style="max-width:600px;padding-top:2rem;">
    <a href="chat.php" class="text-muted text-decoration-none d-inline-flex align-items-center gap-1 mb-3">
        <i class="bi bi-arrow-left"></i> <?= t('back') ?>
    </a>

    <div class="card">
        <div class="card-body p-4">
            <h4 class="mb-4">
                <i class="bi bi-people-fill me-2"></i><?= t('create_group') ?>
            </h4>

            <form method="POST" action="create_group.php">
                <?= csrfField() ?>

                <!-- Nom du groupe -->
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="titre"><?= t('group_name') ?></label>
                    <input type="text" id="titre" name="titre"
                           class="form-control <?= isset($errors['titre']) ? 'is-invalid' : '' ?>"
                           value="<?= e($titre) ?>"
                           placeholder="<?= t('group_name_placeholder') ?>"
                           maxlength="150" required>
                    <?php if (isset($errors['titre'])): ?>
                        <div class="invalid-feedback"><?= e($errors['titre']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Sélection des membres -->
                <div class="mb-4">
                    <label class="form-label fw-semibold"><?= t('select_members') ?></label>
                    <?php if (isset($errors['members'])): ?>
                        <div class="text-danger small mb-2"><?= e($errors['members']) ?></div>
                    <?php endif; ?>

                    <?php if (empty($allUsers)): ?>
                        <p class="text-muted"><?= t('no_other_users') ?></p>
                    <?php else: ?>
                    <div class="row g-2">
                        <?php foreach ($allUsers as $u): ?>
                        <div class="col-12 col-sm-6">
                            <label class="d-flex align-items-center gap-2 p-2 rounded bg-body-secondary user-select-none" style="cursor:pointer;">
                                <input type="checkbox" name="user_ids[]" value="<?= (int)$u['id'] ?>"
                                       class="form-check-input flex-shrink-0 m-0"
                                       <?= (!empty($_POST['user_ids']) && in_array($u['id'], $_POST['user_ids'])) ? 'checked' : '' ?>>
                                <div class="avatar-circle <?= avatarColor($u['id']) ?> flex-shrink-0"
                                     style="width:28px;height:28px;font-size:.65rem;">
                                    <?= e(avatarInitials($u['prenom'], $u['nom'])) ?>
                                </div>
                                <span class="small text-truncate"><?= e($u['prenom'] . ' ' . $u['nom']) ?></span>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary w-100">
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
