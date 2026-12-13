// RELAY - app.js
// Handles: dark/light theme, message polling, chat input, GIF search, NOVA chat

// ============================================================
// 1. DARK / LIGHT THEME
// Saves the choice in localStorage so it stays after refresh
// ============================================================
(function() {
    var btn = document.getElementById('theme-toggle');
    if (!btn) return;

    // Update button icon based on current theme
    function updateIcon() {
        var theme = document.documentElement.getAttribute('data-bs-theme');
        btn.innerHTML = theme === 'dark'
            ? '<i class="bi bi-sun-fill"></i>'
            : '<i class="bi bi-moon-fill"></i>';
    }
    updateIcon();

    btn.addEventListener('click', function() {
        var current = document.documentElement.getAttribute('data-bs-theme');
        var next    = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', next);
        localStorage.setItem('relay-theme', next);
        updateIcon();
    });
})();


// ============================================================
// 2. MESSAGE POLLING
// Every 2 seconds, ask the server for new messages.
// Only runs on conversation.php (where RELAY object exists).
// ============================================================
(function() {
    // RELAY is defined in conversation.php with json_encode
    if (typeof RELAY === 'undefined' || !RELAY.pollUrl) return;

    var container = document.getElementById('messages-container');
    var anchor    = document.getElementById('poll-anchor');
    if (!container || !anchor) return;

    // Scroll to the bottom when page loads
    container.scrollTop = container.scrollHeight;

    var lastTs = RELAY.lastTs || '';

    // Build the HTML for one message bubble
    function buildBubble(msg) {
        var isMine = msg.is_mine;
        var color  = (msg.user_id || 0) % 5;

        var row = document.createElement('div');
        row.className = 'msg-row ' + (isMine ? 'justify-content-end' : 'justify-content-start');
        row.setAttribute('data-id', msg.id);

        var html = '';

        // Left avatar (other person's messages)
        if (!isMine) {
            html += '<div class="avatar-circle avatar-' + color + ' flex-shrink-0" style="width:28px;height:28px;font-size:.6rem;align-self:flex-end;">' + esc(msg.initials) + '</div>';
        }

        html += '<div class="msg-wrap ' + (isMine ? 'align-items-end' : 'align-items-start') + '">';

        // Show sender name in group chats
        if (!isMine && RELAY.isGroup) {
            html += '<small class="text-muted mb-1 ms-1">' + esc(msg.author) + '</small>';
        }

        // Message content depends on type
        if (msg.type === 'gif') {
            html += '<div class="bubble-gif"><img src="' + esc(msg.contenu) + '" alt="GIF" loading="lazy"></div>';
        } else if (msg.type === 'media') {
            html += '<div class="msg-media">';
            if (msg.media_type === 'image') {
                html += '<img src="' + esc(msg.media_url) + '" alt="Image" loading="lazy" onclick="window.open(this.src,\'_blank\')">';
            } else {
                html += '<video controls><source src="' + esc(msg.media_url) + '">' + (RELAY.i18n.no_video || '') + '</video>';
            }
            if (msg.contenu) {
                html += '<div class="' + (isMine ? 'bubble-mine' : 'bubble-theirs') + ' mt-1">' + esc(msg.contenu) + '</div>';
            }
            html += '</div>';
        } else {
            html += '<div class="' + (isMine ? 'bubble-mine' : 'bubble-theirs') + '">' + esc(msg.contenu) + '</div>';
        }

        html += '<div class="msg-time ' + (isMine ? 'text-end' : '') + '">' + esc(msg.time) + '</div>';
        html += '</div>';

        // Right avatar (my messages)
        if (isMine) {
            html += '<div class="avatar-circle avatar-' + RELAY.myColor + ' flex-shrink-0" style="width:28px;height:28px;font-size:.6rem;align-self:flex-end;">' + esc(RELAY.myInitials) + '</div>';
        }

        row.innerHTML = html;
        return row;
    }

    // The polling function - runs every 2 seconds
    function poll() {
        var url = RELAY.pollUrl + (lastTs ? '&after=' + encodeURIComponent(lastTs) : '');

        fetch(url)
            .then(function(r) { return r.ok ? r.json() : []; })
            .then(function(msgs) {
                if (!msgs || !msgs.length) return;

                // Were we scrolled to the bottom before adding messages?
                var atBottom = container.scrollHeight - container.scrollTop <= container.clientHeight + 60;
                var frag     = document.createDocumentFragment();

                msgs.forEach(function(msg) {
                    // Skip messages already on screen
                    if (document.querySelector('[data-id="' + msg.id + '"]')) return;
                    frag.appendChild(buildBubble(msg));
                    lastTs = msg.envoye_le;
                });

                container.insertBefore(frag, anchor);

                // Auto-scroll if we were at the bottom
                if (atBottom) container.scrollTop = container.scrollHeight;
            })
            .catch(function() {});  // ignore network errors silently
    }

    setInterval(poll, 2000);
})();


// ============================================================
// 3. CHAT INPUT
// Auto-resize the textarea. Enter sends (Shift+Enter = new line).
// File attachment preview.
// ============================================================
(function() {
    var form      = document.getElementById('msg-form');
    if (!form) return;

    var textarea  = document.getElementById('msg-input');
    var attachBtn = document.getElementById('attach-btn');
    var fileInput = document.getElementById('file-input');
    var preview   = document.getElementById('media-preview');
    var previewImg= document.getElementById('preview-img');
    var previewNm = document.getElementById('preview-name');
    var cancelBtn = document.getElementById('cancel-media');
    var gifInput  = document.getElementById('gif_url');

    // Auto-resize the textarea as user types
    if (textarea) {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });
        // Enter = send, Shift+Enter = new line
        textarea.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                form.submit();
            }
        });
    }

    // Paperclip button opens the file picker
    if (attachBtn && fileInput) {
        attachBtn.addEventListener('click', function() { fileInput.click(); });
    }

    // Show preview when a file is selected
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

    // Cancel button clears the file selection
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            if (fileInput)   fileInput.value  = '';
            if (preview)     preview.classList.add('d-none');
            if (previewImg)  previewImg.src   = '';
        });
    }
})();


// ============================================================
// 4. GIF SEARCH
// Calls giphy.php (server proxy) to search and returns results.
// Clicking a GIF puts its URL in the form and submits.
// ============================================================
(function() {
    var searchInput = document.getElementById('gif-search');
    var searchBtn   = document.getElementById('gif-search-btn');
    var grid        = document.getElementById('gif-grid');
    var status      = document.getElementById('gif-status');
    var gifInput    = document.getElementById('gif_url');
    var form        = document.getElementById('msg-form');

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
                    grid.innerHTML = '<p class="text-muted text-center p-2 col-span-3">' + (RELAY.i18n.gif_no_results || 'No results.') + '</p>';
                    return;
                }
                gifs.forEach(function(gif) {
                    var img   = document.createElement('img');
                    img.src   = gif.preview || gif.url;
                    img.loading = 'lazy';
                    img.addEventListener('click', function() {
                        if (gifInput) gifInput.value = gif.url;
                        // Close the Bootstrap modal
                        var modal = document.getElementById('gifModal');
                        if (modal) {
                            var m = bootstrap.Modal.getInstance(modal);
                            if (m) m.hide();
                        }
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
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') { e.preventDefault(); search(); }
        });
    }
})();


// ============================================================
// 5. NOVA CHAT
// Sends messages to nova.php via AJAX and shows the reply.
// ============================================================
(function() {
    if (typeof NOVA === 'undefined') return;

    var input    = document.getElementById('nova-input');
    var sendBtn  = document.getElementById('nova-send');
    var messages = document.getElementById('nova-messages');
    var anchor   = document.getElementById('nova-anchor');
    var typing   = document.getElementById('nova-typing');
    var clearBtn = document.getElementById('nova-clear');

    if (!input || !sendBtn || !messages) return;

    // Scroll to bottom
    messages.scrollTop = messages.scrollHeight;

    // Create a message bubble and add it to the chat
    function addBubble(text, isUser) {
        var row = document.createElement('div');
        row.className = 'msg-row ' + (isUser ? 'justify-content-end' : 'justify-content-start');

        var html = '';
        if (!isUser) {
            html += '<div class="avatar-circle avatar-1 flex-shrink-0" style="width:28px;height:28px;font-size:.6rem;align-self:flex-end;"><i class="bi bi-stars" style="font-size:.55rem;"></i></div>';
        }
        html += '<div class="msg-wrap ' + (isUser ? 'align-items-end' : 'align-items-start') + '">';
        // Both user and NOVA messages are escaped - prevents XSS from AI replies
        html += '<div class="' + (isUser ? 'bubble-mine' : 'bubble-theirs') + '">' + esc(text) + '</div>';
        html += '</div>';
        if (isUser) {
            html += '<div class="avatar-circle avatar-' + NOVA.myColor + ' flex-shrink-0" style="width:28px;height:28px;font-size:.6rem;align-self:flex-end;">' + esc(NOVA.myInitials) + '</div>';
        }

        row.innerHTML = html;
        messages.insertBefore(row, anchor);
        messages.scrollTop = messages.scrollHeight;
    }

    // Send a message to NOVA
    function send() {
        var text = input.value.trim();
        if (!text || !NOVA.canChat) return;

        addBubble(text, true);
        input.value      = '';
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
                    NOVA.canChat = false;
                } else {
                    addBubble(data.reply, false);
                    if (data.remaining <= 0) NOVA.canChat = false;
                }
                if (NOVA.canChat) {
                    input.disabled   = false;
                    sendBtn.disabled = false;
                    input.focus();
                }
            })
            .catch(function() {
                if (typing) typing.classList.add('d-none');
                addBubble('⚠ Network error. Try again.', false);
                input.disabled   = false;
                sendBtn.disabled = false;
            });
    }

    sendBtn.addEventListener('click', send);
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); }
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


// ============================================================
// UTILITY: esc()
// Escapes HTML special characters to prevent XSS attacks.
// Use this whenever displaying user data inside JavaScript.
// Same idea as PHP's htmlspecialchars().
// ============================================================
function esc(str) {
    if (str == null) return '';
    return String(str)
        .replace(/&/g,  '&amp;')
        .replace(/</g,  '&lt;')
        .replace(/>/g,  '&gt;')
        .replace(/"/g,  '&quot;')
        .replace(/'/g,  '&#039;');
}
