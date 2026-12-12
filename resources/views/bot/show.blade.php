@extends('layouts.app')
@section('title', __('app.nova_title'))
@section('content')
@php
    $remaining = $user->botMessagesRemaining();
    $hasHistory = $messages->count() > 0;
@endphp

<div class="d-flex flex-column" style="height:calc(100vh - 56px);">

    {{-- Header --}}
    <div class="bg-body border-bottom px-3 py-2 d-flex align-items-center gap-3 shadow-sm flex-shrink-0">
        <a href="{{ route('conversations.index') }}" class="text-muted text-decoration-none">
            <i class="bi bi-arrow-left fs-5"></i>
        </a>
        <div class="avatar-circle flex-shrink-0" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);">
            <i class="bi bi-stars"></i>
        </div>
        <div class="flex-grow-1">
            <div class="fw-semibold">
                NOVA <span class="badge bg-primary ms-1" style="font-size:.65rem;">{{ __('app.nova_badge') }}</span>
            </div>
            <small class="text-muted">
                @if(!$nova->isAvailable())
                    {{ __('app.nova_unavailable') }}
                @elseif($remaining > 0)
                    {{ trans_choice('app.nova_remaining', $remaining, ['count' => $remaining]) }}
                @else
                    {{ __('app.nova_limit_reached') }}
                @endif
            </small>
        </div>
    </div>

    {{-- Messages --}}
    <div id="messages-container" class="flex-grow-1">

        {{-- Welcome bubble — only show when there is no history yet --}}
        @if(!$hasHistory)
        <div class="d-flex justify-content-start align-items-end gap-2">
            <div class="avatar-circle flex-shrink-0 mb-1" style="width:28px;height:28px;font-size:.65rem;background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                <i class="bi bi-stars" style="font-size:.6rem;"></i>
            </div>
            <div>
                <small class="text-muted d-block mb-1 ms-1">NOVA</small>
                <div class="bubble-theirs">
                    {!! __('app.nova_welcome') !!}<br>
                    <span class="text-muted" style="font-size:.8rem;">{!! __('app.nova_remaining_hint', ['count' => $remaining]) !!}</span>
                </div>
            </div>
        </div>
        @endif

        {{-- Existing messages --}}
        @foreach($messages as $msg)
        @php $isMine = $msg->user_id !== null; @endphp
        <div class="d-flex {{ $isMine ? 'justify-content-end' : 'justify-content-start' }} align-items-end gap-2"
             data-message-id="{{ $msg->id }}">

            @if(!$isMine)
            <div class="avatar-circle flex-shrink-0 mb-1" style="width:28px;height:28px;font-size:.65rem;background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                <i class="bi bi-stars" style="font-size:.6rem;"></i>
            </div>
            @endif

            <div class="{{ $isMine ? 'text-end msg-content' : 'msg-content' }}">
                @if(!$isMine) <small class="text-muted d-block mb-1 ms-1">NOVA</small> @endif
                <div class="{{ $isMine ? 'bubble-mine' : 'bubble-theirs' }}">
                    {!! nl2br(e($msg->contenu)) !!}
                </div>
                <small class="text-muted d-block mt-1 {{ $isMine ? 'text-end' : '' }} px-1">
                    {{ $msg->envoye_le->format('H:i') }}
                </small>
            </div>

            @if($isMine)
            <div class="avatar-circle avatar-{{ $user->id % 5 }} flex-shrink-0 mb-1" style="width:28px;height:28px;font-size:.65rem;">
                {{ $user->initials }}
            </div>
            @endif
        </div>
        @endforeach

        <div id="bot-anchor"></div>
    </div>

    {{-- Input --}}
    <div id="chat-input-bar" class="flex-shrink-0">
        @if(!$nova->isAvailable())
            <div class="alert alert-warning mb-0 rounded-0 text-center">
                {!! __('app.nova_no_key') !!}
            </div>
        @elseif($remaining <= 0)
            <div class="alert alert-secondary mb-0 rounded-0 text-center">
                <i class="bi bi-stars me-2"></i>{{ __('app.nova_exhausted') }}
            </div>
        @else
            <div id="bot-error" class="alert alert-danger mb-2 d-none"></div>
            <form id="bot-form" class="d-flex align-items-end gap-2">
                @csrf
                <textarea id="bot-input" rows="1"
                          placeholder="{{ __('app.nova_placeholder') }}"
                          maxlength="1000" class="form-control flex-grow-1"
                          style="resize:none;max-height:128px;overflow-y:auto;"></textarea>
                <button type="submit" id="bot-send" class="btn btn-primary flex-shrink-0">
                    <i class="bi bi-send-fill"></i>
                </button>
            </form>
            <small class="text-muted d-block mt-1 text-end pe-1">
                <span id="remaining-count">{{ $remaining }}</span>
                {{ trans_choice('app.nova_remaining', $remaining, ['count' => $remaining]) }}
            </small>
        @endif
    </div>
</div>

@push('scripts')
<script>
(function () {
    const form     = document.getElementById('bot-form');
    const input    = document.getElementById('bot-input');
    const container= document.getElementById('messages-container');
    const anchor   = document.getElementById('bot-anchor');
    const errorBox = document.getElementById('bot-error');
    const countEl  = document.getElementById('remaining-count');
    const sendBtn  = document.getElementById('bot-send');
    const csrf     = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const MY_INIT  = "{{ $user->initials }}";
    const MY_COLOR = {{ $user->id % 5 }};

    if (!form) return;

    container.scrollTop = container.scrollHeight;

    input.addEventListener('input', function () {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 128) + 'px';
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.dispatchEvent(new Event('submit')); }
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const message = input.value.trim();
        if (!message) return;

        input.value = ''; input.style.height = 'auto';
        input.disabled = true; sendBtn.disabled = true;
        errorBox.classList.add('d-none');

        const typing = buildTyping();
        anchor.before(typing);
        container.scrollTop = container.scrollHeight;

        fetch("{{ route('bot.chat') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ message }),
        })
        .then(r => r.json().then(data => ({ status: r.status, data })))
        .then(({ status, data }) => {
            typing.remove();
            if (status >= 400 || data.error) {
                errorBox.textContent = data.message || "{{ __('app.nova_unknown_error') }}";
                errorBox.classList.remove('d-none');
                if (status === 429) {
                    document.getElementById('chat-input-bar').innerHTML =
                        '<div class="alert alert-secondary mb-0 rounded-0 text-center">' + (data.message || "{{ __('app.nova_limit_reached') }}") + '</div>';
                }
                return;
            }
            anchor.before(buildBubble(data.user_message.contenu, data.user_message.time, true));
            anchor.before(buildBubble(data.bot_reply.contenu, data.bot_reply.time, false));
            if (countEl) countEl.textContent = data.messages_remaining;
            container.scrollTop = container.scrollHeight;
        })
        .catch(() => {
            typing.remove();
            errorBox.textContent = "{{ __('app.nova_network_error') }}";
            errorBox.classList.remove('d-none');
        })
        .finally(() => { input.disabled = false; sendBtn.disabled = false; input.focus(); });
    });

    function buildBubble(text, time, isMine) {
        const w = document.createElement('div');
        w.className = 'd-flex align-items-end gap-2 ' + (isMine ? 'justify-content-end' : 'justify-content-start');

        const novaAvatar = `<div class="avatar-circle flex-shrink-0 mb-1" style="width:28px;height:28px;font-size:.65rem;background:linear-gradient(135deg,#6366f1,#8b5cf6);"><i class="bi bi-stars" style="font-size:.6rem;"></i></div>`;
        const myAvatar   = `<div class="avatar-circle avatar-${MY_COLOR} flex-shrink-0 mb-1" style="width:28px;height:28px;font-size:.65rem;">${esc(MY_INIT)}</div>`;
        const senderName = !isMine ? '<small class="text-muted d-block mb-1 ms-1">NOVA</small>' : '';
        const bubbleCls  = isMine ? 'bubble-mine ms-auto' : 'bubble-theirs';

            w.innerHTML = (isMine ? '' : novaAvatar)
            + `<div class="${isMine ? 'text-end msg-content' : 'msg-content'}">${senderName}<div class="${bubbleCls}">${esc(text).replace(/\n/g, '<br>')}</div><small class="text-muted d-block mt-1 ${isMine ? 'text-end' : ''} px-1">${time}</small></div>`
            + (isMine ? myAvatar : '');
        return w;
    }

    function buildTyping() {
        const el = document.createElement('div');
        el.className = 'd-flex justify-content-start align-items-end gap-2';
        el.innerHTML = `<div class="avatar-circle flex-shrink-0 mb-1" style="width:28px;height:28px;font-size:.65rem;background:linear-gradient(135deg,#6366f1,#8b5cf6);"><i class="bi bi-stars" style="font-size:.6rem;"></i></div><div class="bubble-theirs d-flex gap-1 align-items-center px-3 py-2"><span class="typing-dot"></span><span class="typing-dot"></span><span class="typing-dot"></span></div>`;
        return el;
    }

    function esc(str) {
        const d = document.createElement('div');
        d.appendChild(document.createTextNode(String(str)));
        return d.innerHTML;
    }
})();
</script>
@endpush
@endsection
