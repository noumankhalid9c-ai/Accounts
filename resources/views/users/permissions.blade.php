@extends('layouts.app')

@section('title', 'User Roles & Permissions')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1 text-dark">
            <i class="bi bi-shield-lock-fill text-primary me-2"></i>Users &amp; Roles
        </h4>
        <p class="text-muted small mb-0">Select a role for each user and click Save. Assigned roles take effect immediately.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-2 fw-semibold">
            <i class="bi bi-people me-1"></i> Back to Users
        </a>
        <a href="{{ route('roles.index') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-2 fw-semibold">
            <i class="bi bi-shield-check me-1"></i> Manage Roles
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@php
    $allUsers = \App\Models\User::with(['role.permissions', 'roles.permissions'])->orderBy('id')->get();
    $allRoles = \App\Models\Role::orderBy('id')->get();
@endphp

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.92rem;">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">User</th>
                    <th>Select Role</th>
                    <th class="pe-4">Assigned Role</th>
                </tr>
            </thead>
            <tbody>
                @foreach($allUsers as $u)
                <tr>
                    <td class="ps-4">
                        <div class="fw-bold text-dark">{{ $u->name }}</div>
                        <small class="text-muted">{{ $u->email }}</small>
                    </td>
                    <td>
                        @php
                            $assignedRoleIds = $u->roles->pluck('id')->toArray();
                            if (empty($assignedRoleIds) && $u->role_id) {
                                $assignedRoleIds = [(int)$u->role_id];
                            }
                        @endphp
                        <form method="POST" action="{{ route('roles.assign-user', $u->id) }}">
                            @csrf
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                @foreach($allRoles as $r)
                                    <label class="form-check form-check-inline border rounded px-2 py-1 bg-light m-0" style="font-size: 0.82rem; cursor: pointer;">
                                        <input class="form-check-input me-1" type="checkbox" name="role_ids[]" value="{{ $r->id }}" {{ in_array((int)$r->id, $assignedRoleIds) ? 'checked' : '' }}>
                                        {{ $r->name }}
                                    </label>
                                @endforeach
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary px-3">Save Roles</button>
                        </form>
                    </td>
                    <td class="pe-4">
                        @php
                            $userRolesList = $u->roles->isNotEmpty() ? $u->roles : ($u->role ? collect([$u->role]) : collect());
                        @endphp
                        @forelse($userRolesList as $ur)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill fw-semibold mb-1">
                                {{ $ur->name }}
                            </span>
                        @empty
                            <span class="badge bg-secondary-subtle text-secondary px-3 py-1.5 rounded-pill">No Role</span>
                        @endforelse
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
