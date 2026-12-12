# RELAY — Chat Application

A simple real-time chat app built with **PHP 8.2 / Laravel 12**, **Bootstrap 5**, and **vanilla JavaScript**.  
Built as a school project (3IIR — EMSI).

---

## Features

- 🔐 Register / Login / Logout (session-based auth)
- 💬 Private and group conversations
- ⚡ Real-time messages — JavaScript polls every 2 seconds, no page reload
- 🤖 **NOVA** — built-in AI assistant (OpenRouter / Mistral 7B), 10 messages per user
- 🖼️ GIF search via GIPHY (proxied through Laravel — API key never exposed)
- 📎 Image & video file uploads (jpg, png, gif, webp, mp4, mov, webm — max 20 MB)
- 👥 Friend requests — send, accept, decline, remove
- 🌙 Dark mode by default, toggleable, saved to localStorage
- 🛡️ Anti-prompt injection for the AI bot

---

## Local Setup (XAMPP on Windows)

### Requirements
- XAMPP with PHP 8.2+ and MariaDB running
- Composer (available at `C:\xampp\php\composer`)

### Steps

**1. Clone the repository**
```bash
git clone https://github.com/YOUR_USERNAME/relay.git
cd relay
```

**2. Install PHP dependencies**
```
C:\xampp\php\php.exe C:\xampp\php\composer install
```

**3. Copy the environment file**
```
copy .env.example .env
```

**4. Edit `.env`** — fill in your values:
```
DB_DATABASE=relay
DB_USERNAME=root
DB_PASSWORD=          ← leave empty for default XAMPP

GIPHY_API_KEY=your_giphy_key_here
OPENROUTER_API_KEY=your_openrouter_key_here
```

**5. Generate the app key**
```
C:\xampp\php\php.exe artisan key:generate
```

**6. Create the database** in phpMyAdmin:
- Open `http://localhost/phpmyadmin`
- Click **New** → name it `relay` → click **Create**

**7. Run migrations**
```
C:\xampp\php\php.exe artisan migrate
```

**8. Create the storage symlink** (makes uploaded files accessible in the browser)
```
C:\xampp\php\php.exe artisan storage:link
```

**9. Open the app**
```
http://localhost/relay/public
```

---

## Getting API Keys

### GIPHY (free)
1. Go to [developers.giphy.com](https://developers.giphy.com)
2. Create an account → Create an App → choose SDK → get your API key
3. Paste it in `.env` as `GIPHY_API_KEY`

### OpenRouter (free tier available)
1. Go to [openrouter.ai](https://openrouter.ai)
2. Sign up → go to Keys → create a new key
3. Paste it in `.env` as `OPENROUTER_API_KEY`
4. The app uses `mistralai/mistral-7b-instruct:free` by default (no credits needed)

---

## Deploying to Wasmer.io

> ⚠️ **Current status:** Wasmer runs WebAssembly (WASM) runtimes. As of 2026, **PHP/Laravel apps cannot be deployed directly to Wasmer** without compiling PHP to WASM — which is an advanced, unstable process not suitable for a school project.

### What Wasmer actually is
Wasmer is a **WebAssembly runtime**, not a traditional PHP web host. It is designed for running `.wasm` binaries, not Laravel applications served by Apache/Nginx + PHP-FPM.

### What to use instead (simplest options)

| Platform | PHP Support | Free tier | Database included | Setup time |
|---|---|---|---|---|
| **Railway.app** | ✅ Full PHP/Laravel | ✅ $5 credit/month | ✅ MySQL included | ~20 minutes |
| **Render.com** | ✅ via Docker | ✅ Free web service | ✅ PostgreSQL free | ~30 minutes |
| **InfinityFree** | ✅ PHP + MySQL | ✅ Completely free | ✅ MySQL | ~15 minutes |
| **000webhost** | ✅ PHP + MySQL | ✅ Completely free | ✅ MySQL | ~15 minutes |

### Recommended: Railway.app

Railway is the closest to "just works" for Laravel:

1. Push this repo to GitHub (see below)
2. Go to [railway.app](https://railway.app) → New Project → Deploy from GitHub
3. Add a **MySQL** plugin to your project
4. Set environment variables in Railway dashboard (same as your `.env` but with production DB credentials from Railway)
5. Add a `nixpacks.toml` or `Procfile` — Railway auto-detects PHP

### For the online database
Whatever host you choose, you need a **MySQL/MariaDB database** accessible from the internet (not your local XAMPP). The host provides connection details — plug them into `.env`:
```
DB_HOST=your-host-db-server.com
DB_PORT=3306
DB_DATABASE=your_db_name
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password
```
Then run `php artisan migrate` against that remote database.

---

## Project Structure

```
app/
  Http/Controllers/
    AuthController.php          ← register, login, logout
    ConversationController.php  ← list/create conversations
    MessageController.php       ← send messages, file uploads, polling
    BotController.php           ← NOVA AI chat
    GiphyController.php         ← GIF search proxy
    FriendController.php        ← friend requests
  Models/
    Utilisateur.php             ← user (extends Authenticatable)
    Conversation.php            ← chat thread
    Message.php                 ← one message (text/gif/media)
    FriendRequest.php           ← friend request
  Services/
    GiphyService.php            ← GIPHY API wrapper
    NovaService.php             ← OpenRouter/NOVA AI wrapper

database/migrations/            ← 7 migration files defining all tables
resources/views/                ← Blade templates (Bootstrap 5)
public/css/app.css              ← custom styles
public/js/app.js                ← dark mode toggle
routes/web.php                  ← all URL routes
```

---

## PHP Classes (OOP — for the oral defense)

| Class | Purpose |
|---|---|
| `Utilisateur` | Represents a user account. Has friends, conversations, messages. |
| `Conversation` | Represents a chat thread (private or group). Has members and messages. |
| `Message` | One message: text, GIF, or uploaded file. Knows if it's a GIF/media. |
| `FriendRequest` | A friend request between two users with a status (pending/accepted/declined). |
| `GiphyService` | Calls the GIPHY API and returns GIF URLs. API key stays on the server. |
| `NovaService` | Calls OpenRouter AI, blocks prompt injection, enforces the 10-message limit. |

---

*RELAY — School project 2026*
