@extends('layouts.app')

@section('title', 'Hotel Voucher ' . $hotelVoucher->voucher_number)

@section('content')
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="page-header-title fs-3 fw-bold mb-1">Hotel Voucher: {{ $hotelVoucher->voucher_number }}</h1>
        <p class="text-muted mb-0">Date: {{ $hotelVoucher->voucher_date ? $hotelVoucher->voucher_date->format('d M Y') : '-' }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('hotel-vouchers.index') }}" class="btn btn-light border">Back</a>
        <a href="{{ route('hotel-vouchers.edit', $hotelVoucher->id) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="{{ route('hotel-vouchers.print', $hotelVoucher->id) }}" target="_blank" class="btn btn-primary"><i class="bi bi-printer me-1"></i>Print Voucher</a>
        <form action="{{ route('hotel-vouchers.destroy', $hotelVoucher->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete Hotel Voucher {{ $hotelVoucher->voucher_number }}?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete</button>
        </form>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="p-3 border rounded-3 bg-light">
                    <small class="text-muted d-block">Guest / Group Head</small>
                    <strong class="fs-6">{{ $hotelVoucher->guest_name }}</strong>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 border rounded-3 bg-light">
                    <small class="text-muted d-block">Total Pax</small>
                    <strong class="fs-6">{{ $hotelVoucher->pax }}</strong>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 border rounded-3 bg-light">
                    <small class="text-muted d-block">WhatsApp / Contact</small>
                    <strong class="fs-6">{{ $hotelVoucher->whatsapp ?: '-' }}</strong>
                </div>
            </div>

            <div class="col-md-4">
                <div class="p-3 border rounded-3">
                    <small class="text-muted d-block">City</small>
                    <strong>{{ $hotelVoucher->city ?: '-' }}</strong>
                </div>
            </div>
            <div class="col-md-8">
                <div class="p-3 border rounded-3">
                    <small class="text-muted d-block">Hotel Name</small>
                    <strong class="text-primary">{{ $hotelVoucher->hotel_name }}</strong>
                </div>
            </div>

            <div class="col-md-4">
                <div class="p-3 border rounded-3">
                    <small class="text-muted d-block">Room Type</small>
                    <strong>{{ $hotelVoucher->room_type ?: '-' }}</strong>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 border rounded-3">
                    <small class="text-muted d-block">Meal Plan</small>
                    <strong>{{ $hotelVoucher->meal_plan ?: '-' }}</strong>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 border rounded-3">
                    <small class="text-muted d-block">Rooms Count</small>
                    <strong>{{ $hotelVoucher->rooms_count }}</strong>
                </div>
            </div>

            <div class="col-md-4">
                <div class="p-3 border rounded-3">
                    <small class="text-muted d-block">Check-In Date</small>
                    <strong>{{ $hotelVoucher->check_in_date ? $hotelVoucher->check_in_date->format('d M Y') : '-' }}</strong>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 border rounded-3">
                    <small class="text-muted d-block">Check-Out Date</small>
                    <strong>{{ $hotelVoucher->check_out_date ? $hotelVoucher->check_out_date->format('d M Y') : '-' }}</strong>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 border rounded-3">
                    <small class="text-muted d-block">Nights</small>
                    <strong>{{ $hotelVoucher->nights ?? '-' }}</strong>
                </div>
            </div>

            <div class="col-md-4">
                <div class="p-3 border rounded-3">
                    <small class="text-muted d-block">Hotel Confirmation #</small>
                    <strong>{{ $hotelVoucher->hotel_confirmation ?: '-' }}</strong>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 border rounded-3 bg-light">
                    <small class="text-muted d-block">Vendor (Office Only)</small>
                    <strong>{{ $hotelVoucher->vendor ?: '-' }}</strong>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 border rounded-3">
                    <small class="text-muted d-block">Notes / Special Instructions</small>
                    <strong>{{ $hotelVoucher->notes ?: '-' }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
