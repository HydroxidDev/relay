<?php
// ============================================================
//  RELAY — classes.php
//  Toutes les classes PHP de l'application.
//
//  STYLE OOP :
//  Ces classes suivent exactement le même style que votre fichier
//  de référence (Downloads/php oop/) :
//    - Propriétés publiques déclarées en haut de la classe
//    - __construct() initialise les propriétés avec $this->prop = $param
//    - Méthodes statiques pour les opérations de base de données
//    - Méthodes d'instance pour les opérations sur un objet spécifique
//    - Pas de magie inutile — on voit exactement ce qui se passe
//
//  Classes dans ce fichier :
//    1. Utilisateur  — représente un compte utilisateur
//    2. Conversation — représente une conversation (privée ou groupe)
//    3. Message      — représente un message envoyé
//    4. FriendRequest — représente une demande d'amitié
// ============================================================


// ------------------------------------------------------------
//  CLASSE : Utilisateur
//  Représente un utilisateur de RELAY.
//  Inspiré de la classe Client de votre cours (client.php) :
//    → propriétés publiques, __construct, méthodes statiques de BD
// ------------------------------------------------------------
class Utilisateur
{
    // --- Propriétés (les colonnes de la table utilisateurs) ---
    public $id;
    public $nom;
    public $prenom;
    public $email;
    public $password;         // Hash bcrypt — jamais le mot de passe en clair
    public $role;             // 'user' ou 'admin'
    public $avatar;           // Chemin vers la photo de profil (peut être NULL)
    public $bot_messages_used; // Nombre de messages NOVA utilisés
    public $created_at;

    // Limite de messages NOVA par compte
    public static $botLimit = 10;

    // --- Constructeur ---
    // Crée un nouvel objet Utilisateur avec les valeurs fournies.
    // Le mot de passe est hashé ici avec password_hash().
    public function __construct($prenom, $nom, $email, $password)
    {
        $this->prenom   = $prenom;
        $this->nom      = $nom;
        $this->email    = $email;
        $this->password = password_hash($password, PASSWORD_DEFAULT); // Même approche que client.php
        $this->role     = 'user';
        $this->bot_messages_used = 0;
    }

    // --- Méthode : insérer l'utilisateur dans la base de données ---
    // Retourne l'ID inséré, ou false si l'email existe déjà.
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

    // --- Méthode statique : trouver un utilisateur par email ---
    // Utilisé lors de la connexion pour vérifier les identifiants.
    public static function findByEmail($pdo, $email)
    {
        $sql  = "SELECT * FROM utilisateurs WHERE email = :email LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':email' => $email]);
        return $stmt->fetch(); // Retourne un tableau associatif, ou false
    }

    // --- Méthode statique : trouver un utilisateur par son ID ---
    public static function findById($pdo, $id)
    {
        $sql  = "SELECT * FROM utilisateurs WHERE id = :id LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    // --- Méthode statique : obtenir tous les utilisateurs sauf un ---
    // Utilisé pour la liste des utilisateurs (amis, créer conversation…)
    public static function selectAllExcept($pdo, $excludeId)
    {
        $sql  = "SELECT * FROM utilisateurs WHERE id != :id ORDER BY prenom ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $excludeId]);
        return $stmt->fetchAll();
    }

    // --- Méthode statique : obtenir tous les utilisateurs (admin) ---
    public static function selectAll($pdo)
    {
        $sql  = "SELECT * FROM utilisateurs ORDER BY created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // --- Méthode statique : mettre à jour le mot de passe ---
    public static function updatePassword($pdo, $id, $newPassword)
    {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $sql  = "UPDATE utilisateurs SET password = :password WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':password' => $hash, ':id' => $id]);
    }

    // --- Méthode statique : changer le rôle d'un utilisateur ---
    public static function updateRole($pdo, $id, $newRole)
    {
        $sql  = "UPDATE utilisateurs SET role = :role WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':role' => $newRole, ':id' => $id]);
    }

    // --- Méthode statique : supprimer un utilisateur ---
    public static function deleteById($pdo, $id)
    {
        $sql  = "DELETE FROM utilisateurs WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
    }

    // --- Méthode statique : incrémenter le compteur NOVA ---
    public static function incrementBotUsage($pdo, $id)
    {
        $sql  = "UPDATE utilisateurs SET bot_messages_used = bot_messages_used + 1 WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
    }

    // --- Méthode utilitaire : obtenir les initiales ---
    // Exemple : "Alice Dupont" → "AD"
    public static function getInitials($prenom, $nom)
    {
        return strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
    }

    // --- Méthode utilitaire : obtenir le nom complet ---
    public static function getFullName($prenom, $nom)
    {
        return $prenom . ' ' . $nom;
    }
}


// ------------------------------------------------------------
//  CLASSE : Conversation
//  Représente une conversation privée ou de groupe.
// ------------------------------------------------------------
class Conversation
{
    // --- Propriétés ---
    public $id;
    public $type;    // 'private' ou 'group'
    public $titre;   // Nom du groupe (NULL si conversation privée)
    public $created_at;
    public $updated_at;

    // --- Constructeur ---
    public function __construct($type, $titre = null)
    {
        $this->type  = $type;
        $this->titre = $titre;
    }

    // --- Créer une nouvelle conversation et retourner son ID ---
    public function insertConversation($pdo)
    {
        $sql  = "INSERT INTO conversations (type, titre) VALUES (:type, :titre)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':type' => $this->type, ':titre' => $this->titre]);
        $this->id = $pdo->lastInsertId();
        return $this->id;
    }

    // --- Ajouter un ou plusieurs membres à une conversation ---
    // $userIds est un tableau d'entiers (IDs des utilisateurs)
    public static function addMembers($pdo, $conversationId, $userIds)
    {
        $sql  = "INSERT IGNORE INTO conversation_user (conversation_id, user_id) VALUES (:conv_id, :user_id)";
        $stmt = $pdo->prepare($sql);
        foreach ($userIds as $userId) {
            $stmt->execute([':conv_id' => $conversationId, ':user_id' => $userId]);
        }
    }

    // --- Obtenir toutes les conversations d'un utilisateur ---
    // Retourne les conversations triées par date de dernier message (récent en premier)
    public static function selectForUser($pdo, $userId)
    {
        $sql = "SELECT c.*, 
                    (SELECT m.type FROM messages m 
                     WHERE m.conversation_id = c.id 
                     ORDER BY m.envoye_le DESC LIMIT 1) AS last_type,
                    (SELECT m.contenu FROM messages m 
                     WHERE m.conversation_id = c.id 
                     ORDER BY m.envoye_le DESC LIMIT 1) AS last_message,
                    (SELECT m.envoye_le FROM messages m 
                     WHERE m.conversation_id = c.id 
                     ORDER BY m.envoye_le DESC LIMIT 1) AS last_message_time
                FROM conversations c
                INNER JOIN conversation_user cu ON cu.conversation_id = c.id
                WHERE cu.user_id = :user_id
                ORDER BY last_message_time DESC, c.updated_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    // --- Obtenir une conversation par ID (avec vérification d'appartenance) ---
    // Retourne false si l'utilisateur n'est pas membre → sécurité importante
    public static function findForUser($pdo, $conversationId, $userId)
    {
        $sql  = "SELECT c.* FROM conversations c
                 INNER JOIN conversation_user cu ON cu.conversation_id = c.id
                 WHERE c.id = :conv_id AND cu.user_id = :user_id
                 LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':conv_id' => $conversationId, ':user_id' => $userId]);
        return $stmt->fetch();
    }

    // --- Obtenir les membres d'une conversation ---
    public static function getMembers($pdo, $conversationId)
    {
        $sql  = "SELECT u.* FROM utilisateurs u
                 INNER JOIN conversation_user cu ON cu.user_id = u.id
                 WHERE cu.conversation_id = :conv_id
                 ORDER BY u.prenom ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':conv_id' => $conversationId]);
        return $stmt->fetchAll();
    }

    // --- Vérifier si une conversation privée existe déjà entre deux utilisateurs ---
    public static function findPrivate($pdo, $userId1, $userId2)
    {
        $sql  = "SELECT c.id FROM conversations c
                 INNER JOIN conversation_user cu1 ON cu1.conversation_id = c.id AND cu1.user_id = :uid1
                 INNER JOIN conversation_user cu2 ON cu2.conversation_id = c.id AND cu2.user_id = :uid2
                 WHERE c.type = 'private'
                 LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':uid1' => $userId1, ':uid2' => $userId2]);
        return $stmt->fetch();
    }

    // --- Mettre à jour la date updated_at (fait remonter la conversation) ---
    public static function touch($pdo, $conversationId)
    {
        $sql  = "UPDATE conversations SET updated_at = NOW() WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $conversationId]);
    }
}


// ------------------------------------------------------------
//  CLASSE : Message
//  Représente un message dans une conversation.
// ------------------------------------------------------------
class Message
{
    // --- Propriétés ---
    public $id;
    public $conversation_id;
    public $user_id;        // NULL pour les messages bot
    public $contenu;        // Texte du message OU URL du GIF
    public $type;           // 'text', 'gif', ou 'media'
    public $media_path;     // Chemin relatif du fichier uploadé (ex: uploads/abc.jpg)
    public $media_type;     // 'image' ou 'video' (NULL si pas de média)
    public $envoye_le;      // Date et heure d'envoi

    // --- Constructeur ---
    public function __construct($conversationId, $userId, $contenu, $type = 'text', $mediaPath = null, $mediaType = null)
    {
        $this->conversation_id = $conversationId;
        $this->user_id         = $userId;
        $this->contenu         = $contenu;
        $this->type            = $type;
        $this->media_path      = $mediaPath;
        $this->media_type      = $mediaType;
    }

    // --- Enregistrer le message dans la base de données ---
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

    // --- Obtenir tous les messages d'une conversation ---
    public static function selectForConversation($pdo, $conversationId)
    {
        $sql  = "SELECT m.*, u.prenom, u.nom
                 FROM messages m
                 LEFT JOIN utilisateurs u ON u.id = m.user_id
                 WHERE m.conversation_id = :conv_id
                 ORDER BY m.envoye_le ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':conv_id' => $conversationId]);
        return $stmt->fetchAll();
    }

    // --- Obtenir les messages après une date (pour le polling) ---
    public static function selectAfter($pdo, $conversationId, $afterDatetime)
    {
        $sql  = "SELECT m.*, u.prenom, u.nom
                 FROM messages m
                 LEFT JOIN utilisateurs u ON u.id = m.user_id
                 WHERE m.conversation_id = :conv_id
                   AND m.envoye_le > :after
                 ORDER BY m.envoye_le ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':conv_id' => $conversationId, ':after' => $afterDatetime]);
        return $stmt->fetchAll();
    }

    // --- Compter le total des messages (pour l'admin) ---
    public static function countAll($pdo)
    {
        $stmt = $pdo->query("SELECT COUNT(*) FROM messages");
        return $stmt->fetchColumn();
    }

    // --- Construire l'URL publique d'un fichier uploadé ---
    public static function getMediaUrl($mediaPath)
    {
        if (!$mediaPath) return null;
        return APP_URL . '/' . $mediaPath;
    }
}


// ------------------------------------------------------------
//  CLASSE : FriendRequest
//  Représente une demande d'amitié entre deux utilisateurs.
// ------------------------------------------------------------
class FriendRequest
{
    // --- Propriétés ---
    public $id;
    public $sender_id;
    public $receiver_id;
    public $status;      // 'pending' ou 'accepted'

    // --- Constructeur ---
    public function __construct($senderId, $receiverId)
    {
        $this->sender_id   = $senderId;
        $this->receiver_id = $receiverId;
        $this->status      = 'pending';
    }

    // --- Envoyer une demande d'amitié ---
    public function insertRequest($pdo)
    {
        $sql  = "INSERT INTO friend_requests (sender_id, receiver_id, status)
                 VALUES (:sender_id, :receiver_id, 'pending')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':sender_id' => $this->sender_id, ':receiver_id' => $this->receiver_id]);
        $this->id = $pdo->lastInsertId();
        return $this->id;
    }

    // --- Vérifier si une relation existe déjà (dans les deux sens) ---
    // NB : chaque paramètre nommé est unique (PDO natif interdit de répéter un même nom)
    public static function exists($pdo, $userId1, $userId2)
    {
        $sql  = "SELECT * FROM friend_requests
                 WHERE (sender_id = :a1 AND receiver_id = :b1)
                    OR (sender_id = :b2 AND receiver_id = :a2)
                 LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':a1' => $userId1, ':b1' => $userId2,
            ':b2' => $userId2, ':a2' => $userId1,
        ]);
        return $stmt->fetch();
    }

    // --- Accepter une demande (par son ID, pour le receiver seulement) ---
    public static function accept($pdo, $requestId, $receiverId)
    {
        $sql  = "UPDATE friend_requests
                 SET status = 'accepted'
                 WHERE id = :id AND receiver_id = :receiver_id AND status = 'pending'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $requestId, ':receiver_id' => $receiverId]);
        return $stmt->rowCount() > 0;
    }

    // --- Refuser / supprimer une demande ---
    public static function deleteById($pdo, $requestId, $receiverId)
    {
        $sql  = "DELETE FROM friend_requests
                 WHERE id = :id AND receiver_id = :receiver_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $requestId, ':receiver_id' => $receiverId]);
    }

    // --- Supprimer une amitié (retirer ami) ---
    // NB : paramètres nommés uniques (PDO natif)
    public static function removeFriendship($pdo, $userId1, $userId2)
    {
        $sql  = "DELETE FROM friend_requests
                 WHERE status = 'accepted'
                   AND ((sender_id = :a1 AND receiver_id = :b1)
                     OR (sender_id = :b2 AND receiver_id = :a2))";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':a1' => $userId1, ':b1' => $userId2,
            ':b2' => $userId2, ':a2' => $userId1,
        ]);
    }

    // --- Obtenir une demande par son ID (avec le nom de l'expéditeur) ---
    // Utilisé pour afficher un message précis après acceptation.
    public static function selectById($pdo, $requestId)
    {
        $sql  = "SELECT fr.*, u.prenom, u.nom
                 FROM friend_requests fr
                 INNER JOIN utilisateurs u ON u.id = fr.sender_id
                 WHERE fr.id = :id
                 LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $requestId]);
        return $stmt->fetch();
    }

    // --- Obtenir les demandes en attente reçues par un utilisateur ---
    public static function getPendingReceived($pdo, $userId)
    {
        $sql  = "SELECT fr.*, u.prenom, u.nom, u.email
                 FROM friend_requests fr
                 INNER JOIN utilisateurs u ON u.id = fr.sender_id
                 WHERE fr.receiver_id = :user_id AND fr.status = 'pending'
                 ORDER BY fr.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    // --- Obtenir les IDs des demandes envoyées et en attente ---
    public static function getSentPendingIds($pdo, $userId)
    {
        $sql  = "SELECT receiver_id FROM friend_requests
                 WHERE sender_id = :user_id AND status = 'pending'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return array_column($stmt->fetchAll(), 'receiver_id');
    }

    // --- Obtenir les IDs de tous les amis acceptés ---
    // NB : trois paramètres nommés distincts (PDO natif interdit les répétitions)
    public static function getFriendIds($pdo, $userId)
    {
        $sql  = "SELECT 
                    CASE WHEN sender_id = :u1 THEN receiver_id ELSE sender_id END AS friend_id
                 FROM friend_requests
                 WHERE (sender_id = :u2 OR receiver_id = :u3)
                   AND status = 'accepted'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':u1' => $userId, ':u2' => $userId, ':u3' => $userId,
        ]);
        return array_column($stmt->fetchAll(), 'friend_id');
    }
}
