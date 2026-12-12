<?php
// ============================================================
//  RELAY — friends.php
//  Gère toutes les actions liées aux amis :
//    - send    → envoyer une demande d'amitié
//    - accept  → accepter une demande reçue
//    - decline → refuser une demande reçue
//    - remove  → retirer un ami
//    - message → démarrer une conversation privée avec un ami
//
//  Ce fichier traite les POST et redirige toujours vers chat.php.
//  Il n'affiche pas de page HTML lui-même (sauf la liste des amis en GET).
// ============================================================

require_once 'config.php';
require_once 'db.php';
require_once 'classes.php';
require_once 'functions.php';

startSession();
requireLogin();

$user = currentUser();

// ── Traitement des actions POST ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action = post('action');

    switch ($action) {

        // Envoyer une demande d'amitié
        case 'send':
            $targetId = (int)post('user_id');

            if ($targetId === $user['id']) {
                flash('error', t('flash_cant_self'));
                break;
            }

            $target = Utilisateur::findById($pdo, $targetId);
            if (!$target) break;

            $existing = FriendRequest::exists($pdo, $user['id'], $targetId);
            if ($existing) {
                if ($existing['status'] === 'accepted') {
                    flash('info', t('flash_already_friends', ['name' => $target['prenom'] . ' ' . $target['nom']]));
                } else {
                    flash('info', t('flash_request_exists', ['name' => $target['prenom'] . ' ' . $target['nom']]));
                }
                break;
            }

            $req = new FriendRequest($user['id'], $targetId);
            $req->insertRequest($pdo);
            flash('success', t('flash_friend_sent', ['name' => $target['prenom'] . ' ' . $target['nom']]));
            break;

        // Accepter une demande reçue
        case 'accept':
            $requestId = (int)post('request_id');
            // Charger la demande AVANT de l'accepter pour connaître l'expéditeur
            $reqRow = FriendRequest::selectById($pdo, $requestId);
            $accepted = FriendRequest::accept($pdo, $requestId, $user['id']);
            if ($accepted && $reqRow) {
                $senderName = trim($reqRow['prenom'] . ' ' . $reqRow['nom']);
                flash('success', t('flash_accepted', ['name' => $senderName]));
            }
            break;

        // Refuser une demande reçue (supprime la ligne)
        case 'decline':
            $requestId = (int)post('request_id');
            FriendRequest::deleteById($pdo, $requestId, $user['id']);
            flash('info', t('flash_declined'));
            break;

        // Retirer un ami
        case 'remove':
            $targetId = (int)post('user_id');
            FriendRequest::removeFriendship($pdo, $user['id'], $targetId);
            flash('info', t('flash_unfriended'));
            break;

        // Démarrer une conversation privée avec un ami
        case 'message':
            $targetId = (int)post('user_id');

            if ($targetId === $user['id']) {
                flash('error', t('val_cant_self'));
                redirect('chat.php');
            }

            // Chercher une conversation privée existante entre ces deux utilisateurs
            $existing = Conversation::findPrivate($pdo, $user['id'], $targetId);

            if ($existing) {
                redirect('conversation.php?id=' . $existing['id']);
            } else {
                // Créer une nouvelle conversation privée
                $conv = new Conversation('private');
                $convId = $conv->insertConversation($pdo);
                Conversation::addMembers($pdo, $convId, [$user['id'], $targetId]);
                redirect('conversation.php?id=' . $convId);
            }
            break;
    }

    redirect('chat.php');
}

// ── Page GET : liste des amis ─────────────────────────────────
$friendIds = FriendRequest::getFriendIds($pdo, $user['id']);
$friends   = [];
foreach ($friendIds as $fid) {
    $f = Utilisateur::findById($pdo, $fid);
    if ($f) $friends[] = $f;
}
$pendingRequests = FriendRequest::getPendingReceived($pdo, $user['id']);

$lang  = getLang();
$isRtl = $lang === 'ar';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" data-bs-theme="dark" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RELAY — <?= t('friends') ?></title>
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

<div class="container" style="max-width:700px;padding-top:2rem;">

    <!-- Flash messages -->
    <?php foreach (['success','info','error'] as $ftype): ?>
        <?php $fmsg = getFlash($ftype); ?>
        <?php if ($fmsg): ?>
            <div class="alert alert-<?= $ftype === 'error' ? 'danger' : ($ftype === 'info' ? 'secondary' : 'success') ?> alert-dismissible fade show">
                <?= e($fmsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <!-- Demandes en attente -->
    <?php if (!empty($pendingRequests)): ?>
    <div class="card mb-4">
        <div class="card-header fw-semibold">
            <i class="bi bi-person-plus me-2"></i><?= t('friend_requests') ?>
            <span class="badge bg-primary ms-1"><?= count($pendingRequests) ?></span>
        </div>
        <div class="card-body p-2">
            <?php foreach ($pendingRequests as $req): ?>
            <div class="d-flex align-items-center gap-3 p-2 rounded mb-1">
                <div class="avatar-circle <?= avatarColor($req['sender_id']) ?>">
                    <?= e(avatarInitials($req['prenom'], $req['nom'])) ?>
                </div>
                <div class="flex-grow-1">
                    <div class="fw-semibold"><?= e($req['prenom'] . ' ' . $req['nom']) ?></div>
                    <small class="text-muted"><?= e($req['email']) ?></small>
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
    </div>
    <?php endif; ?>

    <!-- Liste des amis -->
    <div class="card">
        <div class="card-header fw-semibold">
            <i class="bi bi-person-heart me-2"></i><?= t('friends') ?>
            <span class="text-muted ms-1">(<?= count($friends) ?>)</span>
        </div>
        <div class="card-body p-2">
            <?php if (empty($friends)): ?>
                <p class="text-muted text-center p-3 mb-0">Vous n'avez pas encore d'amis. Ajoutez-en depuis la page principale !</p>
            <?php else: ?>
                <?php foreach ($friends as $f): ?>
                <div class="d-flex align-items-center gap-3 p-2 rounded mb-1 bg-body-secondary">
                    <div class="avatar-circle <?= avatarColor($f['id']) ?>">
                        <?= e(avatarInitials($f['prenom'], $f['nom'])) ?>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold"><?= e($f['prenom'] . ' ' . $f['nom']) ?></div>
                        <small class="text-muted"><?= e($f['email']) ?></small>
                    </div>
                    <!-- Envoyer un message -->
                    <form method="POST" action="friends.php" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="message">
                        <input type="hidden" name="user_id" value="<?= (int)$f['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-primary" title="<?= t('message') ?>">
                            <i class="bi bi-chat-fill"></i>
                        </button>
                    </form>
                    <!-- Retirer ami -->
                    <form method="POST" action="friends.php" class="d-inline"
                          onsubmit="return confirm('<?= t('unfriend') ?> ?')">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="user_id" value="<?= (int)$f['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="<?= t('unfriend') ?>">
                            <i class="bi bi-person-dash"></i>
                        </button>
                    </form>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
