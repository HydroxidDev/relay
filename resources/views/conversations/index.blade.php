@extends('layouts.app')
@section('title', 'Mes conversations')

@section('content')
<div class="container-fluid py-3">

    {{-- Flash messages --}}
    @foreach(['success','info','error'] as $type)
        @if(session($type))
        <div class="alert alert-{{ $type === 'error' ? 'danger' : ($type === 'info' ? 'secondary' : 'success') }}
                    alert-dismissible fade show mx-1 mb-3" role="alert">
            {{ session($type) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif
    @endforeach

    <div class="row g-3">

        {{-- ══ LEFT: Conversations ═══════════════════════════════ --}}
        <div class="col-12 col-lg-8">

            {{-- Section header --}}
            <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                <h5 class="mb-0 fw-semibold">Conversations</h5>
                <div class="d-flex gap-2">
                    {{-- NOVA bot button --}}
                    <a href="{{ route('bot.show') }}"
                       class="btn btn-sm btn-outline-primary d-flex align-items-center gap-1">
                        <i class="bi bi-stars"></i>
                        <span class="d-none d-sm-inline">NOVA IA</span>
                    </a>
                    <a href="{{ route('conversations.create.group') }}"
                       class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1">
                        <i class="bi bi-people-fill"></i>
                        <span class="d-none d-sm-inline">Groupe</span>
                    </a>
                </div>
            </div>

            {{-- Pending friend requests banner --}}
            @if($pendingRequests->count() > 0)
            <div class="card border-0 shadow-sm rounded-3 mb-3 overflow-hidden">
                <div class="card-header bg-primary bg-opacity-10 border-0 py-2 px-3">
                    <span class="fw-semibold text-primary small">
                        <i class="bi bi-person-plus-fill me-1"></i>
                        Demandes d'amitié en attente ({{ $pendingRequests->count() }})
                    </span>
                </div>
                @foreach($pendingRequests as $req)
                <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
                    <div class="avatar-circle avatar-{{ $req->sender->id % 5 }} flex-shrink-0">
                        {{ $req->sender->initials }}
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-medium small">{{ $req->sender->full_name }}</div>
                        <div class="text-muted" style="font-size:0.75rem;">{{ $req->sender->email }}</div>
                    </div>
                    <div class="d-flex gap-1 flex-shrink-0">
                        <form method="POST" action="{{ route('friends.accept', $req->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-success">
                                <i class="bi bi-check-lg"></i>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('friends.decline', $req->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
            @endif

            {{-- Conversations list --}}
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
                @if($conversations->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-chat-dots fs-1 d-block mb-2 opacity-25"></i>
                        <p class="mb-1">Aucune conversation.</p>
                        <small>Cliquez sur un utilisateur à droite pour commencer.</small>
                    </div>
                @else
                    @foreach($conversations as $conv)
                    @php
                        $displayName = $conv->getDisplayName($user);
                        $latest      = $conv->latestMessage;
                        $other       = $conv->type === 'private' ? $conv->getOtherUser($user) : null;
                        $initials    = $other ? $other->initials : strtoupper(mb_substr($displayName,0,2));
                        $colorClass  = 'avatar-' . ($conv->id % 5);
                    @endphp
                    <a href="{{ route('conversations.show', $conv->id) }}" class="conv-item text-decoration-none">
                        <div class="avatar-circle {{ $colorClass }} flex-shrink-0">
                            @if($conv->type === 'group')
                                <i class="bi bi-people-fill"></i>
                            @else
                                {{ $initials }}
                            @endif
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="conv-name">{{ $displayName }}</span>
                                @if($latest)
                                    <small class="text-muted ms-2 flex-shrink-0">{{ $latest->envoye_le->format('H:i') }}</small>
                                @endif
                            </div>
                            <div class="conv-preview">
                                @if($latest)
                                    <span class="fw-medium">{{ $latest->utilisateur->prenom }}:</span>
                                    @if($latest->isGif()) <i class="bi bi-image-fill"></i> GIF
                                    @elseif($latest->isMedia()) <i class="bi bi-paperclip"></i> Fichier
                                    @else {{ $latest->contenu }}
                                    @endif
                                @else <em>Aucun message</em>
                                @endif
                            </div>
                        </div>
                        <span class="badge ms-1 flex-shrink-0 {{ $conv->type === 'group' ? 'text-white' : 'bg-primary-subtle text-primary' }}"
                              @if($conv->type === 'group') style="background-color:#7c3aed" @endif>
                            {{ $conv->type === 'group' ? 'Groupe' : 'Privé' }}
                        </span>
                    </a>
                    @endforeach
                @endif
            </div>
        </div>

        {{-- ══ RIGHT: Users + Friends ════════════════════════════ --}}
        <div class="col-12 col-lg-4">

            {{-- Friends list --}}
            @if($friends->count() > 0)
            <h6 class="fw-semibold mb-2 px-1 text-muted small text-uppercase tracking-wide">
                Amis ({{ $friends->count() }})
            </h6>
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-3">
                @foreach($friends as $friend)
                @php $uc = 'avatar-' . ($friend->id % 5); @endphp
                <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
                    <div class="avatar-circle {{ $uc }} flex-shrink-0">{{ $friend->initials }}</div>
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="fw-medium small text-truncate">{{ $friend->full_name }}</div>
                    </div>
                    <div class="d-flex gap-1">
                        {{-- Start a DM --}}
                        <form method="POST" action="{{ route('conversations.store.private') }}">
                            @csrf
                            <input type="hidden" name="user_id" value="{{ $friend->id }}">
                            <button class="btn btn-sm btn-primary" title="Envoyer un message">
                                <i class="bi bi-chat-dots"></i>
                            </button>
                        </form>
                        {{-- Unfriend --}}
                        <form method="POST" action="{{ route('friends.remove', $friend->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-danger" title="Retirer ami">
                                <i class="bi bi-person-dash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
            @endif

            {{-- All users --}}
            <h6 class="fw-semibold mb-2 px-1 text-muted small text-uppercase">
                Utilisateurs ({{ $allUsers->count() }})
            </h6>
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
                @if($allUsers->isEmpty())
                    <div class="text-center py-4 text-muted">
                        <small>Aucun autre utilisateur inscrit.</small>
                    </div>
                @else
                    @foreach($allUsers as $u)
                    @php $uc = 'avatar-' . ($u->id % 5); @endphp
                    <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
                        <div class="avatar-circle {{ $uc }} flex-shrink-0">{{ $u->initials }}</div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="fw-medium small text-truncate">{{ $u->full_name }}</div>
                            <div class="text-muted" style="font-size:0.72rem;">{{ $u->email }}</div>
                        </div>
                        <div class="d-flex gap-1 flex-shrink-0">
                            {{-- Message button --}}
                            <form method="POST" action="{{ route('conversations.store.private') }}">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $u->id }}">
                                <button class="btn btn-sm btn-outline-primary" title="Envoyer un message">
                                    <i class="bi bi-chat-dots"></i>
                                </button>
                            </form>

                            {{-- Friend request button --}}
                            @if(in_array($u->id, $friendIds))
                                {{-- Already friends - no button needed --}}
                                <span class="btn btn-sm btn-success disabled" title="Déjà amis">
                                    <i class="bi bi-person-check"></i>
                                </span>
                            @elseif(in_array($u->id, $sentPendingIds))
                                {{-- Request already sent --}}
                                <span class="btn btn-sm btn-outline-secondary disabled" title="Demande envoyée">
                                    <i class="bi bi-clock"></i>
                                </span>
                            @else
                                <form method="POST" action="{{ route('friends.send', $u->id) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-success" title="Ajouter en ami">
                                        <i class="bi bi-person-plus"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                    @endforeach
                @endif
            </div>

        </div>
    </div>
</div>
@endsection
