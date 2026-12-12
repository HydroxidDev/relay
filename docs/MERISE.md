# RELAY — Conception MERISE 2 complète

Projet scolaire · PHP natif · MySQL · 3IIR

---

## 0. Introduction à MERISE 2

> **Diagrammes visuels (SVG) :** ouvrez `docs/diagrams/index.html` dans votre navigateur pour voir et télécharger tous les diagrammes dessinés.
> - `docs/diagrams/MCD.svg` — Modèle Conceptuel des Données
> - `docs/diagrams/MLD.svg` — Modèle Logique des Données  
> - `docs/diagrams/MCT.svg` — Modèle Conceptuel des Traitements
> - `docs/diagrams/CVO.svg` — Cycle de Vie des Objets
> - `docs/diagrams/UML_Classes.svg` — Diagramme UML de classes PHP

MERISE est une méthode française de conception de systèmes d'information.
Elle sépare strictement les **données** (ce que le système mémorise) des **traitements** (ce que le système fait), et procède par niveaux d'abstraction :

| Niveau | Question | Modèles données | Modèles traitements |
|---|---|---|---|
| Conceptuel | **Quoi ?** (métier pur, sans contrainte technique) | MCD | MCT / MCTA |
| Logique/Organisationnel | **Qui, Où, Quand ?** | MLD | MOT |
| Physique | **Comment ?** (implémentation) | MPD | MOpT |

**Mérise 2** enrichit Merise 1 en ajoutant : l'héritage (généralisation/spécialisation), les contraintes intra- et inter-associations (CIF), le Cycle de Vie des Objets (CVO), et les liens explicites entre données et traitements (MCTA).

---

## 1. Dictionnaire de données

Le dictionnaire recense **toutes** les données mémorisées par RELAY, avec leur type, taille et contraintes.

| Mnémonique | Désignation | Type | Taille | Contrainte |
|---|---|---|---|---|
| id_utilisateur | Identifiant utilisateur | Entier | Auto | PK, NOT NULL |
| nom | Nom de famille | Texte | 100 | NOT NULL |
| prenom | Prénom | Texte | 100 | NOT NULL |
| email | Adresse email (login) | Texte | 255 | UNIQUE, NOT NULL |
| password | Hash bcrypt du mot de passe | Texte | 255 | NOT NULL |
| role | Niveau d'accès | Enum | — | 'user' \| 'admin' |
| avatar | Chemin image de profil | Texte | 255 | Nullable |
| bot_messages_used | Compteur quotidien NOVA | Entier | — | DEFAULT 0 |
| bot_reset_date | Date du dernier reset quotidien | Date | — | Nullable |
| date_inscription | Date de création du compte | DateTime | — | DEFAULT NOW() |
| id_conversation | Identifiant conversation | Entier | Auto | PK, NOT NULL |
| type_conv | Type de conversation | Enum | — | 'private' \| 'group' |
| titre_conv | Nom du groupe | Texte | 150 | NULL si privé |
| date_creation_conv | Date de création | DateTime | — | DEFAULT NOW() |
| date_modif_conv | Date du dernier message | DateTime | — | DEFAULT NOW() |
| rejoint_le | Date d'entrée dans la conversation | DateTime | — | DEFAULT NOW() |
| id_message | Identifiant message | Entier | Auto | PK, NOT NULL |
| contenu | Texte ou URL GIF | Texte long | — | NOT NULL |
| type_message | Nature du message | Enum | — | 'text' \| 'gif' \| 'media' |
| media_path | Chemin du fichier uploadé | Texte | 500 | Nullable |
| media_type | Type du média | Enum | — | 'image' \| 'video' |
| date_envoi | Date et heure d'envoi | DateTime | — | DEFAULT NOW() |
| id_demande | Identifiant demande d'amitié | Entier | Auto | PK, NOT NULL |
| statut_demande | État de la demande | Enum | — | 'pending' \| 'accepted' |
| date_demande | Date de la demande | DateTime | — | DEFAULT NOW() |
| id_nova | Identifiant entrée historique NOVA | Entier | Auto | PK, NOT NULL |
| nova_role | Rôle dans l'échange NOVA | Enum | — | 'user' \| 'assistant' |
| nova_content | Contenu du message NOVA | Texte long | — | NOT NULL |
| nova_created_at | Horodatage du message NOVA | DateTime | — | DEFAULT NOW() |

---

## 2. Règles de gestion (RG)

Les règles de gestion définissent les contraintes métier de RELAY. Chaque règle est identifiée et tracée jusqu'au MCD.

### Utilisateurs
- **RG01** : Un utilisateur s'identifie par son email (unique dans le système). → Contrainte UNIQUE sur `email`.
- **RG02** : Le mot de passe est toujours stocké haché (bcrypt). Jamais en clair.
- **RG03** : Un utilisateur a un rôle parmi : `user` ou `admin`. → Enum + DEFAULT 'user'.
- **RG04** : Un utilisateur peut utiliser NOVA au maximum 10 fois **par jour** ; le compteur se remet à zéro chaque nouveau jour. → `bot_messages_used` + `bot_reset_date`.
- **RG05** : Un administrateur peut modifier le rôle d'autres utilisateurs, mais pas le sien.
- **RG06** : Un administrateur peut supprimer des utilisateurs, mais pas son propre compte.

### Conversations
- **RG07** : Une conversation est privée (exactement 2 membres) ou de groupe (≥ 2 membres). → Enum `type_conv`.
- **RG08** : Il ne peut exister qu'une seule conversation privée entre deux utilisateurs donnés. → `findPrivate()` + redirection.
- **RG09** : Un utilisateur ne peut pas créer une conversation avec lui-même. → Vérification applicative.
- **RG10** : Un utilisateur ne peut lire ou envoyer des messages que dans ses propres conversations. → `findForUser()` retourne NULL si non-membre.
- **RG11** : Le titre est obligatoire pour un groupe, absent (NULL) pour une conversation privée.

### Messages
- **RG12** : Un message appartient à exactement une conversation. → FK `conversation_id` NOT NULL.
- **RG13** : Un message texte ne peut pas dépasser 5 000 caractères.
- **RG14** : Un fichier uploadé ne peut pas dépasser 20 Mo.
- **RG15** : Extensions autorisées : jpg, jpeg, png, gif, webp, mp4, mov, webm.
- **RG16** : Le type MIME réel est vérifié côté serveur (pas seulement l'extension du nom).
- **RG17** : Un message de type `gif` contient une URL GIPHY dans `contenu`.
- **RG18** : Un message de type `media` contient le chemin relatif dans `media_path`.

### Amis
- **RG19** : Un utilisateur ne peut pas s'envoyer une demande à lui-même.
- **RG20** : Il ne peut exister qu'une seule demande entre deux utilisateurs (dans n'importe quel sens). → `UNIQUE(sender_id, receiver_id)` + vérification dans les deux sens.
- **RG21** : Refuser une demande la supprime définitivement.
- **RG22** : Retirer un ami supprime la ligne `accepted` dans les deux sens.

---

## 3. MCD — Modèle Conceptuel des Données

Le MCD représente les entités (rectangles) et leurs associations (ovales) **sans contrainte technique**.

### Notation (cours EMSI / Merise 2)
- Rectangle = Entité, identifiant souligné en haut
- Ovale = Association (nommée par un verbe), peut porter des attributs
- Cardinalités `min,max` lues depuis l'entité vers l'association
- Héritage : flèche de la sous-entité vers la super-entité, avec contrainte (DT / DP / ST / SP)

```
┌───────────────────────────┐
│        UTILISATEUR        │
├───────────────────────────┤
│ id_utilisateur (souligné) │
│ nom                       │
│ prenom                    │
│ email                     │
│ password                  │
│ role                      │
│ avatar                    │
│ bot_messages_used         │
│ bot_reset_date            │
│ date_inscription          │
└──────┬────────────┬───────┘
       │            │
  1,n  │            │  0,n
       │            │
  ┌────┴────┐   ┌───┴──────────────────────────┐
  │PARTICIPE│   │      DEMANDE_AMI              │
  │   _A    │   ├──────────────────────────────┤
  │rejoint  │   │ id_demande (souligné)         │
  │   _le   │   │ statut_demande               │
  └────┬────┘   │ date_demande                 │
       │        │                              │
  1,n  │        │ 1,n ── UTILISATEUR ── 0,n    │
       │        │      (sender)  (receiver)    │
┌──────┴──────────────────────┐
│        CONVERSATION         │
├─────────────────────────────┤
│ id_conversation (souligné)  │
│ type_conv                   │
│ titre_conv                  │
│ date_creation_conv          │
│ date_modif_conv             │
└──────────────┬──────────────┘
               │ 1,n
               │
           ┌───┴───┐
           │CONTIENT│
           └───┬───┘
               │ 0,n (un message appartient à 1 conversation)
               │
┌──────────────┴──────────────┐
│          MESSAGE            │
├─────────────────────────────┤
│ id_message (souligné)       │
│ contenu                     │
│ type_message                │
│ media_path                  │
│ media_type                  │
│ date_envoi                  │
└──────────────┬──────────────┘
               │ 0,1 (un message est écrit par 0 ou 1 utilisateur)
           ┌───┴──────┐
           │ ECRIT_PAR│
           └───┬──────┘
               │
         (UTILISATEUR — référence ci-dessus)
```

**Association réflexive DEMANDE_AMI :**
Un UTILISATEUR peut envoyer des demandes à d'autres UTILISATEURS et en recevoir.
La même entité UTILISATEUR participe deux fois à l'association (sender et receiver).

```
            UTILISATEUR
           /            \
      1,n /              \ 0,n
         /                \
    (envoie)          (reçoit)
         \                /
          \  DEMANDE_AMI /
           \  id_demande /
            \ statut    /
             \date     /
              ---------
```

**Table NOVA_HISTORY :**
Entité associative entre UTILISATEUR et les messages NOVA (historique persistant).

```
┌────────────────────┐
│   NOVA_HISTORY     │
├────────────────────┤
│ id_nova (souligné) │
│ nova_role          │
│ nova_content       │
│ nova_created_at    │
└──────┬─────────────┘
       │ 0,n
   ┌───┴──────┐
   │ POSSEDE  │
   └───┬──────┘
       │ 1,1
  (UTILISATEUR)
```

### Cardinalités complètes

| Association | Entité A | Card. A | Entité B | Card. B | Attributs |
|---|---|---|---|---|---|
| PARTICIPE_A | UTILISATEUR | 1,n | CONVERSATION | 1,n | rejoint_le |
| CONTIENT | CONVERSATION | 1,n | MESSAGE | 1,1 | — |
| ECRIT_PAR | MESSAGE | 0,1 | UTILISATEUR | 0,n | — |
| DEMANDE_AMI (sender) | UTILISATEUR | 1,n | DEMANDE_AMI | — | id_demande, statut, date |
| DEMANDE_AMI (receiver) | UTILISATEUR | 0,n | DEMANDE_AMI | — | — |
| POSSEDE | UTILISATEUR | 1,1 | NOVA_HISTORY | 0,n | — |

---

## 4. MLD — Modèle Logique des Données

Le MLD traduit le MCD en tables relationnelles. Les associations N:N deviennent des tables pivot. La notation utilise `#` pour les clés étrangères (FK).

```
UTILISATEUR (id_utilisateur, nom, prenom, email*, password, role,
             avatar, bot_messages_used, bot_reset_date, date_inscription)
  * email → UNIQUE

CONVERSATION (id_conversation, type_conv, titre_conv,
              date_creation_conv, date_modif_conv)

CONVERSATION_USER (id, #id_conversation, #id_utilisateur, rejoint_le)
  PK composite implicite : UNIQUE(id_conversation, id_utilisateur)
  → Table pivot de l'association N:N PARTICIPE_A

MESSAGE (id_message, contenu, type_message, media_path, media_type,
         date_envoi, #id_conversation, #id_utilisateur)
  id_utilisateur nullable (NULL = message système)

FRIEND_REQUEST (id_demande, #sender_id → UTILISATEUR,
                #receiver_id → UTILISATEUR, statut_demande, date_demande)
  UNIQUE(sender_id, receiver_id)

NOVA_HISTORY (id_nova, #id_utilisateur, nova_role, nova_content, nova_created_at)
```

**Clés étrangères et comportements ON DELETE :**

| Table | FK | Référence | ON DELETE |
|---|---|---|---|
| conversation_user | id_conversation | conversations(id) | CASCADE |
| conversation_user | id_utilisateur | utilisateurs(id) | CASCADE |
| messages | id_conversation | conversations(id) | CASCADE |
| messages | id_utilisateur | utilisateurs(id) | SET NULL |
| friend_requests | sender_id | utilisateurs(id) | CASCADE |
| friend_requests | receiver_id | utilisateurs(id) | CASCADE |
| nova_history | id_utilisateur | utilisateurs(id) | CASCADE |

---

## 5. MPD — Modèle Physique des Données

Le MPD est l'implémentation SQL exacte dans MySQL 8+ / MariaDB.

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
    UNIQUE KEY uq_conv_user (conversation_id, user_id),
    FOREIGN KEY (conversation_id) REFERENCES conversations(id)  ON DELETE CASCADE,
    FOREIGN KEY (user_id)         REFERENCES utilisateurs(id)   ON DELETE CASCADE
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
    FOREIGN KEY (conversation_id) REFERENCES conversations(id)  ON DELETE CASCADE,
    FOREIGN KEY (user_id)         REFERENCES utilisateurs(id)   ON DELETE SET NULL,
    INDEX idx_conv_time (conversation_id, envoye_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE friend_requests (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT UNSIGNED NOT NULL,
    receiver_id INT UNSIGNED NOT NULL,
    status      ENUM('pending','accepted') NOT NULL DEFAULT 'pending',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                         ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_friend_pair (sender_id, receiver_id),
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
    INDEX idx_nova_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Index de performance :**
- `INDEX idx_conv_time (conversation_id, envoye_le)` → optimise le polling (`WHERE conversation_id=X AND envoye_le > Y`)
- `INDEX idx_nova_user (user_id, created_at)` → charge l'historique NOVA efficacement

**Passage des contraintes inter-associations au MPD :**
Les contraintes symboliques du MCD (X, T, I, S) ne se traduisent pas directement en SQL — elles deviennent des règles d'intégrité applicatives (vérifications dans le code PHP) ou des triggers MySQL.

---

## 6. MCT — Modèle Conceptuel des Traitements

Le MCT répond à « **Quoi faire ?** » sans préciser qui ni quand.
Il est composé de : **Événements** (ovales) → **Synchronisation** → **Opération** (rectangle) → **Règle d'émission** → **Résultats** (ovales).

### MCT 1 — S'authentifier

```
  [Formulaire soumis]
         │
         ▼
 ┌───────────────────────┐
 │ VÉRIFIER IDENTITÉ     │
 │ · Chercher par email  │
 │ · password_verify()   │
 │ · Ouvrir la session   │
 └──────────┬────────────┘
       OUI  │  NON
      ┌─────┴─────┐
      ▼           ▼
 [Accès accordé] [Erreur affichée]
 → chat.php      → login.php
```

### MCT 2 — S'inscrire

```
  [Formulaire inscription soumis]
              │
              ▼
 ┌────────────────────────────────┐
 │ CRÉER COMPTE                   │
 │ · Valider champs               │
 │ · Vérifier email non existant  │
 │ · password_hash()              │
 │ · INSERT utilisateurs          │
 │ · Ouvrir la session            │
 └──────────────┬─────────────────┘
      OK        │  Email pris
    ┌───────────┴────────────┐
    ▼                        ▼
 [Compte créé]          [Erreur email]
 → chat.php             → register.php
```

### MCT 3 — Envoyer un message

```
  [Formulaire message soumis]
              │
              ▼
 ┌────────────────────────────────────┐
 │ VALIDER ET ENREGISTRER MESSAGE     │
 │ · Vérifier appartenance conv.      │
 │ · Selon type :                     │
 │     texte  → valider longueur      │
 │     GIF    → valider URL           │
 │     média  → valider MIME + taille │
 │ · INSERT messages                  │
 │ · UPDATE conversations.updated_at  │
 └──────────────┬─────────────────────┘
   Valide  │  Non-membre  │  Invalide
      ┌────┴────┐    ┌────┴────┐
      ▼         ▼    ▼         ▼
  [Message  [Redirect] [Erreur
   sauvegardé] chat.php  affichée]
```

### MCT 4 — Polling des messages (2 secondes)

```
  [Minuterie JS : toutes les 2 s]
              │
              ▼
 ┌────────────────────────────────┐
 │ RÉCUPÉRER NOUVEAUX MESSAGES    │
 │ · Vérifier session             │
 │ · Vérifier appartenance        │
 │ · SELECT msgs WHERE t > lastTs │
 │ · Formater en JSON             │
 └──────────────┬─────────────────┘
   Nouveaux  │  Vide   │  Non auth
      ┌──────┘    │    └──────┐
      ▼           ▼           ▼
   [JSON]      [JSON []]    [401]
   → JS affiche bulles
```

### MCT 5 — Gérer les amis

```
  [Action utilisateur : send / accept / decline / remove]
                     │
                     ▼
 ┌──────────────────────────────────────┐
 │ TRAITER DEMANDE D'AMITIÉ             │
 │ ENVOYER  → vérifier unicité          │
 │            INSERT friend_requests    │
 │ ACCEPTER → UPDATE status=accepted    │
 │ REFUSER  → DELETE request            │
 │ RETIRER  → DELETE accepted           │
 └────────────────────────┬─────────────┘
       Flash message       │
              ┌────────────┘
              ▼
         [Redirect chat.php]
```

### MCT 6 — Consulter NOVA (IA)

```
  [Message NOVA envoyé (AJAX POST)]
              │
              ▼
 ┌────────────────────────────────────────┐
 │ GÉNÉRER RÉPONSE IA                     │
 │ · Vérifier session + limite quotidienne│
 │ · Réinitialiser compteur si nouveau    │
 │   jour (bot_reset_date)                │
 │ · Charger historique depuis nova_hist. │
 │ · Appeler OpenRouter (essai modèles)   │
 │ · INSERT nova_history (user + reply)   │
 │ · INCREMENT bot_messages_used          │
 │ · Retourner JSON {reply, remaining}    │
 └────────────────────┬───────────────────┘
   Réponse OK │  Limite atteinte │  Erreur API
       ┌──────┘       │          └──────┐
       ▼              ▼                 ▼
  [JSON reply]  [JSON error]      [JSON error]
  JS affiche    limite             erreur réseau
```

---

## 7. MCTA — Modèle Conceptuel des Traitements Avancé (Merise 2)

Le MCTA **ouvre la boîte noire** du MCT et relie explicitement les opérations aux entités du MCD.
Notation : → Création · ↔ Mise à jour · ← Consultation · ✕ Suppression · C1 Condition · N Itération

### MCTA — Authentification

```
  [Formulaire POST login.php]
              │
              ▼
 ┌────────────────────────────────────────┐
 │ VÉRIFIER IDENTITÉ                      │
 │                                        │
 │  UTILISATEUR ←── (N) consulter email   │
 │  $_SESSION   →── créer données session │
 │                                        │
 │  C1 : password_verify() == true        │
 └────────────────────────────────────────┘
     C1 OUI            C1 NON
       │                  │
   Session créée    Erreur affichée
```

### MCTA — Envoi d'un message

```
  [POST send_message.php]
              │
              ▼
 ┌─────────────────────────────────────────────┐
 │ VALIDER ET ENREGISTRER MESSAGE               │
 │                                             │
 │  CONVERSATION ←── consulter (findForUser)   │  état avant: conversation existante
 │  MESSAGE      →── créer                     │  état après: message créé, conversation.updated_at modifiée
 │  CONVERSATION ↔── mettre à jour updated_at  │
 │                                             │
 │  C1 : user est membre de la conversation    │
 │  C2 : fichier valide (MIME + taille)        │
 └─────────────────────────────────────────────┘
   C1∧C2 OUI       C1 NON          C2 NON
      │               │               │
  Message créé    Redirect       Erreur fichier
```

### MCTA — NOVA (cycle complet)

```
  [AJAX POST nova.php]
         │
         ▼
 ┌─────────────────────────────────────────────────┐
 │ GÉNÉRER RÉPONSE IA                              │
 │                                                 │
 │  UTILISATEUR   ←── C1: vérifier bot_reset_date  │  état avant: bot_messages_used = N
 │  UTILISATEUR   ↔── reset si nouveau jour        │  état après: bot_messages_used = 0 (si reset)
 │  NOVA_HISTORY  ←── N: charger 10 derniers msgs  │
 │  [OpenRouter]  →← appel API externe             │
 │  NOVA_HISTORY  →── C2: créer user + assistant   │
 │  UTILISATEUR   ↔── incrémenter compteur         │  état après: bot_messages_used = N+1
 └─────────────────────────────────────────────────┘
   C2 OUI         C2 NON (limite)
     │                 │
 JSON reply       JSON error
```

---

## 8. MOT — Modèle Organisationnel des Traitements

Le MOT précise **qui** fait chaque opération, **où** et **quand**.
Colonnes = acteurs/postes de travail · Lignes = périodes · PF = Procédure Fonctionnelle · TM/TI/TA = Manuel/Interactif/Automatique

### MOT — Connexion et envoi de message

| Période | Visiteur (Navigateur) | Serveur PHP | Base de données MySQL |
|---|---|---|---|
| Accès initial | Saisit URL → GET / | PF1-TI : Vérifie session, redirige | — |
| Authentification | Saisit email + mdp → POST login.php | PF2-TI : password_verify, crée session | SELECT utilisateurs WHERE email=? |
| Navigation | Visite chat.php | PF3-TI : Charge conversations + users + friends | SELECT conversations, utilisateurs, friend_requests |
| Envoi message | Remplit formulaire → POST send_message.php | PF4-TI : Valide, crée Message, touche conv. | INSERT messages, UPDATE conversations |
| Polling (2 s) | JS fetch automatique | PF5-TA : Retourne JSON nouveaux messages | SELECT messages WHERE envoye_le > lastTs |

### MOT — NOVA

| Période | Utilisateur (Navigateur) | Serveur PHP | OpenRouter (API externe) |
|---|---|---|---|
| Chargement | Visite nova.php | PF1-TI : Recharge historique DB | SELECT nova_history |
| Envoi message | AJAX POST | PF2-TI : Reset quotidien, charge contexte | UPDATE utilisateurs (reset si besoin) |
| Appel IA | Attend réponse | PF3-TA : cURL vers OpenRouter | POST /chat/completions |
| Réception | JS affiche bulle | PF4-TI : Sauvegarde échange, incrémente | INSERT nova_history × 2, UPDATE bot_messages_used |

### MOT — Gestion des amis

| Période | Utilisateur A | Utilisateur B | Serveur PHP |
|---|---|---|---|
| Envoi demande | Clique "Add friend" → POST | — | PF1-TI : Vérifie unicité, INSERT friend_request |
| Réception | — | Voit badge sur chat.php | PF2-TI : Affiche demandes en attente |
| Acceptation | — | Clique "Accepter" → POST | PF3-TI : UPDATE status='accepted' |
| Messagerie | Clique "Message" → POST | — | PF4-TI : findPrivate() ou crée conv, redirect |

---

## 9. CVO — Cycle de Vie des Objets (Merise 2)

Le CVO décrit les états successifs d'une entité et les opérations qui les font changer.
Notation : `[ENTITÉ | état]` · Transitions = ovale d'opération

### CVO — UTILISATEUR

```
              [Création]
                  │
                  ▼
     ┌────────────────────────┐
     │ UTILISATEUR | inscrit  │  ← état initial (register.php)
     └─────────────┬──────────┘
                   │ Connexion réussie
                   ▼
     ┌────────────────────────┐
     │ UTILISATEUR | connecté │  ← session active
     └───┬──────────────┬─────┘
         │              │
         │ Déconnexion  │ Promotion admin
         │              ▼
         │  ┌──────────────────────────┐
         │  │ UTILISATEUR | admin      │
         │  └──────────────────────────┘
         │              │ Rétrogradation
         ▼              ▼
     ┌────────────────────────┐
     │ UTILISATEUR | déconnecté│ ← session détruite (logout.php)
     └───────────────┬────────┘
                     │ Suppression compte
                     ▼
              [État final — supprimé]
```

### CVO — MESSAGE

```
         [Formulaire envoyé]
                │
                ▼
  ┌─────────────────────────┐
  │ MESSAGE | en cours      │  ← validation en cours (send_message.php)
  └────────────┬────────────┘
        C1 OUI │  C1 NON (invalide / non-membre)
               │               │
               ▼               ▼
  ┌────────────────────┐  [Annulé — non créé]
  │ MESSAGE | sauvegardé│  ← INSERT réussi
  └────────────────────┘
  (état final — permanent)
```

### CVO — FRIEND_REQUEST

```
         [Bouton "Add friend"]
                │
                ▼
  ┌─────────────────────────────┐
  │ FRIEND_REQUEST | pending    │  ← INSERT avec status='pending'
  └────┬──────────────────┬─────┘
       │ Acceptée         │ Refusée
       ▼                  ▼
  ┌────────────────┐  [Supprimée — DELETE]
  │ FRIEND_REQUEST │
  │ | accepted     │
  └────────┬───────┘
           │ Retrait ami
           ▼
     [Supprimée — DELETE]
```

### CVO — NOVA_HISTORY

```
         [Message envoyé à NOVA]
                │
                ▼
  ┌──────────────────────────────────┐
  │ NOVA_HISTORY | message utilisateur│  ← INSERT role='user'
  └──────────────────────────────────┘
                │
                ▼ (réponse reçue)
  ┌──────────────────────────────────┐
  │ NOVA_HISTORY | réponse IA        │  ← INSERT role='assistant'
  └──────────────────────────────────┘
                │
                │ Clear history / suppression compte
                ▼
         [Supprimée — DELETE]
```

---

## 10. Passage MCD → MLD : règles de traduction

| Élément MCD | Traduction MLD |
|---|---|
| Entité | Table |
| Identifiant (souligné) | PRIMARY KEY AUTO_INCREMENT |
| Attribut | Colonne |
| Association 1:N | Clé étrangère dans la table du côté N |
| Association N:N | Table pivot avec deux FK (ex: conversation_user) |
| Association réflexive | Auto-référence FK (ex: friend_requests) |
| Cardinalité (0,1) | NULL autorisé sur la colonne |
| Cardinalité (1,1) | NOT NULL sur la colonne |
| Règle unicité | UNIQUE KEY |
| Intégrité référentielle | FOREIGN KEY ... ON DELETE CASCADE / SET NULL |
| Contrainte inter-associations | Vérification applicative (PHP) ou TRIGGER |
| CIF (intra-association) | Réduit la clé primaire de la table pivot |

---

## 11. Conception OOP — Diagramme UML de classes

RELAY utilise PHP OOP. Les classes suivent le style du cours (Downloads/php oop/client.php) :
propriétés publiques, constructeur `__construct`, méthodes statiques pour la BD.

**Notation UML :**  `+` public · `-` private · `$` statique · `<<create>>` constructeur

```
┌─────────────────────────────────────────────────────────────┐
│                        Utilisateur                          │
├─────────────────────────────────────────────────────────────┤
│ + id : int                                                  │
│ + nom : string                                              │
│ + prenom : string                                           │
│ + email : string                                            │
│ + password : string  ← bcrypt hash                         │
│ + role : string  ('user' | 'admin')                         │
│ + avatar : string | null                                    │
│ + bot_messages_used : int                                   │
│ + bot_reset_date : string | null                            │
│ $ botLimit : int = 10                                       │
├─────────────────────────────────────────────────────────────┤
│ + <<create>> __construct(prenom, nom, email, password)      │
│ + insertUtilisateur(pdo) : int                              │
│ $ findByEmail(pdo, email) : array | false                   │
│ $ findById(pdo, id) : array | false                         │
│ $ selectAll(pdo) : array                                    │
│ $ selectAllExcept(pdo, excludeId) : array                   │
│ $ updatePassword(pdo, id, newPassword) : void               │
│ $ updateRole(pdo, id, newRole) : void                       │
│ $ deleteById(pdo, id) : void                                │
│ $ getDailyBotCount(pdo, id) : int   ← resets daily         │
│ $ useBotMessage(pdo, id) : int      ← reset + increment    │
│ $ getInitials(prenom, nom) : string                         │
│ $ getFullName(prenom, nom) : string                         │
└─────────────────────────────────────────────────────────────┘
              ▲ 1 uses N
              │
┌─────────────────────────────────────────────────────────────┐
│                       Conversation                          │
├─────────────────────────────────────────────────────────────┤
│ + id : int                                                  │
│ + type : string  ('private' | 'group')                      │
│ + titre : string | null                                     │
│ + created_at : string                                       │
│ + updated_at : string                                       │
├─────────────────────────────────────────────────────────────┤
│ + <<create>> __construct(type, titre)                       │
│ + insertConversation(pdo) : int                             │
│ $ addMembers(pdo, convId, userIds[]) : void                 │
│ $ selectForUser(pdo, userId) : array                        │
│ $ findForUser(pdo, convId, userId) : array | false          │
│ $ getMembers(pdo, convId) : array                           │
│ $ findPrivate(pdo, userId1, userId2) : array | false        │
│ $ touch(pdo, convId) : void                                 │
└─────────────────────────────────────────────────────────────┘
              ▲ 1 contains N
              │
┌─────────────────────────────────────────────────────────────┐
│                         Message                             │
├─────────────────────────────────────────────────────────────┤
│ + id : int                                                  │
│ + conversation_id : int                                     │
│ + user_id : int | null                                      │
│ + contenu : string                                          │
│ + type : string  ('text' | 'gif' | 'media')                 │
│ + media_path : string | null                                │
│ + media_type : string | null  ('image' | 'video')           │
│ + envoye_le : string                                        │
├─────────────────────────────────────────────────────────────┤
│ + <<create>> __construct(convId, userId, contenu, type, …)  │
│ + insertMessage(pdo) : int                                  │
│ $ selectForConversation(pdo, convId) : array                │
│ $ selectAfter(pdo, convId, after) : array                   │
│ $ countAll(pdo) : int                                       │
│ $ getMediaUrl(mediaPath) : string | null                    │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│                      FriendRequest                          │
├─────────────────────────────────────────────────────────────┤
│ + id : int                                                  │
│ + sender_id : int                                           │
│ + receiver_id : int                                         │
│ + status : string  ('pending' | 'accepted')                 │
├─────────────────────────────────────────────────────────────┤
│ + <<create>> __construct(senderId, receiverId)              │
│ + insertRequest(pdo) : int                                  │
│ $ exists(pdo, userId1, userId2) : array | false             │
│ $ selectById(pdo, requestId) : array | false                │
│ $ accept(pdo, requestId, receiverId) : bool                 │
│ $ deleteById(pdo, requestId, receiverId) : void             │
│ $ removeFriendship(pdo, userId1, userId2) : void            │
│ $ getPendingReceived(pdo, userId) : array                   │
│ $ getSentPendingIds(pdo, userId) : array                    │
│ $ getFriendIds(pdo, userId) : array                         │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│                       NovaHistory                           │
├─────────────────────────────────────────────────────────────┤
│ (no instance properties — utility class)                    │
├─────────────────────────────────────────────────────────────┤
│ $ append(pdo, userId, role, content) : void                 │
│ $ load(pdo, userId, limit) : array                          │
│ $ clear(pdo, userId) : void                                 │
└─────────────────────────────────────────────────────────────┘
```

**Relations entre classes :**

```
Utilisateur  1 ─── N  Conversation   (via conversation_user pivot)
Conversation 1 ─── N  Message
Utilisateur  1 ─── N  Message        (user_id nullable → 0..N)
Utilisateur  1 ─── N  FriendRequest  (as sender)
Utilisateur  1 ─── N  FriendRequest  (as receiver)
Utilisateur  1 ─── N  NovaHistory
```

---

## 12. Diagramme de séquence — Connexion

```
Navigateur          PHP (login.php)              MySQL
    │                      │                       │
    │── GET /login.php ────►│                       │
    │◄── HTML formulaire ───│                       │
    │                      │                       │
    │── POST (email, mdp) ─►│                       │
    │                      │── SELECT email=? ────►│
    │                      │◄── row (ou false) ────│
    │                      │                       │
    │                      │  password_verify()     │
    │                      │                       │
    │◄── 302 → chat.php ───│  [si OK]              │
    │◄── 200 + erreur ──────│  [si KO]              │
```

---

## 13. Diagramme de séquence — Envoi + polling d'un message

```
Alice (Browser)     send_message.php      MySQL       Bob (Browser)
      │                    │                │               │
      │── POST message ───►│                │               │
      │                    │── INSERT msg ─►│               │
      │                    │◄─── OK ─────── │               │
      │◄── 302 → conv ─────│                │               │
      │                    │                │               │
      │   [2 secondes — polling automatique de Bob]         │
      │                    │                │               │
      │                    │                │◄── GET poll ──│
      │                    │                │  ?after=ts    │
      │                    │── SELECT msgs ─►│               │
      │                    │◄── new rows ───│               │
      │                    │── JSON [{…}] ─────────────────►│
      │                    │                │  buildBubble()│
      │                    │                │  scroll down  │
```

---

## 14. Comparaison MERISE ↔ UML pour RELAY

| Aspect | MERISE 2 (ce document) | UML (classes PHP) |
|---|---|---|
| Modélise | Structure des données, traitements métier | Classes PHP, méthodes, relations de code |
| Entité UTILISATEUR | Entité avec attributs métier | Classe `Utilisateur` avec propriétés + méthodes |
| Association N:N | Table pivot `conversation_user` | Méthode statique `Conversation::addMembers()` |
| Règle métier | RG10 : non-membre ne peut pas lire | `findForUser()` retourne false → redirect |
| Traitements | MCT/MCTA : opérations + événements | Méthodes `insertMessage()`, `selectAfter()` |
| États | CVO : pending → accepted → supprimé | Champ `status` dans `FriendRequest` |
