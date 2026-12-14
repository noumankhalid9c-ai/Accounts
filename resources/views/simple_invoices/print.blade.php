@extends('layouts.app')

@section('title', 'Invoice ' . $invoice->voucher_no)

@section('content')
<style>
    .voucher-sheet {
        background: #ffffff;
        max-width: 850px;
        margin: 0 auto;
        padding: 32px 36px;
        border-radius: 8px;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.06);
    }
    .voucher-header {
        border-bottom: 2px solid #2b4c7e;
        padding-bottom: 12px;
        margin-bottom: 14px;
    }
    .voucher-table th, .voucher-table td {
        border: 1px solid #333 !important;
        padding: 8px 10px;
        vertical-align: middle;
    }
    .voucher-table thead th {
        background-color: #f8f9fa !important;
        font-weight: 700;
        font-size: 0.95rem;
    }
    @media print {
        body { background: #ffffff !important; }
        .navbar, .top-navbar, .sidebar, #sidebar, .d-print-none, footer { display: none !important; }
        #content { padding: 0 !important; margin: 0 !important; width: 100% !important; }
        .voucher-sheet { box-shadow: none !important; padding: 10px !important; max-width: 100% !important; }
    }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 d-print-none">
    <div>
        <h4 class="fw-bold mb-0">Invoice: {{ $invoice->voucher_no }}</h4>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('simple-invoices.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back
        </a>
        <a href="{{ route('simple-invoices.edit', $invoice->id) }}" class="btn btn-outline-warning text-dark">
            <i class="bi bi-pencil-square"></i> Edit
        </a>
        @if((float)$invoice->remaining_amount > 0)
        <button type="button" class="btn btn-warning text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#addSimplePayModal">
            <i class="bi bi-cash-coin me-1"></i> Add Partial Payment
        </button>
        @endif
        <button onclick="window.print()" class="btn btn-success fw-semibold">
            <i class="bi bi-printer me-1"></i> Print
        </button>
    </div>
</div>

<div class="voucher-sheet">
    <!-- Header matching company voucher -->
    <div class="voucher-header d-flex justify-content-between align-items-center">
        <div>
            <h4 class="fw-bold mb-0" style="color: #333;">MADINA SHAREEF TRAVEL &amp; TOURS</h4>
            <div class="small text-muted">211-A GTROADBAGBANPURALAHORE</div>
            <div class="small text-muted">Phone: 0339-5120008</div>
        </div>
        <div>
            <img src="{{ asset('MADINA-LOGO-3.png') }}" alt="Madina Shareef Logo" style="height: 62px; object-fit: contain;">
        </div>
    </div>

    <div class="text-center mb-2">
        <h5 class="fw-bold mb-0">{{ $invoice->payment_method }} Payment Received</h5>
        <div class="small text-muted">Date: {{ $invoice->invoice_date->format('d/m/Y') }}</div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2 small fw-semibold">
        <div>Voucher No: {{ $invoice->voucher_no }}</div>
        <div>
            @if($invoice->reference_number)
                Ref / Cheque: {{ $invoice->reference_number }} &nbsp;|&nbsp;
            @endif
            Status: {{ $invoice->status }}
        </div>
    </div>

    <table class="table voucher-table mb-0">
        <thead>
            <tr>
                <th style="width: 22%;">Account</th>
                <th style="width: 42%;">Description</th>
                <th class="text-end" style="width: 18%;">Receipt</th>
                <th class="text-end" style="width: 18%;">Remaining Payment</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="fw-bold">{{ $invoice->account_name }}</td>
                <td style="white-space: pre-line;">{{ $invoice->description ?: '—' }}</td>
                <td class="text-end fw-bold">{{ number_format((float)$invoice->receipt_amount, 0) }}</td>
                <td class="text-end fw-bold">{{ number_format((float)$invoice->remaining_amount, 0) }}</td>
            </tr>
            <tr>
                <td colspan="2" class="text-center fw-bold">Total Amount</td>
                <td class="text-end fw-bold">{{ number_format((float)$invoice->total_amount, 0) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <div class="row mt-5 pt-4">
        <div class="col-6 text-center">
            <div style="border-top: 1px solid #333; width: 70%; margin: 0 auto; padding-top: 6px;" class="small fw-semibold">
                Prepared By / Signature
            </div>
        </div>
        <div class="col-6 text-center">
            <div style="border-top: 1px solid #333; width: 70%; margin: 0 auto; padding-top: 6px;" class="small fw-semibold">
                Approved By
            </div>
        </div>
    </div>
</div>

@if((float)$invoice->remaining_amount > 0)
<div class="modal fade d-print-none" id="addSimplePayModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add Partial Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('simple-invoices.add_payment', $invoice->id) }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Amount (Remaining: {{ number_format((float)$invoice->remaining_amount, 2) }})</label>
                        <input type="number" step="0.01" min="0.01" max="{{ number_format((float)$invoice->remaining_amount, 2, '.', '') }}" name="amount" class="form-control fw-bold" value="{{ number_format((float)$invoice->remaining_amount, 2, '.', '') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Payment Method</label>
                        <select name="payment_method" class="form-select" required>
                            @foreach(['Cash', 'Bank Transfer', 'Online Payment', 'Cheque'] as $pm)
                                <option value="{{ $pm }}" {{ $invoice->payment_method == $pm ? 'selected' : '' }}>{{ $pm }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Cheque / Reference # (Optional)</label>
                        <input type="text" name="reference_number" class="form-control" value="{{ $invoice->reference_number }}">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-semibold">Save Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
