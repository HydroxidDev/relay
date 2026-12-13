# RELAY — Conception MERISE 2

---

## 0. What is MERISE?

MERISE is a French method for designing information systems.
It separates **data** (what the system stores) from **processes** (what the system does).
It works in levels, from abstract to technical:

| Level | Question | Data model | Process model |
|---|---|---|---|
| Conceptual | **What?** (pure business, no tech) | MCD | MCT |
| Logical / Org. | **Who, where, when?** | MLD | MOT |
| Physical | **How?** (actual SQL) | MPD | — |

**MERISE 2** adds: inheritance, CIF constraints, CVO (object lifecycle), and explicit links between data and processes (MCTA).

---

## 1. Data Dictionary

Every piece of data the system stores:

| Name | Description | Type | Constraint |
|---|---|---|---|
| id_utilisateur | Unique user ID | Integer | PK, auto |
| nom | Last name | Text (100) | NOT NULL |
| prenom | First name | Text (100) | NOT NULL |
| email | Email (login) | Text (255) | UNIQUE, NOT NULL |
| password | Bcrypt hash | Text (255) | NOT NULL |
| role | Access level | Enum | 'user' or 'admin' |
| avatar | Profile picture path | Text | Nullable |
| bot_messages_used | NOVA daily counter | Integer | Default 0 |
| bot_reset_date | Last daily reset | Date | Nullable |
| date_inscription | Account creation date | DateTime | Default NOW() |
| id_conversation | Unique conversation ID | Integer | PK, auto |
| type_conv | Conversation type | Enum | 'private' or 'group' |
| titre_conv | Group name | Text (150) | NULL if private |
| date_creation | Creation date | DateTime | Default NOW() |
| updated_at | Last activity date | DateTime | Default NOW() |
| rejoint_le | Date user joined conv. | DateTime | Default NOW() |
| id_message | Unique message ID | Integer | PK, auto |
| contenu | Message text or GIF URL | Text | NOT NULL |
| type_message | Message type | Enum | 'text', 'gif', 'media' |
| media_path | Uploaded file path | Text | Nullable |
| media_type | Media kind | Enum | 'image' or 'video' |
| envoye_le | Send date/time | DateTime | Default NOW() |
| id_demande | Unique friend request ID | Integer | PK, auto |
| statut | Request status | Enum | 'pending' or 'accepted' |
| date_demande | Request date | DateTime | Default NOW() |
| id_nova | Nova history entry ID | Integer | PK, auto |
| nova_role | Who said it | Enum | 'user' or 'assistant' |
| nova_content | Message content | Text | NOT NULL |
| nova_date | When it was said | DateTime | Default NOW() |

---

## 2. Business Rules (Règles de Gestion)

**Users**
- RG01: Email must be unique across the system.
- RG02: Passwords are always stored as bcrypt hashes. Never plain text.
- RG03: A user has role `user` or `admin`.
- RG04: Each user gets **10 NOVA messages per day**. The counter resets automatically at midnight.
- RG05: An admin cannot change their own role.
- RG06: An admin cannot delete their own account from the admin panel.

**Conversations**
- RG07: A conversation is either private (exactly 2 members) or a group (2+ members).
- RG08: Only one private conversation can exist between the same two users.
- RG09: A user cannot start a conversation with themselves.
- RG10: A user can only read and send messages in conversations they belong to.
- RG11: A group must have a title. Private conversations have no title (NULL).

**Messages**
- RG12: A message belongs to exactly one conversation.
- RG13: Text messages are limited to 5,000 characters.
- RG14: Uploaded files are limited to 20 MB.
- RG15: Allowed file types: jpg, jpeg, png, gif, webp, mp4, mov, webm.
- RG16: The real MIME type is checked server-side (not just the filename extension).
- RG17: Messages with offensive language are blocked before saving.

**Friends**
- RG18: A user cannot send a friend request to themselves.
- RG19: Only one request can exist between two users (in either direction).
- RG20: Declining a request deletes it permanently.
- RG21: Removing a friend deletes the accepted relationship in both directions.

---

## 3. MCD — Modèle Conceptuel des Données

Entities (rectangles) and associations (ovals). No technical constraints.
The underlined attribute is the identifier (primary key).

```
┌─────────────────────────┐
│       UTILISATEUR       │
├─────────────────────────┤
│ id_utilisateur          │  ← underlined = identifier
│ nom                     │
│ prenom                  │
│ email ★                 │  ★ = unique
│ password                │
│ role                    │
│ bot_messages_used       │
│ bot_reset_date          │
│ date_inscription        │
└──────────┬──────────────┘
           │
      ┌────┴──────┐  1,n ───── 1,n
      │ PARTICIPE │──────────────────────────────────────────┐
      │    _A     │  (rejoint_le)                            │
      └───────────┘                                          │
                                               ┌─────────────┴───────────┐
                                               │      CONVERSATION       │
                                               ├─────────────────────────┤
                                               │ id_conversation         │
                                               │ type_conv               │
                                               │ titre_conv              │
                                               │ date_creation           │
                                               │ updated_at              │
                                               └──────────┬──────────────┘
                                                          │
                                                     ┌────┴──────┐  1,n
                                                     │  CONTIENT │
                                                     └────┬──────┘  1,1
                                                          │
                                               ┌──────────┴──────────────┐
                                               │        MESSAGE          │
                                               ├─────────────────────────┤
                                               │ id_message              │
                                               │ contenu                 │
                                               │ type_message            │
                                               │ media_path              │
                                               │ media_type              │
                                               │ envoye_le               │
                                               └──────────┬──────────────┘
                                                          │ 0,1
                                                    ┌─────┴──────┐
                                                    │ ECRIT_PAR  │
                                                    └─────┬──────┘ 0,n
                                                          │
                                               (UTILISATEUR — same entity)


┌───────────────────────┐
│    DEMANDE_AMI        │   ← reflexive association (self-join)
├───────────────────────┤
│ id_demande            │
│ statut                │
│ date_demande          │
│                       │
│  UTILISATEUR (sender) │── 1,n
│  UTILISATEUR (receiver)── 0,n
└───────────────────────┘

┌──────────────────────────────┐
│         NOVA_HISTORY         │
├──────────────────────────────┤
│ id_nova                      │
│ nova_role (user|assistant)   │
│ nova_content                 │
│ nova_date                    │
└───────────────┬──────────────┘
                │ 0,n
          ┌─────┴──────┐
          │  POSSEDE   │
          └─────┬──────┘ 1,1
         (UTILISATEUR)
```

**Cardinalities explained:**
- `UTILISATEUR (1,n) ↔ PARTICIPE_A ↔ (1,n) CONVERSATION`
  → A user belongs to 1 or more conversations. A conversation has 1 or more members.
- `CONVERSATION (1,n) ↔ CONTIENT ↔ (1,1) MESSAGE`
  → A conversation contains 1 or more messages. A message belongs to exactly 1 conversation.
- `MESSAGE (0,1) ↔ ECRIT_PAR ↔ (0,n) UTILISATEUR`
  → A message is written by 0 or 1 user (0 = system/bot). A user writes 0 or more messages.
- `DEMANDE_AMI` is a **reflexive association** — the same UTILISATEUR entity appears on both sides (as sender and as receiver).

---

## 4. MLD — Modèle Logique des Données

Translation of the MCD into relational tables.
Notation: `PK` = Primary Key, `FK` = Foreign Key (`#`), `UQ` = Unique.
N:N associations become a **pivot table**.

```
UTILISATEURS (id, nom, prenom, email★, password, role, avatar,
              bot_messages_used, bot_reset_date, created_at)
  ★ UNIQUE(email)

CONVERSATIONS (id, type, titre, created_at, updated_at)

CONVERSATION_USER (id, #conversation_id, #user_id, rejoint_le)
  ← pivot table for the N:N association PARTICIPE_A
  UNIQUE(conversation_id, user_id)
  FK conversation_id → conversations(id)   ON DELETE CASCADE
  FK user_id         → utilisateurs(id)    ON DELETE CASCADE

MESSAGES (id, contenu, type, media_path, media_type, envoye_le,
          #conversation_id, #user_id)
  FK conversation_id → conversations(id)   ON DELETE CASCADE
  FK user_id         → utilisateurs(id)    ON DELETE SET NULL
  user_id is nullable (NULL = system message)

FRIEND_REQUESTS (id, #sender_id, #receiver_id, status, created_at)
  UNIQUE(sender_id, receiver_id)
  FK sender_id   → utilisateurs(id)   ON DELETE CASCADE
  FK receiver_id → utilisateurs(id)   ON DELETE CASCADE

NOVA_HISTORY (id, #user_id, role, content, created_at)
  FK user_id → utilisateurs(id)   ON DELETE CASCADE
  INDEX(user_id, id)
```

**How MCD → MLD translation works:**

| MCD concept | MLD translation |
|---|---|
| Entity | Table |
| Identifier (underlined) | PRIMARY KEY AUTO_INCREMENT |
| Attribute | Column |
| 1:N association | Foreign key on the N side |
| N:N association | New pivot table with 2 FKs |
| (0,1) cardinality | Column allows NULL |
| (1,1) cardinality | Column is NOT NULL |
| Uniqueness rule | UNIQUE KEY |

---

## 5. MPD — Modèle Physique des Données

The exact SQL. This is what `database.sql` contains.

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
    bot_reset_date     DATE          NULL,
    created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
                                     ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE conversations (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type       ENUM('private','group') NOT NULL DEFAULT 'private',
    titre      VARCHAR(150) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE conversation_user (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED NOT NULL,
    user_id         INT UNSIGNED NOT NULL,
    rejoint_le      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pair (conversation_id, user_id),
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)         REFERENCES utilisateurs(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
    INDEX idx_poll (conversation_id, envoye_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE friend_requests (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT UNSIGNED NOT NULL,
    receiver_id INT UNSIGNED NOT NULL,
    status      ENUM('pending','accepted') NOT NULL DEFAULT 'pending',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pair (sender_id, receiver_id),
    FOREIGN KEY (sender_id)   REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE nova_history (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    role       ENUM('user','assistant') NOT NULL,
    content    TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    INDEX idx_history (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## 6. MCT — Modèle Conceptuel des Traitements

**What** the system does. No detail about who does it or when.
Structure: **Event** → **[Sync]** → **Operation** → **Emission rule** → **Results**

### MCT 1 — Register

```
[Form submitted]
       │
       ▼
┌──────────────────────────────────┐
│  CREATE ACCOUNT                  │
│  · validate fields               │
│  · check email is not taken      │
│  · new Utilisateur() → hash pw   │
│  · $user->save($pdo)             │
│  · loginUser()                   │
└────────────────┬─────────────────┘
      OK         │      Email taken
   ┌─────────────┘   ┌──────────────┐
   ▼                 ▼
[Logged in]      [Error shown]
→ chat.php       → register.php
```

### MCT 2 — Login

```
[Form submitted]
       │
       ▼
┌──────────────────────────────────┐
│  CHECK IDENTITY                  │
│  · findByEmail()                 │
│  · password_verify()             │
│  · loginUser() → $_SESSION       │
└────────────────┬─────────────────┘
     Correct     │     Wrong
  ┌──────────────┘  ┌──────────────┐
  ▼                 ▼
[Session created] [Error shown]
→ chat.php        → login.php
```

### MCT 3 — Send a message

```
[Form POST to send_message.php]
              │
              ▼
┌────────────────────────────────────────┐
│  SAVE MESSAGE                          │
│  · checkCsrf()                         │
│  · Conversation::getForUserById() — C1 │   C1 = user is a member
│  · hasProfanity() — C2                 │   C2 = no bad words
│  · validate type (text/gif/media)      │
│  · new Message() → $msg->save()        │
│  · Conversation::touch()               │
└──────────────────┬─────────────────────┘
   C1 ✓ C2 ✓      │   not member   bad words
   ┌───────────────┘   ┌──────────┐ ┌──────────┐
   ▼                   ▼          │ ▼
[Message saved]   [Redirect]    [Error flash]
→ conversation.php → chat.php   → conversation.php
```

### MCT 4 — Poll for new messages (every 2 seconds)

```
[JavaScript timer fires]
         │
         ▼
┌───────────────────────────────────────┐
│  GET NEW MESSAGES                     │
│  · check $_SESSION                    │
│  · Conversation::getForUserById()     │
│  · Message::getAfter($convId, $after) │
│  · json_encode($result)               │
└──────────────────┬────────────────────┘
   New messages    │   Empty    │   Not logged in
      ┌────────────┘   │        └──────────┐
      ▼                ▼                   ▼
[JSON array]       [JSON []]           [HTTP 401]
→ JS builds bubbles
```

### MCT 5 — Friend request

```
[Action: send / accept / decline / remove]
                 │
                 ▼
┌─────────────────────────────────────────────┐
│  HANDLE FRIEND REQUEST                      │
│                                             │
│  SEND    → DemandeAmi::alreadyExists()?     │
│            new DemandeAmi()->save()          │
│  ACCEPT  → DemandeAmi::accept() (receiver)  │
│  DECLINE → DemandeAmi::decline() (receiver) │
│  REMOVE  → DemandeAmi::unfriend() (both)    │
│  MESSAGE → Conversation::findPrivate() or   │
│            create new private conversation   │
└───────────────────────┬─────────────────────┘
      flash() message   │
                        ▼
                 [Redirect → chat.php]
```

### MCT 6 — NOVA AI

```
[AJAX POST to nova.php]
         │
         ▼
┌───────────────────────────────────────────────┐
│  GENERATE AI REPLY                            │
│  · checkCsrf()                                │
│  · Utilisateur::checkBotLimit() — daily reset │
│  · check daily count < 10 — C1               │
│  · hasProfanity() — C2                        │
│  · NovaHistory::getHistory() — context        │
│  · askNova() — cURL to OpenRouter (4 models)  │
│  · NovaHistory::add() × 2                     │
│  · Utilisateur::addBotCount()                 │
└──────────────────────┬────────────────────────┘
   Got reply           │  Limit hit  │  API error
      ┌────────────────┘  │          └──────────┐
      ▼                   ▼                     ▼
[JSON {reply}]       [JSON {error}]      [JSON {error}]
→ JS shows bubble
```

---

## 7. MOT — Modèle Organisationnel des Traitements

**Who** does each task, **when**, and on **what system**.
PF = Functional Procedure. TI = Interactive (real-time). TA = Automatic.

### Login + Navigation

| When | User (Browser) | Server (PHP) | Database (MySQL) |
|---|---|---|---|
| Accesses site | Enters URL | Checks session → redirects | — |
| Login | Submits form | PF1-TI: findByEmail + password_verify | SELECT utilisateurs |
| Logged in | Sees chat page | PF2-TI: loads conversations + users | SELECT conversations, utilisateurs |

### Send + Receive messages

| When | User (Browser) | Server (PHP) | Database (MySQL) |
|---|---|---|---|
| Sends message | Submits form | PF3-TI: validates, saves message | INSERT messages |
| Every 2 seconds | JS timer | PF4-TA: returns new messages as JSON | SELECT messages WHERE after=? |
| Receives message | JS builds bubble | — | — |

### NOVA AI

| When | User (Browser) | Server (PHP) | OpenRouter (External) |
|---|---|---|---|
| Sends message | AJAX POST | PF5-TI: check limit, load history | — |
| API call | Waits | PF6-TA: cURL request | POST /chat/completions |
| Gets reply | JS shows bubble | Save to nova_history, increment counter | INSERT nova_history |

---

## 8. CVO — Cycle de Vie des Objets (Merise 2)

Shows how an entity changes state over time.

### UTILISATEUR

```
      [●] initial state
       │
       ▼ register()
  ┌────────────┐
  │  inscrit   │
  └─────┬──────┘
        │ loginUser()
        ▼
  ┌────────────┐
  │  connecté  │◄────────────── re-login
  └──┬────┬───┘
     │    │
     │    └──── promoted by admin ──► ┌──────────┐
     │                                │  admin   │
     │ logout()                       └────┬─────┘
     ▼                                     │ demoted
  ┌──────────────┐ ◄───────────────────────┘
  │ déconnecté   │
  └──────┬───────┘
         │ deleteById()
         ▼
        [◎] final state (deleted)
```

### MESSAGE

```
   [●] form submitted
        │
        ▼ validate (C1=member, C2=no profanity)
   ┌──────────────┐        ┌────────────┐
   │  validating  │──KO───►│  blocked   │──► [◎]
   └──────┬───────┘        └────────────┘
          │ OK
          ▼ save()
   ┌──────────────┐
   │   saved      │──► [◎] permanent (never deleted individually)
   └──────────────┘
```

### FRIEND_REQUEST

```
      [●] send()
       │
       ▼
  ┌──────────┐
  │ pending  │
  └───┬──┬───┘
      │  │
      │  └── decline() ──► [◎] deleted
      │
      │ accept()
      ▼
  ┌──────────┐
  │ accepted │
  └────┬─────┘
       │ unfriend()
       ▼
      [◎] deleted
```

### NOVA_HISTORY

```
      [●] user sends message
       │ add(role='user')
       ▼
  ┌─────────────────┐
  │  user message   │
  └────────┬────────┘
           │ AI replies
           │ add(role='assistant')
           ▼
  ┌─────────────────┐
  │ assistant reply │
  └────────┬────────┘
           │ ... repeats for each exchange ...
           │
           │ clear() or account deleted
           ▼
          [◎] deleted
```

---

## 9. UML Class Diagram (PHP Classes)

The 5 PHP classes in `classes.php`. Written in the same style as `client.php` from class.

```
┌──────────────────────────────────────────────────┐
│                   Utilisateur                    │
├──────────────────────────────────────────────────┤
│ + id, nom, prenom, email, password, role         │
│ + bot_messages_used, bot_reset_date              │
│ $ botLimit = 10          ← static                │
├──────────────────────────────────────────────────┤
│ + __construct(prenom, nom, email, password)      │  ← hashes password
│ + save(pdo) : int                                │
│ $ findByEmail(pdo, email) : array|false          │  ← like selectClientById()
│ $ findById(pdo, id) : array|false                │
│ $ getAllExcept(pdo, id) : array                   │
│ $ getAll(pdo) : array                            │
│ $ changePassword / changeRole / delete           │
│ $ checkBotLimit(pdo, id) : int                   │  ← resets daily
│ $ addBotCount(pdo, id) : int                     │
│ $ initials(prenom, nom) : string                 │
└──────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────┐
│                  Conversation                    │
├──────────────────────────────────────────────────┤
│ + id, type, titre                                │
├──────────────────────────────────────────────────┤
│ + __construct(type, titre)                       │
│ + save(pdo) : int                                │
│ $ addMembers(pdo, convId, userIds[])             │
│ $ getForUser(pdo, userId) : array                │
│ $ getForUserById(pdo, convId, userId)            │  ← security check
│ $ getMembers(pdo, convId) : array                │
│ $ findPrivate(pdo, uid1, uid2) : array|false     │
│ $ touch(pdo, convId)                             │
└──────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────┐
│                    Message                       │
├──────────────────────────────────────────────────┤
│ + id, conversation_id, user_id, contenu          │
│ + type, media_path, media_type                   │
├──────────────────────────────────────────────────┤
│ + __construct(convId, userId, contenu, type, …)  │
│ + save(pdo) : int                                │
│ $ getAll(pdo, convId) : array                    │
│ $ getAfter(pdo, convId, after) : array           │  ← used for polling
│ $ countAll(pdo) : int                            │
│ $ mediaUrl(path) : string|null                   │
└──────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────┐
│                  DemandeAmi                      │
├──────────────────────────────────────────────────┤
│ + id, sender_id, receiver_id, status             │
├──────────────────────────────────────────────────┤
│ + __construct(senderId, receiverId)              │
│ + save(pdo) : int                                │
│ $ alreadyExists(pdo, uid1, uid2)                 │  ← checks both directions
│ $ findById(pdo, id)                              │
│ $ accept(pdo, reqId, receiverId) : bool          │  ← receiver only
│ $ decline(pdo, reqId, receiverId)                │
│ $ unfriend(pdo, uid1, uid2)                      │
│ $ getPending / getSentIds / getFriendIds          │
└──────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────┐
│                 NovaHistory                      │
├──────────────────────────────────────────────────┤
│ (no instance properties — utility class)         │
├──────────────────────────────────────────────────┤
│ $ add(pdo, userId, role, content)                │
│ $ getHistory(pdo, userId, limit) : array         │
│ $ clear(pdo, userId)                             │
└──────────────────────────────────────────────────┘
```

**Relationships between classes:**
- `Utilisateur` 1 — N `Conversation` (through pivot `conversation_user`)
- `Conversation` 1 — N `Message`
- `Utilisateur` 1 — N `Message` (via user_id, nullable)
- `Utilisateur` 1 — N `DemandeAmi` (as sender AND as receiver)
- `Utilisateur` 1 — N `NovaHistory`

---

## 10. How the diagrams relate

```
MCD  →  "Users belong to conversations through PARTICIPE_A (N:N)"
MLD  →  "conversation_user table with FK to both utilisateurs and conversations"
MPD  →  "CREATE TABLE conversation_user (conversation_id INT ... FOREIGN KEY ...)"
MCT  →  "SAVE MESSAGE: check member (findForUser), INSERT messages, UPDATE conversations"
CVO  →  "MESSAGE: validating → saved (or blocked if no profanity check passes)"
UML  →  "Message::save($pdo) calls INSERT INTO messages ..."
```

> **SVG diagrams** are in `docs/diagrams/` — open `docs/diagrams/index.html` to view them all.
