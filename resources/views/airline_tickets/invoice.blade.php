@extends('layouts.app')

@section('title', 'Ticket Invoice: ' . $ticket->pnr)

@section('content')
<style>
    .invoice-card {
        border: none;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    }
    .invoice-header {
        border-bottom: 2px solid #2b2c68;
        padding-bottom: 1.5rem;
        margin-bottom: 2rem;
    }
    @media print {
        body { background-color: white; }
        .navbar, .top-navbar, .sidebar, #sidebar, .btn, footer, .d-print-none { display: none !important; }
        #content { padding: 0 !important; margin: 0 !important; width: 100% !important; }
        .invoice-card { box-shadow: none; border: none; }
    }
</style>

@php
    $invoiceNo = $ticket->invoice->invoice_number ?? ('INV-TKT-' . str_pad($ticket->id, 5, '0', STR_PAD_LEFT));
    $pStatus = strtolower((string) $ticket->payment_status);
    $totalFare = (float) $ticket->total_fare;
    $amountPaid = (float) $ticket->amount_paid;
    $amountPending = (float) $ticket->amount_pending;
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 d-print-none">
    <div>
        <h1 class="h3 mb-0 text-gray-800">Invoice: {{ $invoiceNo }}</h1>
        <p class="text-muted small mb-0">
            Total: <strong>Rs {{ number_format($totalFare, 2) }}</strong> &bull;
            Paid: <strong class="text-success">Rs {{ number_format($amountPaid, 2) }}</strong> &bull;
            Pending: <strong class="{{ $amountPending > 0 ? 'text-danger' : 'text-success' }}">Rs {{ number_format($amountPending, 2) }}</strong>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('airline-tickets.show', $ticket->id) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Ticket
        </a>
        @if(Auth::user()->canDo('airline_tickets.edit'))
        <a href="{{ route('airline-tickets.edit', $ticket->id) }}" class="btn btn-outline-warning text-dark">
            <i class="bi bi-pencil-square"></i> Edit Ticket
        </a>
        @endif
        @if($amountPending > 0 && Auth::user()->canDo('airline_tickets.payments'))
        <button type="button" class="btn btn-warning text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#invoicePartialPaymentModal">
            <i class="bi bi-cash-coin me-1"></i> Add Partial Payment
        </button>
        @endif
        <a href="{{ route('airline-tickets.invoice.pdf', $ticket->id) }}" class="btn btn-primary">
            <i class="bi bi-file-earmark-pdf"></i> Download PDF
        </a>
        <button onclick="window.print()" class="btn btn-success">
            <i class="bi bi-printer"></i> Print
        </button>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger rounded-3 shadow-sm mb-4 d-print-none">
        <ul class="mb-0 ps-3 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card invoice-card mb-4">
    <div class="card-body p-4 p-md-5">
        <!-- Header -->
        <div class="row invoice-header align-items-center">
            <div class="col-sm-6">
                <div class="d-flex align-items-center">
                    <img src="{{ asset('MADINA-LOGO-3.png') }}" alt="Company Logo" class="me-3" style="max-height: 80px; object-fit: contain;">
                    <div>
                        <h2 class="fw-bold mb-1" style="color: #2b2c68;">Madina Shareef Travels &amp; Tours</h2>
                        <div class="text-muted">
                            211A- GT Road Opposite Brains Baghbanpura, Lahore<br>
                            Phone: +92 300 1234567<br>
                            Email: info@madinashareeftravels.pk
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 text-sm-end mt-4 mt-sm-0">
                <h3 class="fw-bold" style="color: #484baf;">INVOICE / E-TICKET</h3>
                <div class="text-muted mt-2">
                    <strong>Invoice #:</strong> {{ $invoiceNo }}<br>
                    <strong>Date:</strong> {{ $ticket->ticket_date ? \Carbon\Carbon::parse($ticket->ticket_date)->format('d M Y') : now()->format('d M Y') }}<br>
                    <strong>Master Ticket #:</strong> {{ $ticket->ticket_number ?? 'N/A' }}<br>
                    <strong>PNR:</strong> <span class="badge bg-light text-dark border fs-6">{{ $ticket->pnr }}</span>
                </div>
            </div>
        </div>

        <!-- Billing & Payment Status Info -->
        <div class="row mb-4">
            <div class="col-sm-6">
                <h6 class="text-uppercase text-muted fw-bold mb-2">Billed To:</h6>
                @if($ticket->customer_id && $ticket->customer)
                    <h5 class="fw-bold mb-1">{{ $ticket->customer->name }}</h5>
                    <div class="text-muted">
                        Phone: {{ $ticket->customer->phone ?? 'N/A' }}<br>
                        Email: {{ $ticket->customer->email ?? 'N/A' }}<br>
                        Address: {{ $ticket->customer->address ?? 'N/A' }}
                    </div>
                @elseif($ticket->b2b_agent_id && $ticket->b2bAgent)
                    <h5 class="fw-bold mb-1">{{ $ticket->b2bAgent->company_name ?: $ticket->b2bAgent->name }}</h5>
                    <div class="text-muted">
                        Agent: {{ $ticket->b2bAgent->contact_person ?: $ticket->b2bAgent->name }}<br>
                        Phone: {{ $ticket->b2bAgent->contact ?? 'N/A' }}<br>
                        Email: {{ $ticket->b2bAgent->email ?? 'N/A' }}
                    </div>
                @else
                    <h5 class="fw-bold mb-1">{{ $ticket->passengers->first()->passenger_name ?? 'Walk-in Client' }}</h5>
                    <div class="text-muted">Direct / Walk-in Ticket Customer</div>
                @endif
            </div>
            <div class="col-sm-6 text-sm-end mt-3 mt-sm-0">
                <h6 class="text-uppercase text-muted fw-bold mb-2">Payment Status:</h6>
                @if($pStatus === 'paid' || ($amountPending <= 0 && $totalFare > 0))
                    <h4 class="text-success fw-bold mb-1">PAID IN FULL</h4>
                @elseif($pStatus === 'partial' || ($amountPaid > 0 && $amountPending > 0))
                    <h4 class="text-warning fw-bold mb-1">PARTIAL PAYMENT</h4>
                @else
                    <h4 class="text-danger fw-bold mb-1">UNPAID</h4>
                @endif
                <div class="text-muted mt-2">
                    Total Invoice: <strong>Rs {{ number_format($totalFare, 2) }}</strong><br>
                    Amount Paid: <strong class="text-success">Rs {{ number_format($amountPaid, 2) }}</strong><br>
                    Pending Balance Due: <strong class="{{ $amountPending > 0 ? 'text-danger' : 'text-success' }}">Rs {{ number_format($amountPending, 2) }}</strong>
                </div>
            </div>
        </div>

        <!-- Passengers -->
        <h6 class="text-uppercase text-muted fw-bold mb-3">Passenger Details</h6>
        <div class="table-responsive mb-4">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Passenger Name</th>
                        <th>Type</th>
                        <th>Passport #</th>
                        <th>Ticket Number</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ticket->passengers as $pax)
                    <tr>
                        <td class="fw-bold">{{ $pax->passenger_name }}</td>
                        <td>{{ ucfirst($pax->passenger_type) }}</td>
                        <td>{{ $pax->passport_number ?? '—' }}</td>
                        <td>{{ $pax->ticket_number ?? 'TBA' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted">No passengers listed.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Flight Itinerary -->
        <h6 class="text-uppercase text-muted fw-bold mb-3">Flight Itinerary</h6>
        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Flight</th>
                        <th>Departure</th>
                        <th>Arrival</th>
                        <th>Class / Baggage</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ticket->segments as $seg)
                    <tr>
                        <td>
                            <strong>{{ $seg->airline->name ?? '' }}</strong><br>
                            Flight: {{ $seg->flight_number }}
                        </td>
                        <td>
                            <div class="fw-bold">{{ $seg->departureAirport->iata_code ?? '' }} {{ $seg->departureAirport ? '- ' . $seg->departureAirport->city : '' }}</div>
                            <div class="small">{{ $seg->departure_date ? \Carbon\Carbon::parse($seg->departure_date)->format('d M Y') : '' }} {{ $seg->departure_time ? 'at ' . \Carbon\Carbon::parse($seg->departure_time)->format('H:i') : '' }}</div>
                        </td>
                        <td>
                            <div class="fw-bold">{{ $seg->arrivalAirport->iata_code ?? '' }} {{ $seg->arrivalAirport ? '- ' . $seg->arrivalAirport->city : '' }}</div>
                            <div class="small">{{ $seg->arrival_date ? \Carbon\Carbon::parse($seg->arrival_date)->format('d M Y') : '' }} {{ $seg->arrival_time ? 'at ' . \Carbon\Carbon::parse($seg->arrival_time)->format('H:i') : '' }}</div>
                        </td>
                        <td class="small">
                            {{ $seg->cabin_class ?: 'Economy' }}
                            @if($seg->baggage_allowance)
                                <br>Baggage: {{ $seg->baggage_allowance }}
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted">No flight segments listed.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Partial Payment / Installment Breakdown -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="text-uppercase text-muted fw-bold mb-0">Payment / Installment History</h6>
            @if($amountPending > 0 && Auth::user()->canDo('airline_tickets.payments'))
            <button type="button" class="btn btn-sm btn-outline-success d-print-none" data-bs-toggle="modal" data-bs-target="#invoicePartialPaymentModal">
                <i class="bi bi-plus-circle me-1"></i> Record Partial Payment
            </button>
            @endif
        </div>
        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Payment Date</th>
                        <th>Method</th>
                        <th>Reference</th>
                        <th>Received By</th>
                        <th>Notes</th>
                        <th class="text-end">Amount Paid</th>
                        @if(Auth::user()->canDo('airline_tickets.payments'))
                        <th class="text-center d-print-none" style="width: 60px;">Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($ticket->payments as $idx => $pay)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ \Carbon\Carbon::parse($pay->payment_date)->format('d M Y') }}</td>
                        <td>{{ ucwords(str_replace('_', ' ', (string) $pay->payment_method)) }}</td>
                        <td>{{ $pay->reference_number ?? '—' }}</td>
                        <td>{{ $pay->received_by ?? '—' }}</td>
                        <td class="small text-muted">{{ $pay->notes ?? '—' }}</td>
                        <td class="text-end fw-bold text-success">Rs {{ number_format((float)$pay->amount, 2) }}</td>
                        @if(Auth::user()->canDo('airline_tickets.payments'))
                        <td class="text-center d-print-none">
                            <form action="{{ route('airline-tickets.payments.destroy', [$ticket->id, $pay->id]) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Delete Payment" onclick="return confirm('Remove this payment installment?');">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted small py-3">No payments received yet. Full amount Rs {{ number_format($amountPending, 2) }} is pending.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Financial Totals -->
        <div class="row justify-content-end">
            <div class="col-sm-6">
                <div class="table-responsive">
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td class="text-end"><strong>Ticket Total Amount:</strong></td>
                                <td class="text-end fw-bold" style="width: 170px;">Rs {{ number_format($totalFare, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="text-end"><strong>Total Paid:</strong></td>
                                <td class="text-end fw-bold text-success">Rs {{ number_format($amountPaid, 2) }}</td>
                            </tr>
                            <tr>
                                <td colspan="2"><hr class="my-1"></td>
                            </tr>
                            <tr>
                                <td class="text-end fs-5"><strong>Pending Balance Due:</strong></td>
                                <td class="text-end fs-5 {{ $amountPending > 0 ? 'text-danger' : 'text-success' }}">
                                    <strong>Rs {{ number_format($amountPending, 2) }}</strong>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="row mt-5">
            <div class="col-12 text-center text-muted small border-top pt-4">
                This is a computer generated invoice/e-ticket and does not require a physical signature.<br>
                Thank you for choosing Madina Shareef Travels &amp; Tours!
            </div>
        </div>
    </div>
</div>

<!-- Add Partial Payment Modal directly on Ticket Invoice -->
@if($amountPending > 0 && Auth::user()->canDo('airline_tickets.payments'))
<div class="modal fade d-print-none" id="invoicePartialPaymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-cash-coin text-success me-2"></i>Add Partial / Remaining Payment
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('airline-tickets.payments.store', $ticket->id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="p-3 bg-light rounded border mb-3 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Ticket Total Amount:</span>
                            <strong>Rs {{ number_format($totalFare, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Already Paid:</span>
                            <strong class="text-success">Rs {{ number_format($amountPaid, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between border-top pt-1">
                            <span>Current Pending Balance:</span>
                            <strong class="text-danger">Rs {{ number_format($amountPending, 2) }}</strong>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Amount Being Paid Now *</label>
                        <input type="number" step="0.01" min="0.01" max="{{ number_format($amountPending, 2, '.', '') }}"
                            name="amount" id="invoicePayAmountInput" class="form-control form-control-lg fw-bold"
                            value="{{ number_format($amountPending, 2, '.', '') }}"
                            oninput="updateInvoiceRemainingPreview()" required>
                        <div class="form-text d-flex justify-content-between mt-1">
                            <span>Enter partial amount (e.g. 20000) or full pending balance.</span>
                            <span>New Pending: <strong class="text-danger" id="invoiceRemainingPreview">Rs 0.00</strong></span>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Payment Date *</label>
                            <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Payment Method *</label>
                            <select name="payment_method" class="form-select" required>
                                <option value="Cash">Cash</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Credit Card">Credit Card</option>
                                <option value="Cheque">Cheque</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Reference / Transaction # (Optional)</label>
                        <input type="text" name="reference_number" class="form-control" placeholder="Bank slip / IBFT / Receipt #">
                    </div>

                    <div class="mb-0">
                        <label class="form-label">Notes (Optional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g. Advance installment 1 of 2">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-semibold px-4">
                        <i class="bi bi-check2-circle me-1"></i> Save Payment to Invoice
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function updateInvoiceRemainingPreview() {
    const currentPending = {{ $amountPending }};
    const payingNow = parseFloat(document.getElementById('invoicePayAmountInput')?.value) || 0;
    const newRemaining = Math.max(0, currentPending - payingNow);
    const el = document.getElementById('invoiceRemainingPreview');
    if (el) {
        el.textContent = 'Rs ' + newRemaining.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
}
</script>
@endif
@endsection
