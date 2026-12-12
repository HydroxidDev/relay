# RELAY — Application de messagerie instantanée

RELAY est une application de messagerie instantanée construite en **PHP natif orienté objet**, sans framework. Elle permet aux utilisateurs de s'inscrire, d'envoyer des messages privés ou en groupe, de partager des fichiers et des GIFs, et de discuter avec un assistant IA appelé **NOVA**.

---

## Technologies utilisées

| Technologie | Rôle |
|---|---|
| PHP 8.2+ | Logique serveur, classes OOP, sessions |
| MySQL / MariaDB | Base de données relationnelle |
| HTML5 | Structure des pages |
| CSS3 | Mise en forme personnalisée |
| Bootstrap 5.3 (CDN) | Interface responsive, thème clair/sombre |
| Bootstrap Icons (CDN) | Icônes vectorielles |
| JavaScript (vanilla) | Polling, thème, GIFs, NOVA AJAX |
| OpenRouter API | Intelligence artificielle (NOVA) |
| GIPHY API | Recherche et envoi de GIFs |

---

## Prérequis

- **XAMPP** (Apache + MySQL + PHP 8.2+) — [télécharger](https://www.apachefriends.org/)
- Un navigateur web moderne
- Optionnel : une clé API [GIPHY](https://developers.giphy.com/) et/ou [OpenRouter](https://openrouter.ai/)

---

## Installation

### Étape 1 — Cloner ou copier le projet

Placez le dossier `relayv2` dans le répertoire `htdocs` de XAMPP :

```
C:\xampp\htdocs\relayv2\
```

### Étape 2 — Démarrer XAMPP

Ouvrez le **Panneau de contrôle XAMPP** et démarrez :
- **Apache** (serveur web)
- **MySQL** (base de données)

### Étape 3 — Créer la base de données

1. Ouvrez votre navigateur et allez sur : `http://localhost/phpmyadmin`
2. Cliquez sur **Importer** dans le menu du haut
3. Cliquez sur **Choisir un fichier** et sélectionnez `database.sql` (à la racine du projet)
4. Cliquez sur **Exécuter**

La base de données `relay` sera créée avec toutes les tables et trois comptes de démonstration.

> **Comptes de démonstration** (mot de passe : `Demo1234`)
> - Admin : `admin@relay.local`
> - Alice : `alice@relay.local`
> - Bob : `bob@relay.local`

### Étape 4 — Configurer l'application

Copiez le fichier `config.example.php` et renommez la copie `config.php` :

```
Copier : config.example.php
Renommer en : config.php
```

Ouvrez `config.php` et vérifiez les paramètres :

```php
define('DB_HOST', 'localhost');  // Presque toujours localhost avec XAMPP
define('DB_NAME', 'relay');      // Nom de la base créée à l'étape 3
define('DB_USER', 'root');       // Utilisateur MySQL (root par défaut dans XAMPP)
define('DB_PASS', '');           // Mot de passe MySQL (vide par défaut dans XAMPP)
define('APP_URL', 'http://localhost/relayv2');  // URL de base
```

### Étape 5 — Lancer l'application

Ouvrez votre navigateur et accédez à :

```
http://localhost/relayv2
```

Vous serez redirigé automatiquement vers la page de connexion.

---

## Configuration des APIs (optionnel)

**Où coller les clés : dans `config.php`, à la racine du projet** (jamais dans le JavaScript, jamais sur GitHub — le fichier est ignoré par Git).

### GIPHY (GIFs)

1. Créez un compte sur [developers.giphy.com](https://developers.giphy.com/)
2. Créez une application et copiez la clé API
3. Dans `config.php`, collez la clé **entre les guillemets** de cette ligne :

```php
define('GIPHY_KEY', 'collez_votre_cle_giphy_ici');
```

### NOVA AI (OpenRouter)

1. Créez un compte sur [openrouter.ai](https://openrouter.ai/)
2. Dans **Settings → API Keys**, créez une clé (elle commence par `sk-or-`)
3. Dans `config.php`, collez la clé **entre les guillemets** de cette ligne :

```php
define('OPENROUTER_KEY', 'collez_votre_cle_openrouter_ici');
```

### Choisir un modèle gratuit pour NOVA

1. Allez sur [openrouter.ai/models](https://openrouter.ai/models?q=:free)
2. Filtrez avec `:free` pour n'afficher que les modèles gratuits
3. Copiez l'identifiant du modèle (par ex. `meta-llama/llama-3.2-3b-instruct:free`)
4. Collez-le dans `config.php` :

```php
define('NOVA_MODEL', 'identifiant_du_modele_ici');
```

> Si NOVA renvoie des erreurs ou des réponses vides, revenez sur cette page,
> choisissez un autre modèle gratuit et mettez à jour `NOVA_MODEL`.
> Aucune autre modification de code n'est nécessaire.

---

## Créer un compte administrateur

**Option 1 — Utiliser le compte de démonstration**
Connectez-vous avec `admin@relay.local` / `Demo1234`.

**Option 2 — Promouvoir votre propre compte**
1. Créez un compte normal sur la page d'inscription
2. Allez dans phpMyAdmin → table `utilisateurs`
3. Trouvez votre ligne et changez `role` de `user` à `admin`
4. Sauvegardez

**Option 3 — Via l'interface admin**
Connectez-vous avec le compte admin de démo, allez sur `/admin.php`, et promouvez n'importe quel utilisateur.

---

## Structure du projet

```
relayv2/
│
├── assets/              ← CSS et JavaScript
│   ├── style.css
│   └── app.js
│
├── uploads/             ← Fichiers uploadés par les utilisateurs
│
├── docs/                ← Documentation
│   ├── MERISE.md
│   └── FILE_GUIDE.md
│
├── index.php            ← Point d'entrée (redirige)
├── login.php            ← Connexion
├── register.php         ← Inscription
├── logout.php           ← Déconnexion
├── navbar.php           ← Barre de navigation partagée (incluse)
├── chat.php             ← Liste des conversations (page principale)
├── conversation.php     ← Afficher une conversation
├── send_message.php     ← Traitement envoi de message (POST)
├── poll_messages.php    ← Polling JSON (appelé par JavaScript)
├── create_group.php     ← Créer un groupe
├── friends.php          ← Gestion des amis
├── nova.php             ← Assistant IA NOVA
├── giphy.php            ← Proxy GIF (JSON)
├── admin.php            ← Tableau de bord admin
├── settings.php         ← Paramètres du compte
├── download.php         ← Téléchargement sécurisé de fichiers
├── set_language.php     ← Changement de langue
├── db.php               ← Connexion PDO à MySQL
├── classes.php          ← Classes PHP OOP (Utilisateur, Conversation…)
├── functions.php        ← Fonctions utilitaires
├── translations.php     ← Traductions (fr, en, ar)
├── config.php           ← Configuration locale (non publié)
├── config.example.php   ← Modèle de configuration
├── database.sql         ← Schéma SQL complet
├── .htaccess            ← Configuration Apache
├── .gitignore           ← Fichiers exclus de Git
├── robots.txt           ← Règles pour les robots des moteurs de recherche
├── sitemap.xml          ← Plan des pages publiques
├── llms.txt             ← Présentation du projet pour les assistants IA
└── README.md            ← Ce fichier
```

---

## Fonctionnalités

| Fonctionnalité | Statut |
|---|---|
| Inscription / Connexion / Déconnexion | ✅ |
| Conversations privées | ✅ |
| Conversations de groupe | ✅ |
| Envoi de messages texte | ✅ |
| Envoi de GIFs (GIPHY) | ✅ (clé API requise) |
| Upload d'images et vidéos | ✅ |
| Polling 2 secondes (messages en temps réel) | ✅ |
| Système d'amis | ✅ |
| NOVA AI (OpenRouter) | ✅ (clé API requise) |
| Tableau de bord administrateur | ✅ |
| Paramètres du compte | ✅ |
| Thème clair / sombre | ✅ |
| Langues : Français, Anglais, Arabe (RTL) | ✅ |

---

## Sécurité

- Mots de passe hachés avec `password_hash()` (bcrypt)
- Requêtes préparées PDO (protection SQL injection)
- Protection CSRF sur tous les formulaires
- Vérification d'autorisation avant chaque accès aux données
- Validation des fichiers uploadés (extension + MIME)
- Clés API uniquement côté serveur (jamais dans le JavaScript)
- Sessions PHP sécurisées avec `session_regenerate_id()`

---

## Dépannage

**Erreur de connexion à la base de données**
→ Vérifiez que MySQL est démarré dans XAMPP et que `config.php` contient les bons identifiants.

**Page blanche ou erreur 500**
→ Activez les erreurs PHP en ajoutant en haut de `index.php` :
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

**Les GIFs ne fonctionnent pas**
→ Vérifiez que `GIPHY_KEY` est défini dans `config.php` et non vide.

**NOVA ne répond pas**
→ Vérifiez que `OPENROUTER_KEY` est défini dans `config.php`. Consultez les logs sur openrouter.ai.

---

## Licence

Projet scolaire — usage éducatif uniquement.
