# RELAY — Instant Messaging App

A school project — a simple chat application built with **native PHP and MySQL**.
No frameworks. The code is written to be easy to understand and explain.

---

## What it does

- Register, log in, log out
- Private chats and group chats
- Send text, images, videos, and GIFs
- Messages update every 2 seconds (no page reload)
- Friend system (send, accept, decline, remove)
- NOVA — an AI assistant powered by OpenRouter
- Admin dashboard (manage users, see stats)
- Account settings (change password, delete account)
- 3 languages: French, English, Arabic (RTL)
- Dark and light theme

---

## Built with

- PHP 8.2 (no framework, just plain PHP)
- MySQL / MariaDB
- Bootstrap 5 (loaded from CDN)
- Bootstrap Icons (CDN)
- Vanilla JavaScript

---

## How to run it (XAMPP)

**1.** Put the `relayv2` folder inside `C:\xampp\htdocs\`

**2.** Open XAMPP and start **Apache** and **MySQL**

**3.** Open phpMyAdmin at `http://localhost/phpmyadmin`
   → Click **Import** → choose `database.sql` → click **Go**

**4.** Copy `config.example.php` and rename the copy to `config.php`

**5.** Open `http://localhost/relayv2` in your browser

---

## Demo accounts

After importing `database.sql`, these accounts exist (password: `Demo1234`):

| Email | Role |
|---|---|
| admin@relay.local | admin |
| alice@relay.local | user |
| bob@relay.local | user |

---

## How to add API keys

Open `config.php` and paste your keys:

```php
// Get a free GIPHY key at: developers.giphy.com
define('GIPHY_KEY', 'paste your key here');

// Get a free OpenRouter key at: openrouter.ai
define('OPENROUTER_KEY', 'paste your key here');

// Change the AI model (free models at openrouter.ai/models?q=:free)
define('NOVA_MODEL', 'liquid/lfm-3-1.7b:free');
```

`config.php` is in `.gitignore` so it never gets pushed to GitHub.

---

## Project structure

```
relayv2/
├── assets/          CSS and JavaScript
├── docs/            MERISE documentation and diagrams
├── uploads/         Files uploaded by users
│
├── config.php       Your local settings (not on GitHub)
├── db.php           Database connection
├── classes.php      PHP OOP classes (Utilisateur, Conversation, etc.)
├── functions.php    Helper functions used everywhere
├── translations.php All text in French, English, Arabic
│
├── login.php        Login page
├── register.php     Registration page
├── chat.php         Main page (conversation list)
├── conversation.php View a conversation
├── nova.php         NOVA AI chat
├── admin.php        Admin dashboard
└── ...              (other pages)
```

---

## Make yourself an admin

Option 1 — log in with `admin@relay.local` / `Demo1234`

Option 2 — in phpMyAdmin, find your row in the `utilisateurs` table and change `role` from `user` to `admin`
