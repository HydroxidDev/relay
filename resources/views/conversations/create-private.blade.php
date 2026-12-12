@extends('layouts.app')
@section('title', __('app.new_private'))
@section('content')

<div class="container py-4" style="max-width:600px;">
    <h4 class="fw-bold mb-4">
        <a href="{{ route('conversations.index') }}" class="text-muted text-decoration-none me-2">
            <i class="bi bi-arrow-left"></i>
        </a>
        {{ __('app.start_private_title') }}
    </h4>

    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        @foreach($users as $u)
        <form method="POST" action="{{ route('conversations.store.private') }}" class="m-0">
            @csrf
            <input type="hidden" name="user_id" value="{{ $u->id }}">
            <button type="submit"
                    class="btn btn-link w-100 text-decoration-none text-start
                           d-flex align-items-center gap-3 px-4 py-3 border-bottom">
                <div class="avatar-circle avatar-{{ $u->id % 5 }}">{{ $u->initials }}</div>
                <div>
                    <div class="fw-semibold text-body">{{ $u->full_name }}</div>
                    <small class="text-muted">{{ $u->email }}</small>
                </div>
                <i class="bi bi-arrow-right text-muted ms-auto"></i>
            </button>
        </form>
        @endforeach
    </div>
</div>

@endsection
