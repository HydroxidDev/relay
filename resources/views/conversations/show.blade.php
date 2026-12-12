@extends('layouts.app')
@section('title', $conversation->getDisplayName($user))

@section('content')
@php
    $displayName = $conversation->getDisplayName($user);
    $members     = $conversation->users;
    $messages    = $conversation->messages;
    $lastMsg     = $messages->last();
@endphp

<div class="d-flex flex-column" style="height: calc(100vh - 56px);">

    {{-- ── Chat header ── --}}
    <div class="bg-body border-bottom px-3 py-2 d-flex align-items-center gap-3 shadow-sm flex-shrink-0">
        <a href="{{ route('conversations.index') }}" class="text-muted text-decoration-none">
            <i class="bi bi-arrow-left fs-5"></i>
        </a>

        @php
            $other = $conversation->getOtherUser($user);
            $headerInitials = $conversation->type === 'group'
                ? null : ($other ? $other->initials : '??');
        @endphp

        <div class="avatar-circle avatar-{{ $conversation->id % 5 }}">
            @if($conversation->type === 'group')
                <i class="bi bi-people-fill"></i>
            @else
                {{ $headerInitials }}
            @endif
        </div>

        <div class="flex-grow-1 overflow-hidden">
            <div class="fw-semibold text-truncate">{{ $displayName }}</div>
            @if($conversation->type === 'group')
                <small class="text-muted">
                    {{ $members->count() }} membres · {{ $members->pluck('prenom')->join(', ') }}
                </small>
            @endif
        </div>
    </div>

    {{-- ── Messages ── --}}
    <div id="messages-container" class="flex-grow-1">

        @if($messages->isEmpty())
            <div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted text-center">
                <i class="bi bi-chat-dots fs-1 opacity-25 d-block mb-2"></i>
                <p class="mb-0">Aucun message pour l'instant.</p>
                <small>Soyez le premier à écrire !</small>
            </div>
        @else
            @foreach($messages as $msg)
            @php $isMine = $msg->user_id === $user->id; @endphp
            <div class="d-flex {{ $isMine ? 'justify-content-end' : 'justify-content-start' }} align-items-end gap-2"
                 data-message-id="{{ $msg->id }}">

                @if(!$isMine)
                <div class="avatar-circle avatar-{{ $msg->user_id % 5 }} flex-shrink-0 mb-1"
                     style="width:28px;height:28px;font-size:0.65rem;">
                    {{ $msg->utilisateur->initials }}
                </div>
                @endif

                <div class="{{ $isMine ? 'text-end' : '' }}" style="max-width:70%;">
                    @if(!$isMine && $conversation->type === 'group')
                        <small class="text-muted d-block mb-1 ms-1">{{ $msg->utilisateur->full_name }}</small>
                    @endif

                    {{-- Bubble content depends on message type --}}
                    @if($msg->isGif())
                        <div class="bubble-gif {{ $isMine ? 'ms-auto' : '' }}">
                            <img src="{{ $msg->contenu }}" alt="GIF" loading="lazy">
                        </div>

                    @elseif($msg->isMedia())
                        <div class="{{ $isMine ? 'ms-auto' : '' }}" style="max-width:260px;">
                            @if($msg->media_type === 'image')
                                <img src="{{ $msg->mediaUrl() }}"
                                     alt="Image"
                                     loading="lazy"
                                     class="img-fluid rounded-3"
                                     style="max-height:300px;cursor:pointer;"
                                     onclick="window.open(this.src,'_blank')">
                            @else
                                <video controls class="w-100 rounded-3" style="max-height:240px;">
                                    <source src="{{ $msg->mediaUrl() }}">
                                    Votre navigateur ne supporte pas la vidéo.
                                </video>
                            @endif
                            @if($msg->contenu)
                                <div class="{{ $isMine ? 'bubble-mine mt-1' : 'bubble-theirs mt-1' }}">
                                    {{ $msg->contenu }}
                                </div>
                            @endif
                        </div>

                    @else
                        <div class="{{ $isMine ? 'bubble-mine ms-auto' : 'bubble-theirs' }}">
                            {{ $msg->contenu }}
                        </div>
                    @endif

                    <small class="text-muted d-block mt-1 {{ $isMine ? 'text-end' : '' }} px-1">
                        {{ $msg->envoye_le->format('H:i') }}
                    </small>
                </div>

                @if($isMine)
                <div class="avatar-circle avatar-{{ $user->id % 5 }} flex-shrink-0 mb-1"
                     style="width:28px;height:28px;font-size:0.65rem;">
                    {{ $user->initials }}
                </div>
                @endif
            </div>
            @endforeach
        @endif

        <div id="polling-anchor"></div>
    </div>

    {{-- ── Input bar ── --}}
    <div id="chat-input-bar" class="flex-shrink-0">

        {{-- File/GIF preview shown above the input when selected --}}
        <div id="media-preview" class="mb-2 d-none">
            <div class="d-inline-flex align-items-center gap-2 bg-body-secondary rounded-3 p-2">
                <img id="media-preview-img" src="" alt="" style="height:60px;border-radius:0.5rem;display:none;">
                <span id="media-preview-name" class="small text-muted"></span>
                <button type="button" id="media-cancel" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        {{-- Main message form — enctype needed for file uploads --}}
        <form method="POST"
              action="{{ route('messages.store', $conversation->id) }}"
              id="message-form"
              enctype="multipart/form-data"
              class="d-flex align-items-end gap-2">
            @csrf

            {{-- Hidden field for GIF URL (filled by GIF modal JS) --}}
            <input type="hidden" name="gif_url" id="gif_url" value="">

            {{-- Hidden file input (triggered by the attachment button) --}}
            <input type="file"
                   name="media_file"
                   id="media-file-input"
                   accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/quicktime,video/webm"
                   class="d-none">

            {{-- Text input --}}
            <textarea name="contenu"
                      id="message-input"
                      rows="1"
                      placeholder="Écrire un message…"
                      maxlength="5000"
                      class="form-control flex-grow-1"
                      style="resize:none; max-height:128px; overflow-y:auto;"></textarea>

            {{-- File upload button --}}
            <button type="button"
                    id="attach-btn"
                    class="btn btn-outline-secondary flex-shrink-0"
                    title="Joindre une image ou vidéo">
                <i class="bi bi-paperclip"></i>
            </button>

            {{-- GIF button (only if GIPHY key is configured) --}}
            @if(config('services.giphy.key'))
            <button type="button"
                    id="gif-btn"
                    class="btn btn-outline-secondary flex-shrink-0"
                    data-bs-toggle="modal"
                    data-bs-target="#gifModal"
                    title="Envoyer un GIF">
                <i class="bi bi-image-fill"></i>
            </button>
            @endif

            {{-- Send button --}}
            <button type="submit" class="btn btn-primary flex-shrink-0" title="Envoyer">
                <i class="bi bi-send-fill"></i>
            </button>
        </form>

        @if($errors->any())
        <div class="text-danger small mt-1">{{ $errors->first() }}</div>
        @endif
    </div>
</div>

{{-- ── GIPHY Modal ── --}}
@if(config('services.giphy.key'))
<div class="modal fade" id="gifModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title"><i class="bi bi-image-fill me-2"></i>Rechercher un GIF</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="input-group mb-3">
                    <input type="text" id="gif-search-input" class="form-control"
                           placeholder="chat, drôle, bravo…">
                    <button class="btn btn-primary" type="button" id="gif-search-btn">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
                <p id="gif-status" class="text-muted small text-center d-none">Recherche…</p>
                <div id="gif-grid" class="gif-grid"></div>
            </div>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
(function () {
    // ── Config ────────────────────────────────────────────
    const POLL_URL  = "{{ route('messages.poll', $conversation->id) }}";
    const GIPHY_URL = "{{ route('giphy.search') }}";
    const IS_GROUP  = {{ $conversation->type === 'group' ? 'true' : 'false' }};
    const MY_ID     = {{ $user->id }};
    const MY_INIT   = "{{ $user->initials }}";
    const MY_COLOR  = {{ $user->id % 5 }};

    let lastTimestamp = "{{ $lastMsg ? $lastMsg->envoye_le->toISOString() : '' }}";

    const container = document.getElementById('messages-container');
    const anchor    = document.getElementById('polling-anchor');
    const form      = document.getElementById('message-form');
    const textarea  = document.getElementById('message-input');
    const gifInput  = document.getElementById('gif_url');

    // ── Scroll to bottom on load ──────────────────────────
    container.scrollTop = container.scrollHeight;

    // ── Textarea auto-resize + Enter to send ─────────────
    textarea.addEventListener('input', function () {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 128) + 'px';
    });
    textarea.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            form.submit();
        }
    });

    // ── File attachment button ────────────────────────────
    const attachBtn       = document.getElementById('attach-btn');
    const fileInput       = document.getElementById('media-file-input');
    const mediaPreview    = document.getElementById('media-preview');
    const mediaPreviewImg = document.getElementById('media-preview-img');
    const mediaPreviewName= document.getElementById('media-preview-name');
    const mediaCancel     = document.getElementById('media-cancel');

    attachBtn.addEventListener('click', () => fileInput.click());

    fileInput.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;

        // Show preview
        mediaPreviewName.textContent = file.name;
        if (file.type.startsWith('image/')) {
            mediaPreviewImg.src = URL.createObjectURL(file);
            mediaPreviewImg.style.display = '';
        } else {
            mediaPreviewImg.style.display = 'none';
        }
        mediaPreview.classList.remove('d-none');

        // Clear any selected GIF
        gifInput.value = '';
        textarea.removeAttribute('disabled');
    });

    mediaCancel.addEventListener('click', function () {
        fileInput.value = '';
        mediaPreview.classList.add('d-none');
        mediaPreviewImg.src = '';
    });

    // ── GIF cancel ────────────────────────────────────────
    document.addEventListener('click', function (e) {
        if (e.target && e.target.id === 'gif-cancel') {
            gifInput.value = '';
            mediaPreview.classList.add('d-none');
            if (textarea) textarea.removeAttribute('disabled');
        }
    });

    // ══════════════════════════════════════════════════════
    //  POLLING — fetch new messages every 2 seconds
    // ══════════════════════════════════════════════════════
    function buildBubble(msg) {
        const isMine  = msg.is_mine;
        const wrapper = document.createElement('div');
        wrapper.className = 'd-flex align-items-end gap-2 ' +
            (isMine ? 'justify-content-end' : 'justify-content-start');
        wrapper.setAttribute('data-message-id', msg.id);

        const theirColor = msg.user_id % 5;
        let html = '';

        if (!isMine) {
            html += `<div class="avatar-circle avatar-${theirColor} flex-shrink-0 mb-1"
                         style="width:28px;height:28px;font-size:0.65rem;">${escHtml(msg.initiales)}</div>`;
        }

        html += `<div class="${isMine ? 'text-end' : ''}" style="max-width:70%;">`;

        if (!isMine && IS_GROUP) {
            html += `<small class="text-muted d-block mb-1 ms-1">${escHtml(msg.auteur)}</small>`;
        }

        if (msg.type === 'gif') {
            html += `<div class="bubble-gif ${isMine ? 'ms-auto' : ''}">
                         <img src="${escHtml(msg.contenu)}" alt="GIF" loading="lazy">
                     </div>`;
        } else if (msg.type === 'media') {
            if (msg.media_type === 'image') {
                html += `<img src="${escHtml(msg.media_url)}" alt="Image" loading="lazy"
                              class="img-fluid rounded-3 ${isMine ? 'ms-auto d-block' : ''}"
                              style="max-height:300px;cursor:pointer;"
                              onclick="window.open(this.src,'_blank')">`;
            } else {
                html += `<video controls class="w-100 rounded-3" style="max-height:240px;">
                             <source src="${escHtml(msg.media_url)}">
                         </video>`;
            }
        } else {
            const cls = isMine ? 'bubble-mine ms-auto' : 'bubble-theirs';
            html += `<div class="${cls}">${escHtml(msg.contenu)}</div>`;
        }

        html += `<small class="text-muted d-block mt-1 ${isMine ? 'text-end' : ''} px-1">
                     ${msg.envoye_le_h}
                 </small></div>`;

        if (isMine) {
            html += `<div class="avatar-circle avatar-${MY_COLOR} flex-shrink-0 mb-1"
                         style="width:28px;height:28px;font-size:0.65rem;">${escHtml(MY_INIT)}</div>`;
        }

        wrapper.innerHTML = html;
        return wrapper;
    }

    function escHtml(str) {
        const d = document.createElement('div');
        d.appendChild(document.createTextNode(String(str)));
        return d.innerHTML;
    }

    function poll() {
        const url = lastTimestamp
            ? POLL_URL + '?after=' + encodeURIComponent(lastTimestamp)
            : POLL_URL;

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(messages => {
            if (!messages.length) return;
            const atBottom = container.scrollHeight - container.scrollTop <= container.clientHeight + 60;
            messages.forEach(msg => {
                if (document.querySelector('[data-message-id="' + msg.id + '"]')) return;
                anchor.before(buildBubble(msg));
                lastTimestamp = msg.envoye_le;
            });
            if (atBottom) container.scrollTop = container.scrollHeight;
        })
        .catch(() => {});
    }

    setInterval(poll, 2000);

    // ══════════════════════════════════════════════════════
    //  GIPHY SEARCH
    // ══════════════════════════════════════════════════════
    const gifSearchInput = document.getElementById('gif-search-input');
    const gifSearchBtn   = document.getElementById('gif-search-btn');
    const gifGrid        = document.getElementById('gif-grid');
    const gifStatus      = document.getElementById('gif-status');

    if (gifSearchBtn) {
        gifSearchBtn.addEventListener('click', () => {
            const q = gifSearchInput.value.trim();
            if (q) searchGiphy(q);
        });
        gifSearchInput && gifSearchInput.addEventListener('keydown', e => {
            if (e.key === 'Enter') { e.preventDefault(); const q = gifSearchInput.value.trim(); if(q) searchGiphy(q); }
        });
    }

    function searchGiphy(q) {
        gifGrid.innerHTML = '';
        gifStatus.textContent = 'Recherche…';
        gifStatus.classList.remove('d-none');

        fetch(GIPHY_URL + '?q=' + encodeURIComponent(q), {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(gifs => {
            gifStatus.classList.add('d-none');
            if (!gifs.length) { gifStatus.textContent = 'Aucun résultat.'; gifStatus.classList.remove('d-none'); return; }
            gifs.forEach(gif => {
                const img = document.createElement('img');
                img.src = gif.preview; img.alt = 'GIF';
                img.addEventListener('click', () => selectGif(gif.url, gif.preview));
                gifGrid.appendChild(img);
            });
        })
        .catch(() => { gifStatus.textContent = 'Erreur.'; gifStatus.classList.remove('d-none'); });
    }

    function selectGif(url, preview) {
        gifInput.value = url;
        mediaPreviewImg.src = preview;
        mediaPreviewImg.style.display = '';
        mediaPreviewName.textContent = 'GIF sélectionné';
        mediaPreview.classList.remove('d-none');
        textarea.value = ''; textarea.setAttribute('disabled', 'disabled');
        fileInput.value = '';
        const modal = bootstrap.Modal.getInstance(document.getElementById('gifModal'));
        if (modal) modal.hide();
    }
})();
</script>
@endpush
@endsection
