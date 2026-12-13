<?php
// Admin panel - only accessible by users with role = 'admin'

include 'db.php';
include 'classes.php';
include 'functions.php';
startSession();
requireAdmin(); // stops non-admins
header('Content-Type: text/html; charset=utf-8');

$user = currentUser();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action   = post('action');
    $targetId = (int)post('user_id');

    if ($action === 'toggle_role') {
        if ($targetId === $user['id']) {
            flash('error', 'You cannot change your own role.');
        } else {
            $target  = Utilisateur::findById($conn, $targetId);
            $newRole = $target['role'] === 'admin' ? 'user' : 'admin';
            Utilisateur::changeRole($conn, $targetId, $newRole);
            flash('success', t('flash_role_updated', ['name' => $target['prenom'] . ' ' . $target['nom']]));
        }

    } elseif ($action === 'delete_user') {
        if ($targetId === $user['id']) {
            flash('error', 'You cannot delete your own account from here.');
        } else {
            Utilisateur::delete($conn, $targetId);
            flash('success', t('flash_user_deleted'));
        }
    }

    redirect('admin.php');
}

// Load data
$users   = Utilisateur::getAll($conn);
$msgCount  = Message::countAll($conn);
$convCount = $conn->query("SELECT COUNT(*) FROM conversations")->fetchColumn();

$lang  = getLang();
$isRtl = $lang === 'ar';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" data-bs-theme="dark" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RELAY - <?= t('admin_panel') ?></title>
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

<div class="container py-4">

    <?php foreach (['success','info','error'] as $type):
        $msg = getFlash($type);
        if ($msg): ?>
        <div class="alert alert-<?= $type === 'error' ? 'danger' : ($type === 'info' ? 'secondary' : 'success') ?> alert-dismissible fade show">
            <?= e($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; endforeach; ?>

    <h2 class="mb-4"><i class="bi bi-shield-check me-2"></i><?= t('admin_panel') ?></h2>

    <!-- Stats cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card text-center p-3">
                <div class="fs-1 fw-bold text-primary"><?= count($users) ?></div>
                <div class="text-muted small"><?= t('admin_total_users') ?></div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card text-center p-3">
                <div class="fs-1 fw-bold text-success"><?= (int)$msgCount ?></div>
                <div class="text-muted small"><?= t('admin_total_messages') ?></div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card text-center p-3">
                <div class="fs-1 fw-bold text-info"><?= (int)$convCount ?></div>
                <div class="text-muted small"><?= t('admin_total_convs') ?></div>
            </div>
        </div>
    </div>

    <!-- Users table -->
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
                                <div class="avatar-circle <?= avatarColor($u['id']) ?>" style="width:26px;height:26px;font-size:.6rem;">
                                    <?= e(initials($u['prenom'], $u['nom'])) ?>
                                </div>
                                <?= e($u['prenom'] . ' ' . $u['nom']) ?>
                                <?php if ($u['id'] == $user['id']): ?>
                                    <span class="badge bg-secondary">you</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="small"><?= e($u['email']) ?></td>
                        <td><span class="badge <?= $u['role'] === 'admin' ? 'bg-danger' : 'bg-secondary' ?>"><?= e($u['role']) ?></span></td>
                        <td class="small text-muted"><?= (int)$u['bot_messages_used'] ?> / <?= Utilisateur::$botLimit ?></td>
                        <td class="small text-muted"><?= $u['created_at'] ? date('d/m/Y', strtotime($u['created_at'])) : '—' ?></td>
                        <td>
                            <?php if ($u['id'] != $user['id']): ?>
                            <div class="d-flex gap-1">
                                <form method="POST" action="admin.php" class="d-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="toggle_role">
                                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-warning">
                                        <?= $u['role'] === 'admin' ? t('admin_make_user') : t('admin_make_admin') ?>
                                    </button>
                                </form>
                                <form method="POST" action="admin.php" class="d-inline" onsubmit="return confirm('<?= e(t('admin_delete_confirm')) ?>')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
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
