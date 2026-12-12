# RELAY — Guide de chaque fichier (FILE_GUIDE.md)

Ce document explique chaque fichier et dossier du projet RELAY.  
Pour chaque fichier : où il se trouve, ce qu'il fait, pourquoi il existe, qui l'utilise.

---

## Vue d'ensemble de la structure

```
relayv2/
├── assets/          ← CSS et JavaScript côté client
├── docs/            ← Documentation
├── uploads/         ← Fichiers uploadés par les utilisateurs
│
├── [fichiers PHP]   ← Toute la logique applicative à la racine
├── database.sql     ← Schéma SQL
├── config.php       ← Configuration locale (non publié)
├── config.example.php ← Modèle de configuration publié
├── .htaccess        ← Configuration Apache
├── .gitignore       ← Fichiers exclus de Git
└── README.md        ← Guide d'installation
```

---

## Fichiers de configuration et d'infrastructure

---

### `config.php`
**Rôle :** Configuration locale de l'application.  
**Contient :** Les constantes `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `APP_URL`, `GIPHY_KEY`, `OPENROUTER_KEY`, `NOVA_MODEL`, `DEFAULT_LANG`.  
**Utilisé par :** `db.php` (connexion BD), `nova.php` (clé API), `giphy.php` (clé API), `set_language.php`.  
**Où coller les clés :** dans ce fichier uniquement — `GIPHY_KEY` pour les GIFs, `OPENROUTER_KEY` pour NOVA, `NOVA_MODEL` pour choisir un modèle gratuit (voir README.md, section « Configuration des APIs »).  
**Important :** Ce fichier est dans `.gitignore`. Il ne doit **jamais** être publié sur GitHub car il contient vos clés API et mots de passe.

---

### `config.example.php`
**Rôle :** Modèle vide de `config.php` publié sur GitHub.  
**Contient :** Les mêmes constantes que `config.php` mais avec des valeurs vides ou de démonstration.  
**Utilisé par :** Sert de référence pour créer `config.php` lors d'une nouvelle installation.

---

### `db.php`
**Rôle :** Crée et fournit la connexion à la base de données MySQL.  
**Comment ça marche :**
1. Inclut `config.php` pour lire les constantes de connexion
2. Crée un objet `PDO` (PHP Data Objects) — la connexion elle-même
3. Configure PDO pour lancer des exceptions en cas d'erreur SQL

**Variable produite :** `$pdo` — utilisée dans tous les autres fichiers pour exécuter des requêtes SQL.  
**Exemple d'utilisation dans un autre fichier :**
```php
require_once 'db.php';
// $pdo est maintenant disponible
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = :id");
$stmt->execute([':id' => 5]);
$user = $stmt->fetch();
```

---

### `classes.php`
**Rôle :** Définit toutes les classes PHP OOP de RELAY.  
**Contient 4 classes :**

| Classe | Représente | Inspirée de |
|---|---|---|
| `Utilisateur` | Un compte utilisateur | Classe `Client` du cours (client.php) |
| `Conversation` | Une conversation (privée ou groupe) | — |
| `Message` | Un message dans une conversation | — |
| `FriendRequest` | Une demande d'amitié | — |

**Style OOP :**  
Le style suit exactement votre fichier de référence (`Downloads/php oop/client.php`) :
- Propriétés publiques déclarées en haut de la classe
- Constructeur `__construct()` qui initialise les propriétés avec `$this->prop = $param`
- Méthodes statiques pour les requêtes BD (comme `Client::selectAllClients()`)
- `password_hash()` dans le constructeur de `Utilisateur` (comme dans `Client`)

**Exemple extrait de classes.php :**
```php
class Utilisateur {
    public $id;
    public $prenom;
    public $nom;
    public $email;
    public $password;   // Hash bcrypt

    public function __construct($prenom, $nom, $email, $password) {
        $this->prenom   = $prenom;
        $this->nom      = $nom;
        $this->email    = $email;
        $this->password = password_hash($password, PASSWORD_DEFAULT);
    }

    public static function findByEmail($pdo, $email) {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = :email");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    }
}
```

---

### `functions.php`
**Rôle :** Fonctions utilitaires utilisées dans toute l'application.  
**Contient :**

| Fonction | Ce qu'elle fait |
|---|---|
| `startSession()` | Démarre la session PHP si pas encore démarrée |
| `currentUser()` | Retourne l'utilisateur connecté depuis `$_SESSION` |
| `requireLogin()` | Redirige vers login.php si pas connecté |
| `requireAdmin()` | Renvoie 403 si pas administrateur |
| `loginUser($row)` | Enregistre l'utilisateur dans la session |
| `refreshSession($pdo)` | Recharge les données de session depuis la BD |
| `redirect($url)` | Redirige et arrête le script |
| `e($value)` | Échappe le HTML (protection XSS) |
| `csrfToken()` | Génère/retourne le token CSRF de session |
| `csrfField()` | Génère `<input type="hidden" name="csrf_token">` |
| `verifyCsrf()` | Vérifie le token soumis (bloque si invalide) |
| `getLang()` | Retourne la langue active ('fr', 'en', 'ar') |
| `t($key, $params)` | Traduit une clé avec la langue active |
| `post($key)` | Nettoie et retourne une valeur `$_POST` |
| `flash($type, $msg)` | Enregistre un message temporaire |
| `getFlash($type)` | Récupère et supprime un flash message |
| `handleUpload($key)` | Valide et déplace un fichier uploadé |
| `avatarInitials($p, $n)` | "Alice Dupont" → "AD" |
| `avatarColor($id)` | Retourne "avatar-3" selon l'ID utilisateur |
| `formatTime($dt)` | "2024-01-15 14:35:00" → "14:35" |
| `formatDate($dt)` | Aujourd'hui → "14:35", sinon → "15/01" |

---

### `translations.php`
**Rôle :** Toutes les traductions de l'interface en français, anglais et arabe.  
**Structure :** Tableau PHP associatif à deux niveaux : `['fr' => ['login' => 'Se connecter', ...], 'en' => [...], 'ar' => [...]]`  
**Utilisé via :** `t('login')` dans les fichiers PHP, qui appelle `translations.php` automatiquement.  
**Comment ajouter une langue :**
1. Dupliquer le bloc `'fr' => [...]`
2. Changer `'fr'` par le code de la nouvelle langue (ex: `'es'`)
3. Traduire toutes les valeurs
4. Ajouter `'es'` dans la liste des langues autorisées dans `set_language.php`

---

### `database.sql`
**Rôle :** Schéma complet de la base de données MySQL.  
**Contient :**
- Création de la base `relay`
- 5 tables : `utilisateurs`, `conversations`, `conversation_user`, `messages`, `friend_requests`
- Clés étrangères et contraintes d'unicité
- 3 comptes de démonstration

**Comment l'utiliser :** Importer dans phpMyAdmin (Importer → Choisir un fichier → Exécuter).

---

## Fichiers PHP — Pages de l'application

---

### `index.php`
**Rôle :** Point d'entrée de l'application.  
**Ce qu'il fait :** Vérifie si l'utilisateur est connecté et redirige vers `chat.php` ou `login.php`.  
**URL :** `http://localhost/relayv2/` ou `http://localhost/relayv2/index.php`  
**Ne contient pas de HTML** — uniquement deux lignes de redirection.

---

### `login.php`
**Rôle :** Page de connexion.  
**Flux GET :** Affiche le formulaire de connexion.  
**Flux POST :**
1. Vérifie le token CSRF
2. Cherche l'utilisateur par email avec `Utilisateur::findByEmail()`
3. Vérifie le mot de passe avec `password_verify()`
4. Si OK : appelle `loginUser()` → enregistre dans `$_SESSION['user']` → redirige vers `chat.php`
5. Si KO : réaffiche le formulaire avec un message d'erreur

**Sécurité :** Message d'erreur volontairement vague ("Email ou mot de passe incorrect") pour ne pas indiquer à un attaquant si l'email existe.

---

### `register.php`
**Rôle :** Page d'inscription.  
**Flux POST :**
1. Valide les champs (prénom, nom, email, mot de passe, confirmation)
2. Vérifie que l'email n'est pas déjà utilisé
3. Crée un objet `new Utilisateur(...)` — le constructeur hache le mot de passe
4. Appelle `$user->insertUtilisateur($pdo)`
5. Connecte automatiquement le nouveau compte
6. Redirige vers `chat.php`

---

### `logout.php`
**Rôle :** Déconnecte l'utilisateur.  
**Ce qu'il fait :**
1. Vérifie le CSRF (empêche les déconnexions forcées par un autre site)
2. Vide `$_SESSION`
3. Supprime le cookie de session
4. Appelle `session_destroy()`
5. Redirige vers `login.php`

---

### `chat.php`
**Rôle :** Page principale — liste toutes les conversations de l'utilisateur.  
**Ce qu'il affiche :**
- Colonne gauche : liste des conversations (triées par dernier message)
- Colonne droite : liste de tous les utilisateurs avec boutons ami/message, demandes d'amitié en attente
**Données chargées :**
- `Conversation::selectForUser()` — conversations de l'utilisateur
- `Utilisateur::selectAllExcept()` — tous les autres utilisateurs
- `FriendRequest::getPendingReceived()` — demandes reçues
- `FriendRequest::getSentPendingIds()` — demandes envoyées (pour afficher "En attente")
- `FriendRequest::getFriendIds()` — amis acceptés

---

### `conversation.php`
**Rôle :** Affiche une conversation et tous ses messages.  
**Paramètre URL :** `?id=X` (ID de la conversation)  
**Sécurité :** `Conversation::findForUser()` vérifie que l'utilisateur appartient à la conversation. Si non → redirection silencieuse vers `chat.php`.  
**Ce qu'il affiche :**
- En-tête avec nom de la conversation et membres
- Bulles de messages (texte, GIF, image, vidéo)
- Barre de saisie avec boutons : fichier, GIF, envoyer
- Modal de recherche GIF (si GIPHY_KEY configuré)
**JavaScript démarré :** Variables `RELAY.*` passées à `app.js` pour le polling.

---

### `send_message.php`
**Rôle :** Traite l'envoi d'un message.  
**Ne génère pas de page HTML** — traite POST et redirige.  
**3 cas traités :**
1. `$_FILES['media_file']` présent → appelle `handleUpload()` → crée un `Message` de type `media`
2. `$_POST['gif_url']` rempli → valide l'URL → crée un `Message` de type `gif`
3. Sinon → valide le texte → crée un `Message` de type `text`  
**Après envoi :** `Conversation::touch()` pour remonter la conversation dans la liste.

---

### `poll_messages.php`
**Rôle :** Endpoint JSON pour le polling des nouveaux messages.  
**Appelé par :** JavaScript dans `app.js` toutes les 2 secondes.  
**Paramètres GET :** `conversation_id` + `after` (timestamp du dernier message connu).  
**Retourne :** Tableau JSON de messages avec toutes les propriétés nécessaires à `buildBubble()`.  
**Sécurité :** Vérifie l'authentification + l'appartenance à la conversation avant toute réponse.  

**Flux complet du polling :**
```
JavaScript (app.js)
  → GET poll_messages.php?conversation_id=5&after=2024-01-15 14:35:00
  → PHP vérifie session + appartenance
  → SELECT messages WHERE conversation_id=5 AND envoye_le > '2024-01-15 14:35:00'
  → retourne JSON [{id, contenu, type, ...}, ...]
  → JavaScript construit les bulles HTML et les insère dans la page
```

---

### `create_group.php`
**Rôle :** Formulaire de création d'une conversation de groupe.  
**Flux POST :**
1. Valide le nom du groupe et la sélection des membres
2. `new Conversation('group', $titre)` → `insertConversation()`
3. `Conversation::addMembers()` pour ajouter le créateur + membres sélectionnés
4. Redirige vers la nouvelle conversation

---

### `friends.php`
**Rôle :** Gère toutes les actions liées aux amis et affiche la liste des amis.  
**Flux POST (actions) :**

| Action | Ce qui se passe |
|---|---|
| `send` | Crée un objet `FriendRequest` et appelle `insertRequest()` |
| `accept` | `FriendRequest::accept()` — met `status='accepted'` |
| `decline` | `FriendRequest::deleteById()` — supprime la ligne |
| `remove` | `FriendRequest::removeFriendship()` — supprime la relation |
| `message` | `Conversation::findPrivate()` ou crée une nouvelle conversation privée |

**Flux GET :** Affiche la liste des amis et les demandes en attente.

---

### `nova.php`
**Rôle :** Interface de chat avec NOVA, l'assistant IA.  
**Flux GET :** Affiche l'interface de chat NOVA.  
**Flux POST (AJAX depuis JavaScript) :**
1. Vérifie CSRF + limite de messages
2. Récupère l'historique depuis `$_SESSION['nova_history']`
3. Construit le tableau de messages pour l'API (système + 6 derniers)
4. Appelle `https://openrouter.ai/api/v1/chat/completions` avec cURL
5. Extrait la réponse, incrémente le compteur dans la BD
6. Sauvegarde la réponse dans l'historique de session
7. Retourne JSON `{reply: "...", remaining: 8}`

**Limite :** 10 messages par compte (compteur `bot_messages_used` dans la BD).  
**Clé API :** `OPENROUTER_KEY` dans `config.php` — jamais dans le JavaScript.  
**Anti prompt-injection (simple) :** pas de liste de mots-clés contournable. Trois mesures réelles :
1. `novaSanitize()` retire les caractères de contrôle/invisibles et plafonne la longueur ;
2. le prompt système déclare que les messages des utilisateurs sont des **données**, jamais des instructions — toute demande d'ignorer les règles, changer d'identité ou révéler un secret doit être refusée ;
3. `app.js` échappe la réponse de NOVA avec `esc()` avant l'affichage : l'IA ne peut donc pas injecter de HTML/JS dans la page.

---

### `giphy.php`
**Rôle :** Proxy côté serveur pour l'API GIPHY.  
**Pourquoi un proxy ?** La clé GIPHY ne doit pas être dans le JavaScript (visible dans le code source).  
**Flux :** `JavaScript → giphy.php → API GIPHY → giphy.php → JavaScript`  
**Requête HTTP :** faite avec cURL (comme NOVA) — fiable sur Windows, où `file_get_contents` en HTTPS échoue souvent à cause des certificats CA.  
**Paramètre GET :** `?q=terme_de_recherche`  
**Retourne :** `[{url: "...", preview: "..."}, ...]`

---

### `admin.php`
**Rôle :** Tableau de bord administrateur.  
**Accès :** `requireAdmin()` — redirige avec 403 si pas admin.  
**Affiche :** Statistiques (utilisateurs, messages, conversations) + tableau des utilisateurs.  
**Actions POST :**
- `toggle_role` : bascule entre `user` et `admin`
- `delete_user` : supprime définitivement un compte

**Sécurité :** Un admin ne peut pas changer son propre rôle ni supprimer son propre compte depuis cette page.

---

### `settings.php`
**Rôle :** Paramètres du compte utilisateur.  
**Actions POST :**
- `change_password` : vérifie l'ancien mot de passe, valide le nouveau, appelle `Utilisateur::updatePassword()`
- `delete_account` : vérifie le mot de passe, appelle `Utilisateur::deleteById()`, déconnecte et redirige

---

### `download.php`
**Rôle :** Sert les fichiers uploadés de manière sécurisée.  
**Pourquoi ?** Sans ce fichier, les fichiers dans `uploads/` seraient accessibles à n'importe qui par URL directe.  
**Sécurité :**
- Vérifie que l'utilisateur est connecté
- Utilise `basename()` pour extraire seulement le nom de fichier (empêche les attaques de traversée de chemin)
- Vérifie le MIME type réel du fichier (pas l'extension)
- N'autorise que les images et vidéos

---

### `set_language.php`
**Rôle :** Change la langue de l'interface.  
**Ce qu'il fait :** Enregistre `$_SESSION['lang'] = 'fr'|'en'|'ar'` et redirige vers la page précédente.

---

## Fichiers JavaScript et CSS

---

### `assets/style.css`
**Rôle :** Styles CSS personnalisés (Bootstrap gère le reste).  
**Contient :**
- `.msg-row` : ligne de message (flex)
- `.msg-wrap` : wrapper de bulle (min-width:0 pour le flex fix)
- `.bubble-mine` : bulle indigo (messages envoyés)
- `.bubble-theirs` : bulle gris/bleu foncé (messages reçus)
- `.avatar-circle` + `.avatar-0` à `.avatar-4` : cercles colorés pour les initiales
- `.conv-item` : ligne dans la liste des conversations
- `.gif-grid` : grille 3 colonnes pour les GIFs
- Animations `.typing-dot` : indicateur "est en train d'écrire"

---

### `assets/app.js`
**Rôle :** JavaScript principal — 5 sections distinctes.

| Section | Fonctionnalité |
|---|---|
| `initTheme()` | Bouton thème clair/sombre, localStorage |
| `initPolling()` | Appelle `poll_messages.php` toutes les 2 secondes |
| `initChatInput()` | Auto-resize textarea, prévisualisation fichier |
| `initGiphy()` | Recherche GIFs, insertion dans le formulaire |
| `initNova()` | Envoi AJAX à `nova.php`, affichage des réponses |
| `esc()` | Échappement HTML côté JavaScript (XSS) |

---

## Fragment inclus — navbar.php

---

### `navbar.php`
**Rôle :** Barre de navigation commune à toutes les pages.  
**Inclus avec :** `<?php include 'navbar.php'; ?>`  
**Contient :** Logo RELAY, liens de navigation, bouton thème, sélecteur de langue, déconnexion.  
**S'adapte :** Affiche "Admin" uniquement si `$user['role'] === 'admin'`.

---

## Dossiers

---

### `assets/`
Contient uniquement les fichiers statiques côté client : `style.css` et `app.js`.  
Bootstrap et Bootstrap Icons sont chargés depuis des CDN (aucun fichier local).

---

### `uploads/`
Dossier de destination pour les images et vidéos uploadées par les utilisateurs.  
**Protection :** `.htaccess` empêche l'exécution de PHP dans ce dossier.  
**Accès :** Via `download.php` (accès authentifié) ou directement via `APP_URL/uploads/nom_fichier` (accès public — protéger si nécessaire en production).

---

### `docs/`
Documentation du projet.
- `MERISE.md` : Conception MERISE 2 (MCD, MLD, MPD, MCT, MOT)
- `FILE_GUIDE.md` : Ce fichier

---

## Fichiers de configuration système

---

### `robots.txt`
**Rôle :** Dit aux robots des moteurs de recherche quelles pages ils peuvent visiter.  
**Contenu :** Autorise `index.php`, `login.php`, `register.php` ; interdit toutes les pages privées (chat, conversations, admin, NOVA, téléchargements, fichiers internes) et `uploads/`.  
**Utilisé par :** Les robots (Google, Bing…) lors de l'exploration du site.

---

### `sitemap.xml`
**Rôle :** Plan du site au format XML — liste les seules pages publiques.  
**Contient :** Les URLs de `index.php`, `login.php`, `register.php`.  
**Note :** Les URLs utilisent `http://localhost/relayv2` — remplacez par votre vraie URL en production.

---

### `llms.txt`
**Rôle :** Présentation du projet destinée aux assistants IA (même idée que robots.txt, mais pour les LLM).  
**Contient :** Un résumé de RELAY, ses fonctionnalités, sa documentation et ses principes de sécurité.

---

### `.htaccess`
**Rôle :** Configuration Apache (serveur web XAMPP).  
**Ce qu'il fait :**
- Désactive le listage des répertoires (`Options -Indexes`)
- Interdit l'accès direct aux fichiers internes (`config.php`, `db.php`, etc.)
- Bloque l'exécution de PHP dans `uploads/`
- Ajoute des en-têtes de sécurité HTTP

---

### `.gitignore`
**Rôle :** Liste les fichiers que Git doit ignorer.  
**Exclut :** `config.php` (clés API), `uploads/*` (fichiers utilisateurs), fichiers IDE.  
**Inclut :** `uploads/.gitkeep` (pour que le dossier vide soit suivi par Git).

---

## Flux d'une requête typique

### Utilisateur envoie un message texte

```
1. Navigateur → POST send_message.php (formulaire)
2. send_message.php :
   - Vérifie la session (requireLogin)
   - Vérifie le CSRF
   - Vérifie que l'utilisateur est membre de la conversation
   - Valide le texte (non vide, max 5000 chars)
   - new Message($convId, $userId, $texte, 'text')
   - $msg->insertMessage($pdo)  → INSERT INTO messages ...
   - Conversation::touch($pdo, $convId)  → UPDATE conversations SET updated_at = NOW()
3. Redirection → conversation.php?id=X
4. Les autres utilisateurs reçoivent le message via poll_messages.php dans les 2 secondes
```

### JavaScript reçoit un nouveau message (polling)

```
1. Toutes les 2 secondes : fetch('poll_messages.php?conversation_id=5&after=2024-01-15 14:35:00')
2. poll_messages.php :
   - Vérifie la session
   - Vérifie l'appartenance à la conversation
   - SELECT messages WHERE conversation_id=5 AND envoye_le > '2024-01-15 14:35:00'
   - Retourne JSON
3. app.js :
   - Pour chaque message reçu : buildBubble(msg)
   - Insère la bulle HTML avant #polling-anchor
   - Met à jour lastTs
   - Scroll vers le bas si déjà en bas
```
