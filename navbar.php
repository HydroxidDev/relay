<?php
// Shared navigation bar - included on every page like navbar.php from class
// Same idea as your school navbar.php but with Bootstrap styling
$user = $user ?? currentUser();
$lang = getLang();
?>
<nav class="navbar navbar-expand-md navbar-dark bg-primary shadow-sm" style="height:56px;">
    <div class="container-fluid px-3">

        <a class="navbar-brand fw-bold" href="chat.php">
            <i class="bi bi-chat-dots-fill me-1"></i> RELAY
        </a>

        <?php if ($user): ?>
        <div class="d-flex align-items-center gap-1 ms-auto flex-wrap">

            <a href="nova.php" class="btn btn-sm btn-outline-light d-none d-md-flex align-items-center gap-1">
                <i class="bi bi-stars"></i> <?= t('nav_nova') ?>
            </a>

            <a href="create_group.php" class="btn btn-sm btn-outline-light d-none d-lg-flex align-items-center gap-1">
                <i class="bi bi-people-fill"></i> <?= t('nav_group') ?>
            </a>

            <a href="friends.php" class="btn btn-sm btn-outline-light d-none d-md-flex align-items-center gap-1">
                <i class="bi bi-person-heart"></i> <?= t('nav_friends') ?>
            </a>

            <?php if ($user['role'] === 'admin'): ?>
            <a href="admin.php" class="btn btn-sm btn-outline-light d-none d-md-flex align-items-center gap-1">
                <i class="bi bi-shield-check"></i> <?= t('nav_admin') ?>
            </a>
            <?php endif; ?>

            <a href="settings.php" class="btn btn-sm btn-outline-light" title="<?= t('nav_settings') ?>">
                <i class="bi bi-gear-fill"></i>
            </a>

            <!-- Dark/light theme toggle -->
            <button id="theme-toggle" class="btn btn-sm btn-outline-light">
                <i class="bi bi-sun-fill"></i>
            </button>

            <!-- Language switcher -->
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

            <!-- User initials badge -->
            <div class="avatar-circle <?= avatarColor($user['id']) ?> d-none d-sm-flex" style="width:30px;height:30px;font-size:.7rem;" title="<?= e($user['prenom'] . ' ' . $user['nom']) ?>">
                <?= e($user['initials']) ?>
            </div>

            <!-- Logout form -->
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
