@extends('layouts.app')

@section('title', 'Ticket Details: ' . $ticket->pnr)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-0 text-gray-800">Airline Ticket: {{ $ticket->pnr }}</h1>
        <p class="text-muted mb-0">Master Ticket #: <strong>{{ $ticket->ticket_number ?? 'N/A' }}</strong> &bull; View complete ticket details, itinerary, and partial payments.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('airline-tickets.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back
        </a>
        @if(Auth::user()->canDo('airline_tickets.edit'))
        <a href="{{ route('airline-tickets.edit', $ticket->id) }}" class="btn btn-warning text-dark fw-semibold">
            <i class="bi bi-pencil-square"></i> Edit Whole Ticket
        </a>
        @endif
        <a href="{{ route('airline-tickets.print', $ticket->id) }}" target="_blank" class="btn btn-outline-primary">
            <i class="bi bi-printer"></i> Print Ticket
        </a>
        <a href="{{ route('airline-tickets.invoice', $ticket->id) }}" class="btn btn-primary">
            <i class="bi bi-receipt"></i> Invoice &amp; Payments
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

<div class="row g-4">
    <div class="col-12 col-xl-8">
        <!-- Ticket Information -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold">Ticket Details</h5>
                @php $pStatus = strtolower((string) $ticket->payment_status); @endphp
                <span class="badge {{ $pStatus === 'paid' ? 'bg-success' : ($pStatus === 'partial' ? 'bg-warning text-dark' : 'bg-danger') }} px-3 py-1 rounded-pill">
                    Payment: {{ strtoupper($ticket->payment_status ?? 'Pending') }}
                </span>
            </div>
            <div class="card-body">
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Ticket ID / Master #</div>
                    <div class="col-sm-8 fw-bold">#{{ $ticket->id }} &bull; {{ $ticket->ticket_number ?? 'N/A' }}</div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">PNR / Booking Ref</div>
                    <div class="col-sm-8 fw-bold">{{ $ticket->pnr }} {{ $ticket->booking_reference ? '(' . $ticket->booking_reference . ')' : '' }}</div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Status</div>
                    <div class="col-sm-8">
                        @if(in_array($ticket->ticket_status, ['Confirmed', 'Issued', 'confirmed', 'issued'], true))
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 rounded-pill">{{ ucfirst($ticket->ticket_status) }}</span>
                        @elseif(in_array($ticket->ticket_status, ['Cancelled', 'Void', 'cancelled', 'void'], true))
                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1 rounded-pill">{{ ucfirst($ticket->ticket_status) }}</span>
                        @else
                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1 rounded-pill">{{ ucfirst($ticket->ticket_status) }}</span>
                        @endif
                    </div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Issue Date</div>
                    <div class="col-sm-8">{{ $ticket->ticket_date ? \Carbon\Carbon::parse($ticket->ticket_date)->format('d M Y') : 'N/A' }}</div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Trip / Route Type</div>
                    <div class="col-sm-8">{{ ucwords(str_replace('_', ' ', (string) ($ticket->ticket_type ?: 'one_way'))) }} &bull; {{ ucfirst((string) ($ticket->route_type ?: 'international')) }}</div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Client / B2B Agent</div>
                    <div class="col-sm-8">
                        @if($ticket->customer_id && $ticket->customer)
                            <span class="fw-semibold">{{ $ticket->customer->name }}</span>
                            <span class="badge bg-info bg-opacity-10 text-info ms-2">Retail</span>
                        @elseif($ticket->b2b_agent_id && $ticket->b2bAgent)
                            <a href="{{ route('b2b-agents.show', $ticket->b2b_agent_id) }}" class="fw-semibold text-decoration-none">{{ $ticket->b2bAgent->company_name ?: $ticket->b2bAgent->name }}</a>
                            <span class="badge bg-primary bg-opacity-10 text-primary ms-2">B2B</span>
                        @else
                            <span class="text-muted">Walk-in / Direct Passenger</span>
                        @endif
                    </div>
                </div>
                @if($ticket->notes)
                <div class="row mt-2 pt-2 border-top">
                    <div class="col-sm-4 text-muted">Notes</div>
                    <div class="col-sm-8 text-secondary">{{ $ticket->notes }}</div>
                </div>
                @endif
            </div>
        </div>

        <!-- Passengers -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold">Passengers ({{ $ticket->passengers->count() }})</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Type</th>
                                <th>Passport</th>
                                <th>Ticket Number</th>
                                <th>Seat / Bag</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ticket->passengers as $pax)
                            <tr>
                                <td class="fw-bold">{{ $pax->passenger_name }}</td>
                                <td>{{ ucfirst($pax->passenger_type) }}</td>
                                <td>{{ $pax->passport_number ?? 'N/A' }}</td>
                                <td>{{ $pax->ticket_number ?? 'TBA' }}</td>
                                <td class="small text-muted">{{ $pax->seat ?: '-' }} {{ $pax->baggage ? '• ' . $pax->baggage : '' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">No passengers recorded.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Flight Segments -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold">Flight Itinerary ({{ $ticket->segments->count() }} Segment{{ $ticket->segments->count() === 1 ? '' : 's' }})</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Airline</th>
                                <th>Flight</th>
                                <th>Departure</th>
                                <th>Arrival</th>
                                <th>Class / Bag</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ticket->segments as $seg)
                            <tr>
                                <td>
                                    @if($seg->airline)
                                        <div class="fw-bold">{{ $seg->airline->name }}</div>
                                        <div class="small text-muted">{{ $seg->airline->code }}</div>
                                    @endif
                                </td>
                                <td class="fw-bold">{{ $seg->flight_number }}</td>
                                <td>
                                    <div class="fw-bold">{{ $seg->departureAirport->iata_code ?? '' }} {{ $seg->departureAirport ? '- ' . $seg->departureAirport->city : '' }}</div>
                                    <div class="small text-muted">{{ $seg->departure_date ? \Carbon\Carbon::parse($seg->departure_date)->format('d M Y') : '' }} {{ $seg->departure_time ? 'at ' . \Carbon\Carbon::parse($seg->departure_time)->format('H:i') : '' }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold">{{ $seg->arrivalAirport->iata_code ?? '' }} {{ $seg->arrivalAirport ? '- ' . $seg->arrivalAirport->city : '' }}</div>
                                    <div class="small text-muted">{{ $seg->arrival_date ? \Carbon\Carbon::parse($seg->arrival_date)->format('d M Y') : '' }} {{ $seg->arrival_time ? 'at ' . \Carbon\Carbon::parse($seg->arrival_time)->format('H:i') : '' }}</div>
                                </td>
                                <td class="small text-muted">
                                    {{ $seg->cabin_class ?: 'Economy' }}
                                    @if($seg->baggage_allowance)
                                        <br>{{ $seg->baggage_allowance }}
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">No flight segments recorded.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Financials Sidebar -->
    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold">Financial Summary</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Basic Fare</span>
                    <span>Rs {{ number_format((float)$ticket->base_fare, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Taxes</span>
                    <span>Rs {{ number_format((float)$ticket->taxes, 2) }}</span>
                </div>
                @if((float)$ticket->airline_charges > 0)
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Airline Charges</span>
                    <span>Rs {{ number_format((float)$ticket->airline_charges, 2) }}</span>
                </div>
                @endif
                @if((float)$ticket->service_charges > 0)
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Service Charges</span>
                    <span>Rs {{ number_format((float)$ticket->service_charges, 2) }}</span>
                </div>
                @endif
                @if((float)$ticket->other_charges > 0)
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Other Charges</span>
                    <span>Rs {{ number_format((float)$ticket->other_charges, 2) }}</span>
                </div>
                @endif
                @if((float)$ticket->discount > 0)
                <div class="d-flex justify-content-between mb-2 text-success">
                    <span>Discount</span>
                    <span>- Rs {{ number_format((float)$ticket->discount, 2) }}</span>
                </div>
                @endif
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Net Cost (Supplier)</span>
                    <span class="fw-bold">Rs {{ number_format($ticket->supplier_total, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Total Ticket Price</span>
                    <span class="fw-bold text-primary">Rs {{ number_format((float)$ticket->total_fare, 2) }}</span>
                </div>

                @if(Auth::user()->canDo('airline_tickets.financial'))
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Estimated Profit</span>
                    <span class="fw-bold text-success">Rs {{ number_format($ticket->estimated_profit, 2) }}</span>
                </div>
                @endif

                <hr>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Amount Paid</span>
                    <span class="fw-bold text-success">Rs {{ number_format((float)$ticket->amount_paid, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Pending Balance</span>
                    <span class="fw-bold {{ (float)$ticket->amount_pending > 0 ? 'text-danger' : 'text-success' }}">
                        Rs {{ number_format((float)$ticket->amount_pending, 2) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Payments / Installments -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold">Payments ({{ $ticket->payments->count() }})</h5>
                @if((float)$ticket->amount_pending > 0 && Auth::user()->canDo('airline_tickets.payments'))
                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#addPaymentModal">
                    <i class="bi bi-plus-circle me-1"></i> Add Partial Payment
                </button>
                @endif
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <tbody>
                            @forelse($ticket->payments as $payment)
                            <tr>
                                <td>
                                    <div class="small fw-bold">{{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }}</div>
                                    <div class="small text-muted">
                                        {{ ucwords(str_replace('_', ' ', (string) $payment->payment_method)) }}
                                        {{ $payment->reference_number ? '• ' . $payment->reference_number : '' }}
                                    </div>
                                </td>
                                <td class="text-end fw-bold text-success">
                                    Rs {{ number_format((float)$payment->amount, 2) }}
                                </td>
                                @if(Auth::user()->canDo('airline_tickets.payments'))
                                <td class="text-end" style="width: 40px;">
                                    <form action="{{ route('airline-tickets.payments.destroy', [$ticket->id, $payment->id]) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Remove Payment" onclick="return confirm('Delete this payment record?');">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                                @endif
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted small py-3">No payments recorded yet.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Partial / Full Payment Modal -->
<div class="modal fade" id="addPaymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Record Partial / Full Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('airline-tickets.payments.store', $ticket->id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-light border small mb-3">
                        <div class="d-flex justify-content-between"><span>Total Ticket Amount:</span><strong>Rs {{ number_format((float)$ticket->total_fare, 2) }}</strong></div>
                        <div class="d-flex justify-content-between"><span>Already Paid:</span><strong class="text-success">Rs {{ number_format((float)$ticket->amount_paid, 2) }}</strong></div>
                        <div class="d-flex justify-content-between border-top mt-1 pt-1"><span>Current Pending Balance:</span><strong class="text-danger">Rs {{ number_format((float)$ticket->amount_pending, 2) }}</strong></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Date</label>
                        <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount Received (Max: Rs {{ number_format((float)$ticket->amount_pending, 2) }})</label>
                        <input type="number" step="0.01" min="0.01" name="amount" id="modalPayAmount" class="form-control"
                            value="{{ number_format((float)$ticket->amount_pending, 2, '.', '') }}"
                            max="{{ number_format((float)$ticket->amount_pending, 2, '.', '') }}"
                            oninput="updateShowPayPreview()" required>
                        <div class="form-text">
                            Remaining Pending After This Payment:
                            <strong class="text-danger" id="modalRemainingPreview">Rs 0.00</strong>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Method</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="Cash">Cash</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Credit Card">Credit Card</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reference (Optional)</label>
                        <input type="text" name="reference_number" class="form-control" placeholder="Receipt / Transaction ID">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Notes (Optional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g. 1st Installment / Advance">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Record Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function updateShowPayPreview() {
    const pending = {{ (float) $ticket->amount_pending }};
    const pay = parseFloat(document.getElementById('modalPayAmount')?.value) || 0;
    const rem = Math.max(0, pending - pay);
    const el = document.getElementById('modalRemainingPreview');
    if (el) el.textContent = 'Rs ' + rem.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}
</script>
@endsection
