@extends('layouts.app')
@section('title', 'NOVA — Assistant IA')

@section('content')
@php
    $remaining = $user->botMessagesRemaining();
    $canChat   = $user->canUseBot() && $nova->isAvailable();
@endphp

<div class="d-flex flex-column" style="height: calc(100vh - 56px);">

    {{-- ── Bot header ── --}}
    <div class="bg-body border-bottom px-3 py-2 d-flex align-items-center gap-3 shadow-sm flex-shrink-0">
        <a href="{{ route('conversations.index') }}" class="text-muted text-decoration-none">
            <i class="bi bi-arrow-left fs-5"></i>
        </a>

        {{-- NOVA avatar --}}
        <div class="avatar-circle flex-shrink-0" style="background: linear-gradient(135deg,#6366f1,#8b5cf6);">
            <i class="bi bi-stars"></i>
        </div>

        <div class="flex-grow-1">
            <div class="fw-semibold">NOVA <span class="badge bg-primary ms-1" style="font-size:0.65rem;">IA</span></div>
            <small class="text-muted">
                @if(!$nova->isAvailable())
                    Non disponible — clé API manquante
                @elseif($remaining > 0)
                    {{ $remaining }} message{{ $remaining > 1 ? 's' : '' }} restant{{ $remaining > 1 ? 's' : '' }}
                @else
                    Limite atteinte
                @endif
            </small>
        </div>
    </div>

    {{-- ── Messages area ── --}}
    <div id="messages-container" class="flex-grow-1">

        {{-- Welcome message from NOVA --}}
        @if($messages->isEmpty())
        <div class="d-flex justify-content-start align-items-end gap-2">
            <div class="avatar-circle flex-shrink-0 mb-1" style="width:28px;height:28px;font-size:0.65rem;background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                <i class="bi bi-stars" style="font-size:0.6rem;"></i>
            </div>
            <div>
                <small class="text-muted d-block mb-1 ms-1">NOVA</small>
                <div class="bubble-theirs">
                    Bonjour ! Je suis <strong>NOVA</strong>, l'assistant IA de RELAY. 👋<br>
                    Tu peux me poser des questions, discuter, ou me demander de l'aide.<br>
                    <span class="text-muted" style="font-size:0.8rem;">Il te reste <strong>{{ $remaining }}</strong> messages.</span>
                </div>
            </div>
        </div>
        @endif

        {{-- Existing messages --}}
        @foreach($messages as $msg)
        @php $isMine = $msg->user_id !== 0; @endphp
        <div class="d-flex {{ $isMine ? 'justify-content-end' : 'justify-content-start' }} align-items-end gap-2"
             data-message-id="{{ $msg->id }}">

            @if(!$isMine)
            <div class="avatar-circle flex-shrink-0 mb-1" style="width:28px;height:28px;font-size:0.65rem;background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                <i class="bi bi-stars" style="font-size:0.6rem;"></i>
            </div>
            @endif

            <div class="{{ $isMine ? 'text-end' : '' }}">
                @if(!$isMine)
                    <small class="text-muted d-block mb-1 ms-1">NOVA</small>
                @endif
                <div class="{{ $isMine ? 'bubble-mine ms-auto' : 'bubble-theirs' }}">
                    {!! nl2br(e($msg->contenu)) !!}
                </div>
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

        <div id="bot-anchor"></div>
    </div>

    {{-- ── Input bar ── --}}
    <div id="chat-input-bar" class="flex-shrink-0">
        @if(!$nova->isAvailable())
            <div class="alert alert-warning mb-0 rounded-0 text-center">
                <i class="bi bi-exclamation-triangle me-2"></i>
                NOVA n'est pas configurée. Ajoutez <code>OPENROUTER_API_KEY</code> dans <code>.env</code>.
            </div>
        @elseif($remaining <= 0)
            <div class="alert alert-secondary mb-0 rounded-0 text-center">
                <i class="bi bi-stars me-2"></i>
                Tu as utilisé tous tes messages avec NOVA. Merci d'avoir discuté ! 👋
            </div>
        @else
            <div id="bot-error" class="alert alert-danger mb-2 d-none" role="alert"></div>
            <form id="bot-form" class="d-flex align-items-end gap-2">
                @csrf
                <textarea id="bot-input"
                          rows="1"
                          placeholder="Envoie un message à NOVA…"
                          maxlength="1000"
                          class="form-control flex-grow-1"
                          style="resize:none; max-height:128px; overflow-y:auto;"></textarea>
                <button type="submit" id="bot-send" class="btn btn-primary flex-shrink-0" title="Envoyer">
                    <i class="bi bi-send-fill"></i>
                </button>
            </form>
            <small class="text-muted d-block mt-1 text-end pe-1">
                <span id="remaining-count">{{ $remaining }}</span> message{{ $remaining > 1 ? 's' : '' }} restant{{ $remaining > 1 ? 's' : '' }}
            </small>
        @endif
    </div>
</div>

@push('scripts')
<script>
(function () {
    const form       = document.getElementById('bot-form');
    const input      = document.getElementById('bot-input');
    const container  = document.getElementById('messages-container');
    const anchor     = document.getElementById('bot-anchor');
    const errorBox   = document.getElementById('bot-error');
    const countEl    = document.getElementById('remaining-count');
    const sendBtn    = document.getElementById('bot-send');
    const csrf       = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    if (!form) return; // No form = limit reached or not configured

    // ── Scroll to bottom on load ───────────────────────────
    container.scrollTop = container.scrollHeight;

    // ── Auto-resize textarea ───────────────────────────────
    input.addEventListener('input', function () {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 128) + 'px';
    });

    // Enter = send, Shift+Enter = new line
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            form.dispatchEvent(new Event('submit'));
        }
    });

    // ── Send message ───────────────────────────────────────
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const message = input.value.trim();
        if (!message) return;

        // Disable while waiting for response
        input.value = '';
        input.style.height = 'auto';
        input.disabled = true;
        sendBtn.disabled = true;
        errorBox.classList.add('d-none');

        // Show a "NOVA is typing..." indicator
        const typing = buildTypingIndicator();
        anchor.before(typing);
        container.scrollTop = container.scrollHeight;

        fetch("{{ route('bot.chat') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept':       'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({ message: message }),
        })
        .then(function (r) { return r.json().then(data => ({ status: r.status, data })); })
        .then(function ({ status, data }) {
            // Remove typing indicator
            typing.remove();

            if (status === 429 || status === 503 || data.error) {
                // Rate limit or API down
                errorBox.textContent = data.message || "Erreur inconnue.";
                errorBox.classList.remove('d-none');
                // If rate limit, replace the input bar with a final message
                if (status === 429) {
                    document.getElementById('chat-input-bar').innerHTML =
                        '<div class="alert alert-secondary mb-0 rounded-0 text-center">' +
                        '<i class="bi bi-stars me-2"></i>' + (data.message || "Limite atteinte.") + '</div>';
                }
                return;
            }

            // Add user bubble
            anchor.before(buildBubble(data.user_message.contenu, data.user_message.time, true));

            // Add NOVA reply bubble
            anchor.before(buildBubble(data.bot_reply.contenu, data.bot_reply.time, false));

            // Update counter
            if (countEl) countEl.textContent = data.messages_remaining;

            // Scroll to bottom
            container.scrollTop = container.scrollHeight;
        })
        .catch(function () {
            typing.remove();
            errorBox.textContent = "Erreur réseau. Réessaie.";
            errorBox.classList.remove('d-none');
        })
        .finally(function () {
            input.disabled = false;
            sendBtn.disabled = false;
            input.focus();
        });
    });

    // ── Build a message bubble DOM element ────────────────
    function buildBubble(text, time, isMine) {
        const wrapper = document.createElement('div');
        wrapper.className = 'd-flex align-items-end gap-2 ' +
            (isMine ? 'justify-content-end' : 'justify-content-start');

        let avatarHtml = '';
        if (!isMine) {
            avatarHtml = `<div class="avatar-circle flex-shrink-0 mb-1"
                style="width:28px;height:28px;font-size:0.65rem;background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                <i class="bi bi-stars" style="font-size:0.6rem;"></i></div>`;
        }

        const myAvatar = `<div class="avatar-circle avatar-{{ $user->id % 5 }} flex-shrink-0 mb-1"
            style="width:28px;height:28px;font-size:0.65rem;">{{ $user->initials }}</div>`;

        const senderName = !isMine ? '<small class="text-muted d-block mb-1 ms-1">NOVA</small>' : '';
        const bubbleClass = isMine ? 'bubble-mine ms-auto' : 'bubble-theirs';

        wrapper.innerHTML =
            (isMine ? '' : avatarHtml) +
            `<div class="${isMine ? 'text-end' : ''}">
                ${senderName}
                <div class="${bubbleClass}">${escapeHtml(text).replace(/\n/g, '<br>')}</div>
                <small class="text-muted d-block mt-1 ${isMine ? 'text-end' : ''} px-1">${time}</small>
            </div>` +
            (isMine ? myAvatar : '');

        return wrapper;
    }

    function buildTypingIndicator() {
        const el = document.createElement('div');
        el.id = 'typing-indicator';
        el.className = 'd-flex justify-content-start align-items-end gap-2';
        el.innerHTML = `
            <div class="avatar-circle flex-shrink-0 mb-1"
                 style="width:28px;height:28px;font-size:0.65rem;background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                <i class="bi bi-stars" style="font-size:0.6rem;"></i>
            </div>
            <div class="bubble-theirs d-flex gap-1 align-items-center px-3 py-2">
                <span class="typing-dot"></span>
                <span class="typing-dot"></span>
                <span class="typing-dot"></span>
            </div>`;
        return el;
    }

    function escapeHtml(str) {
        const d = document.createElement('div');
        d.appendChild(document.createTextNode(String(str)));
        return d.innerHTML;
    }
})();
</script>

<style>
/* Typing animation for the "NOVA is thinking..." indicator */
.typing-dot {
    width: 7px;
    height: 7px;
    background: #94a3b8;
    border-radius: 50%;
    display: inline-block;
    animation: typing-bounce 1.2s infinite ease-in-out;
}
.typing-dot:nth-child(2) { animation-delay: 0.2s; }
.typing-dot:nth-child(3) { animation-delay: 0.4s; }
@keyframes typing-bounce {
    0%, 80%, 100% { transform: translateY(0); }
    40%           { transform: translateY(-6px); }
}
</style>
@endpush
@endsection
