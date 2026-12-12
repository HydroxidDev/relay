# RELAY — MERISE 2 Conception

> Based on the actual database migrations, models, routes, and controllers in this repository.
> Every entity, association, and constraint maps to real code.

---

## Table of Contents

1. [Business Rules](#1-business-rules)
2. [MCD — Modèle Conceptuel de Données](#2-mcd)
3. [MLD — Modèle Logique de Données](#3-mld)
4. [Data Dictionary](#4-data-dictionary)
5. [MCT — Modèle Conceptuel des Traitements](#5-mct)
6. [MOT — Modèle Organisationnel des Traitements](#6-mot)

---

## 1. Business Rules

These rules come directly from the validation logic, model constraints, and migration definitions.

| ID  | Rule |
|-----|------|
| RG1 | Each user has a unique email address. |
| RG2 | A password must be at least 8 characters. It is stored as a bcrypt hash, never in plain text. |
| RG3 | A user can be either a regular `user` or an `admin`. |
| RG4 | A private conversation links exactly two users. A group conversation links two or more users. |
| RG5 | A message belongs to exactly one conversation and is sent by exactly one user (or by NOVA, in which case the sender is NULL). |
| RG6 | A friend request is sent by one user to another. The same pair cannot have more than one active request. |
| RG7 | A friend request has three possible states: `pending`, `accepted`, or `declined`. |
| RG8 | A user can send at most 10 messages to the NOVA AI bot. This counter is stored in the `utilisateurs` table. |
| RG9 | A message can be of type `text`, `gif`, or `media` (uploaded image or video). |
| RG10 | Media files are stored on disk. Only the file path is saved in the database. |

---

## 2. MCD

The MCD shows conceptual entities and the associations between them before translating to tables.

```mermaid
erDiagram
    UTILISATEUR {
        int id PK
        string nom
        string prenom
        string email
        string password
        enum role
        int bot_messages_used
    }

    CONVERSATION {
        int id PK
        string titre
        enum type
    }

    MESSAGE {
        int id PK
        text contenu
        enum type
        timestamp envoye_le
        string media_path
        enum media_type
    }

    FRIEND_REQUEST {
        int id PK
        enum status
    }

    UTILISATEUR ||--o{ MESSAGE : "sends (1,n)"
    CONVERSATION ||--o{ MESSAGE : "contains (1,n)"
    UTILISATEUR }o--o{ CONVERSATION : "participates (0,n)"
    UTILISATEUR ||--o{ FRIEND_REQUEST : "sends (0,n)"
    UTILISATEUR ||--o{ FRIEND_REQUEST : "receives (0,n)"
```

### Entity explanations

**UTILISATEUR** — A registered user of RELAY. The `role` is either `user` or `admin`. `bot_messages_used` tracks how many AI messages this user has sent (capped at 10 by RG8).

**CONVERSATION** — A chat thread. `type` is `private` (two users) or `group` (two or more users). `titre` is NULL for private chats and holds the group name for groups. The special value `__bot__` identifies the bot conversation.

**MESSAGE** — One message in a conversation. `type` is `text`, `gif`, or `media`. For GIF messages, `contenu` holds the GIPHY URL. For media messages, `media_path` holds the file path and `media_type` holds `image` or `video`.

**FRIEND_REQUEST** — A friendship request from one user to another. `status` moves from `pending` to `accepted` or the row is deleted on `declined`.

### Cardinalities

| Association | Cardinality |
|---|---|
| UTILISATEUR sends MESSAGE | (0,n) — a user can send zero or many messages |
| MESSAGE sent by UTILISATEUR | (1,1) — each message has at most one sender (NULL = bot) |
| CONVERSATION contains MESSAGE | (0,n) — a conversation can have zero or many messages |
| MESSAGE in CONVERSATION | (1,1) — each message belongs to exactly one conversation |
| UTILISATEUR participates CONVERSATION | (0,n) — a user can be in zero or many conversations |
| CONVERSATION has UTILISATEUR | (1,n) — a conversation needs at least one user |
| UTILISATEUR sends FRIEND_REQUEST | (0,n) |
| UTILISATEUR receives FRIEND_REQUEST | (0,n) |

---

## 3. MLD

The MLD translates the MCD into relational tables. Foreign keys appear on the many-side.

```mermaid
erDiagram
    utilisateurs {
        bigint id PK
        varchar nom
        varchar prenom
        varchar email UK
        varchar password
        enum role
        varchar avatar
        int bot_messages_used
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }

    conversations {
        bigint id PK
        varchar titre
        enum type
        timestamp created_at
        timestamp updated_at
    }

    conversation_user {
        bigint conversation_id FK
        bigint user_id FK
        timestamp rejoint_le
    }

    messages {
        bigint id PK
        text contenu
        varchar media_path
        enum media_type
        enum type
        timestamp envoye_le
        bigint user_id FK
        bigint conversation_id FK
        timestamp created_at
        timestamp updated_at
    }

    friend_requests {
        bigint id PK
        bigint sender_id FK
        bigint receiver_id FK
        enum status
        timestamp created_at
        timestamp updated_at
    }

    utilisateurs ||--o{ messages : "user_id"
    conversations ||--o{ messages : "conversation_id"
    utilisateurs ||--o{ conversation_user : "user_id"
    conversations ||--o{ conversation_user : "conversation_id"
    utilisateurs ||--o{ friend_requests : "sender_id"
    utilisateurs ||--o{ friend_requests : "receiver_id"
```

### MCD → MLD mapping

| MCD Association | MLD Result |
|---|---|
| UTILISATEUR ↔ CONVERSATION (many-to-many) | Pivot table `conversation_user` with `conversation_id` and `user_id` |
| MESSAGE sent by UTILISATEUR | FK `messages.user_id` → `utilisateurs.id` (nullable for bot) |
| MESSAGE in CONVERSATION | FK `messages.conversation_id` → `conversations.id` |
| FRIEND_REQUEST from UTILISATEUR | FK `friend_requests.sender_id` → `utilisateurs.id` |
| FRIEND_REQUEST to UTILISATEUR | FK `friend_requests.receiver_id` → `utilisateurs.id` |

---

## 4. Data Dictionary

### Table: `utilisateurs`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Unique user identifier |
| nom | VARCHAR(100) | NOT NULL | Last name |
| prenom | VARCHAR(100) | NOT NULL | First name |
| email | VARCHAR(255) | NOT NULL, UNIQUE | Login email — must be unique (RG1) |
| password | VARCHAR(255) | NOT NULL | Bcrypt hash (RG2) |
| role | ENUM('user','admin') | NOT NULL, DEFAULT 'user' | Access level (RG3) |
| avatar | VARCHAR(255) | NULL | Optional profile picture URL |
| bot_messages_used | INT UNSIGNED | NOT NULL, DEFAULT 0 | AI message counter (RG8) |
| remember_token | VARCHAR(100) | NULL | Laravel session token |
| created_at / updated_at | TIMESTAMP | NULL | Standard Laravel timestamps |

### Table: `conversations`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Unique conversation ID |
| titre | VARCHAR(150) | NULL | Group name (NULL for private; `__bot__` for NOVA) |
| type | ENUM('private','group') | NOT NULL, DEFAULT 'private' | Conversation type (RG4) |
| created_at / updated_at | TIMESTAMP | NULL | Standard timestamps |

### Table: `conversation_user` (pivot)

| Column | Type | Constraints | Description |
|---|---|---|---|
| conversation_id | BIGINT UNSIGNED | FK → conversations.id, CASCADE | Which conversation |
| user_id | BIGINT UNSIGNED | FK → utilisateurs.id, CASCADE | Which user |
| rejoint_le | TIMESTAMP | NOT NULL, DEFAULT CURRENT | When the user joined |

### Table: `messages`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Unique message ID |
| contenu | TEXT | NOT NULL | Message text, GIF URL, or media caption |
| media_path | VARCHAR(500) | NULL | Relative path to uploaded file |
| media_type | ENUM('image','video') | NULL | Type of uploaded media |
| type | ENUM('text','gif','media') | NOT NULL, DEFAULT 'text' | Message kind (RG9) |
| envoye_le | TIMESTAMP | NOT NULL | When the message was sent |
| user_id | BIGINT UNSIGNED | NULL, FK → utilisateurs.id | Sender (NULL = NOVA bot) |
| conversation_id | BIGINT UNSIGNED | NOT NULL, FK → conversations.id | Destination |
| created_at / updated_at | TIMESTAMP | NULL | Standard timestamps |

### Table: `friend_requests`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Unique request ID |
| sender_id | BIGINT UNSIGNED | NOT NULL, FK → utilisateurs.id | User who sent the request |
| receiver_id | BIGINT UNSIGNED | NOT NULL, FK → utilisateurs.id | User who received the request |
| status | ENUM('pending','accepted','declined') | NOT NULL, DEFAULT 'pending' | Current state (RG7) |
| created_at / updated_at | TIMESTAMP | NULL | Standard timestamps |

Unique constraint: `(sender_id, receiver_id)` — prevents duplicate requests.

---

## 5. MCT

The MCT describes the main business processes as logical flows, independent of who or what performs them.

### Process 1: User Registration

```
INPUT: first name, last name, email, password, password confirmation
↓
VALIDATE: all fields present? email not already used? password ≥ 8 chars? passwords match?
↓
[Invalid] → return to form with error messages
[Valid]   → hash password → create Utilisateur row → start session → redirect to conversations
OUTPUT: new user logged in, redirected to /conversations
```

### Process 2: Send a Message

```
INPUT: conversation ID, message content (text / GIF URL / file upload)
↓
AUTHORIZE: is the current user a member of this conversation?
↓
[No]  → 404 error
[Yes] → VALIDATE content based on type:
         text  → required, max 5000 chars
         gif   → valid URL, max 500 chars
         media → valid MIME type, max 20 MB
↓
[Invalid] → redirect back with errors
[Valid]   → save Message row → touch Conversation updated_at → redirect back
OUTPUT: message saved, conversation floats to top of list
```

### Process 3: Poll for New Messages

```
INPUT: conversation ID, optional 'after' timestamp
↓
AUTHORIZE: user must be a member
↓
QUERY: SELECT messages WHERE conversation_id = X AND envoye_le > after
↓
MAP each message to JSON (id, contenu, type, timestamps, sender info)
OUTPUT: JSON array — empty array if no new messages
```

### Process 4: NOVA AI Chat

```
INPUT: user message text
↓
CHECK RATE LIMIT: has user used all 10 bot messages?
↓
[Limit reached] → return 429 JSON error
[OK]            → CHECK API KEY configured?
                  ↓
                  [No key] → return 503 JSON error
                  [Key OK] → load last 6 messages as history
                           → sanitize input (strip injection attempts)
                           → POST to OpenRouter API
                           → [API error] → return friendly error message
                           → [Success]   → save user message (user_id = user)
                                        → save bot reply (user_id = NULL)
                                        → increment bot_messages_used
                                        → return JSON with both messages
OUTPUT: JSON with user_message + bot_reply + messages_remaining
```

### Process 5: Friend Request

```
INPUT: target user ID
↓
CHECK: target exists? target is not self? no existing request in either direction?
↓
[Check fails] → redirect back with info message
[OK]          → create FriendRequest (status=pending)
OUTPUT: redirect back with success flash
```

---

## 6. MOT

The MOT shows who does what, in what order, using which system component.

### User Registration Flow

| Actor | Action | System | File |
|---|---|---|---|
| Visitor | Opens /register | Laravel router | `routes/web.php` |
| — | — | `AuthController::showRegister()` | `app/Http/Controllers/AuthController.php` |
| — | — | Renders view | `resources/views/auth/register.blade.php` |
| Visitor | Submits form | Laravel router | `routes/web.php` |
| — | — | `AuthController::register()` validates + creates user | `AuthController.php` |
| — | — | Eloquent saves to `utilisateurs` | `app/Models/Utilisateur.php` |
| — | — | Session started | Laravel framework |
| System | Redirects to /conversations | — | — |

### Send Message Flow

| Actor | Action | System | File |
|---|---|---|---|
| User | Clicks Send or presses Enter | JavaScript | `resources/views/conversations/show.blade.php` |
| — | Form submits via POST | Browser | — |
| Laravel | Routes request | `routes/web.php` | — |
| — | `MessageController::store()` runs | `MessageController.php` | — |
| — | Authorization check | Eloquent query | `Utilisateur` → `conversations()` |
| — | Saves Message | Eloquent | `app/Models/Message.php` |
| — | Redirects back to conversation | — | — |
| JavaScript (polling) | `setInterval(poll, 2000)` fetches `/messages/poll` | Fetch API | `show.blade.php` script section |
| — | `MessageController::poll()` returns JSON | — | `MessageController.php` |
| JavaScript | Appends new bubble to chat | DOM manipulation | `show.blade.php` script section |

### Admin Role Change Flow

| Actor | Action | System | File |
|---|---|---|---|
| Admin user | Opens /admin | Laravel router | `routes/web.php` |
| — | — | `AdminController::index()` | `app/Http/Controllers/AdminController.php` |
| — | — | Queries all users + stats | Eloquent |
| — | — | Renders table | `resources/views/admin/index.blade.php` |
| Admin user | Clicks role toggle button | Form POST | — |
| — | — | `AdminController::toggleRole()` checks admin guard | `AdminController.php` |
| — | — | Updates `utilisateurs.role` | Eloquent |
| System | Redirects back | Flash message | — |
