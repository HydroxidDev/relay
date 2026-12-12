/**
 * RELAY — assets/app.js
 * JavaScript principal de l'application.
 *
 * Ce fichier gère :
 *  1. Thème sombre/clair (dark mode / light mode) — localStorage
 *  2. Polling des messages — appelle poll_messages.php toutes les 2 secondes
 *  3. Interface de conversation — saisie, envoi, prévisualisation de fichier
 *  4. Recherche et envoi de GIFs — appelle giphy.php
 *  5. Interface NOVA — envoi AJAX, affichage des réponses
 *
 * Organisation : chaque section a son propre bloc commenté.
 */

// ============================================================
//  SECTION 1 — THÈME SOMBRE / CLAIR
//  Fonctionne sur toutes les pages.
//  Le thème est sauvegardé dans localStorage sous la clé 'relay-theme'.
// ============================================================

(function initTheme() {
    // Le thème est déjà appliqué dans le <head> de chaque page (évite le flash)
    // Ici on met juste à jour l'icône du bouton quand la page est chargée

    var btn = document.getElementById('theme-toggle');
    if (!btn) return;

    function updateIcon() {
        var current = document.documentElement.getAttribute('data-bs-theme');
        // Soleil = on est en mode sombre (cliquer passe en mode clair)
        // Lune   = on est en mode clair (cliquer passe en mode sombre)
        btn.innerHTML = current === 'dark'
            ? '<i class="bi bi-sun-fill"></i>'
            : '<i class="bi bi-moon-fill"></i>';
    }

    updateIcon();

    btn.addEventListener('click', function () {
        var current = document.documentElement.getAttribute('data-bs-theme');
        var next    = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', next);
        localStorage.setItem('relay-theme', next);
        updateIcon();
    });
})();


// ============================================================
//  SECTION 2 — POLLING DES MESSAGES
//  Fonctionne sur conversation.php.
//  JavaScript appelle poll_messages.php toutes les 2 secondes.
//  Si de nouveaux messages arrivent, ils sont ajoutés à la page.
// ============================================================

(function initPolling() {
    // La variable RELAY est définie dans conversation.php avec json_encode
    if (typeof RELAY === 'undefined' || !RELAY.pollUrl) return;

    var container = document.getElementById('messages-container');
    var anchor    = document.getElementById('polling-anchor');
    if (!container || !anchor) return;

    // Défiler vers le bas au chargement
    container.scrollTop = container.scrollHeight;

    // Timestamp du dernier message connu
    var lastTs = RELAY.lastTs || '';

    // Construit le HTML d'une bulle de message à partir d'un objet JSON
    function buildBubble(msg) {
        var isMine   = msg.is_mine;
        var color    = (msg.user_id || 0) % 5;
        var row      = document.createElement('div');
        row.className = 'msg-row ' + (isMine ? 'justify-content-end' : 'justify-content-start');
        row.setAttribute('data-message-id', msg.id);

        var html = '';

        // Avatar gauche (messages des autres)
        if (!isMine) {
            html += '<div class="avatar-circle avatar-' + color + ' flex-shrink-0"'
                  + ' style="width:28px;height:28px;font-size:.65rem;align-self:flex-end;">'
                  + esc(msg.initiales) + '</div>';
        }

        // Wrapper de contenu
        html += '<div class="msg-wrap ' + (isMine ? 'align-items-end' : 'align-items-start') + '">';

        // Nom de l'auteur dans les groupes
        if (!isMine && RELAY.isGroup) {
            html += '<small class="text-muted mb-1 ms-1">' + esc(msg.auteur) + '</small>';
        }

        // Contenu selon le type
        if (msg.type === 'gif') {
            html += '<div class="bubble-gif"><img src="' + esc(msg.contenu) + '" alt="GIF" loading="lazy"></div>';
        } else if (msg.type === 'media') {
            if (msg.media_type === 'image') {
                html += '<img src="' + esc(msg.media_url) + '" alt="Image" loading="lazy"'
                      + ' class="img-fluid rounded-3" style="max-height:300px;max-width:260px;cursor:pointer;"'
                      + ' onclick="window.open(this.src,\'_blank\')">';
            } else {
                html += '<video controls class="rounded-3" style="max-height:240px;max-width:260px;">'
                      + '<source src="' + esc(msg.media_url) + '">'
                      + (RELAY.i18n.no_video || '') + '</video>';
            }
            if (msg.contenu) {
                html += '<div class="' + (isMine ? 'bubble-mine' : 'bubble-theirs') + ' mt-1">'
                      + esc(msg.contenu) + '</div>';
            }
        } else {
            html += '<div class="' + (isMine ? 'bubble-mine' : 'bubble-theirs') + '">'
                  + esc(msg.contenu) + '</div>';
        }

        html += '<div class="msg-time ' + (isMine ? 'text-end' : '') + '">' + esc(msg.envoye_le_h) + '</div>';
        html += '</div>';

        // Avatar droit (mes messages)
        if (isMine) {
            html += '<div class="avatar-circle avatar-' + RELAY.myColor + ' flex-shrink-0"'
                  + ' style="width:28px;height:28px;font-size:.65rem;align-self:flex-end;">'
                  + esc(RELAY.myInitials) + '</div>';
        }

        row.innerHTML = html;
        return row;
    }

    // Fonction de polling — appelée toutes les 2 secondes
    function poll() {
        var url = RELAY.pollUrl + (lastTs ? '&after=' + encodeURIComponent(lastTs) : '');

        fetch(url)
            .then(function(r) { return r.ok ? r.json() : []; })
            .then(function(messages) {
                if (!messages || messages.length === 0) return;

                var wasAtBottom = container.scrollHeight - container.scrollTop <= container.clientHeight + 50;
                var fragment    = document.createDocumentFragment();

                messages.forEach(function(msg) {
                    // Ne pas ajouter un message déjà présent dans le DOM
                    if (document.querySelector('[data-message-id="' + msg.id + '"]')) return;
                    fragment.appendChild(buildBubble(msg));
                    lastTs = msg.envoye_le; // Mettre à jour le timestamp
                });

                container.insertBefore(fragment, anchor);

                // Défiler vers le bas si on était déjà en bas
                if (wasAtBottom) {
                    container.scrollTop = container.scrollHeight;
                }
            })
            .catch(function() { /* Silencieux — réseau indisponible temporairement */ });
    }

    // Démarrer le polling toutes les 2 secondes
    setInterval(poll, 2000);
})();


// ============================================================
//  SECTION 3 — INTERFACE DE SAISIE DE MESSAGE
//  Auto-redimensionnement du textarea.
//  Envoi avec Entrée (Shift+Entrée pour saut de ligne).
//  Prévisualisation du fichier sélectionné.
// ============================================================

(function initChatInput() {
    var form      = document.getElementById('message-form');
    if (!form) return;

    var textarea  = document.getElementById('message-input');
    var attachBtn = document.getElementById('attach-btn');
    var fileInput = document.getElementById('media-file-input');
    var preview   = document.getElementById('media-preview');
    var previewImg= document.getElementById('media-preview-img');
    var previewNm = document.getElementById('media-preview-name');
    var cancelBtn = document.getElementById('media-cancel');
    var gifInput  = document.getElementById('gif_url');

    // Auto-redimensionnement du textarea
    if (textarea) {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 128) + 'px';
        });

        // Entrée = envoyer, Shift+Entrée = saut de ligne
        textarea.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                form.submit();
            }
        });
    }

    // Bouton trombone → ouvrir le sélecteur de fichier
    if (attachBtn && fileInput) {
        attachBtn.addEventListener('click', function() {
            fileInput.click();
        });
    }

    // Prévisualisation du fichier choisi
    if (fileInput && preview) {
        fileInput.addEventListener('change', function() {
            var file = this.files[0];
            if (!file) return;

            previewNm.textContent = file.name;

            if (file.type.startsWith('image/')) {
                previewImg.src = URL.createObjectURL(file);
                previewImg.style.display = '';
            } else {
                previewImg.style.display = 'none';
            }

            preview.classList.remove('d-none');
            if (gifInput) gifInput.value = '';
        });
    }

    // Annuler la sélection de fichier
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            if (fileInput) fileInput.value = '';
            if (preview) preview.classList.add('d-none');
            if (previewImg) previewImg.src = '';
        });
    }
})();


// ============================================================
//  SECTION 4 — RECHERCHE ET ENVOI DE GIFS
//  Le bouton GIF ouvre une modal Bootstrap.
//  La recherche appelle giphy.php (proxy côté serveur).
//  Cliquer sur un GIF le met dans le formulaire et ferme la modal.
// ============================================================

(function initGiphy() {
    var searchInput = document.getElementById('gif-search-input');
    var searchBtn   = document.getElementById('gif-search-btn');
    var grid        = document.getElementById('gif-grid');
    var status      = document.getElementById('gif-status');
    var gifInput    = document.getElementById('gif_url');
    var form        = document.getElementById('message-form');

    if (!searchBtn || !grid || typeof RELAY === 'undefined') return;

    function search() {
        var q = searchInput ? searchInput.value.trim() : '';
        if (!q) return;

        grid.innerHTML = '';
        if (status) { status.textContent = RELAY.i18n.gif_searching; status.classList.remove('d-none'); }

        fetch(RELAY.giphyUrl + '?q=' + encodeURIComponent(q))
            .then(function(r) { return r.ok ? r.json() : []; })
            .then(function(gifs) {
                if (status) status.classList.add('d-none');

                if (!gifs || gifs.length === 0) {
                    grid.innerHTML = '<p class="text-muted text-center col-span-3 p-2">'
                                   + (RELAY.i18n.gif_no_results || 'No results.') + '</p>';
                    return;
                }

                gifs.forEach(function(gif) {
                    var img = document.createElement('img');
                    img.src     = gif.preview || gif.url;
                    img.loading = 'lazy';
                    img.title   = RELAY.i18n.gif_selected || 'GIF';
                    img.addEventListener('click', function() {
                        // Mettre l'URL du GIF dans le champ caché
                        if (gifInput) gifInput.value = gif.url;
                        // Fermer la modal Bootstrap
                        var modal = document.getElementById('gifModal');
                        if (modal) {
                            var bsModal = bootstrap.Modal.getInstance(modal);
                            if (bsModal) bsModal.hide();
                        }
                        // Envoyer le formulaire
                        if (form) form.submit();
                    });
                    grid.appendChild(img);
                });
            })
            .catch(function() {
                if (status) { status.textContent = RELAY.i18n.gif_error; status.classList.remove('d-none'); }
            });
    }

    searchBtn.addEventListener('click', search);
    if (searchInput) {
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') { e.preventDefault(); search(); }
        });
    }
})();


// ============================================================
//  SECTION 5 — INTERFACE NOVA
//  Fonctionne sur nova.php.
//  Envoie le message en AJAX (fetch POST) et affiche la réponse.
// ============================================================

(function initNova() {
    if (typeof NOVA === 'undefined' || !NOVA.url) return;

    var input    = document.getElementById('nova-input');
    var sendBtn  = document.getElementById('nova-send');
    var messages = document.getElementById('nova-messages');
    var anchor   = document.getElementById('nova-anchor');
    var typing   = document.getElementById('nova-typing');

    if (!input || !sendBtn || !messages) return;

    // Défiler vers le bas
    messages.scrollTop = messages.scrollHeight;

    // Crée une bulle de message HTML
    function addBubble(text, isUser) {
        var row = document.createElement('div');
        row.className = 'msg-row ' + (isUser ? 'justify-content-end' : 'justify-content-start');

        var html = '';

        // Avatar gauche (NOVA)
        if (!isUser) {
            html += '<div class="avatar-circle avatar-1 flex-shrink-0"'
                  + ' style="width:28px;height:28px;font-size:.65rem;align-self:flex-end;">'
                  + '<i class="bi bi-stars" style="font-size:.6rem;"></i></div>';
        }

        html += '<div class="msg-wrap ' + (isUser ? 'align-items-end' : 'align-items-start') + '">';

        if (isUser) {
            html += '<div class="bubble-mine">' + esc(text) + '</div>';
        } else {
            // La réponse de NOVA est échappée : aucun HTML/JS injecté dans la page
            html += '<div class="bubble-theirs">' + esc(text) + '</div>';
        }

        html += '</div>';

        // Avatar droit (utilisateur)
        if (isUser) {
            html += '<div class="avatar-circle avatar-' + NOVA.myColor + ' flex-shrink-0"'
                  + ' style="width:28px;height:28px;font-size:.65rem;align-self:flex-end;">'
                  + esc(NOVA.myInitials) + '</div>';
        }

        row.innerHTML = html;
        messages.insertBefore(row, anchor);
        messages.scrollTop = messages.scrollHeight;
    }

    // Envoyer un message à NOVA
    function sendMessage() {
        var text = input.value.trim();
        if (!text || !NOVA.canUse) return;

        addBubble(text, true);
        input.value = '';
        input.disabled = true;
        sendBtn.disabled = true;
        if (typing) typing.classList.remove('d-none');

        // Faire la requête POST à nova.php
        var formData = new FormData();
        formData.append('message',    text);
        formData.append('csrf_token', NOVA.csrf);

        fetch(NOVA.url, { method: 'POST', body: formData })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (typing) typing.classList.add('d-none');

                if (data.error) {
                    addBubble('<span class="text-danger">' + esc(data.error) + '</span>', false);
                    NOVA.canUse = false;
                } else {
                    addBubble(data.reply, false);
                    if (data.remaining <= 0) {
                        NOVA.canUse = false;
                    }
                }

                if (NOVA.canUse) {
                    input.disabled = false;
                    sendBtn.disabled = false;
                    input.focus();
                }
            })
            .catch(function() {
                if (typing) typing.classList.add('d-none');
                addBubble('<span class="text-danger">' + (NOVA.i18n.nova_network_error || 'Erreur réseau.') + '</span>', false);
                input.disabled = false;
                sendBtn.disabled = false;
            });
    }

    sendBtn.addEventListener('click', sendMessage);
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
    });
})();


// ============================================================
//  UTILITAIRE — esc()
//  Échappe les caractères HTML pour afficher du texte en sécurité.
//  Équivalent JavaScript de htmlspecialchars() en PHP.
// ============================================================

function esc(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g,  '&amp;')
        .replace(/</g,  '&lt;')
        .replace(/>/g,  '&gt;')
        .replace(/"/g,  '&quot;')
        .replace(/'/g,  '&#039;');
}
