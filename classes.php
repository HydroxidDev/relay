<?php
// classes.php - all OOP classes for RELAY
// Same style as client.php and connection.php from class:
//   - public properties at the top
//   - __construct sets $this->property = $value
//   - static methods do database queries with mysqli
//   - password_hash() in the constructor


// ============================================================
// CLASS: Utilisateur (a user account)
// Same pattern as class Client from your TP
// ============================================================
class Utilisateur {

    public $id;
    public $prenom;
    public $nom;
    public $email;
    public $password;   // always stored as a hash, never plain text
    public $role;       // 'user' or 'admin'
    public $bot_messages_used;
    public $bot_reset_date;

    // Max NOVA messages per day
    public static $botLimit = 10;

    // Constructor - same style as Client::__construct()
    public function __construct($prenom, $nom, $email, $password) {
        $this->prenom   = $prenom;
        $this->nom      = $nom;
        $this->email    = $email;
        $this->password = password_hash($password, PASSWORD_DEFAULT);
        $this->role     = 'user';
        $this->bot_messages_used = 0;
    }

    // Save new user to DB - like insertClient() in your TP
    public function save($conn) {
        $p = mysqli_real_escape_string($conn, $this->prenom);
        $n = mysqli_real_escape_string($conn, $this->nom);
        $e = mysqli_real_escape_string($conn, $this->email);
        $pw = mysqli_real_escape_string($conn, $this->password);
        $r  = mysqli_real_escape_string($conn, $this->role);

        $sql = "INSERT INTO utilisateurs (prenom, nom, email, password, role)
                VALUES ('$p', '$n', '$e', '$pw', '$r')";
        mysqli_query($conn, $sql);
        $this->id = mysqli_insert_id($conn);
        return $this->id;
    }

    // Find user by email - like selectClientById() in your TP
    public static function findByEmail($conn, $email) {
        $e    = mysqli_real_escape_string($conn, $email);
        $sql  = "SELECT * FROM utilisateurs WHERE email = '$e' LIMIT 1";
        $res  = mysqli_query($conn, $sql);
        return mysqli_fetch_assoc($res);
    }

    // Find user by id
    public static function findById($conn, $id) {
        $id   = (int)$id;
        $sql  = "SELECT * FROM utilisateurs WHERE id = $id LIMIT 1";
        $res  = mysqli_query($conn, $sql);
        return mysqli_fetch_assoc($res);
    }

    // Get all users except one - like selectAllClients() in your TP
    public static function getAllExcept($conn, $excludeId) {
        $id   = (int)$excludeId;
        $sql  = "SELECT * FROM utilisateurs WHERE id != $id ORDER BY prenom ASC";
        $res  = mysqli_query($conn, $sql);
        $data = [];
        while ($row = mysqli_fetch_assoc($res)) $data[] = $row;
        return $data;
    }

    // Get all users (for admin)
    public static function getAll($conn) {
        $sql  = "SELECT * FROM utilisateurs ORDER BY created_at DESC";
        $res  = mysqli_query($conn, $sql);
        $data = [];
        while ($row = mysqli_fetch_assoc($res)) $data[] = $row;
        return $data;
    }

    // Change password - like updateClient() in your TP
    public static function changePassword($conn, $id, $newPassword) {
        $id   = (int)$id;
        $hash = mysqli_real_escape_string($conn, password_hash($newPassword, PASSWORD_DEFAULT));
        mysqli_query($conn, "UPDATE utilisateurs SET password = '$hash' WHERE id = $id");
    }

    // Change role (user <-> admin)
    public static function changeRole($conn, $id, $newRole) {
        $id   = (int)$id;
        $role = mysqli_real_escape_string($conn, $newRole);
        mysqli_query($conn, "UPDATE utilisateurs SET role = '$role' WHERE id = $id");
    }

    // Delete user - like deleteClient() in your TP
    public static function delete($conn, $id) {
        $id = (int)$id;
        mysqli_query($conn, "DELETE FROM utilisateurs WHERE id = $id");
    }

    // Check/reset the daily NOVA counter. Returns current count.
    public static function checkBotLimit($conn, $id) {
        $id    = (int)$id;
        $today = date('Y-m-d');
        // Reset counter if it's a new day
        mysqli_query($conn, "UPDATE utilisateurs
                             SET bot_messages_used = 0, bot_reset_date = '$today'
                             WHERE id = $id
                             AND (bot_reset_date IS NULL OR bot_reset_date < '$today')");
        $res = mysqli_query($conn, "SELECT bot_messages_used FROM utilisateurs WHERE id = $id");
        $row = mysqli_fetch_assoc($res);
        return (int)$row['bot_messages_used'];
    }

    // Add 1 to the NOVA counter
    public static function addBotCount($conn, $id) {
        $id = (int)$id;
        mysqli_query($conn, "UPDATE utilisateurs SET bot_messages_used = bot_messages_used + 1 WHERE id = $id");
        $res = mysqli_query($conn, "SELECT bot_messages_used FROM utilisateurs WHERE id = $id");
        return (int)mysqli_fetch_assoc($res)['bot_messages_used'];
    }

    // Get initials from name, e.g. "Alice Dupont" -> "AD"
    public static function initials($prenom, $nom) {
        return strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
    }
}


// ============================================================
// CLASS: Conversation (a chat - private or group)
// ============================================================
class Conversation {

    public $id;
    public $type;    // 'private' or 'group'
    public $titre;   // group name (NULL for private)

    public function __construct($type, $titre = null) {
        $this->type  = $type;
        $this->titre = $titre;
    }

    // Save conversation to DB
    public function save($conn) {
        $type  = mysqli_real_escape_string($conn, $this->type);
        $titre = $this->titre ? "'" . mysqli_real_escape_string($conn, $this->titre) . "'" : "NULL";
        mysqli_query($conn, "INSERT INTO conversations (type, titre) VALUES ('$type', $titre)");
        $this->id = mysqli_insert_id($conn);
        return $this->id;
    }

    // Add users to a conversation
    public static function addMembers($conn, $convId, $userIds) {
        $convId = (int)$convId;
        foreach ($userIds as $uid) {
            $uid = (int)$uid;
            mysqli_query($conn, "INSERT IGNORE INTO conversation_user (conversation_id, user_id)
                                 VALUES ($convId, $uid)");
        }
    }

    // Get all conversations for a user, newest first
    public static function getForUser($conn, $userId) {
        $userId = (int)$userId;
        $sql = "SELECT c.*,
                    (SELECT m.type    FROM messages m WHERE m.conversation_id = c.id ORDER BY m.envoye_le DESC LIMIT 1) AS last_type,
                    (SELECT m.contenu FROM messages m WHERE m.conversation_id = c.id ORDER BY m.envoye_le DESC LIMIT 1) AS last_message,
                    (SELECT m.envoye_le FROM messages m WHERE m.conversation_id = c.id ORDER BY m.envoye_le DESC LIMIT 1) AS last_time
                FROM conversations c
                INNER JOIN conversation_user cu ON cu.conversation_id = c.id
                WHERE cu.user_id = $userId
                ORDER BY last_time DESC, c.updated_at DESC";
        $res  = mysqli_query($conn, $sql);
        $data = [];
        while ($row = mysqli_fetch_assoc($res)) $data[] = $row;
        return $data;
    }

    // Get one conversation - returns false if user is NOT a member (security!)
    public static function getForUserById($conn, $convId, $userId) {
        $convId = (int)$convId;
        $userId = (int)$userId;
        $sql = "SELECT c.* FROM conversations c
                INNER JOIN conversation_user cu ON cu.conversation_id = c.id
                WHERE c.id = $convId AND cu.user_id = $userId
                LIMIT 1";
        $res = mysqli_query($conn, $sql);
        return mysqli_fetch_assoc($res);
    }

    // Get the members of a conversation
    public static function getMembers($conn, $convId) {
        $convId = (int)$convId;
        $sql  = "SELECT u.* FROM utilisateurs u
                 INNER JOIN conversation_user cu ON cu.user_id = u.id
                 WHERE cu.conversation_id = $convId
                 ORDER BY u.prenom ASC";
        $res  = mysqli_query($conn, $sql);
        $data = [];
        while ($row = mysqli_fetch_assoc($res)) $data[] = $row;
        return $data;
    }

    // Check if a private conversation already exists between two users
    public static function findPrivate($conn, $uid1, $uid2) {
        $uid1 = (int)$uid1;
        $uid2 = (int)$uid2;
        $sql  = "SELECT c.id FROM conversations c
                 INNER JOIN conversation_user a ON a.conversation_id = c.id AND a.user_id = $uid1
                 INNER JOIN conversation_user b ON b.conversation_id = c.id AND b.user_id = $uid2
                 WHERE c.type = 'private'
                 LIMIT 1";
        $res  = mysqli_query($conn, $sql);
        return mysqli_fetch_assoc($res);
    }

    // Update timestamp so this chat moves to the top of the list
    public static function touch($conn, $convId) {
        $convId = (int)$convId;
        mysqli_query($conn, "UPDATE conversations SET updated_at = NOW() WHERE id = $convId");
    }
}


// ============================================================
// CLASS: Message (one message in a conversation)
// type = 'text', 'gif', or 'media' (image/video)
// ============================================================
class Message {

    public $id;
    public $conversation_id;
    public $user_id;    // NULL = system message
    public $contenu;    // text content or GIF url
    public $type;       // 'text', 'gif', or 'media'
    public $media_path; // path to uploaded file
    public $media_type; // 'image' or 'video'

    public function __construct($convId, $userId, $contenu, $type = 'text', $mediaPath = null, $mediaType = null) {
        $this->conversation_id = $convId;
        $this->user_id         = $userId;
        $this->contenu         = $contenu;
        $this->type            = $type;
        $this->media_path      = $mediaPath;
        $this->media_type      = $mediaType;
    }

    // Save message to DB
    public function save($conn) {
        $convId    = (int)$this->conversation_id;
        $userId    = $this->user_id ? (int)$this->user_id : "NULL";
        $contenu   = mysqli_real_escape_string($conn, $this->contenu);
        $type      = mysqli_real_escape_string($conn, $this->type);
        $mediaPath = $this->media_path ? "'" . mysqli_real_escape_string($conn, $this->media_path) . "'" : "NULL";
        $mediaType = $this->media_type ? "'" . mysqli_real_escape_string($conn, $this->media_type) . "'" : "NULL";

        $sql = "INSERT INTO messages (conversation_id, user_id, contenu, type, media_path, media_type)
                VALUES ($convId, $userId, '$contenu', '$type', $mediaPath, $mediaType)";
        mysqli_query($conn, $sql);
        $this->id = mysqli_insert_id($conn);
        return $this->id;
    }

    // Get all messages in a conversation (oldest first)
    public static function getAll($conn, $convId) {
        $convId = (int)$convId;
        $sql    = "SELECT m.*, u.prenom, u.nom
                   FROM messages m
                   LEFT JOIN utilisateurs u ON u.id = m.user_id
                   WHERE m.conversation_id = $convId
                   ORDER BY m.envoye_le ASC";
        $res  = mysqli_query($conn, $sql);
        $data = [];
        while ($row = mysqli_fetch_assoc($res)) $data[] = $row;
        return $data;
    }

    // Get only NEW messages after a timestamp - used for 2-second polling
    public static function getAfter($conn, $convId, $after) {
        $convId = (int)$convId;
        $after  = mysqli_real_escape_string($conn, $after);
        $sql    = "SELECT m.*, u.prenom, u.nom
                   FROM messages m
                   LEFT JOIN utilisateurs u ON u.id = m.user_id
                   WHERE m.conversation_id = $convId AND m.envoye_le > '$after'
                   ORDER BY m.envoye_le ASC";
        $res  = mysqli_query($conn, $sql);
        $data = [];
        while ($row = mysqli_fetch_assoc($res)) $data[] = $row;
        return $data;
    }

    // Count total messages (for admin stats)
    public static function countAll($conn) {
        $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM messages");
        return (int)mysqli_fetch_assoc($res)['total'];
    }

    // Build the full URL to an uploaded file
    public static function mediaUrl($path) {
        if (!$path) return null;
        return APP_URL . '/' . $path;
    }
}


// ============================================================
// CLASS: DemandeAmi (a friend request)
// status = 'pending' (waiting) or 'accepted' (friends)
// ============================================================
class DemandeAmi {

    public $id;
    public $sender_id;    // who sent it
    public $receiver_id;  // who received it
    public $status;

    public function __construct($senderId, $receiverId) {
        $this->sender_id   = $senderId;
        $this->receiver_id = $receiverId;
        $this->status      = 'pending';
    }

    // Save the friend request
    public function save($conn) {
        $s = (int)$this->sender_id;
        $r = (int)$this->receiver_id;
        mysqli_query($conn, "INSERT INTO friend_requests (sender_id, receiver_id, status)
                             VALUES ($s, $r, 'pending')");
        $this->id = mysqli_insert_id($conn);
        return $this->id;
    }

    // Check if any friendship or request already exists (checks BOTH directions)
    public static function alreadyExists($conn, $uid1, $uid2) {
        $a = (int)$uid1;
        $b = (int)$uid2;
        $sql = "SELECT * FROM friend_requests
                WHERE (sender_id = $a AND receiver_id = $b)
                   OR (sender_id = $b AND receiver_id = $a)
                LIMIT 1";
        $res = mysqli_query($conn, $sql);
        return mysqli_fetch_assoc($res);
    }

    // Get a request by id (also fetches sender name)
    public static function findById($conn, $id) {
        $id  = (int)$id;
        $sql = "SELECT fr.*, u.prenom, u.nom
                FROM friend_requests fr
                INNER JOIN utilisateurs u ON u.id = fr.sender_id
                WHERE fr.id = $id LIMIT 1";
        $res = mysqli_query($conn, $sql);
        return mysqli_fetch_assoc($res);
    }

    // Accept a request - only the receiver can do this
    public static function accept($conn, $requestId, $receiverId) {
        $reqId = (int)$requestId;
        $recvId = (int)$receiverId;
        mysqli_query($conn, "UPDATE friend_requests SET status = 'accepted'
                             WHERE id = $reqId AND receiver_id = $recvId AND status = 'pending'");
        return mysqli_affected_rows($conn) > 0;
    }

    // Decline/delete a request - only the receiver can do this
    public static function decline($conn, $requestId, $receiverId) {
        $reqId  = (int)$requestId;
        $recvId = (int)$receiverId;
        mysqli_query($conn, "DELETE FROM friend_requests WHERE id = $reqId AND receiver_id = $recvId");
    }

    // Remove a friendship completely (works in both directions)
    public static function unfriend($conn, $uid1, $uid2) {
        $a = (int)$uid1;
        $b = (int)$uid2;
        mysqli_query($conn, "DELETE FROM friend_requests WHERE status = 'accepted'
                             AND ((sender_id = $a AND receiver_id = $b)
                               OR (sender_id = $b AND receiver_id = $a))");
    }

    // Get all pending requests that were sent TO this user
    public static function getPending($conn, $userId) {
        $userId = (int)$userId;
        $sql    = "SELECT fr.*, u.prenom, u.nom, u.email
                   FROM friend_requests fr
                   INNER JOIN utilisateurs u ON u.id = fr.sender_id
                   WHERE fr.receiver_id = $userId AND fr.status = 'pending'
                   ORDER BY fr.created_at DESC";
        $res  = mysqli_query($conn, $sql);
        $data = [];
        while ($row = mysqli_fetch_assoc($res)) $data[] = $row;
        return $data;
    }

    // Get the ids of users this person already sent a request to
    public static function getSentIds($conn, $userId) {
        $userId = (int)$userId;
        $sql    = "SELECT receiver_id FROM friend_requests
                   WHERE sender_id = $userId AND status = 'pending'";
        $res  = mysqli_query($conn, $sql);
        $data = [];
        while ($row = mysqli_fetch_assoc($res)) $data[] = (int)$row['receiver_id'];
        return $data;
    }

    // Get the ids of all accepted friends for a user
    public static function getFriendIds($conn, $userId) {
        $userId = (int)$userId;
        $sql    = "SELECT CASE WHEN sender_id = $userId THEN receiver_id ELSE sender_id END AS friend_id
                   FROM friend_requests
                   WHERE (sender_id = $userId OR receiver_id = $userId) AND status = 'accepted'";
        $res  = mysqli_query($conn, $sql);
        $data = [];
        while ($row = mysqli_fetch_assoc($res)) $data[] = (int)$row['friend_id'];
        return $data;
    }
}


// ============================================================
// CLASS: NovaHistory (saves NOVA AI chat in the database)
// History survives when you close the browser
// ============================================================
class NovaHistory {

    // Add one message (role = 'user' or 'assistant')
    public static function add($conn, $userId, $role, $content) {
        $userId  = (int)$userId;
        $role    = mysqli_real_escape_string($conn, $role);
        $content = mysqli_real_escape_string($conn, $content);
        mysqli_query($conn, "INSERT INTO nova_history (user_id, role, content)
                             VALUES ($userId, '$role', '$content')");
    }

    // Get the last $limit messages for a user, oldest first
    public static function getHistory($conn, $userId, $limit = 20) {
        $userId = (int)$userId;
        $limit  = (int)$limit;
        $sql    = "SELECT role, content FROM nova_history
                   WHERE user_id = $userId ORDER BY id DESC LIMIT $limit";
        $res  = mysqli_query($conn, $sql);
        $data = [];
        while ($row = mysqli_fetch_assoc($res)) $data[] = $row;
        return array_reverse($data); // oldest first
    }

    // Delete all history for a user (clear button)
    public static function clear($conn, $userId) {
        $userId = (int)$userId;
        mysqli_query($conn, "DELETE FROM nova_history WHERE user_id = $userId");
    }
}
