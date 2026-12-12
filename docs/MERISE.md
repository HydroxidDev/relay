# RELAY — Conception MERISE 2

Ce document présente la conception complète du projet RELAY selon la méthode MERISE 2.  
Chaque modèle est expliqué, puis les diagrammes sont décrits avec leurs entités et relations.

---

## Qu'est-ce que MERISE ?

MERISE est une méthode française de conception de systèmes d'information.  
Elle sépare les **données** (ce que le système mémorise) des **traitements** (ce que le système fait).  
Elle procède par niveaux d'abstraction, du plus conceptuel au plus physique.

---

## 1. Dictionnaire de données

Le dictionnaire de données liste toutes les informations mémorisées par RELAY, leur type, leur taille et leur signification.

| Mnémonique | Désignation | Type | Taille | Contrainte |
|---|---|---|---|---|
| id_utilisateur | Identifiant unique de l'utilisateur | Entier | Auto | PK, NOT NULL |
| nom | Nom de famille | Texte | 100 | NOT NULL |
| prenom | Prénom | Texte | 100 | NOT NULL |
| email | Adresse email | Texte | 255 | UNIQUE, NOT NULL |
| password | Mot de passe haché (bcrypt) | Texte | 255 | NOT NULL |
| role | Niveau d'accès | Enum | — | 'user' ou 'admin' |
| avatar | Chemin vers la photo de profil | Texte | 255 | Nullable |
| bot_messages_used | Nombre de messages NOVA utilisés | Entier | — | DEFAULT 0 |
| date_inscription | Date de création du compte | DateTime | — | DEFAULT NOW() |
| id_conversation | Identifiant unique de la conversation | Entier | Auto | PK, NOT NULL |
| type_conversation | Type de conversation | Enum | — | 'private' ou 'group' |
| titre | Nom du groupe | Texte | 150 | Nullable (NULL si privé) |
| date_creation_conv | Date de création | DateTime | — | DEFAULT NOW() |
| date_modification | Date du dernier message | DateTime | — | DEFAULT NOW() |
| id_message | Identifiant unique du message | Entier | Auto | PK, NOT NULL |
| contenu | Texte du message ou URL GIF | Texte long | — | NOT NULL |
| type_message | Nature du message | Enum | — | 'text', 'gif', 'media' |
| media_path | Chemin du fichier uploadé | Texte | 500 | Nullable |
| media_type | Type du fichier media | Enum | — | 'image' ou 'video' |
| date_envoi | Date et heure d'envoi | DateTime | — | DEFAULT NOW() |
| rejoint_le | Date d'entrée dans la conversation | DateTime | — | DEFAULT NOW() |
| id_demande | Identifiant unique de la demande | Entier | Auto | PK, NOT NULL |
| statut_demande | État de la demande d'amitié | Enum | — | 'pending' ou 'accepted' |
| date_demande | Date de la demande | DateTime | — | DEFAULT NOW() |

---

## 2. Règles de gestion

Les règles de gestion définissent les contraintes métier de RELAY.

**Utilisateurs**
- RG01 : Un utilisateur s'identifie par son email (unique dans le système).
- RG02 : Le mot de passe est toujours stocké haché avec bcrypt. Jamais en clair.
- RG03 : Un utilisateur a un rôle parmi : `user` (normal) ou `admin` (administrateur).
- RG04 : Un utilisateur peut utiliser NOVA au maximum 10 fois (compteur `bot_messages_used`).
- RG05 : Un administrateur peut changer le rôle d'autres utilisateurs, mais pas le sien.
- RG06 : Un administrateur peut supprimer des utilisateurs, mais pas son propre compte.

**Conversations**
- RG07 : Une conversation est soit privée (exactement 2 membres) soit de groupe (2+ membres).
- RG08 : Une conversation privée entre deux utilisateurs ne peut exister qu'une seule fois.
- RG09 : Un utilisateur ne peut pas créer de conversation privée avec lui-même.
- RG10 : Un utilisateur ne peut lire ou envoyer des messages que dans ses propres conversations.
- RG11 : Le titre est obligatoire pour les groupes, absent (NULL) pour les conversations privées.

**Messages**
- RG12 : Un message appartient à exactement une conversation.
- RG13 : Un message texte ne peut pas dépasser 5 000 caractères.
- RG14 : Un fichier uploadé ne peut pas dépasser 20 Mo.
- RG15 : Les extensions autorisées pour les médias : jpg, jpeg, png, gif, webp, mp4, mov, webm.
- RG16 : Le type MIME réel du fichier est vérifié côté serveur (pas seulement l'extension).
- RG17 : Un message de type `gif` contient une URL GIPHY dans le champ `contenu`.
- RG18 : Un message de type `media` contient le chemin relatif du fichier dans `media_path`.

**Amis**
- RG19 : Un utilisateur ne peut pas s'envoyer une demande d'amitié à lui-même.
- RG20 : Il ne peut exister qu'une seule demande entre deux utilisateurs (dans n'importe quel sens).
- RG21 : Refuser une demande la supprime définitivement de la table.
- RG22 : Une demande acceptée a le statut `accepted`. Retirer un ami supprime la ligne.

---

## 3. MCD — Modèle Conceptuel des Données

Le MCD représente les entités du domaine et leurs associations, indépendamment de toute technologie.

```
┌─────────────────────────────────────┐
│           UTILISATEUR               │
├─────────────────────────────────────┤
│ # id_utilisateur                    │
│   nom                               │
│   prenom                            │
│   email                             │
│   password                          │
│   role                              │
│   avatar                            │
│   bot_messages_used                 │
│   date_inscription                  │
└──────────────┬──────────────────────┘
               │
      ┌────────┴────────┐
      │                 │
      │  PARTICIPE_A    │            ┌────────────────────────────┐
      │  (rejoint_le)   │            │        CONVERSATION        │
      │                 ├────────────┤────────────────────────────┤
      │  1,n ───── 1,n  │            │ # id_conversation          │
      └─────────────────┘            │   type_conversation        │
                                     │   titre                    │
      ┌──────────────────┐           │   date_creation_conv       │
      │   DEMANDE_AMI    │           │   date_modification        │
      ├──────────────────┤           └──────────┬─────────────────┘
      │ # id_demande     │                      │
      │   statut_demande │                      │ CONTIENT (1,n)
      │   date_demande   │                      │
      │                  │           ┌──────────┴─────────────────┐
      │  sender  receiver│           │          MESSAGE            │
      │  1,n ─── 0,n     │           ├────────────────────────────┤
      └──────────────────┘           │ # id_message               │
                                     │   contenu                  │
       (UTILISATEUR envoie            │   type_message             │
        et reçoit des demandes)       │   media_path               │
                                     │   media_type               │
                                     │   date_envoi               │
                                     └──────────┬─────────────────┘
                                                │
                                                │ ECRIT_PAR (0,1)
                                                │
                                     ┌──────────┴─────────────────┐
                                     │        UTILISATEUR         │
                                     │      (référence ci-dessus) │
                                     └────────────────────────────┘
```

**Entités et cardinalités :**

| Association | Description | Cardinalités |
|---|---|---|
| PARTICIPE_A | Un utilisateur participe à des conversations | UTILISATEUR (1,n) ←→ (1,n) CONVERSATION |
| CONTIENT | Une conversation contient des messages | CONVERSATION (1,n) ← MESSAGE |
| ECRIT_PAR | Un message est écrit par un utilisateur (nullable) | MESSAGE (0,1) → UTILISATEUR |
| DEMANDE_AMI | Un utilisateur envoie et reçoit des demandes | UTILISATEUR ←→ DEMANDE_AMI ←→ UTILISATEUR |

---

## 4. MLD — Modèle Logique des Données

Le MLD traduit le MCD en tables relationnelles. Les associations N:N deviennent des tables pivot.

```
UTILISATEUR (id, nom, prenom, email*, password, role, avatar, bot_messages_used, created_at)
   * email est UNIQUE

CONVERSATION (id, type, titre, created_at, updated_at)

CONVERSATION_USER (id, #conversation_id, #user_id, rejoint_le)
   → Table pivot de l'association PARTICIPE_A (N:N entre UTILISATEUR et CONVERSATION)
   → Contrainte UNIQUE sur (conversation_id, user_id)

MESSAGE (id, contenu, type, media_path, media_type, envoye_le, #conversation_id, #user_id)
   → user_id est nullable (peut être NULL pour les messages système)
   → ON DELETE CASCADE pour conversation_id (si conversation supprimée → messages supprimés)
   → ON DELETE SET NULL pour user_id (si utilisateur supprimé → message conservé sans auteur)

FRIEND_REQUEST (id, #sender_id, #receiver_id, status, created_at, updated_at)
   → Contrainte UNIQUE sur (sender_id, receiver_id)
   → ON DELETE CASCADE sur sender_id et receiver_id
```

**Clés étrangères :**
- `conversation_user.conversation_id` → `conversations.id`
- `conversation_user.user_id` → `utilisateurs.id`
- `messages.conversation_id` → `conversations.id`
- `messages.user_id` → `utilisateurs.id`
- `friend_requests.sender_id` → `utilisateurs.id`
- `friend_requests.receiver_id` → `utilisateurs.id`

---

## 5. MPD — Modèle Physique des Données

Le MPD est l'implémentation SQL exacte. Voici les déclarations principales :

```sql
CREATE TABLE utilisateurs (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom                VARCHAR(100)  NOT NULL,
    prenom             VARCHAR(100)  NOT NULL,
    email              VARCHAR(255)  NOT NULL UNIQUE,
    password           VARCHAR(255)  NOT NULL,
    role               ENUM('user','admin') NOT NULL DEFAULT 'user',
    avatar             VARCHAR(255)  NULL,
    bot_messages_used  INT UNSIGNED  NOT NULL DEFAULT 0,
    created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE conversations (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type       ENUM('private','group') NOT NULL DEFAULT 'private',
    titre      VARCHAR(150) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE conversation_user (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED NOT NULL,
    user_id         INT UNSIGNED NOT NULL,
    rejoint_le      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_conv_user (conversation_id, user_id),
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)         REFERENCES utilisateurs(id)  ON DELETE CASCADE
);

CREATE TABLE messages (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED  NOT NULL,
    user_id         INT UNSIGNED  NULL,
    contenu         TEXT          NOT NULL,
    type            ENUM('text','gif','media') NOT NULL DEFAULT 'text',
    media_path      VARCHAR(500)  NULL,
    media_type      ENUM('image','video') NULL,
    envoye_le       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)         REFERENCES utilisateurs(id)  ON DELETE SET NULL,
    INDEX idx_conv_time (conversation_id, envoye_le)
);

CREATE TABLE friend_requests (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT UNSIGNED NOT NULL,
    receiver_id INT UNSIGNED NOT NULL,
    status      ENUM('pending','accepted') NOT NULL DEFAULT 'pending',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_friend_pair (sender_id, receiver_id),
    FOREIGN KEY (sender_id)   REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);
```

**Index de performance :**
- `INDEX idx_conv_time (conversation_id, envoye_le)` sur `messages` : optimise le polling (requête `WHERE conversation_id = X AND envoye_le > Y`)

---

## 6. MCT — Modèle Conceptuel des Traitements

Le MCT décrit **ce que** le système fait sans préciser **qui** le fait ni **quand** exactement.

### Traitement 1 : S'inscrire

```
Événement déclencheur : L'utilisateur soumet le formulaire d'inscription

OPÉRATION : CRÉER COMPTE
  - Vérifier que l'email n'existe pas déjà
  - Hacher le mot de passe
  - Enregistrer l'utilisateur
  - Ouvrir la session

Résultat A : Compte créé → Connexion automatique
Résultat B : Email déjà utilisé → Message d'erreur
```

### Traitement 2 : S'authentifier

```
Événement déclencheur : L'utilisateur soumet le formulaire de connexion

OPÉRATION : VÉRIFIER IDENTITÉ
  - Chercher l'utilisateur par email
  - Comparer le mot de passe avec le hash (password_verify)
  - Ouvrir la session si correct

Résultat A : Identifiants corrects → Accès à l'application
Résultat B : Identifiants incorrects → Message d'erreur générique
```

### Traitement 3 : Envoyer un message

```
Événement déclencheur : L'utilisateur soumet le formulaire de message

OPÉRATION : VALIDER ET ENREGISTRER MESSAGE
  - Vérifier l'appartenance à la conversation (autorisation)
  - Selon le type :
      * Texte → valider longueur → enregistrer
      * GIF   → valider URL → enregistrer
      * Média → valider fichier (taille, MIME) → déplacer → enregistrer
  - Mettre à jour la date de conversation

Résultat A : Message valide → Enregistré, page rafraîchie
Résultat B : Non membre → Redirection (accès refusé)
Résultat C : Données invalides → Message d'erreur
```

### Traitement 4 : Consulter les nouveaux messages (polling)

```
Événement déclencheur : Minuterie JavaScript (toutes les 2 secondes)

OPÉRATION : RÉCUPÉRER NOUVEAUX MESSAGES
  - Vérifier l'authentification
  - Vérifier l'appartenance à la conversation
  - Sélectionner les messages après le dernier timestamp connu
  - Formater en JSON

Résultat A : Nouveaux messages → JSON retourné → Affichage dans la page
Résultat B : Aucun nouveau message → JSON vide []
Résultat C : Non authentifié → HTTP 401
```

### Traitement 5 : Gérer les amis

```
Événement déclencheur : Action d'un utilisateur (bouton Envoyer/Accepter/Refuser/Retirer)

OPÉRATION : TRAITER DEMANDE D'AMITIÉ
  Selon l'action :
  ENVOYER   → Vérifier pas déjà ami → Créer demande 'pending'
  ACCEPTER  → Vérifier que c'est bien le destinataire → status='accepted'
  REFUSER   → Vérifier que c'est bien le destinataire → Supprimer la ligne
  RETIRER   → Supprimer la relation 'accepted' dans les deux sens

Résultat : Flash message → Redirection
```

### Traitement 6 : Consulter NOVA

```
Événement déclencheur : L'utilisateur envoie un message à NOVA (AJAX)

OPÉRATION : GÉNÉRER RÉPONSE IA
  - Vérifier l'authentification et la limite de messages
  - Récupérer l'historique de session
  - Appeler l'API OpenRouter avec le contexte
  - Incrémenter le compteur de messages
  - Sauvegarder la réponse dans l'historique
  - Retourner JSON avec la réponse

Résultat A : Réponse obtenue → Affichage dans l'interface
Résultat B : Limite atteinte → Message d'erreur
Résultat C : API indisponible → Message d'erreur
```

---

## 7. MOT — Modèle Organisationnel des Traitements

Le MOT précise **qui** fait chaque opération et **quand**, en distinguant les acteurs (utilisateur, système, API externe).

### Processus : Connexion et navigation

| Acteur | Déclencheur | Opération | Support |
|---|---|---|---|
| Utilisateur | Ouvre le navigateur | Saisit l'URL | Navigateur |
| Système (PHP) | Requête GET `/` | Vérifie la session, redirige | index.php |
| Utilisateur | Voit la page de connexion | Saisit email + mot de passe | login.php (HTML) |
| Système (PHP) | POST `/login.php` | Vérifie identifiants, ouvre session | login.php (PHP) |
| Système (PHP) | Session ouverte | Redirige vers chat.php | Serveur |
| Utilisateur | Voit ses conversations | Consulte la liste | chat.php |

### Processus : Envoi et réception de messages

| Acteur | Déclencheur | Opération | Support |
|---|---|---|---|
| Utilisateur | Tape un message + Entrée | Soumet le formulaire | conversation.php |
| Système (PHP) | POST `/send_message.php` | Valide, enregistre en BD | send_message.php |
| Système (PHP) | Message enregistré | Redirige vers conversation | Serveur |
| JavaScript | Minuterie 2s | Appelle poll_messages.php | app.js |
| Système (PHP) | GET `/poll_messages.php` | Retourne nouveaux messages JSON | poll_messages.php |
| JavaScript | Reçoit JSON | Construit et insère les bulles HTML | app.js |
| Utilisateur | Voit les nouveaux messages | Lit la conversation | Navigateur |

### Processus : Interaction avec NOVA

| Acteur | Déclencheur | Opération | Support |
|---|---|---|---|
| Utilisateur | Tape un message NOVA | Clique Envoyer | nova.php (HTML) |
| JavaScript | Clic sur Envoyer | Appelle nova.php en AJAX POST | app.js |
| Système (PHP) | POST AJAX | Vérifie limite, prépare l'historique | nova.php (PHP) |
| API OpenRouter | Requête cURL | Génère la réponse IA | Serveur externe |
| Système (PHP) | Réponse reçue | Incrémente compteur, retourne JSON | nova.php (PHP) |
| JavaScript | Reçoit JSON | Affiche la réponse dans l'interface | app.js |

---

## 8. Diagramme UML de classes

Ce diagramme représente les classes PHP de `classes.php`.

```
┌──────────────────────────────────────────────────────┐
│                    Utilisateur                        │
├──────────────────────────────────────────────────────┤
│ + id : int                                           │
│ + prenom : string                                    │
│ + nom : string                                       │
│ + email : string                                     │
│ + password : string (hash)                           │
│ + role : string                                      │
│ + avatar : string|null                               │
│ + bot_messages_used : int                            │
│ + created_at : string                                │
│ $ botLimit : int = 10                                │
├──────────────────────────────────────────────────────┤
│ + __construct(prenom, nom, email, password)          │
│ + insertUtilisateur(pdo) : int                       │
│ $ findByEmail(pdo, email) : array|false              │
│ $ findById(pdo, id) : array|false                    │
│ $ selectAllExcept(pdo, excludeId) : array            │
│ $ selectAll(pdo) : array                             │
│ $ updatePassword(pdo, id, newPassword) : void        │
│ $ updateRole(pdo, id, newRole) : void                │
│ $ deleteById(pdo, id) : void                         │
│ $ incrementBotUsage(pdo, id) : void                  │
│ $ getInitials(prenom, nom) : string                  │
│ $ getFullName(prenom, nom) : string                  │
└──────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────┐
│                    Conversation                       │
├──────────────────────────────────────────────────────┤
│ + id : int                                           │
│ + type : string ('private'|'group')                  │
│ + titre : string|null                                │
│ + created_at : string                                │
│ + updated_at : string                                │
├──────────────────────────────────────────────────────┤
│ + __construct(type, titre)                           │
│ + insertConversation(pdo) : int                      │
│ $ addMembers(pdo, convId, userIds[]) : void          │
│ $ selectForUser(pdo, userId) : array                 │
│ $ findForUser(pdo, convId, userId) : array|false     │
│ $ getMembers(pdo, convId) : array                    │
│ $ findPrivate(pdo, userId1, userId2) : array|false   │
│ $ touch(pdo, convId) : void                          │
└──────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────┐
│                      Message                          │
├──────────────────────────────────────────────────────┤
│ + id : int                                           │
│ + conversation_id : int                              │
│ + user_id : int|null                                 │
│ + contenu : string                                   │
│ + type : string ('text'|'gif'|'media')               │
│ + media_path : string|null                           │
│ + media_type : string|null                           │
│ + envoye_le : string                                 │
├──────────────────────────────────────────────────────┤
│ + __construct(convId, userId, contenu, type, ...)    │
│ + insertMessage(pdo) : int                           │
│ $ selectForConversation(pdo, convId) : array         │
│ $ selectAfter(pdo, convId, after) : array            │
│ $ countAll(pdo) : int                                │
│ $ getMediaUrl(mediaPath) : string|null               │
└──────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────┐
│                   FriendRequest                       │
├──────────────────────────────────────────────────────┤
│ + id : int                                           │
│ + sender_id : int                                    │
│ + receiver_id : int                                  │
│ + status : string ('pending'|'accepted')             │
├──────────────────────────────────────────────────────┤
│ + __construct(senderId, receiverId)                  │
│ + insertRequest(pdo) : int                           │
│ $ exists(pdo, userId1, userId2) : array|false        │
│ $ accept(pdo, requestId, receiverId) : bool          │
│ $ deleteById(pdo, requestId, receiverId) : void      │
│ $ removeFriendship(pdo, userId1, userId2) : void     │
│ $ getPendingReceived(pdo, userId) : array            │
│ $ getSentPendingIds(pdo, userId) : array             │
│ $ getFriendIds(pdo, userId) : array                  │
└──────────────────────────────────────────────────────┘
```

**Notation :** `+` = public, `-` = private, `#` = protected, `$` = statique

**Relations entre classes (dans le code) :**
- Un `Utilisateur` peut participer à plusieurs `Conversation` (via `conversation_user`)
- Une `Conversation` contient plusieurs `Message`
- Un `Message` est lié à un `Utilisateur` (via `user_id`, nullable)
- Un `Utilisateur` peut envoyer et recevoir plusieurs `FriendRequest`

---

## 9. Passage de MERISE à la base de données

Voici comment chaque concept MERISE se traduit dans MySQL :

| MERISE | MySQL |
|---|---|
| Entité | Table |
| Identifiant | PRIMARY KEY AUTO_INCREMENT |
| Attribut | Colonne |
| Association 1:N | Clé étrangère dans la table du côté N |
| Association N:N | Table pivot (`conversation_user`) |
| Cardinalité (0,1) | NULL autorisé sur la colonne |
| Cardinalité (1,1) | NOT NULL sur la colonne |
| Règle d'unicité | UNIQUE KEY |
| Intégrité référentielle | FOREIGN KEY ... ON DELETE CASCADE/SET NULL |

---

## 10. Diagramme de séquence — Connexion

```
Navigateur          Apache/PHP           MySQL
    │                   │                   │
    │── GET /login.php ─►│                   │
    │                   │── Charge la page  │
    │◄─── Formulaire ───│                   │
    │                   │                   │
    │── POST /login.php ►│                   │
    │  (email, password) │                   │
    │                   │── SELECT * FROM utilisateurs WHERE email=? ──►│
    │                   │◄────────────── Retourne la ligne ─────────────│
    │                   │                   │
    │                   │ password_verify()  │
    │                   │ (compare le hash)  │
    │                   │                   │
    │◄── Redirect chat.php ─── [Si OK]      │
    │◄── Formulaire + erreur ─ [Si KO]      │
```

---

## 11. Diagramme de séquence — Envoi et polling d'un message

```
Navigateur(Alice)   send_message.php       MySQL       Navigateur(Bob)
      │                    │                 │                │
      │── POST message ───►│                 │                │
      │                    │── INSERT msg ──►│                │
      │                    │◄─── OK ─────────│                │
      │◄── Redirect ───────│                 │                │
      │                    │                 │                │
      │                    │                 │                │
      │   [2 secondes plus tard — polling de Bob]            │
      │                    │                 │── poll_messages.php ◄── Bob
      │                    │                 │── SELECT msgs WHERE after=? ──►│
      │                    │                 │◄─────── Nouveau message ────────│
      │                    │                 │── JSON [{id, contenu...}] ──► Bob
      │                    │                 │                │── buildBubble()
      │                    │                 │                │── Affiche bulle
```
