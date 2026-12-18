@extends('layouts.app')

@section('title', 'Edit Hotel Voucher')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="page-header-title fs-3 fw-bold mb-1">Edit Hotel Voucher</h1>
        <p class="text-muted mb-0">Voucher #: <strong>{{ $hotelVoucher->voucher_number }}</strong></p>
    </div>
    <div>
        <a href="{{ route('hotel-vouchers.show', $hotelVoucher->id) }}" class="btn btn-light border d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left"></i>
            <span>Back</span>
        </a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('hotel-vouchers.update', $hotelVoucher->id) }}">
                    @csrf
                    @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Voucher Number *</label>
                            <input type="text" name="voucher_number" class="form-control" value="{{ old('voucher_number', $hotelVoucher->voucher_number) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Voucher Date *</label>
                            <input type="date" name="voucher_date" class="form-control" value="{{ old('voucher_date', $hotelVoucher->voucher_date ? $hotelVoucher->voucher_date->format('Y-m-d') : '') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Total Pax *</label>
                            <input type="number" name="pax" min="1" class="form-control" value="{{ old('pax', $hotelVoucher->pax) }}" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Guest / Group Head Name *</label>
                            <input type="text" name="guest_name" class="form-control" value="{{ old('guest_name', $hotelVoucher->guest_name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">WhatsApp / Contact</label>
                            <input type="text" name="whatsapp" class="form-control" value="{{ old('whatsapp', $hotelVoucher->whatsapp) }}">
                        </div>

                        <hr class="my-2">
                        <div class="col-12">
                            <h6 class="fw-bold text-primary mb-0"><i class="bi bi-building me-1"></i> Hotel Details</h6>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">City</label>
                            <input type="text" name="city" class="form-control" value="{{ old('city', $hotelVoucher->city) }}">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Hotel Name *</label>
                            <input type="text" name="hotel_name" class="form-control" value="{{ old('hotel_name', $hotelVoucher->hotel_name) }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">View</label>
                            <input type="text" name="view_type" class="form-control" value="{{ old('view_type', $hotelVoucher->view_type) }}">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Room Type</label>
                            <input type="text" name="room_type" class="form-control" value="{{ old('room_type', $hotelVoucher->room_type) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Meal Plan</label>
                            <input type="text" name="meal_plan" class="form-control" value="{{ old('meal_plan', $hotelVoucher->meal_plan) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Rooms Count</label>
                            <input type="number" name="rooms_count" min="1" class="form-control" value="{{ old('rooms_count', $hotelVoucher->rooms_count) }}">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Check-In Date</label>
                            <input type="date" name="check_in_date" class="form-control" value="{{ old('check_in_date', $hotelVoucher->check_in_date ? $hotelVoucher->check_in_date->format('Y-m-d') : '') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Check-Out Date</label>
                            <input type="date" name="check_out_date" class="form-control" value="{{ old('check_out_date', $hotelVoucher->check_out_date ? $hotelVoucher->check_out_date->format('Y-m-d') : '') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Nights</label>
                            <input type="number" name="nights" min="0" class="form-control" value="{{ old('nights', $hotelVoucher->nights) }}">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Hotel Confirmation #</label>
                            <input type="text" name="hotel_confirmation" class="form-control" value="{{ old('hotel_confirmation', $hotelVoucher->hotel_confirmation) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Vendor <span class="badge bg-light text-secondary border">Office Only</span></label>
                            <input type="text" name="vendor" list="vendors_list" class="form-control" placeholder="Select or type vendor..." value="{{ old('vendor', $hotelVoucher->vendor) }}">
                            <datalist id="vendors_list">
                                @foreach(\App\Models\B2bAgent::orderBy('company_name')->pluck('company_name')->merge(\App\Models\HotelVoucher::whereNotNull('vendor')->distinct()->pluck('vendor'))->merge(\App\Models\TravelGroup::whereNotNull('vendor')->distinct()->pluck('vendor'))->unique()->filter() as $v)
                                    <option value="{{ $v }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Notes / Special Instructions</label>
                            <input type="text" name="notes" class="form-control" value="{{ old('notes', $hotelVoucher->notes) }}">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a href="{{ route('hotel-vouchers.show', $hotelVoucher->id) }}" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Update Hotel Voucher</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
