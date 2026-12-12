@extends('layouts.app')
@section('title', __('app.admin_panel'))
@section('content')

<div class="container py-4">

    {{-- Flash --}}
    @foreach(['success','error'] as $type)
        @if(session($type))
        <div class="alert alert-{{ $type === 'error' ? 'danger' : 'success' }} alert-dismissible fade show">
            {{ session($type) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif
    @endforeach

    <h4 class="fw-bold mb-4">
        <i class="bi bi-shield-check me-2 text-primary"></i>{{ __('app.admin_panel') }}
    </h4>

    {{-- Stats cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="fs-2 fw-bold text-primary">{{ $stats['users'] }}</div>
                <div class="text-muted small">{{ __('app.admin_total_users') }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="fs-2 fw-bold text-success">{{ $stats['messages'] }}</div>
                <div class="text-muted small">{{ __('app.admin_total_messages') }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="fs-2 fw-bold text-info">{{ $stats['convs'] }}</div>
                <div class="text-muted small">{{ __('app.admin_total_convs') }}</div>
            </div>
        </div>
    </div>

    {{-- User table --}}
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div class="card-header bg-body-tertiary py-2 px-3 border-0">
            <span class="fw-semibold small">{{ __('app.admin_users') }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>{{ __('app.admin_name') }}</th>
                        <th class="d-none d-md-table-cell">{{ __('app.admin_email') }}</th>
                        <th>{{ __('app.admin_role') }}</th>
                        <th class="d-none d-md-table-cell">{{ __('app.admin_joined') }}</th>
                        <th>{{ __('app.admin_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                    <tr>
                        <td class="text-muted small">{{ $u->id }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle avatar-{{ $u->id % 5 }}" style="width:32px;height:32px;font-size:.7rem;">
                                    {{ $u->initials }}
                                </div>
                                <div>
                                    <div class="fw-medium small">{{ $u->full_name }}</div>
                                    <div class="text-muted d-md-none" style="font-size:.72rem;">{{ $u->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="d-none d-md-table-cell text-muted small">{{ $u->email }}</td>
                        <td>
                            <span class="badge {{ $u->isAdmin() ? 'bg-danger' : 'bg-secondary' }}">
                                {{ $u->isAdmin() ? 'Admin' : 'User' }}
                            </span>
                        </td>
                        <td class="d-none d-md-table-cell text-muted small">
                            {{ $u->created_at->format('d M Y') }}
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                {{-- Role toggle (can't change own role) --}}
                                @if($u->id !== Auth::id())
                                <form method="POST" action="{{ route('admin.toggle-role', $u->id) }}">
                                    @csrf
                                    <button class="btn btn-sm {{ $u->isAdmin() ? 'btn-outline-secondary' : 'btn-outline-warning' }}"
                                            title="{{ $u->isAdmin() ? __('app.admin_make_user') : __('app.admin_make_admin') }}">
                                        <i class="bi {{ $u->isAdmin() ? 'bi-person' : 'bi-shield' }}"></i>
                                    </button>
                                </form>
                                {{-- Delete --}}
                                <form method="POST" action="{{ route('admin.delete-user', $u->id) }}"
                                      onsubmit="return confirm('{{ __('app.admin_delete_confirm') }}')">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('app.admin_delete') }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                                @else
                                    <span class="text-muted small">(you)</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
