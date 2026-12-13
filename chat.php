<?php
// Main page - shows all conversations and the user list
// Same structure as home.php from class: session check, then HTML

include 'db.php';
include 'classes.php';
include 'functions.php';
startSession();
requireLogin();
header('Content-Type: text/html; charset=utf-8');

$user = currentUser();

// Load data for this page
$conversations  = Conversation::getForUser($conn, $user['id']);
$allUsers       = Utilisateur::getAllExcept($conn, $user['id']);
$pendingReqs    = DemandeAmi::getPending($conn, $user['id']);
$sentIds        = DemandeAmi::getSentIds($conn, $user['id']);
$friendIds      = DemandeAmi::getFriendIds($conn, $user['id']);

$lang  = getLang();
$isRtl = $lang === 'ar';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" data-bs-theme="dark" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RELAY - <?= t('conversations') ?></title>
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
<body>

<?php include 'navbar.php'; ?>

<div class="container-fluid px-0">
<div class="row g-0" style="min-height:calc(100vh - 56px);">

    <!-- Left column: conversations list -->
    <div class="col-12 col-md-4 col-lg-3 border-end" style="overflow-y:auto;max-height:calc(100vh - 56px);">

        <!-- Flash messages -->
        <?php foreach (['success', 'info', 'error'] as $type):
            $msg = getFlash($type);
            if ($msg): ?>
            <div class="alert alert-<?= $type === 'error' ? 'danger' : ($type === 'info' ? 'secondary' : 'success') ?> alert-dismissible fade show m-2 mb-0 small">
                <?= e($msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; endforeach; ?>

        <div class="p-3 d-flex justify-content-between align-items-center border-bottom">
            <h6 class="mb-0 fw-semibold"><?= t('conversations') ?></h6>
            <a href="create_group.php" class="btn btn-sm btn-outline-secondary" title="<?= t('create_group') ?>">
                <i class="bi bi-people-fill"></i>
            </a>
        </div>

        <?php if (empty($conversations)): ?>
            <div class="text-center text-muted p-4">
                <i class="bi bi-chat-dots opacity-25 fs-1 d-block mb-2"></i>
                <p class="small mb-0"><?= t('no_conversations') ?></p>
                <small><?= t('no_conversations_hint') ?></small>
            </div>
        <?php else: ?>
            <?php foreach ($conversations as $conv):
                // Get display name for this conversation
                if ($conv['type'] === 'private') {
                    $members = Conversation::getMembers($conn, $conv['id']);
                    $name = t('private');
                    foreach ($members as $m) {
                        if ($m['id'] != $user['id']) {
                            $name = $m['prenom'] . ' ' . $m['nom'];
                            break;
                        }
                    }
                } else {
                    $name = $conv['titre'] ?? t('group');
                }

                // Build a friendly preview for the last message
                $preview = $conv['last_message'] ?? '';
                if ($conv['last_type'] === 'gif')   $preview = '🎬 GIF';
                if ($conv['last_type'] === 'media')  $preview = '📎 ' . t('attach_file');
                if (mb_strlen($preview) > 38) $preview = mb_substr($preview, 0, 38) . '…';
            ?>
            <a href="conversation.php?id=<?= (int)$conv['id'] ?>" class="conv-item">
                <div class="avatar-circle <?= avatarColor($conv['id']) ?> flex-shrink-0">
                    <?php if ($conv['type'] === 'group'): ?>
                        <i class="bi bi-people-fill" style="font-size:.75rem;"></i>
                    <?php else: ?>
                        <?= e(mb_substr($name, 0, 2)) ?>
                    <?php endif; ?>
                </div>
                <div class="flex-grow-1 overflow-hidden">
                    <div class="conv-name text-truncate"><?= e($name) ?></div>
                    <div class="conv-preview">
                        <?php if ($conv['type'] === 'group'): ?>
                            <span class="badge bg-secondary-subtle text-secondary-emphasis me-1" style="font-size:.6rem;"><?= t('group') ?></span>
                        <?php endif; ?>
                        <?= $preview ? e($preview) : '<span class="fst-italic">' . t('no_messages') . '</span>' ?>
                    </div>
                </div>
                <?php if ($conv['last_time']): ?>
                    <small class="text-muted flex-shrink-0"><?= formatDate($conv['last_time']) ?></small>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Right column: users + friends -->
    <div class="col-12 col-md-8 col-lg-9 p-3" style="overflow-y:auto;max-height:calc(100vh - 56px);">

        <!-- Pending friend requests -->
        <?php if (!empty($pendingReqs)): ?>
        <div class="mb-4">
            <h6 class="text-muted fw-semibold mb-2">
                <i class="bi bi-person-plus me-1"></i><?= t('friend_requests') ?>
                <span class="badge bg-primary ms-1"><?= count($pendingReqs) ?></span>
            </h6>
            <?php foreach ($pendingReqs as $req): ?>
            <div class="d-flex align-items-center gap-3 p-2 rounded mb-2 bg-body-secondary">
                <div class="avatar-circle <?= avatarColor($req['sender_id']) ?>">
                    <?= e(initials($req['prenom'], $req['nom'])) ?>
                </div>
                <div class="flex-grow-1 fw-semibold small"><?= e($req['prenom'] . ' ' . $req['nom']) ?></div>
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

        <!-- All users list -->
        <h6 class="text-muted fw-semibold mb-3">
            <i class="bi bi-people me-1"></i><?= t('users') ?>
        </h6>

        <?php if (empty($allUsers)): ?>
            <p class="text-muted small"><?= t('no_other_users') ?></p>
        <?php else: ?>
        <div class="row g-2">
            <?php foreach ($allUsers as $u):
                $isFriend  = in_array($u['id'], $friendIds);
                $isPending = in_array($u['id'], $sentIds);
            ?>
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="d-flex align-items-center gap-2 p-2 rounded bg-body-secondary h-100">
                    <div class="avatar-circle <?= avatarColor($u['id']) ?> flex-shrink-0">
                        <?= e(initials($u['prenom'], $u['nom'])) ?>
                    </div>
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="fw-semibold text-truncate small"><?= e($u['prenom'] . ' ' . $u['nom']) ?></div>
                        <div class="text-muted" style="font-size:.7rem;"><?= e($u['email']) ?></div>
                    </div>
                    <div class="d-flex flex-column gap-1">
                        <?php if ($isFriend): ?>
                            <form method="POST" action="friends.php">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="message">
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-chat-fill"></i></button>
                            </form>
                            <form method="POST" action="friends.php">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-person-dash"></i></button>
                            </form>
                        <?php elseif ($isPending): ?>
                            <button class="btn btn-sm btn-outline-secondary" disabled><?= t('pending') ?></button>
                        <?php else: ?>
                            <form method="POST" action="friends.php">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="send">
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-success"><i class="bi bi-person-plus"></i></button>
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
