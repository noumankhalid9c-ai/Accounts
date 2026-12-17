@extends('layouts.app')

@section('title', 'Hotel Vouchers')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="page-header-title fs-3 fw-bold mb-1">Hotel Vouchers</h1>
        <p class="text-muted mb-0">Create, edit, print, and manage standalone hotel booking vouchers.</p>
    </div>
    <div>
        <a href="{{ route('hotel-vouchers.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
            <i class="bi bi-plus-lg"></i>
            <span>Create Hotel Voucher</span>
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-white py-3 px-4">
        <form method="GET" action="{{ route('hotel-vouchers.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search voucher #, guest, hotel, city, confirmation..." value="{{ request('search') }}">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search me-1"></i>Search</button>
                @if(request('search'))
                    <a href="{{ route('hotel-vouchers.index') }}" class="btn btn-light border">Reset</a>
                @endif
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Voucher #</th>
                        <th>Date</th>
                        <th>Guest / Group Head</th>
                        <th>City</th>
                        <th>Hotel Name</th>
                        <th>Check-In / Out</th>
                        <th>Rooms / Pax</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vouchers as $voucher)
                    <tr>
                        <td class="ps-4 fw-bold text-primary">{{ $voucher->voucher_number }}</td>
                        <td>{{ $voucher->voucher_date ? $voucher->voucher_date->format('d M Y') : '-' }}</td>
                        <td class="fw-semibold">{{ $voucher->guest_name }}</td>
                        <td>{{ $voucher->city ?: '-' }}</td>
                        <td>{{ $voucher->hotel_name }}</td>
                        <td>
                            <small class="text-muted">
                                {{ $voucher->check_in_date ? $voucher->check_in_date->format('d M Y') : '-' }}
                                &rarr;
                                {{ $voucher->check_out_date ? $voucher->check_out_date->format('d M Y') : '-' }}
                            </small>
                        </td>
                        <td>{{ $voucher->rooms_count }} Room / {{ $voucher->pax }} Pax</td>
                        <td class="text-end pe-4">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('hotel-vouchers.show', $voucher->id) }}" class="btn btn-sm btn-light border" title="View"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('hotel-vouchers.edit', $voucher->id) }}" class="btn btn-sm btn-outline-primary border" title="Edit"><i class="bi bi-pencil"></i></a>
                                <a href="{{ route('hotel-vouchers.print', $voucher->id) }}" target="_blank" class="btn btn-sm btn-light border text-primary" title="Print"><i class="bi bi-printer"></i></a>
                                <form action="{{ route('hotel-vouchers.destroy', $voucher->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete Hotel Voucher {{ $voucher->voucher_number }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger border" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">No hotel vouchers found. Click <strong>Create Hotel Voucher</strong> to add one.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($vouchers->hasPages())
    <div class="card-footer bg-white py-3">
        {{ $vouchers->links() }}
    </div>
    @endif
</div>
@endsection
