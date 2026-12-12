@extends('layouts.app')
@section('title', 'Créer un groupe')

@section('content')
<div class="container py-4" style="max-width: 600px;">
    <h4 class="fw-bold mb-4">
        <a href="{{ route('conversations.index') }}" class="text-decoration-none text-muted me-2">
            <i class="bi bi-arrow-left"></i>
        </a>
        Créer un groupe
    </h4>

    <div class="card border-0 shadow-sm rounded-3 p-4">
        <form method="POST" action="{{ route('conversations.store.group') }}">
            @csrf

            {{-- Group name --}}
            <div class="mb-4">
                <label class="form-label fw-medium" for="titre">Nom du groupe</label>
                <input type="text"
                       id="titre"
                       name="titre"
                       value="{{ old('titre') }}"
                       class="form-control @error('titre') is-invalid @enderror"
                       placeholder="ex: Projet Web, Team 3IIR..."
                       required>
                @error('titre')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Member selection --}}
            <div class="mb-4">
                <label class="form-label fw-medium">Membres à ajouter</label>
                @error('user_ids')
                    <div class="text-danger small mb-2">{{ $message }}</div>
                @enderror

                <div class="border rounded-3 overflow-hidden">
                    @foreach($users as $u)
                    @php $uc = 'avatar-' . ($u->id % 5); @endphp
                    <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
                        <div class="avatar-circle {{ $uc }} flex-shrink-0">{{ $u->initials }}</div>
                        <div class="flex-grow-1">
                            <div class="fw-medium small">{{ $u->full_name }}</div>
                            <div class="text-muted" style="font-size:0.75rem;">{{ $u->email }}</div>
                        </div>
                        <div class="form-check mb-0">
                            <input class="form-check-input"
                                   type="checkbox"
                                   name="user_ids[]"
                                   value="{{ $u->id }}"
                                   id="user_{{ $u->id }}"
                                   {{ in_array($u->id, old('user_ids', [])) ? 'checked' : '' }}>
                            <label class="form-check-label" for="user_{{ $u->id }}"></label>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 fw-semibold">
                <i class="bi bi-people-fill me-1"></i>Créer le groupe
            </button>
        </form>
    </div>
</div>
@endsection
