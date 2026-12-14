@extends('layouts.app')

@section('title', 'Ticket Invoices')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0 text-gray-800">Ticket Invoices</h1>
        <p class="text-muted mb-0">Manage all generated invoices for airline tickets.</p>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Invoice #</th>
                        <th>Invoice Date</th>
                        <th>PNR</th>
                        <th>Client / Agent</th>
                        <th>Total Amount</th>
                        <th>Paid</th>
                        <th>Pending Due</th>
                        <th>Payment Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $invoice)
                    @php
                        $tkt = $invoice->ticket;
                        $ps = strtolower((string)($tkt->payment_status ?? 'pending'));
                    @endphp
                    <tr>
                        <td class="ps-4 fw-bold text-primary">{{ $invoice->invoice_number }}</td>
                        <td>{{ \Carbon\Carbon::parse($invoice->invoice_date)->format('d M Y') }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $tkt->pnr ?? 'N/A' }}</span></td>
                        <td>
                            @if($tkt && $tkt->customer_id)
                                <div class="fw-bold">{{ $tkt->customer->name ?? '' }}</div>
                                <div class="small text-muted">Direct Client</div>
                            @elseif($tkt && $tkt->b2b_agent_id)
                                <div class="fw-bold">{{ $tkt->b2bAgent->company_name ?: ($tkt->b2bAgent->name ?? '') }}</div>
                                <div class="small text-muted">B2B Agent</div>
                            @else
                                <span class="text-muted">Walk-in / Direct</span>
                            @endif
                        </td>
                        <td class="fw-bold">Rs {{ number_format((float)($tkt->total_fare ?? 0), 2) }}</td>
                        <td class="fw-bold text-success">Rs {{ number_format((float)($tkt->amount_paid ?? 0), 2) }}</td>
                        <td class="fw-bold {{ (float)($tkt->amount_pending ?? 0) > 0 ? 'text-danger' : 'text-success' }}">
                            Rs {{ number_format((float)($tkt->amount_pending ?? 0), 2) }}
                        </td>
                        <td>
                            @if($ps === 'paid')
                                <span class="badge bg-success rounded-pill">Paid</span>
                            @elseif($ps === 'partial')
                                <span class="badge bg-warning text-dark rounded-pill">Partial</span>
                            @else
                                <span class="badge bg-danger rounded-pill">Pending</span>
                            @endif
                        </td>
                        <td class="text-end pe-4">
                            @if($tkt)
                            <a href="{{ route('airline-tickets.invoice', $tkt->id) }}" class="btn btn-sm btn-light border text-primary" title="View & Pay Invoice">
                                <i class="bi bi-file-earmark-text"></i>
                            </a>
                            <a href="{{ route('airline-tickets.invoice.pdf', $tkt->id) }}" class="btn btn-sm btn-light border text-danger" title="Download PDF">
                                <i class="bi bi-file-earmark-pdf"></i>
                            </a>
                            <a href="{{ route('airline-tickets.show', $tkt->id) }}" class="btn btn-sm btn-light border" title="Go to Ticket">
                                <i class="bi bi-box-arrow-up-right"></i>
                            </a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">No invoices generated yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
