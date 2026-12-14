@extends('layouts.app')

@section('title', 'Invoices')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1"><i class="bi bi-receipt-cutoff text-primary me-2"></i>Invoices</h3>
        <p class="text-muted small mb-0">Simple payment receipts with partial payment tracking and printable voucher format.</p>
    </div>
    <a href="{{ route('simple-invoices.create') }}" class="btn btn-primary rounded-pill px-4 fw-semibold">
        <i class="bi bi-plus-circle me-1"></i> New Invoice
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('simple-invoices.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search voucher #, name, description, or reference..." value="{{ request('search') }}">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-dark rounded-pill px-3"><i class="bi bi-search me-1"></i> Search</button>
                @if(request('search'))
                    <a href="{{ route('simple-invoices.index') }}" class="btn btn-sm btn-light border rounded-pill px-3">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Voucher No</th>
                        <th>Date</th>
                        <th>Account / Name</th>
                        <th>Description</th>
                        <th class="text-end">Total Amount</th>
                        <th class="text-end">Receipt (Paid)</th>
                        <th class="text-end">Remaining</th>
                        <th>Method / Ref</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $inv)
                    <tr>
                        <td class="ps-4 fw-bold text-primary">{{ $inv->voucher_no }}</td>
                        <td class="small text-muted">{{ $inv->invoice_date->format('d M Y') }}</td>
                        <td class="fw-bold">{{ $inv->account_name }}</td>
                        <td class="small text-muted" style="max-width: 240px;">{{ \Illuminate\Support\Str::limit($inv->description, 60) }}</td>
                        <td class="text-end fw-bold">{{ number_format((float)$inv->total_amount, 0) }}</td>
                        <td class="text-end fw-bold text-success">{{ number_format((float)$inv->receipt_amount, 0) }}</td>
                        <td class="text-end fw-bold {{ (float)$inv->remaining_amount > 0 ? 'text-danger' : 'text-success' }}">
                            {{ number_format((float)$inv->remaining_amount, 0) }}
                        </td>
                        <td class="small">
                            <div>{{ $inv->payment_method }}</div>
                            @if($inv->reference_number)
                                <div class="text-muted">Ref: {{ $inv->reference_number }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $inv->status === 'Paid' ? 'bg-success' : ($inv->status === 'Partial' ? 'bg-warning text-dark' : 'bg-primary') }} rounded-pill">
                                {{ $inv->status }}
                            </span>
                        </td>
                        <td class="text-end pe-4">
                            <a href="{{ route('simple-invoices.show', $inv->id) }}" class="btn btn-sm btn-light border text-primary" title="View & Print">
                                <i class="bi bi-printer"></i>
                            </a>
                            <a href="{{ route('simple-invoices.edit', $inv->id) }}" class="btn btn-sm btn-light border text-secondary" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form action="{{ route('simple-invoices.destroy', $inv->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this invoice?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            No invoices created yet. Click <strong>New Invoice</strong> to create one.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($invoices->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">{{ $invoices->links() }}</div>
        @endif
    </div>
</div>
@endsection
