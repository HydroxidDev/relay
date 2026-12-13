<?php
// Friends page - handles all friend actions and shows friend list
// Actions: send, accept, decline, remove, message

include 'db.php';
include 'classes.php';
include 'functions.php';
startSession();
requireLogin();
header('Content-Type: text/html; charset=utf-8');

$user = currentUser();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = post('action');

    if ($action === 'send') {
        $targetId = (int)post('user_id');
        if ($targetId === $user['id']) {
            flash('error', t('flash_cant_self'));
        } else {
            $target   = Utilisateur::findById($conn, $targetId);
            $existing = DemandeAmi::alreadyExists($conn, $user['id'], $targetId);
            if ($existing) {
                flash('info', t('flash_request_exists', ['name' => $target['prenom'] . ' ' . $target['nom']]));
            } else {
                $req = new DemandeAmi($user['id'], $targetId);
                $req->save($conn);
                flash('success', t('flash_friend_sent', ['name' => $target['prenom'] . ' ' . $target['nom']]));
            }
        }

    } elseif ($action === 'accept') {
        $reqId  = (int)post('request_id');
        $reqRow = DemandeAmi::findById($conn, $reqId);
        $ok     = DemandeAmi::accept($conn, $reqId, $user['id']);
        if ($ok && $reqRow) {
            flash('success', t('flash_accepted', ['name' => $reqRow['prenom'] . ' ' . $reqRow['nom']]));
        }

    } elseif ($action === 'decline') {
        DemandeAmi::decline($conn, (int)post('request_id'), $user['id']);
        flash('info', t('flash_declined'));

    } elseif ($action === 'remove') {
        DemandeAmi::unfriend($conn, $user['id'], (int)post('user_id'));
        flash('info', t('flash_unfriended'));

    } elseif ($action === 'message') {
        $targetId = (int)post('user_id');
        if ($targetId === $user['id']) {
            flash('error', t('val_cant_self'));
            redirect('chat.php');
        }
        // Find or create a private conversation
        $existing = Conversation::findPrivate($conn, $user['id'], $targetId);
        if ($existing) {
            redirect('conversation.php?id=' . $existing['id']);
        } else {
            $conv   = new Conversation('private');
            $convId = $conv->save($conn);
            Conversation::addMembers($conn, $convId, [$user['id'], $targetId]);
            redirect('conversation.php?id=' . $convId);
        }
    }

    redirect('chat.php');
}

// GET: show friends list
$friendIds = DemandeAmi::getFriendIds($conn, $user['id']);
$friends   = [];
foreach ($friendIds as $fid) {
    $f = Utilisateur::findById($conn, $fid);
    if ($f) $friends[] = $f;
}
$pendingReqs = DemandeAmi::getPending($conn, $user['id']);

$lang  = getLang();
$isRtl = $lang === 'ar';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" data-bs-theme="dark" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RELAY - <?= t('friends') ?></title>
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
<div class="container" style="max-width:680px;padding-top:2rem;">

    <?php foreach (['success','info','error'] as $type):
        $msg = getFlash($type);
        if ($msg): ?>
        <div class="alert alert-<?= $type === 'error' ? 'danger' : ($type === 'info' ? 'secondary' : 'success') ?> alert-dismissible fade show">
            <?= e($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; endforeach; ?>

    <!-- Pending requests -->
    <?php if (!empty($pendingReqs)): ?>
    <div class="card mb-4">
        <div class="card-header fw-semibold">
            <i class="bi bi-person-plus me-2"></i><?= t('friend_requests') ?>
            <span class="badge bg-primary ms-1"><?= count($pendingReqs) ?></span>
        </div>
        <div class="card-body p-2">
            <?php foreach ($pendingReqs as $req): ?>
            <div class="d-flex align-items-center gap-3 p-2 rounded mb-1">
                <div class="avatar-circle <?= avatarColor($req['sender_id']) ?>">
                    <?= e(initials($req['prenom'], $req['nom'])) ?>
                </div>
                <div class="flex-grow-1">
                    <div class="fw-semibold small"><?= e($req['prenom'] . ' ' . $req['nom']) ?></div>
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

    <!-- Friends list -->
    <div class="card">
        <div class="card-header fw-semibold">
            <i class="bi bi-person-heart me-2"></i><?= t('friends') ?>
            <span class="text-muted ms-1">(<?= count($friends) ?>)</span>
        </div>
        <div class="card-body p-2">
            <?php if (empty($friends)): ?>
                <p class="text-muted text-center p-3 mb-0 small">No friends yet. Add some from the main page!</p>
            <?php else: ?>
                <?php foreach ($friends as $f): ?>
                <div class="d-flex align-items-center gap-3 p-2 rounded mb-1 bg-body-secondary">
                    <div class="avatar-circle <?= avatarColor($f['id']) ?>">
                        <?= e(initials($f['prenom'], $f['nom'])) ?>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold small"><?= e($f['prenom'] . ' ' . $f['nom']) ?></div>
                        <small class="text-muted"><?= e($f['email']) ?></small>
                    </div>
                    <form method="POST" action="friends.php" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="message">
                        <input type="hidden" name="user_id" value="<?= (int)$f['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-chat-fill"></i></button>
                    </form>
                    <form method="POST" action="friends.php" class="d-inline" onsubmit="return confirm('Remove friend?')">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="user_id" value="<?= (int)$f['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-person-dash"></i></button>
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
