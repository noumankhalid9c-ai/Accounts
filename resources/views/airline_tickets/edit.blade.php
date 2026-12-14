@extends('layouts.app')

@section('title', 'Edit Whole Ticket: ' . $ticket->pnr)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Edit Airline Ticket #{{ $ticket->id }}</h1>
        <p class="text-muted mb-0">
            PNR: <strong>{{ $ticket->pnr }}</strong> &bull;
            Master Ticket #: <strong>{{ $ticket->ticket_number ?? 'N/A' }}</strong> &bull;
            Edit all booking details, flight segments, passengers, financials, and notes.
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('airline-tickets.show', $ticket->id) }}" class="btn btn-outline-secondary">
            <i class="bi bi-eye me-1"></i> View Ticket
        </a>
        <a href="{{ route('airline-tickets.invoice', $ticket->id) }}" class="btn btn-outline-primary">
            <i class="bi bi-receipt me-1"></i> View Invoice
        </a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger rounded-3 shadow-sm mb-4">
        <ul class="mb-0 ps-3 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $isB2b = empty($ticket->customer_id) && !empty($ticket->b2b_agent_id);
    $existingPaid = (float) $ticket->payments->sum('amount');
@endphp

<form action="{{ route('airline-tickets.update', $ticket->id) }}" method="POST" id="editTicketForm">
    @csrf
    @method('PUT')
    <input type="hidden" name="segments_submitted" value="1">
    <input type="hidden" name="passengers_submitted" value="1">

    <div class="row g-4">
        <!-- 1. Full Booking & Client Details -->
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold">1. Booking &amp; Client Details</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Client Type</label>
                            <select name="client_type" id="clientType" class="form-select" onchange="toggleClientFields()">
                                <option value="retail" {{ !$isB2b ? 'selected' : '' }}>Retail Customer</option>
                                <option value="b2b" {{ $isB2b ? 'selected' : '' }}>B2B Agent</option>
                            </select>
                        </div>

                        <div class="col-md-4 {{ $isB2b ? 'd-none' : '' }}" id="retailCustomerDiv">
                            <label class="form-label">Retail Customer</label>
                            <select name="customer_id" id="customer_id" class="form-select">
                                <option value="">Walk-in / Select Customer...</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}" {{ old('customer_id', $ticket->customer_id) == $c->id ? 'selected' : '' }}>
                                        {{ $c->name }} {{ $c->phone ? '(' . $c->phone . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 {{ $isB2b ? '' : 'd-none' }}" id="b2bAgentDiv">
                            <label class="form-label">B2B Agent</label>
                            <select name="b2b_agent_id" id="b2b_agent_id" class="form-select">
                                <option value="">Select Agent...</option>
                                @foreach($b2bAgents as $a)
                                    <option value="{{ $a->id }}" {{ old('b2b_agent_id', $ticket->b2b_agent_id) == $a->id ? 'selected' : '' }}>
                                        {{ $a->company_name ?: $a->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Ticket Status *</label>
                            <select name="ticket_status" class="form-select" required>
                                @foreach(['Reserved', 'Issued', 'Confirmed', 'On Hold', 'Cancelled', 'Void', 'Reissued'] as $st)
                                    <option value="{{ $st }}" {{ strcasecmp(old('ticket_status', $ticket->ticket_status), $st) === 0 ? 'selected' : '' }}>
                                        {{ $st }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Master Ticket Number</label>
                            <input type="text" name="ticket_number" class="form-control text-uppercase"
                                value="{{ old('ticket_number', $ticket->ticket_number) }}" placeholder="e.g. 214-9876543210">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">PNR (Record Locator) *</label>
                            <input type="text" name="pnr" class="form-control text-uppercase"
                                value="{{ old('pnr', $ticket->pnr) }}" required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Booking Reference</label>
                            <input type="text" name="booking_reference" class="form-control"
                                value="{{ old('booking_reference', $ticket->booking_reference) }}" placeholder="Optional reference">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Issue Date *</label>
                            <input type="date" name="ticket_date" class="form-control"
                                value="{{ old('ticket_date', $ticket->ticket_date ? \Carbon\Carbon::parse($ticket->ticket_date)->format('Y-m-d') : date('Y-m-d')) }}" required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Ticket Type</label>
                            <select name="ticket_type" class="form-select">
                                <option value="">Select...</option>
                                @foreach(['one_way' => 'One Way', 'return' => 'Return', 'multi_city' => 'Multi City'] as $val => $label)
                                    <option value="{{ $val }}" {{ strtolower((string) old('ticket_type', $ticket->ticket_type)) === $val ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Route Type</label>
                            <select name="route_type" class="form-select">
                                <option value="">Select...</option>
                                @foreach(['domestic' => 'Domestic', 'international' => 'International'] as $val => $label)
                                    <option value="{{ $val }}" {{ strtolower((string) old('route_type', $ticket->route_type)) === $val ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Ticket Notes / Remarks</label>
                            <input type="text" name="notes" class="form-control"
                                value="{{ old('notes', $ticket->notes) }}" placeholder="Remarks, fare rules, baggage/refund notes...">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Flight Segments (Add / Edit / Remove) -->
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">2. Flight Segments</h5>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addSegment()">
                        <i class="bi bi-plus-circle me-1"></i> Add Segment
                    </button>
                </div>
                <div class="card-body">
                    <div id="segmentsContainer">
                        @forelse($ticket->segments as $idx => $seg)
                        <div class="segment-row mb-3 p-3 border rounded bg-light position-relative">
                            <button type="button" class="btn-close position-absolute top-0 end-0 m-2" title="Remove Segment" onclick="this.closest('.segment-row').remove()"></button>
                            <div class="row g-2 align-items-end mt-1">
                                <div class="col-md-2">
                                    <label class="form-label small">Airline *</label>
                                    <select name="segments[{{ $idx }}][airline_id]" class="form-select form-select-sm" required>
                                        <option value="">Select...</option>
                                        @foreach($airlines as $a)
                                            <option value="{{ $a->id }}" {{ $seg->airline_id == $a->id ? 'selected' : '' }}>
                                                {{ $a->name }} ({{ $a->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Flight # *</label>
                                    <input type="text" name="segments[{{ $idx }}][flight_number]" class="form-control form-control-sm text-uppercase"
                                        value="{{ $seg->flight_number }}" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">From (Airport) *</label>
                                    <select name="segments[{{ $idx }}][departure_airport_id]" class="form-select form-select-sm" required>
                                        <option value="">Select...</option>
                                        @foreach($airports as $ap)
                                            <option value="{{ $ap->id }}" {{ $seg->departure_airport_id == $ap->id ? 'selected' : '' }}>
                                                {{ $ap->iata_code }} - {{ $ap->city }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">To (Airport) *</label>
                                    <select name="segments[{{ $idx }}][arrival_airport_id]" class="form-select form-select-sm" required>
                                        <option value="">Select...</option>
                                        @foreach($airports as $ap)
                                            <option value="{{ $ap->id }}" {{ $seg->arrival_airport_id == $ap->id ? 'selected' : '' }}>
                                                {{ $ap->iata_code }} - {{ $ap->city }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Dep Date &amp; Time *</label>
                                    <input type="date" name="segments[{{ $idx }}][departure_date]" class="form-control form-control-sm mb-1"
                                        value="{{ $seg->departure_date ? \Carbon\Carbon::parse($seg->departure_date)->format('Y-m-d') : '' }}" required>
                                    <input type="time" name="segments[{{ $idx }}][departure_time]" class="form-control form-control-sm"
                                        value="{{ $seg->departure_time ? \Carbon\Carbon::parse($seg->departure_time)->format('H:i') : '' }}" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Arr Date &amp; Time *</label>
                                    <input type="date" name="segments[{{ $idx }}][arrival_date]" class="form-control form-control-sm mb-1"
                                        value="{{ $seg->arrival_date ? \Carbon\Carbon::parse($seg->arrival_date)->format('Y-m-d') : '' }}" required>
                                    <input type="time" name="segments[{{ $idx }}][arrival_time]" class="form-control form-control-sm"
                                        value="{{ $seg->arrival_time ? \Carbon\Carbon::parse($seg->arrival_time)->format('H:i') : '' }}" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Cabin Class</label>
                                    <input type="text" name="segments[{{ $idx }}][cabin_class]" class="form-control form-control-sm"
                                        value="{{ $seg->cabin_class }}" placeholder="Economy / Business">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Baggage</label>
                                    <input type="text" name="segments[{{ $idx }}][baggage_allowance]" class="form-control form-control-sm"
                                        value="{{ $seg->baggage_allowance }}" placeholder="e.g. 30 KG">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Terminal</label>
                                    <input type="text" name="segments[{{ $idx }}][terminal]" class="form-control form-control-sm"
                                        value="{{ $seg->terminal }}" placeholder="e.g. T1">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Seat</label>
                                    <input type="text" name="segments[{{ $idx }}][seat]" class="form-control form-control-sm"
                                        value="{{ $seg->seat }}" placeholder="e.g. 14A">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Meal</label>
                                    <input type="text" name="segments[{{ $idx }}][meal]" class="form-control form-control-sm"
                                        value="{{ $seg->meal }}" placeholder="Halal Meal">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Segment Status</label>
                                    <input type="text" name="segments[{{ $idx }}][flight_status]" class="form-control form-control-sm"
                                        value="{{ $seg->flight_status ?? 'confirmed' }}">
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="text-muted small py-2" id="noSegmentsMsg">No segments recorded yet. Click <strong>Add Segment</strong> above to add flights.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Passengers (Add / Edit / Remove) -->
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">3. Passengers</h5>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addPassenger()">
                        <i class="bi bi-person-plus me-1"></i> Add Passenger
                    </button>
                </div>
                <div class="card-body">
                    <div id="passengersContainer">
                        @forelse($ticket->passengers as $pIdx => $pax)
                        <div class="passenger-row mb-3 p-3 border rounded bg-light position-relative">
                            <button type="button" class="btn-close position-absolute top-0 end-0 m-2" title="Remove Passenger" onclick="this.closest('.passenger-row').remove()"></button>
                            <div class="row g-2 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label small">Passenger Name (As per passport) *</label>
                                    <input type="text" name="passengers[{{ $pIdx }}][passenger_name]" class="form-control form-control-sm text-uppercase"
                                        value="{{ $pax->passenger_name }}" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Type *</label>
                                    <select name="passengers[{{ $pIdx }}][passenger_type]" class="form-select form-select-sm" required>
                                        @foreach(['Adult', 'Child', 'Infant'] as $pt)
                                            <option value="{{ $pt }}" {{ strcasecmp((string) $pax->passenger_type, $pt) === 0 ? 'selected' : '' }}>{{ $pt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small">Ticket Number</label>
                                    <input type="text" name="passengers[{{ $pIdx }}][ticket_number]" class="form-control form-control-sm text-uppercase"
                                        value="{{ $pax->ticket_number }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small">Passport Number</label>
                                    <input type="text" name="passengers[{{ $pIdx }}][passport_number]" class="form-control form-control-sm text-uppercase"
                                        value="{{ $pax->passport_number }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Gender</label>
                                    <select name="passengers[{{ $pIdx }}][gender]" class="form-select form-select-sm">
                                        <option value="">Select...</option>
                                        <option value="male" {{ strtolower((string) $pax->gender) === 'male' ? 'selected' : '' }}>Male</option>
                                        <option value="female" {{ strtolower((string) $pax->gender) === 'female' ? 'selected' : '' }}>Female</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Passport Expiry</label>
                                    <input type="date" name="passengers[{{ $pIdx }}][passport_expiry]" class="form-control form-control-sm"
                                        value="{{ $pax->passport_expiry ? \Carbon\Carbon::parse($pax->passport_expiry)->format('Y-m-d') : '' }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Nationality</label>
                                    <input type="text" name="passengers[{{ $pIdx }}][nationality]" class="form-control form-control-sm"
                                        value="{{ $pax->nationality }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Seat</label>
                                    <input type="text" name="passengers[{{ $pIdx }}][seat]" class="form-control form-control-sm"
                                        value="{{ $pax->seat }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Baggage</label>
                                    <input type="text" name="passengers[{{ $pIdx }}][baggage]" class="form-control form-control-sm"
                                        value="{{ $pax->baggage }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Special Request</label>
                                    <input type="text" name="passengers[{{ $pIdx }}][special_request]" class="form-control form-control-sm"
                                        value="{{ $pax->special_request }}">
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="text-muted small py-2" id="noPassengersMsg">No passengers added yet. Click <strong>Add Passenger</strong> above.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Full Financials & Partial Payment Summary -->
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">4. Financials &amp; Partial Payment Status</h5>
                    <span class="badge {{ $ticket->payment_status === 'Paid' ? 'bg-success' : ($ticket->payment_status === 'Partial' ? 'bg-warning text-dark' : 'bg-danger') }} px-3 py-2 rounded-pill">
                        {{ strtoupper($ticket->payment_status ?? 'Pending') }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label">Basic Fare</label>
                            <input type="number" step="0.01" name="base_fare" id="base_fare" class="form-control"
                                value="{{ old('base_fare', $ticket->base_fare) }}" oninput="calculateTotals()">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Taxes</label>
                            <input type="number" step="0.01" name="taxes" id="taxes" class="form-control"
                                value="{{ old('taxes', $ticket->taxes) }}" oninput="calculateTotals()">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Airline Charges</label>
                            <input type="number" step="0.01" name="airline_charges" id="airline_charges" class="form-control"
                                value="{{ old('airline_charges', $ticket->airline_charges) }}" oninput="calculateTotals()">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Service Charges</label>
                            <input type="number" step="0.01" name="service_charges" id="service_charges" class="form-control"
                                value="{{ old('service_charges', $ticket->service_charges) }}" oninput="calculateTotals()">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Other Charges</label>
                            <input type="number" step="0.01" name="other_charges" id="other_charges" class="form-control"
                                value="{{ old('other_charges', $ticket->other_charges) }}" oninput="calculateTotals()">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Discount</label>
                            <input type="number" step="0.01" name="discount" id="discount" class="form-control"
                                value="{{ old('discount', $ticket->discount) }}" oninput="calculateTotals()">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Supplier Total (Net)</label>
                            <input type="number" step="0.01" id="supplier_total" class="form-control bg-light"
                                value="{{ number_format((float)$ticket->base_fare + (float)$ticket->taxes + (float)$ticket->airline_charges, 2, '.', '') }}" readonly>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-primary">Total Ticket Amount *</label>
                            <input type="number" step="0.01" name="total_fare" id="total_fare" class="form-control fw-bold"
                                value="{{ old('total_fare', $ticket->total_fare) }}" oninput="calculateTotals()" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-success">Already Paid (Recorded)</label>
                            <input type="text" id="existing_paid_display" class="form-control bg-light text-success fw-bold"
                                value="{{ number_format($existingPaid, 2, '.', '') }}" readonly>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-danger">Pending Balance</label>
                            <input type="text" id="pending_balance_display" class="form-control bg-light text-danger fw-bold"
                                value="{{ number_format(max(0, (float)$ticket->total_fare - $existingPaid), 2, '.', '') }}" readonly>
                        </div>
                    </div>

                    @if((float)$ticket->total_fare > $existingPaid || true)
                    <hr class="my-4">
                    <h6 class="fw-bold mb-3 text-secondary">
                        <i class="bi bi-cash-coin text-success me-1"></i> Record Additional Partial Payment Now (Optional)
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small">New Payment Amount</label>
                            <input type="number" step="0.01" min="0" name="add_payment_amount" id="add_payment_amount" class="form-control" value="0" oninput="calculateTotals()">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Payment Date</label>
                            <input type="date" name="add_payment_date" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Method</label>
                            <select name="add_payment_method" class="form-select">
                                <option value="Cash">Cash</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Credit Card">Credit Card</option>
                                <option value="Cheque">Cheque</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Reference / Notes</label>
                            <input type="text" name="add_payment_reference" class="form-control" placeholder="Receipt / Txn #">
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4 mb-5">
        <a href="{{ route('airline-tickets.show', $ticket->id) }}" class="btn btn-light border px-4">Cancel</a>
        <button type="submit" class="btn btn-primary px-4 fw-semibold">
            <i class="bi bi-save me-2"></i>Save All Ticket Changes
        </button>
    </div>
</form>

<!-- Dynamic Templates -->
<template id="segmentTemplate">
    <div class="segment-row mb-3 p-3 border rounded bg-light position-relative">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-2" title="Remove Segment" onclick="this.closest('.segment-row').remove()"></button>
        <div class="row g-2 align-items-end mt-1">
            <div class="col-md-2">
                <label class="form-label small">Airline *</label>
                <select name="segments[INDEX][airline_id]" class="form-select form-select-sm" required>
                    <option value="">Select...</option>
                    @foreach($airlines as $a)
                        <option value="{{ $a->id }}">{{ $a->name }} ({{ $a->code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Flight # *</label>
                <input type="text" name="segments[INDEX][flight_number]" class="form-control form-control-sm text-uppercase" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">From *</label>
                <select name="segments[INDEX][departure_airport_id]" class="form-select form-select-sm" required>
                    <option value="">Select...</option>
                    @foreach($airports as $ap)
                        <option value="{{ $ap->id }}">{{ $ap->iata_code }} - {{ $ap->city }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">To *</label>
                <select name="segments[INDEX][arrival_airport_id]" class="form-select form-select-sm" required>
                    <option value="">Select...</option>
                    @foreach($airports as $ap)
                        <option value="{{ $ap->id }}">{{ $ap->iata_code }} - {{ $ap->city }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Dep Date &amp; Time *</label>
                <input type="date" name="segments[INDEX][departure_date]" class="form-control form-control-sm mb-1" required>
                <input type="time" name="segments[INDEX][departure_time]" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Arr Date &amp; Time *</label>
                <input type="date" name="segments[INDEX][arrival_date]" class="form-control form-control-sm mb-1" required>
                <input type="time" name="segments[INDEX][arrival_time]" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Cabin Class</label>
                <input type="text" name="segments[INDEX][cabin_class]" class="form-control form-control-sm" value="Economy">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Baggage</label>
                <input type="text" name="segments[INDEX][baggage_allowance]" class="form-control form-control-sm" placeholder="30 KG">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Terminal</label>
                <input type="text" name="segments[INDEX][terminal]" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Seat</label>
                <input type="text" name="segments[INDEX][seat]" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Meal</label>
                <input type="text" name="segments[INDEX][meal]" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Status</label>
                <input type="text" name="segments[INDEX][flight_status]" class="form-control form-control-sm" value="confirmed">
            </div>
        </div>
    </div>
</template>

<template id="passengerTemplate">
    <div class="passenger-row mb-3 p-3 border rounded bg-light position-relative">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-2" title="Remove Passenger" onclick="this.closest('.passenger-row').remove()"></button>
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small">Passenger Name *</label>
                <input type="text" name="passengers[INDEX][passenger_name]" class="form-control form-control-sm text-uppercase" placeholder="SURNAME / GIVEN NAME" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Type *</label>
                <select name="passengers[INDEX][passenger_type]" class="form-select form-select-sm" required>
                    <option value="Adult">Adult</option>
                    <option value="Child">Child</option>
                    <option value="Infant">Infant</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Ticket Number</label>
                <input type="text" name="passengers[INDEX][ticket_number]" class="form-control form-control-sm text-uppercase">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Passport Number</label>
                <input type="text" name="passengers[INDEX][passport_number]" class="form-control form-control-sm text-uppercase">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Gender</label>
                <select name="passengers[INDEX][gender]" class="form-select form-select-sm">
                    <option value="">Select...</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Passport Expiry</label>
                <input type="date" name="passengers[INDEX][passport_expiry]" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Nationality</label>
                <input type="text" name="passengers[INDEX][nationality]" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Seat</label>
                <input type="text" name="passengers[INDEX][seat]" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Baggage</label>
                <input type="text" name="passengers[INDEX][baggage]" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Special Request</label>
                <input type="text" name="passengers[INDEX][special_request]" class="form-control form-control-sm">
            </div>
        </div>
    </div>
</template>

<script>
    let segmentIndex = {{ $ticket->segments->count() }};
    let passengerIndex = {{ $ticket->passengers->count() }};
    const existingPaid = {{ $existingPaid }};

    function toggleClientFields() {
        const type = document.getElementById('clientType').value;
        const retailDiv = document.getElementById('retailCustomerDiv');
        const b2bDiv = document.getElementById('b2bAgentDiv');
        const customerId = document.getElementById('customer_id');
        const agentId = document.getElementById('b2b_agent_id');

        if (type === 'retail') {
            retailDiv.classList.remove('d-none');
            b2bDiv.classList.add('d-none');
            agentId.value = '';
        } else {
            retailDiv.classList.add('d-none');
            b2bDiv.classList.remove('d-none');
            customerId.value = '';
        }
    }

    function addSegment() {
        document.getElementById('noSegmentsMsg')?.remove();
        const template = document.getElementById('segmentTemplate').innerHTML;
        const html = template.replace(/INDEX/g, segmentIndex++);
        document.getElementById('segmentsContainer').insertAdjacentHTML('beforeend', html);
    }

    function addPassenger() {
        document.getElementById('noPassengersMsg')?.remove();
        const template = document.getElementById('passengerTemplate').innerHTML;
        const html = template.replace(/INDEX/g, passengerIndex++);
        document.getElementById('passengersContainer').insertAdjacentHTML('beforeend', html);
    }

    function calculateTotals() {
        const basic = parseFloat(document.getElementById('base_fare').value) || 0;
        const tax = parseFloat(document.getElementById('taxes').value) || 0;
        const airline = parseFloat(document.getElementById('airline_charges').value) || 0;
        const total = parseFloat(document.getElementById('total_fare').value) || 0;
        const addPay = parseFloat(document.getElementById('add_payment_amount')?.value) || 0;

        document.getElementById('supplier_total').value = (basic + tax + airline).toFixed(2);
        const newPending = Math.max(0, total - (existingPaid + addPay));
        document.getElementById('pending_balance_display').value = newPending.toFixed(2);
    }
</script>
@endsection
