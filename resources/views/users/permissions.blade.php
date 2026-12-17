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
    $allUsers = \App\Models\User::with('role.permissions')->orderBy('id')->get();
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
                        <form method="POST" action="{{ route('roles.assign-user', $u->id) }}" class="d-flex gap-2 align-items-center">
                            @csrf
                            <select name="role_id" class="form-select form-select-sm" style="max-width: 240px;">
                                @foreach($allRoles as $r)
                                    <option value="{{ $r->id }}" {{ (int)$u->role_id === (int)$r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary px-3">Save</button>
                        </form>
                    </td>
                    <td class="pe-4">
                        @if($u->role)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1.5 rounded-pill fw-semibold">
                                {{ $u->role->name }}
                            </span>
                            <div class="mt-1 d-flex flex-wrap gap-1">
                                @if($u->role->id === 1 || $u->role->slug === 'super-admin')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.72rem;">All Modules &amp; Fields</span>
                                @else
                                    @forelse($u->role->permissions->pluck('module')->unique() as $mod)
                                        <span class="badge bg-light text-dark border" style="font-size: 0.72rem;">{{ ucwords(str_replace(['_', '-'], ' ', $mod)) }}</span>
                                    @empty
                                        <span class="text-muted small">No modules assigned</span>
                                    @endforelse
                                @endif
                            </div>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary px-3 py-1.5 rounded-pill">No Role</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
