<?php
// ============================================================
//  RELAY — chat.php
//  Page principale : liste toutes les conversations de l'utilisateur.
//  Affiche aussi les utilisateurs, amis, et demandes d'amitié.
//
//  Ce qui se passe :
//  1. On vérifie que l'utilisateur est connecté
//  2. On charge ses conversations depuis la BD
//  3. On charge la liste des utilisateurs (pour la colonne de droite)
//  4. On charge les demandes d'amitié en attente
//  5. On affiche tout ça en HTML
// ============================================================

require_once 'config.php';
require_once 'db.php';
require_once 'classes.php';
require_once 'functions.php';

startSession();
requireLogin();

$user = currentUser();

// Charger les conversations de l'utilisateur
$conversations = Conversation::selectForUser($pdo, $user['id']);

// Charger tous les autres utilisateurs
$allUsers = Utilisateur::selectAllExcept($pdo, $user['id']);

// Demandes d'amitié en attente reçues
$pendingRequests = FriendRequest::getPendingReceived($pdo, $user['id']);

// IDs des demandes envoyées et en attente (pour afficher "En attente" sur le bouton)
$sentPendingIds = FriendRequest::getSentPendingIds($pdo, $user['id']);

// IDs des amis acceptés
$friendIds = FriendRequest::getFriendIds($pdo, $user['id']);

$lang = getLang();
$isRtl = $lang === 'ar';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" data-bs-theme="dark" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RELAY — <?= t('conversations') ?></title>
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

<div class="container-fluid px-0">
<div class="row g-0" style="min-height:calc(100vh - 56px);">

    <!-- ── Colonne gauche : conversations ── -->
    <div class="col-12 col-md-4 col-lg-3 border-end" style="overflow-y:auto;max-height:calc(100vh - 56px);">

        <!-- Flash messages -->
        <?php foreach (['success','info','error'] as $ftype): ?>
            <?php $fmsg = getFlash($ftype); ?>
            <?php if ($fmsg): ?>
                <div class="alert alert-<?= $ftype === 'error' ? 'danger' : ($ftype === 'info' ? 'secondary' : 'success') ?> alert-dismissible fade show m-2 mb-0">
                    <?= e($fmsg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

        <div class="p-3 d-flex justify-content-between align-items-center border-bottom">
            <h6 class="mb-0 fw-semibold"><?= t('conversations') ?></h6>
            <div class="d-flex gap-1">
                <a href="create_group.php" class="btn btn-sm btn-outline-secondary" title="<?= t('create_group') ?>">
                    <i class="bi bi-people-fill"></i>
                </a>
            </div>
        </div>

        <?php if (empty($conversations)): ?>
            <div class="text-center text-muted p-4">
                <i class="bi bi-chat-dots opacity-25 fs-1 d-block mb-2"></i>
                <p class="mb-0 small"><?= t('no_conversations') ?></p>
                <small><?= t('no_conversations_hint') ?></small>
            </div>
        <?php else: ?>
            <?php foreach ($conversations as $conv): ?>
                <?php
                // Déterminer le nom d'affichage
                if ($conv['type'] === 'private') {
                    // Trouver l'autre membre pour les conversations privées
                    $members = Conversation::getMembers($pdo, $conv['id']);
                    $displayName = t('private');
                    foreach ($members as $m) {
                        if ($m['id'] != $user['id']) {
                            $displayName = $m['prenom'] . ' ' . $m['nom'];
                            break;
                        }
                    }
                } else {
                    $displayName = $conv['titre'] ?? t('group');
                }
                $preview = $conv['last_message'] ?? '';
                // Prévisualisation lisible selon le type du dernier message
                if ($conv['last_type'] === 'gif') {
                    $preview = '🎬 GIF';
                } elseif ($conv['last_type'] === 'media') {
                    $preview = '📎 ' . ($conv['last_message'] !== '' ? $conv['last_message'] : t('attach_file'));
                }
                if ($preview && mb_strlen($preview) > 40) $preview = mb_substr($preview, 0, 40) . '…';
                ?>
                <a href="conversation.php?id=<?= (int)$conv['id'] ?>" class="conv-item text-decoration-none">
                    <div class="avatar-circle <?= avatarColor($conv['id']) ?> flex-shrink-0">
                        <?php if ($conv['type'] === 'group'): ?>
                            <i class="bi bi-people-fill" style="font-size:.8rem;"></i>
                        <?php else: ?>
                            <?= e(mb_substr($displayName, 0, 2)) ?>
                        <?php endif; ?>
                    </div>
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="conv-name text-truncate"><?= e($displayName) ?></div>
                        <div class="conv-preview">
                            <?php if ($conv['type'] === 'group'): ?>
                                <span class="badge bg-secondary-subtle text-secondary-emphasis me-1" style="font-size:.65rem;"><?= t('group') ?></span>
                            <?php endif; ?>
                            <?= $preview ? e($preview) : '<span class="fst-italic">' . t('no_messages') . '</span>' ?>
                        </div>
                    </div>
                    <?php if ($conv['last_message_time']): ?>
                        <small class="text-muted flex-shrink-0 align-self-start"><?= formatDate($conv['last_message_time']) ?></small>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- ── Colonne droite : utilisateurs et amis ── -->
    <div class="col-12 col-md-8 col-lg-9 p-3" style="overflow-y:auto;max-height:calc(100vh - 56px);">

        <!-- Demandes d'amitié en attente -->
        <?php if (!empty($pendingRequests)): ?>
        <div class="mb-4">
            <h6 class="text-muted mb-2 fw-semibold">
                <i class="bi bi-person-plus me-1"></i><?= t('friend_requests') ?>
                <span class="badge bg-primary ms-1"><?= count($pendingRequests) ?></span>
            </h6>
            <?php foreach ($pendingRequests as $req): ?>
            <div class="d-flex align-items-center gap-3 p-2 rounded mb-2 bg-body-secondary">
                <div class="avatar-circle <?= avatarColor($req['sender_id']) ?>">
                    <?= e(avatarInitials($req['prenom'], $req['nom'])) ?>
                </div>
                <div class="flex-grow-1">
                    <div class="fw-semibold"><?= e($req['prenom'] . ' ' . $req['nom']) ?></div>
                </div>
                <form method="POST" action="friends.php" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="accept">
                    <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-success"><?= t('accept') ?></button>
                </form>
                <form method="POST" action="friends.php" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="decline">
                    <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-secondary"><?= t('decline') ?></button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Liste des utilisateurs -->
        <h6 class="text-muted mb-3 fw-semibold">
            <i class="bi bi-people me-1"></i><?= t('users') ?>
        </h6>

        <?php if (empty($allUsers)): ?>
            <p class="text-muted"><?= t('no_other_users') ?></p>
        <?php else: ?>
        <div class="row g-2">
            <?php foreach ($allUsers as $u): ?>
            <?php
            $isFriend  = in_array($u['id'], $friendIds);
            $isPending = in_array($u['id'], $sentPendingIds);
            ?>
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="d-flex align-items-center gap-2 p-2 rounded bg-body-secondary h-100">
                    <div class="avatar-circle <?= avatarColor($u['id']) ?> flex-shrink-0">
                        <?= e(avatarInitials($u['prenom'], $u['nom'])) ?>
                    </div>
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="fw-semibold text-truncate small"><?= e($u['prenom'] . ' ' . $u['nom']) ?></div>
                        <div class="text-muted" style="font-size:.72rem;"><?= e($u['email']) ?></div>
                    </div>
                    <div class="d-flex flex-column gap-1">
                        <?php if ($isFriend): ?>
                            <!-- Message directement -->
                            <form method="POST" action="friends.php">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="message">
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-primary" title="<?= t('message') ?>">
                                    <i class="bi bi-chat-fill"></i>
                                </button>
                            </form>
                            <!-- Retirer ami -->
                            <form method="POST" action="friends.php">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="<?= t('unfriend') ?>">
                                    <i class="bi bi-person-dash"></i>
                                </button>
                            </form>
                        <?php elseif ($isPending): ?>
                            <button class="btn btn-sm btn-outline-secondary" disabled><?= t('pending') ?></button>
                        <?php else: ?>
                            <form method="POST" action="friends.php">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="send">
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-success" title="<?= t('add_friend') ?>">
                                    <i class="bi bi-person-plus"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
