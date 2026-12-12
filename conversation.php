<?php
// ============================================================
//  RELAY — conversation.php
//  Affiche une conversation et tous ses messages.
//
//  Ce qui se passe :
//  1. On vérifie que l'utilisateur est connecté
//  2. On récupère l'ID de la conversation depuis l'URL (?id=X)
//  3. On vérifie que l'utilisateur APPARTIENT à cette conversation
//     → Si non : redirection (sécurité — on ne peut pas voir les convs des autres)
//  4. On charge tous les messages
//  5. On affiche la page avec les bulles de messages
//
//  Le JavaScript (app.js) appelle poll_messages.php toutes les 2 secondes
//  pour afficher les nouveaux messages sans recharger la page.
// ============================================================

require_once 'config.php';
require_once 'db.php';
require_once 'classes.php';
require_once 'functions.php';

startSession();
requireLogin();

$user   = currentUser();
$convId = (int)get('id');

if (!$convId) {
    redirect('chat.php');
}

// Vérification d'autorisation : l'utilisateur doit appartenir à la conversation
$conv = Conversation::findForUser($pdo, $convId, $user['id']);
if (!$conv) {
    // L'utilisateur n'est pas membre → redirection silencieuse
    redirect('chat.php');
}

// Charger les membres
$members = Conversation::getMembers($pdo, $convId);

// Déterminer le nom d'affichage
if ($conv['type'] === 'private') {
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

// Charger tous les messages
$messages = Message::selectForConversation($pdo, $convId);

// Dernier timestamp (pour démarrer le polling)
$lastTimestamp = '';
if (!empty($messages)) {
    $lastTimestamp = end($messages)['envoye_le'];
}

$lang  = getLang();
$isRtl = $lang === 'ar';
$gifEnabled = defined('GIPHY_KEY') && GIPHY_KEY !== '';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" data-bs-theme="dark" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RELAY — <?= e($displayName) ?></title>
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

<div class="d-flex flex-column" style="height:calc(100vh - 56px);">

    <!-- En-tête de la conversation -->
    <div class="bg-body border-bottom px-3 py-2 d-flex align-items-center gap-3 shadow-sm flex-shrink-0">
        <a href="chat.php" class="text-muted text-decoration-none">
            <i class="bi bi-arrow-left fs-5"></i>
        </a>
        <div class="avatar-circle <?= avatarColor($convId) ?>">
            <?php if ($conv['type'] === 'group'): ?>
                <i class="bi bi-people-fill" style="font-size:.8rem;"></i>
            <?php else: ?>
                <?= e(mb_substr($displayName, 0, 2)) ?>
            <?php endif; ?>
        </div>
        <div class="flex-grow-1 overflow-hidden">
            <div class="fw-semibold text-truncate"><?= e($displayName) ?></div>
            <?php if ($conv['type'] === 'group'): ?>
                <small class="text-muted">
                    <?= t('members', ['count' => count($members)]) ?> ·
                    <?= e(implode(', ', array_column($members, 'prenom'))) ?>
                </small>
            <?php endif; ?>
        </div>
    </div>

    <!-- Zone de messages -->
    <div id="messages-container" class="flex-grow-1">

        <?php if (empty($messages)): ?>
            <div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted text-center">
                <i class="bi bi-chat-dots fs-1 opacity-25 d-block mb-2"></i>
                <p class="mb-0"><?= t('no_messages') ?></p>
                <small><?= t('be_first') ?></small>
            </div>
        <?php else: ?>
            <?php foreach ($messages as $msg): ?>
            <?php
            $isMine   = (int)$msg['user_id'] === $user['id'];
            $initials = $msg['prenom'] ? avatarInitials($msg['prenom'], $msg['nom'] ?? '') : 'N';
            $authorColor = avatarColor($msg['user_id'] ?? 0);
            ?>
            <div class="msg-row <?= $isMine ? 'justify-content-end' : 'justify-content-start' ?>"
                 data-message-id="<?= (int)$msg['id'] ?>">

                <!-- Avatar gauche (messages des autres) -->
                <?php if (!$isMine): ?>
                <div class="avatar-circle <?= $authorColor ?> flex-shrink-0"
                     style="width:28px;height:28px;font-size:.65rem;align-self:flex-end;">
                    <?= e($initials) ?>
                </div>
                <?php endif; ?>

                <!-- Contenu du message -->
                <div class="msg-wrap <?= $isMine ? 'align-items-end' : 'align-items-start' ?>">

                    <?php if (!$isMine && $conv['type'] === 'group'): ?>
                        <small class="text-muted mb-1 ms-1">
                            <?= e($msg['prenom'] ? $msg['prenom'] . ' ' . $msg['nom'] : 'NOVA') ?>
                        </small>
                    <?php endif; ?>

                    <?php if ($msg['type'] === 'gif'): ?>
                        <div class="bubble-gif">
                            <img src="<?= e($msg['contenu']) ?>" alt="GIF" loading="lazy">
                        </div>

                    <?php elseif ($msg['type'] === 'media'): ?>
                        <div style="max-width:260px;">
                            <?php if ($msg['media_type'] === 'image'): ?>
                                <img src="<?= e(Message::getMediaUrl($msg['media_path'])) ?>"
                                     alt="Image" loading="lazy"
                                     class="img-fluid rounded-3" style="max-height:300px;cursor:pointer;"
                                     onclick="window.open(this.src,'_blank')">
                            <?php else: ?>
                                <video controls class="w-100 rounded-3" style="max-height:240px;">
                                    <source src="<?= e(Message::getMediaUrl($msg['media_path'])) ?>">
                                    <?= t('browser_no_video') ?>
                                </video>
                            <?php endif; ?>
                            <?php if ($msg['contenu']): ?>
                                <div class="<?= $isMine ? 'bubble-mine' : 'bubble-theirs' ?> mt-1">
                                    <?= e($msg['contenu']) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>
                        <div class="<?= $isMine ? 'bubble-mine' : 'bubble-theirs' ?>">
                            <?= e($msg['contenu']) ?>
                        </div>
                    <?php endif; ?>

                    <div class="msg-time <?= $isMine ? 'text-end' : '' ?>">
                        <?= formatTime($msg['envoye_le']) ?>
                    </div>
                </div>

                <!-- Avatar droit (mes messages) -->
                <?php if ($isMine): ?>
                <div class="avatar-circle <?= avatarColor($user['id']) ?> flex-shrink-0"
                     style="width:28px;height:28px;font-size:.65rem;align-self:flex-end;">
                    <?= e($user['initials']) ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div id="polling-anchor"></div>
    </div>

    <!-- Barre d'envoi de message -->
    <div id="chat-input-bar" class="flex-shrink-0">

        <!-- Prévisualisation du fichier sélectionné -->
        <div id="media-preview" class="mb-2 d-none">
            <div class="d-inline-flex align-items-center gap-2 bg-body-secondary rounded-3 p-2">
                <img id="media-preview-img" src="" alt="" style="height:60px;border-radius:.5rem;display:none;">
                <span id="media-preview-name" class="small text-muted"></span>
                <button type="button" id="media-cancel" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        <form method="POST" action="send_message.php"
              id="message-form" enctype="multipart/form-data"
              class="d-flex align-items-end gap-2">
            <?= csrfField() ?>
            <input type="hidden" name="conversation_id" value="<?= (int)$convId ?>">
            <input type="hidden" name="gif_url" id="gif_url" value="">

            <!-- Champ fichier caché (déclenché par le bouton trombone) -->
            <input type="file" name="media_file" id="media-file-input" class="d-none"
                   accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/quicktime,video/webm">

            <textarea name="contenu" id="message-input" rows="1"
                      placeholder="<?= t('type_message') ?>" maxlength="5000"
                      class="form-control flex-grow-1"
                      style="resize:none;max-height:128px;overflow-y:auto;"></textarea>

            <button type="button" id="attach-btn" class="btn btn-outline-secondary flex-shrink-0"
                    title="<?= t('attach_file') ?>">
                <i class="bi bi-paperclip"></i>
            </button>

            <?php if ($gifEnabled): ?>
            <button type="button" id="gif-btn" class="btn btn-outline-secondary flex-shrink-0"
                    data-bs-toggle="modal" data-bs-target="#gifModal"
                    title="<?= t('send_gif') ?>">
                <i class="bi bi-image-fill"></i>
            </button>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary flex-shrink-0" title="<?= t('send') ?>">
                <i class="bi bi-send-fill"></i>
            </button>
        </form>
    </div>
</div>

<!-- Modal GIF -->
<?php if ($gifEnabled): ?>
<div class="modal fade" id="gifModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title">
                    <i class="bi bi-image-fill me-2"></i><?= t('gif_modal_title') ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="input-group mb-3">
                    <input type="text" id="gif-search-input" class="form-control"
                           placeholder="<?= t('gif_search_placeholder') ?>">
                    <button class="btn btn-primary" type="button" id="gif-search-btn">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
                <p id="gif-status" class="text-muted small text-center d-none"><?= t('gif_searching') ?></p>
                <div id="gif-grid" class="gif-grid"></div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Données passées au JavaScript depuis PHP
var RELAY = {
    pollUrl:     'poll_messages.php?conversation_id=<?= (int)$convId ?>',
    giphyUrl:    'giphy.php',
    isGroup:     <?= $conv['type'] === 'group' ? 'true' : 'false' ?>,
    myId:        <?= (int)$user['id'] ?>,
    myInitials:  '<?= e($user['initials']) ?>',
    myColor:     <?= (int)$user['id'] % 5 ?>,
    lastTs:      <?= json_encode($lastTimestamp) ?>,
    gifEnabled:  <?= $gifEnabled ? 'true' : 'false' ?>,
    i18n: {
        gif_no_results:  '<?= e(t('gif_no_results')) ?>',
        gif_error:       '<?= e(t('gif_error')) ?>',
        gif_searching:   '<?= e(t('gif_searching')) ?>',
        gif_selected:    '<?= e(t('gif_selected')) ?>',
        no_video:        '<?= e(t('browser_no_video')) ?>'
    }
};
</script>
<script src="assets/app.js"></script>
</body>
</html>
