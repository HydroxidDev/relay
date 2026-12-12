<?php
// ============================================================
//  RELAY — navbar.php
//  Barre de navigation partagée entre toutes les pages.
//  Ce fichier est inclus avec include 'navbar.php';
//  Il suppose que $user = currentUser() est disponible.
// ============================================================
$user = $user ?? currentUser();
$lang = getLang();
?>
<nav class="navbar navbar-expand-md navbar-dark bg-primary shadow-sm" style="height:56px;">
    <div class="container-fluid px-3">

        <!-- Logo -->
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="chat.php">
            <i class="bi bi-chat-dots-fill"></i> RELAY
        </a>

        <?php if ($user): ?>
        <div class="d-flex align-items-center gap-1 ms-auto flex-wrap">

            <!-- NOVA -->
            <a href="nova.php" class="btn btn-sm btn-outline-light d-none d-md-inline-flex align-items-center gap-1">
                <i class="bi bi-stars"></i> <?= t('nav_nova') ?>
            </a>

            <!-- Nouveau privé -->
            <a href="chat.php" class="btn btn-sm btn-outline-light d-none d-lg-inline-flex align-items-center gap-1">
                <i class="bi bi-plus-lg"></i> <?= t('nav_private') ?>
            </a>

            <!-- Nouveau groupe -->
            <a href="create_group.php" class="btn btn-sm btn-outline-light d-none d-lg-inline-flex align-items-center gap-1">
                <i class="bi bi-people-fill"></i> <?= t('nav_group') ?>
            </a>

            <!-- Amis -->
            <a href="friends.php" class="btn btn-sm btn-outline-light d-none d-md-inline-flex align-items-center gap-1">
                <i class="bi bi-person-heart"></i> <?= t('nav_friends') ?>
            </a>

            <!-- Admin (admins seulement) -->
            <?php if ($user['role'] === 'admin'): ?>
            <a href="admin.php" class="btn btn-sm btn-outline-light d-none d-md-inline-flex align-items-center gap-1">
                <i class="bi bi-shield-check"></i> <?= t('nav_admin') ?>
            </a>
            <?php endif; ?>

            <!-- Paramètres -->
            <a href="settings.php" class="btn btn-sm btn-outline-light" title="<?= t('nav_settings') ?>">
                <i class="bi bi-gear-fill"></i>
            </a>

            <!-- Bouton thème -->
            <button id="theme-toggle" class="btn btn-sm btn-outline-light" title="<?= t('nav_theme_toggle') ?>">
                <i class="bi bi-sun-fill"></i>
            </button>

            <!-- Sélecteur de langue -->
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-light dropdown-toggle" data-bs-toggle="dropdown">
                    <?= strtoupper($lang) ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php foreach (['fr' => '🇫🇷 Français', 'en' => '🇬🇧 English', 'ar' => '🇸🇦 العربية'] as $code => $label): ?>
                    <li>
                        <form method="POST" action="set_language.php">
                            <?= csrfField() ?>
                            <input type="hidden" name="lang" value="<?= e($code) ?>">
                            <button type="submit" class="dropdown-item <?= $lang === $code ? 'active' : '' ?>">
                                <?= $label ?>
                            </button>
                        </form>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Avatar + nom -->
            <div class="avatar-circle <?= avatarColor($user['id']) ?> d-none d-sm-flex"
                 title="<?= e($user['full_name']) ?>"
                 style="width:32px;height:32px;font-size:.7rem;">
                <?= e($user['initials']) ?>
            </div>
            <span class="text-white small d-none d-md-inline fw-medium"><?= e($user['prenom']) ?></span>

            <!-- Déconnexion -->
            <form method="POST" action="logout.php" class="mb-0">
                <?= csrfField() ?>
                <button type="submit" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-box-arrow-right"></i>
                    <span class="d-none d-lg-inline ms-1"><?= t('logout') ?></span>
                </button>
            </form>

        </div>
        <?php endif; ?>
    </div>
</nav>
