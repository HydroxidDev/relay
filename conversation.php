<?php
// Shows a single conversation with all its messages
// JS polls every 2 seconds for new messages (see assets/app.js)

include 'db.php';
include 'classes.php';
include 'functions.php';
startSession();
requireLogin();
header('Content-Type: text/html; charset=utf-8');

$user   = currentUser();
$convId = (int)get('id');
if (!$convId) redirect('chat.php');

// Security: getForUserById() returns false if this user is not a member
$conv = Conversation::getForUserById($conn, $convId, $user['id']);
if (!$conv) redirect('chat.php');

$members  = Conversation::getMembers($conn, $convId);
$messages = Message::getAll($conn, $convId);

// Figure out the conversation display name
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

// Timestamp of the last message - polling starts from here
$lastTs    = !empty($messages) ? end($messages)['envoye_le'] : '';
$gifOk     = defined('GIPHY_KEY') && GIPHY_KEY !== '';

$lang  = getLang();
$isRtl = $lang === 'ar';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" data-bs-theme="dark" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RELAY - <?= e($displayName) ?></title>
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

<div class="d-flex flex-column" style="height:calc(100vh - 56px);">

    <!-- Conversation header -->
    <div class="bg-body border-bottom px-3 py-2 d-flex align-items-center gap-3 shadow-sm flex-shrink-0">
        <a href="chat.php" class="text-muted text-decoration-none"><i class="bi bi-arrow-left fs-5"></i></a>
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

    <!-- Messages area -->
    <div id="messages-container" class="flex-grow-1">

        <?php if (empty($messages)): ?>
            <div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted text-center">
                <i class="bi bi-chat-dots fs-1 opacity-25 d-block mb-2"></i>
                <p class="mb-0"><?= t('no_messages') ?></p>
                <small><?= t('be_first') ?></small>
            </div>
        <?php else: ?>
            <?php foreach ($messages as $msg):
                $isMine  = (int)$msg['user_id'] === $user['id'];
                $initStr = $msg['prenom'] ? initials($msg['prenom'], $msg['nom'] ?? '') : 'N';
                $aColor  = avatarColor($msg['user_id'] ?? 0);
            ?>
            <div class="msg-row <?= $isMine ? 'justify-content-end' : 'justify-content-start' ?>" data-id="<?= (int)$msg['id'] ?>">

                <?php if (!$isMine): ?>
                <div class="avatar-circle <?= $aColor ?> flex-shrink-0" style="width:28px;height:28px;font-size:.6rem;align-self:flex-end;">
                    <?= e($initStr) ?>
                </div>
                <?php endif; ?>

                <div class="msg-wrap <?= $isMine ? 'align-items-end' : 'align-items-start' ?>">

                    <?php if (!$isMine && $conv['type'] === 'group'): ?>
                        <small class="text-muted mb-1 ms-1"><?= e($msg['prenom'] . ' ' . ($msg['nom'] ?? '')) ?></small>
                    <?php endif; ?>

                    <?php if ($msg['type'] === 'gif'): ?>
                        <div class="bubble-gif"><img src="<?= e($msg['contenu']) ?>" alt="GIF" loading="lazy"></div>

                    <?php elseif ($msg['type'] === 'media'): ?>
                        <div class="msg-media">
                            <?php if ($msg['media_type'] === 'image'): ?>
                                <img src="<?= e(Message::mediaUrl($msg['media_path'])) ?>" alt="Image" loading="lazy" onclick="window.open(this.src,'_blank')">
                            <?php else: ?>
                                <video controls>
                                    <source src="<?= e(Message::mediaUrl($msg['media_path'])) ?>">
                                    <?= t('browser_no_video') ?>
                                </video>
                            <?php endif; ?>
                            <?php if ($msg['contenu']): ?>
                                <div class="<?= $isMine ? 'bubble-mine' : 'bubble-theirs' ?> mt-1"><?= e($msg['contenu']) ?></div>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>
                        <div class="<?= $isMine ? 'bubble-mine' : 'bubble-theirs' ?>"><?= e($msg['contenu']) ?></div>
                    <?php endif; ?>

                    <div class="msg-time <?= $isMine ? 'text-end' : '' ?>"><?= timeOnly($msg['envoye_le']) ?></div>
                </div>

                <?php if ($isMine): ?>
                <div class="avatar-circle <?= avatarColor($user['id']) ?> flex-shrink-0" style="width:28px;height:28px;font-size:.6rem;align-self:flex-end;">
                    <?= e($user['initials']) ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div id="poll-anchor"></div>
    </div>

    <!-- Message input bar -->
    <div id="chat-input-bar" class="flex-shrink-0">

        <!-- File preview (shown when a file is selected) -->
        <div id="media-preview" class="mb-2 d-none">
            <div class="d-inline-flex align-items-center gap-2 bg-body-secondary rounded-3 p-2">
                <img id="preview-img" src="" alt="" style="height:60px;border-radius:.4rem;display:none;">
                <span id="preview-name" class="small text-muted"></span>
                <button type="button" id="cancel-media" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg"></i></button>
            </div>
        </div>

        <form method="POST" action="send_message.php" id="msg-form" enctype="multipart/form-data" class="d-flex align-items-end gap-2">
            <?= csrfField() ?>
            <input type="hidden" name="conversation_id" value="<?= (int)$convId ?>">
            <input type="hidden" name="gif_url" id="gif_url" value="">
            <input type="file" name="media_file" id="file-input" class="d-none"
                   accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/quicktime,video/webm">

            <textarea name="contenu" id="msg-input" rows="1"
                      placeholder="<?= t('type_message') ?>" maxlength="5000"
                      class="form-control flex-grow-1"
                      style="resize:none;max-height:120px;overflow-y:auto;"></textarea>

            <button type="button" id="attach-btn" class="btn btn-outline-secondary flex-shrink-0" title="<?= t('attach_file') ?>">
                <i class="bi bi-paperclip"></i>
            </button>

            <?php if ($gifOk): ?>
            <button type="button" id="gif-btn" class="btn btn-outline-secondary flex-shrink-0"
                    data-bs-toggle="modal" data-bs-target="#gifModal">
                <i class="bi bi-image-fill"></i>
            </button>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary flex-shrink-0">
                <i class="bi bi-send-fill"></i>
            </button>
        </form>
    </div>
</div>

<!-- GIF search modal -->
<?php if ($gifOk): ?>
<div class="modal fade" id="gifModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title"><i class="bi bi-image-fill me-2"></i><?= t('gif_modal_title') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="input-group mb-3">
                    <input type="text" id="gif-search" class="form-control" placeholder="<?= t('gif_search_placeholder') ?>">
                    <button class="btn btn-primary" type="button" id="gif-search-btn"><i class="bi bi-search"></i></button>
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
// Config object passed from PHP to JavaScript
var RELAY = {
    pollUrl:    'poll_messages.php?conversation_id=<?= (int)$convId ?>',
    giphyUrl:   'giphy.php',
    isGroup:    <?= $conv['type'] === 'group' ? 'true' : 'false' ?>,
    myId:       <?= (int)$user['id'] ?>,
    myInitials: <?= json_encode($user['initials']) ?>,
    myColor:    <?= (int)$user['id'] % 5 ?>,
    lastTs:     <?= json_encode($lastTs) ?>,
    gifEnabled: <?= $gifOk ? 'true' : 'false' ?>,
    i18n: {
        gif_no_results: <?= json_encode(t('gif_no_results')) ?>,
        gif_error:      <?= json_encode(t('gif_error')) ?>,
        gif_searching:  <?= json_encode(t('gif_searching')) ?>,
        no_video:       <?= json_encode(t('browser_no_video')) ?>
    }
};
</script>
<script src="assets/app.js"></script>
</body>
</html>
