<?php
// OOP classes for RELAY.
// Style matches the school reference (Downloads/php oop/client.php):
//   - public properties declared at the top
//   - __construct() assigns $this->property = $param
//   - static methods for DB queries (like Client::selectAllClients)
//   - password_hash() in the constructor


// ── Utilisateur ──────────────────────────────────────────────
// Represents a user account.
class Utilisateur
{
    public $id;
    public $nom;
    public $prenom;
    public $email;
    public $password;         // bcrypt hash — never plain text
    public $role;
    public $avatar;
    public $bot_messages_used;
    public $bot_reset_date;
    public $created_at;

    public static $botLimit = 10;  // Max NOVA messages per day

    public function __construct($prenom, $nom, $email, $password)
    {
        $this->prenom            = $prenom;
        $this->nom               = $nom;
        $this->email             = $email;
        $this->password          = password_hash($password, PASSWORD_DEFAULT);
        $this->role              = 'user';
        $this->bot_messages_used = 0;
    }

    // Insert this user into the DB and return the new id.
    public function insertUtilisateur($pdo)
    {
        $sql = "INSERT INTO utilisateurs (prenom, nom, email, password, role)
                VALUES (:prenom, :nom, :email, :password, :role)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':prenom'   => $this->prenom,
            ':nom'      => $this->nom,
            ':email'    => $this->email,
            ':password' => $this->password,
            ':role'     => $this->role,
        ]);
        $this->id = $pdo->lastInsertId();
        return $this->id;
    }

    public static function findByEmail($pdo, $email)
    {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    }

    public static function findById($pdo, $id)
    {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public static function selectAllExcept($pdo, $excludeId)
    {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id != :id ORDER BY prenom ASC");
        $stmt->execute([':id' => $excludeId]);
        return $stmt->fetchAll();
    }

    public static function selectAll($pdo)
    {
        $stmt = $pdo->query("SELECT * FROM utilisateurs ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }

    public static function updatePassword($pdo, $id, $newPassword)
    {
        $stmt = $pdo->prepare("UPDATE utilisateurs SET password = :pw WHERE id = :id");
        $stmt->execute([':pw' => password_hash($newPassword, PASSWORD_DEFAULT), ':id' => $id]);
    }

    public static function updateRole($pdo, $id, $newRole)
    {
        $stmt = $pdo->prepare("UPDATE utilisateurs SET role = :role WHERE id = :id");
        $stmt->execute([':role' => $newRole, ':id' => $id]);
    }

    public static function deleteById($pdo, $id)
    {
        $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    // Check and reset the daily NOVA counter if needed, then increment it.
    // Returns the new value of bot_messages_used.
    public static function useBotMessage($pdo, $id)
    {
        $today = date('Y-m-d');
        // Reset if the last reset was before today
        $pdo->prepare("UPDATE utilisateurs
                       SET bot_messages_used = 0, bot_reset_date = :today
                       WHERE id = :id AND (bot_reset_date IS NULL OR bot_reset_date < :today2)")
            ->execute([':today' => $today, ':id' => $id, ':today2' => $today]);
        // Now increment
        $pdo->prepare("UPDATE utilisateurs SET bot_messages_used = bot_messages_used + 1 WHERE id = :id")
            ->execute([':id' => $id]);
        $row = static::findById($pdo, $id);
        return (int)$row['bot_messages_used'];
    }

    // Reset the daily counter if today is different from bot_reset_date.
    // Returns current bot_messages_used after potential reset.
    public static function getDailyBotCount($pdo, $id)
    {
        $today = date('Y-m-d');
        $pdo->prepare("UPDATE utilisateurs
                       SET bot_messages_used = 0, bot_reset_date = :today
                       WHERE id = :id AND (bot_reset_date IS NULL OR bot_reset_date < :today2)")
            ->execute([':today' => $today, ':id' => $id, ':today2' => $today]);
        $row = static::findById($pdo, $id);
        return (int)$row['bot_messages_used'];
    }

    public static function getInitials($prenom, $nom)
    {
        return strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
    }

    public static function getFullName($prenom, $nom)
    {
        return $prenom . ' ' . $nom;
    }
}


// ── Conversation ─────────────────────────────────────────────
class Conversation
{
    public $id;
    public $type;    // 'private' or 'group'
    public $titre;   // group name (NULL for private)
    public $created_at;
    public $updated_at;

    public function __construct($type, $titre = null)
    {
        $this->type  = $type;
        $this->titre = $titre;
    }

    public function insertConversation($pdo)
    {
        $stmt = $pdo->prepare("INSERT INTO conversations (type, titre) VALUES (:type, :titre)");
        $stmt->execute([':type' => $this->type, ':titre' => $this->titre]);
        $this->id = $pdo->lastInsertId();
        return $this->id;
    }

    // Attach an array of user ids to a conversation.
    public static function addMembers($pdo, $conversationId, $userIds)
    {
        $stmt = $pdo->prepare("INSERT IGNORE INTO conversation_user (conversation_id, user_id) VALUES (:conv_id, :user_id)");
        foreach ($userIds as $userId) {
            $stmt->execute([':conv_id' => $conversationId, ':user_id' => $userId]);
        }
    }

    // All conversations the user belongs to, sorted by most recent message.
    public static function selectForUser($pdo, $userId)
    {
        $sql = "SELECT c.*,
                    (SELECT m.type    FROM messages m WHERE m.conversation_id = c.id ORDER BY m.envoye_le DESC LIMIT 1) AS last_type,
                    (SELECT m.contenu FROM messages m WHERE m.conversation_id = c.id ORDER BY m.envoye_le DESC LIMIT 1) AS last_message,
                    (SELECT m.envoye_le FROM messages m WHERE m.conversation_id = c.id ORDER BY m.envoye_le DESC LIMIT 1) AS last_message_time
                FROM conversations c
                INNER JOIN conversation_user cu ON cu.conversation_id = c.id
                WHERE cu.user_id = :user_id
                ORDER BY last_message_time DESC, c.updated_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    // Find a conversation by id only if the given user is a member (authorization check).
    public static function findForUser($pdo, $conversationId, $userId)
    {
        $sql  = "SELECT c.* FROM conversations c
                 INNER JOIN conversation_user cu ON cu.conversation_id = c.id
                 WHERE c.id = :conv_id AND cu.user_id = :user_id LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':conv_id' => $conversationId, ':user_id' => $userId]);
        return $stmt->fetch();
    }

    public static function getMembers($pdo, $conversationId)
    {
        $sql  = "SELECT u.* FROM utilisateurs u
                 INNER JOIN conversation_user cu ON cu.user_id = u.id
                 WHERE cu.conversation_id = :conv_id ORDER BY u.prenom ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':conv_id' => $conversationId]);
        return $stmt->fetchAll();
    }

    // Find an existing private conversation between two users.
    public static function findPrivate($pdo, $userId1, $userId2)
    {
        $sql  = "SELECT c.id FROM conversations c
                 INNER JOIN conversation_user cu1 ON cu1.conversation_id = c.id AND cu1.user_id = :uid1
                 INNER JOIN conversation_user cu2 ON cu2.conversation_id = c.id AND cu2.user_id = :uid2
                 WHERE c.type = 'private' LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':uid1' => $userId1, ':uid2' => $userId2]);
        return $stmt->fetch();
    }

    // Update updated_at so the conversation rises to the top of the list.
    public static function touch($pdo, $conversationId)
    {
        $stmt = $pdo->prepare("UPDATE conversations SET updated_at = NOW() WHERE id = :id");
        $stmt->execute([':id' => $conversationId]);
    }
}


// ── Message ──────────────────────────────────────────────────
class Message
{
    public $id;
    public $conversation_id;
    public $user_id;        // NULL for system/bot messages
    public $contenu;        // text content or GIF URL
    public $type;           // 'text', 'gif', or 'media'
    public $media_path;     // relative path e.g. uploads/abc.jpg
    public $media_type;     // 'image' or 'video'
    public $envoye_le;

    public function __construct($conversationId, $userId, $contenu, $type = 'text', $mediaPath = null, $mediaType = null)
    {
        $this->conversation_id = $conversationId;
        $this->user_id         = $userId;
        $this->contenu         = $contenu;
        $this->type            = $type;
        $this->media_path      = $mediaPath;
        $this->media_type      = $mediaType;
    }

    public function insertMessage($pdo)
    {
        $sql  = "INSERT INTO messages (conversation_id, user_id, contenu, type, media_path, media_type)
                 VALUES (:conv_id, :user_id, :contenu, :type, :media_path, :media_type)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':conv_id'    => $this->conversation_id,
            ':user_id'    => $this->user_id,
            ':contenu'    => $this->contenu,
            ':type'       => $this->type,
            ':media_path' => $this->media_path,
            ':media_type' => $this->media_type,
        ]);
        $this->id = $pdo->lastInsertId();
        return $this->id;
    }

    public static function selectForConversation($pdo, $conversationId)
    {
        $sql  = "SELECT m.*, u.prenom, u.nom
                 FROM messages m LEFT JOIN utilisateurs u ON u.id = m.user_id
                 WHERE m.conversation_id = :conv_id ORDER BY m.envoye_le ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':conv_id' => $conversationId]);
        return $stmt->fetchAll();
    }

    // Returns messages after a given datetime — used by the polling endpoint.
    public static function selectAfter($pdo, $conversationId, $afterDatetime)
    {
        $sql  = "SELECT m.*, u.prenom, u.nom
                 FROM messages m LEFT JOIN utilisateurs u ON u.id = m.user_id
                 WHERE m.conversation_id = :conv_id AND m.envoye_le > :after
                 ORDER BY m.envoye_le ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':conv_id' => $conversationId, ':after' => $afterDatetime]);
        return $stmt->fetchAll();
    }

    public static function countAll($pdo)
    {
        return $pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
    }

    public static function getMediaUrl($mediaPath)
    {
        if (!$mediaPath) return null;
        return APP_URL . '/' . $mediaPath;
    }
}


// ── FriendRequest ─────────────────────────────────────────────
class FriendRequest
{
    public $id;
    public $sender_id;
    public $receiver_id;
    public $status;      // 'pending' or 'accepted'

    public function __construct($senderId, $receiverId)
    {
        $this->sender_id   = $senderId;
        $this->receiver_id = $receiverId;
        $this->status      = 'pending';
    }

    public function insertRequest($pdo)
    {
        $stmt = $pdo->prepare("INSERT INTO friend_requests (sender_id, receiver_id, status)
                               VALUES (:sender_id, :receiver_id, 'pending')");
        $stmt->execute([':sender_id' => $this->sender_id, ':receiver_id' => $this->receiver_id]);
        $this->id = $pdo->lastInsertId();
        return $this->id;
    }

    // Check if any relationship exists between two users (in either direction).
    // PDO native mode requires unique placeholder names — no repeating :a or :b.
    public static function exists($pdo, $userId1, $userId2)
    {
        $sql  = "SELECT * FROM friend_requests
                 WHERE (sender_id = :a1 AND receiver_id = :b1)
                    OR (sender_id = :b2 AND receiver_id = :a2) LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':a1' => $userId1, ':b1' => $userId2, ':b2' => $userId2, ':a2' => $userId1]);
        return $stmt->fetch();
    }

    // Find a request by id — includes sender name for flash messages.
    public static function selectById($pdo, $requestId)
    {
        $sql  = "SELECT fr.*, u.prenom, u.nom FROM friend_requests fr
                 INNER JOIN utilisateurs u ON u.id = fr.sender_id
                 WHERE fr.id = :id LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $requestId]);
        return $stmt->fetch();
    }

    // Accept a pending request. Only the receiver can accept.
    public static function accept($pdo, $requestId, $receiverId)
    {
        $stmt = $pdo->prepare("UPDATE friend_requests SET status = 'accepted'
                               WHERE id = :id AND receiver_id = :receiver_id AND status = 'pending'");
        $stmt->execute([':id' => $requestId, ':receiver_id' => $receiverId]);
        return $stmt->rowCount() > 0;
    }

    // Delete (decline) a pending request. Only the receiver can decline.
    public static function deleteById($pdo, $requestId, $receiverId)
    {
        $stmt = $pdo->prepare("DELETE FROM friend_requests WHERE id = :id AND receiver_id = :receiver_id");
        $stmt->execute([':id' => $requestId, ':receiver_id' => $receiverId]);
    }

    // Remove an accepted friendship in either direction.
    public static function removeFriendship($pdo, $userId1, $userId2)
    {
        $sql  = "DELETE FROM friend_requests WHERE status = 'accepted'
                 AND ((sender_id = :a1 AND receiver_id = :b1) OR (sender_id = :b2 AND receiver_id = :a2))";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':a1' => $userId1, ':b1' => $userId2, ':b2' => $userId2, ':a2' => $userId1]);
    }

    public static function getPendingReceived($pdo, $userId)
    {
        $sql  = "SELECT fr.*, u.prenom, u.nom, u.email FROM friend_requests fr
                 INNER JOIN utilisateurs u ON u.id = fr.sender_id
                 WHERE fr.receiver_id = :user_id AND fr.status = 'pending'
                 ORDER BY fr.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public static function getSentPendingIds($pdo, $userId)
    {
        $stmt = $pdo->prepare("SELECT receiver_id FROM friend_requests
                               WHERE sender_id = :user_id AND status = 'pending'");
        $stmt->execute([':user_id' => $userId]);
        return array_column($stmt->fetchAll(), 'receiver_id');
    }

    public static function getFriendIds($pdo, $userId)
    {
        $sql  = "SELECT CASE WHEN sender_id = :u1 THEN receiver_id ELSE sender_id END AS friend_id
                 FROM friend_requests
                 WHERE (sender_id = :u2 OR receiver_id = :u3) AND status = 'accepted'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':u1' => $userId, ':u2' => $userId, ':u3' => $userId]);
        return array_column($stmt->fetchAll(), 'friend_id');
    }
}


// ── NovaHistory ───────────────────────────────────────────────
// Persists NOVA chat history to the DB so it survives session changes.
class NovaHistory
{
    // Save one message (role = 'user' or 'assistant').
    public static function append($pdo, $userId, $role, $content)
    {
        $stmt = $pdo->prepare("INSERT INTO nova_history (user_id, role, content) VALUES (:uid, :role, :content)");
        $stmt->execute([':uid' => $userId, ':role' => $role, ':content' => $content]);
    }

    // Load the last $limit messages for a user, oldest first (for context window).
    public static function load($pdo, $userId, $limit = 20)
    {
        $sql  = "SELECT role, content FROM nova_history
                 WHERE user_id = :uid ORDER BY id DESC LIMIT :lim";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit,  PDO::PARAM_INT);
        $stmt->execute();
        // Reverse so oldest exchange comes first (chronological for the API)
        return array_reverse($stmt->fetchAll());
    }

    // Delete all history for a user (e.g. when they clear the chat).
    public static function clear($pdo, $userId)
    {
        $stmt = $pdo->prepare("DELETE FROM nova_history WHERE user_id = :uid");
        $stmt->execute([':uid' => $userId]);
    }
}
