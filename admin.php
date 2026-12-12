<?php
// ============================================================
//  RELAY — admin.php
//  Tableau de bord administrateur.
//
//  Accessible uniquement aux utilisateurs avec role = 'admin'.
//  Fonctionnalités :
//    - Statistiques (nombre d'utilisateurs, messages, conversations)
//    - Liste de tous les utilisateurs
//    - Changer le rôle d'un utilisateur (user ↔ admin)
//    - Supprimer un utilisateur
//
//  Chaque action POST est protégée par CSRF et par requireAdmin().
// ============================================================

require_once 'config.php';
require_once 'db.php';
require_once 'classes.php';
require_once 'functions.php';

startSession();
requireAdmin(); // Vérifie que l'utilisateur est connecté ET admin

$user = currentUser();

// ── Traitement des actions POST ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action   = post('action');
    $targetId = (int)post('user_id');

    switch ($action) {

        case 'toggle_role':
            if ($targetId === $user['id']) {
                flash('error', 'Vous ne pouvez pas changer votre propre rôle.');
                break;
            }
            $target = Utilisateur::findById($pdo, $targetId);
            if (!$target) break;

            $newRole = $target['role'] === 'admin' ? 'user' : 'admin';
            Utilisateur::updateRole($pdo, $targetId, $newRole);
            flash('success', t('flash_role_updated', ['name' => $target['prenom'] . ' ' . $target['nom']]));
            break;

        case 'delete_user':
            if ($targetId === $user['id']) {
                flash('error', 'Vous ne pouvez pas supprimer votre propre compte depuis ici.');
                break;
            }
            Utilisateur::deleteById($pdo, $targetId);
            flash('success', t('flash_user_deleted'));
            break;
    }

    redirect('admin.php');
}

// ── Chargement des données ───────────────────────────────────
$users = Utilisateur::selectAll($pdo);

// Statistiques
$stmtMsgs  = $pdo->query("SELECT COUNT(*) FROM messages");
$stmtConvs = $pdo->query("SELECT COUNT(*) FROM conversations");
$stats = [
    'users'    => count($users),
    'messages' => $stmtMsgs->fetchColumn(),
    'convs'    => $stmtConvs->fetchColumn(),
];

$lang  = getLang();
$isRtl = $lang === 'ar';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" data-bs-theme="dark" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RELAY — <?= t('admin_panel') ?></title>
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

<div class="container py-4">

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

    <h2 class="mb-4">
        <i class="bi bi-shield-check me-2"></i><?= t('admin_panel') ?>
    </h2>

    <!-- Statistiques -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card text-center p-3">
                <div class="fs-1 fw-bold text-primary"><?= (int)$stats['users'] ?></div>
                <div class="text-muted small"><?= t('admin_total_users') ?></div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card text-center p-3">
                <div class="fs-1 fw-bold text-success"><?= (int)$stats['messages'] ?></div>
                <div class="text-muted small"><?= t('admin_total_messages') ?></div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card text-center p-3">
                <div class="fs-1 fw-bold text-info"><?= (int)$stats['convs'] ?></div>
                <div class="text-muted small"><?= t('admin_total_convs') ?></div>
            </div>
        </div>
    </div>

    <!-- Tableau des utilisateurs -->
    <div class="card">
        <div class="card-header fw-semibold">
            <i class="bi bi-people me-2"></i><?= t('admin_users') ?>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= t('admin_name') ?></th>
                        <th><?= t('admin_email') ?></th>
                        <th><?= t('admin_role') ?></th>
                        <th>NOVA</th>
                        <th><?= t('admin_joined') ?></th>
                        <th><?= t('admin_actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr <?= $u['id'] == $user['id'] ? 'class="table-active"' : '' ?>>
                        <td class="text-muted small"><?= (int)$u['id'] ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle <?= avatarColor($u['id']) ?>"
                                     style="width:28px;height:28px;font-size:.65rem;">
                                    <?= e(avatarInitials($u['prenom'], $u['nom'])) ?>
                                </div>
                                <span><?= e($u['prenom'] . ' ' . $u['nom']) ?></span>
                                <?php if ($u['id'] == $user['id']): ?>
                                    <span class="badge bg-secondary">vous</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="small"><?= e($u['email']) ?></td>
                        <td>
                            <span class="badge <?= $u['role'] === 'admin' ? 'bg-danger' : 'bg-secondary' ?>">
                                <?= e($u['role']) ?>
                            </span>
                        </td>
                        <td class="small text-muted">
                            <?= (int)$u['bot_messages_used'] ?> / <?= Utilisateur::$botLimit ?>
                        </td>
                        <td class="small text-muted">
                            <?= $u['created_at'] ? date('d/m/Y', strtotime($u['created_at'])) : '—' ?>
                        </td>
                        <td>
                            <?php if ($u['id'] != $user['id']): ?>
                            <div class="d-flex gap-1">
                                <!-- Changer le rôle -->
                                <form method="POST" action="admin.php" class="d-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="toggle_role">
                                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-warning">
                                        <?= $u['role'] === 'admin' ? t('admin_make_user') : t('admin_make_admin') ?>
                                    </button>
                                </form>
                                <!-- Supprimer -->
                                <form method="POST" action="admin.php" class="d-inline"
                                      onsubmit="return confirm('<?= e(t('admin_delete_confirm')) ?>')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
