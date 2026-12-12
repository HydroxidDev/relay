// RELAY — main JavaScript
// 1. Dark/light theme toggle (all pages)
// 2. Message polling every 2 seconds (conversation.php)
// 3. Chat input auto-resize + file preview (conversation.php)
// 4. GIF search via giphy.php proxy (conversation.php)
// 5. NOVA AI chat + clear history (nova.php)

// ── 1. Theme ─────────────────────────────────────────────────
// Theme is applied in <head> before render to avoid flash.
// Here we just sync the button icon.
(function initTheme() {
    var btn = document.getElementById('theme-toggle');
    if (!btn) return;

    function updateIcon() {
        var t = document.documentElement.getAttribute('data-bs-theme');
        btn.innerHTML = t === 'dark' ? '<i class="bi bi-sun-fill"></i>' : '<i class="bi bi-moon-fill"></i>';
    }
    updateIcon();

    btn.addEventListener('click', function () {
        var next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', next);
        localStorage.setItem('relay-theme', next);
        updateIcon();
    });
})();


// ── 2. Message polling ───────────────────────────────────────
// Calls poll_messages.php every 2 s and appends new bubbles.
(function initPolling() {
    if (typeof RELAY === 'undefined' || !RELAY.pollUrl) return;

    var container = document.getElementById('messages-container');
    var anchor    = document.getElementById('polling-anchor');
    if (!container || !anchor) return;

    container.scrollTop = container.scrollHeight;
    var lastTs = RELAY.lastTs || '';

    function buildBubble(msg) {
        var isMine = msg.is_mine;
        var color  = (msg.user_id || 0) % 5;
        var row    = document.createElement('div');
        row.className = 'msg-row ' + (isMine ? 'justify-content-end' : 'justify-content-start');
        row.setAttribute('data-message-id', msg.id);

        var html = '';
        if (!isMine) {
            html += '<div class="avatar-circle avatar-' + color + ' flex-shrink-0"'
                  + ' style="width:28px;height:28px;font-size:.65rem;align-self:flex-end;">'
                  + esc(msg.initiales) + '</div>';
        }
        html += '<div class="msg-wrap ' + (isMine ? 'align-items-end' : 'align-items-start') + '">';
        if (!isMine && RELAY.isGroup) {
            html += '<small class="text-muted mb-1 ms-1">' + esc(msg.auteur) + '</small>';
        }
        if (msg.type === 'gif') {
            html += '<div class="bubble-gif"><img src="' + esc(msg.contenu) + '" alt="GIF" loading="lazy"></div>';
        } else if (msg.type === 'media') {
            html += '<div class="msg-media">';
            if (msg.media_type === 'image') {
                html += '<img src="' + esc(msg.media_url) + '" alt="Image" loading="lazy"'
                      + ' onclick="window.open(this.src,\'_blank\')" title="Open full size">';
            } else {
                html += '<video controls><source src="' + esc(msg.media_url) + '">'
                      + (RELAY.i18n && RELAY.i18n.no_video ? RELAY.i18n.no_video : '') + '</video>';
            }
            if (msg.contenu) {
                html += '<div class="' + (isMine ? 'bubble-mine' : 'bubble-theirs') + ' mt-1">'
                      + esc(msg.contenu) + '</div>';
            }
            html += '</div>';
        } else {
            html += '<div class="' + (isMine ? 'bubble-mine' : 'bubble-theirs') + '">'
                  + esc(msg.contenu) + '</div>';
        }
        html += '<div class="msg-time ' + (isMine ? 'text-end' : '') + '">' + esc(msg.envoye_le_h) + '</div>';
        html += '</div>';
        if (isMine) {
            html += '<div class="avatar-circle avatar-' + RELAY.myColor + ' flex-shrink-0"'
                  + ' style="width:28px;height:28px;font-size:.65rem;align-self:flex-end;">'
                  + esc(RELAY.myInitials) + '</div>';
        }
        row.innerHTML = html;
        return row;
    }

    function poll() {
        var url = RELAY.pollUrl + (lastTs ? '&after=' + encodeURIComponent(lastTs) : '');
        fetch(url)
            .then(function(r) { return r.ok ? r.json() : []; })
            .then(function(msgs) {
                if (!msgs || !msgs.length) return;
                var atBottom = container.scrollHeight - container.scrollTop <= container.clientHeight + 60;
                var frag = document.createDocumentFragment();
                msgs.forEach(function(msg) {
                    if (document.querySelector('[data-message-id="' + msg.id + '"]')) return;
                    frag.appendChild(buildBubble(msg));
                    lastTs = msg.envoye_le;
                });
                container.insertBefore(frag, anchor);
                if (atBottom) container.scrollTop = container.scrollHeight;
            })
            .catch(function() {});
    }
    setInterval(poll, 2000);
})();


// ── 3. Chat input ────────────────────────────────────────────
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

    if (textarea) {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 128) + 'px';
        });
        textarea.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.submit(); }
        });
    }
    if (attachBtn && fileInput) {
        attachBtn.addEventListener('click', function() { fileInput.click(); });
    }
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
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            if (fileInput)   fileInput.value  = '';
            if (preview)     preview.classList.add('d-none');
            if (previewImg)  previewImg.src    = '';
        });
    }
})();


// ── 4. GIF search ────────────────────────────────────────────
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
        if (status) { status.textContent = RELAY.i18n.gif_searching || '…'; status.classList.remove('d-none'); }

        fetch(RELAY.giphyUrl + '?q=' + encodeURIComponent(q))
            .then(function(r) { return r.ok ? r.json() : []; })
            .then(function(gifs) {
                if (status) status.classList.add('d-none');
                if (!gifs || !gifs.length) {
                    grid.innerHTML = '<p class="text-muted text-center p-2">' + (RELAY.i18n.gif_no_results || 'No results.') + '</p>';
                    return;
                }
                gifs.forEach(function(gif) {
                    var img   = document.createElement('img');
                    img.src   = gif.preview || gif.url;
                    img.loading = 'lazy';
                    img.addEventListener('click', function() {
                        if (gifInput) gifInput.value = gif.url;
                        var modal = document.getElementById('gifModal');
                        if (modal) { var m = bootstrap.Modal.getInstance(modal); if (m) m.hide(); }
                        if (form) form.submit();
                    });
                    grid.appendChild(img);
                });
            })
            .catch(function() {
                if (status) { status.textContent = RELAY.i18n.gif_error || 'Error.'; status.classList.remove('d-none'); }
            });
    }
    searchBtn.addEventListener('click', search);
    if (searchInput) {
        searchInput.addEventListener('keydown', function(e) { if (e.key === 'Enter') { e.preventDefault(); search(); } });
    }
})();


// ── 5. NOVA chat ─────────────────────────────────────────────
(function initNova() {
    if (typeof NOVA === 'undefined') return;

    var input    = document.getElementById('nova-input');
    var sendBtn  = document.getElementById('nova-send');
    var messages = document.getElementById('nova-messages');
    var anchor   = document.getElementById('nova-anchor');
    var typing   = document.getElementById('nova-typing');
    var clearBtn = document.getElementById('nova-clear');

    if (!input || !sendBtn || !messages) return;

    messages.scrollTop = messages.scrollHeight;

    function addBubble(text, isUser) {
        var row = document.createElement('div');
        row.className = 'msg-row ' + (isUser ? 'justify-content-end' : 'justify-content-start');
        var html = '';
        if (!isUser) {
            html += '<div class="avatar-circle avatar-1 flex-shrink-0" style="width:28px;height:28px;font-size:.6rem;align-self:flex-end;">'
                  + '<i class="bi bi-stars" style="font-size:.55rem;"></i></div>';
        }
        html += '<div class="msg-wrap ' + (isUser ? 'align-items-end' : 'align-items-start') + '">';
        // Both user and NOVA replies are escaped — prevents XSS via AI output.
        html += '<div class="' + (isUser ? 'bubble-mine' : 'bubble-theirs') + '">' + esc(text) + '</div>';
        html += '</div>';
        if (isUser) {
            html += '<div class="avatar-circle avatar-' + NOVA.myColor + ' flex-shrink-0" style="width:28px;height:28px;font-size:.6rem;align-self:flex-end;">'
                  + esc(NOVA.myInitials) + '</div>';
        }
        row.innerHTML = html;
        messages.insertBefore(row, anchor);
        messages.scrollTop = messages.scrollHeight;
    }

    function sendMessage() {
        var text = input.value.trim();
        if (!text || !NOVA.canUse) return;

        addBubble(text, true);
        input.value = '';
        input.disabled   = true;
        sendBtn.disabled = true;
        if (typing) typing.classList.remove('d-none');

        var fd = new FormData();
        fd.append('message',    text);
        fd.append('csrf_token', NOVA.csrf);

        fetch(NOVA.url, { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (typing) typing.classList.add('d-none');
                if (data.error) {
                    addBubble('⚠ ' + data.error, false);
                    NOVA.canUse = false;
                } else {
                    addBubble(data.reply, false);
                    if (data.remaining <= 0) NOVA.canUse = false;
                }
                if (NOVA.canUse) {
                    input.disabled   = false;
                    sendBtn.disabled = false;
                    input.focus();
                }
            })
            .catch(function() {
                if (typing) typing.classList.add('d-none');
                addBubble('⚠ Network error. Please try again.', false);
                input.disabled   = false;
                sendBtn.disabled = false;
            });
    }

    sendBtn.addEventListener('click', sendMessage);
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
    });

    // Clear history button
    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            if (!confirm('Clear all NOVA history?')) return;
            var fd = new FormData();
            fd.append('action',     'clear');
            fd.append('csrf_token', NOVA.csrf);
            fetch(NOVA.url, { method: 'POST', body: fd })
                .then(function() { window.location.reload(); })
                .catch(function() { alert('Could not clear history.'); });
        });
    }
})();


// ── Utility: HTML escape ─────────────────────────────────────
// JavaScript equivalent of PHP's htmlspecialchars().
function esc(str) {
    if (str == null) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
