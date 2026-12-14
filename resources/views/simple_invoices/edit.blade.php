@extends('layouts.app')

@section('title', 'Edit Invoice ' . $invoice->voucher_no)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Edit Invoice: {{ $invoice->voucher_no }}</h3>
        <p class="text-muted small mb-0">Update invoice details, receipt amount, and payment method.</p>
    </div>
    <a href="{{ route('simple-invoices.show', $invoice->id) }}" class="btn btn-light border rounded-pill px-4">Back</a>
</div>

@if($errors->any())
    <div class="alert alert-danger rounded-3 mb-4">
        <ul class="mb-0 ps-3 small">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('simple-invoices.update', $invoice->id) }}">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Voucher No *</label>
                    <input type="text" name="voucher_no" class="form-control text-uppercase" value="{{ old('voucher_no', $invoice->voucher_no) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Date *</label>
                    <input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date', $invoice->invoice_date->format('Y-m-d')) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Account / Name *</label>
                    <input type="text" name="account_name" class="form-control text-uppercase" value="{{ old('account_name', $invoice->account_name) }}" required>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold small">Description</label>
                    <textarea name="description" rows="2" class="form-control">{{ old('description', $invoice->description) }}</textarea>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Total Amount *</label>
                    <input type="number" step="0.01" min="0" name="total_amount" id="total_amount" class="form-control fw-bold" value="{{ old('total_amount', $invoice->total_amount) }}" oninput="calcRemaining()" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small text-success">Receipt (Amount Paid) *</label>
                    <input type="number" step="0.01" min="0" name="receipt_amount" id="receipt_amount" class="form-control fw-bold text-success" value="{{ old('receipt_amount', $invoice->receipt_amount) }}" oninput="calcRemaining()" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small text-danger">Remaining Payment</label>
                    <input type="text" id="remaining_amount_display" class="form-control bg-light fw-bold text-danger" value="{{ number_format((float)$invoice->remaining_amount, 2, '.', '') }}" readonly>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Payment Method *</label>
                    <select name="payment_method" class="form-select" required>
                        @foreach(['Cash', 'Bank Transfer', 'Online Payment', 'Cheque'] as $pm)
                            <option value="{{ $pm }}" {{ old('payment_method', $invoice->payment_method) == $pm ? 'selected' : '' }}>{{ $pm }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Cheque / Reference # (Optional)</label>
                    <input type="text" name="reference_number" class="form-control" value="{{ old('reference_number', $invoice->reference_number) }}">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ route('simple-invoices.show', $invoice->id) }}" class="btn btn-light border px-4">Cancel</a>
                <button type="submit" class="btn btn-primary px-4 fw-semibold">
                    <i class="bi bi-save me-1"></i> Update Invoice
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function calcRemaining() {
    const total = parseFloat(document.getElementById('total_amount').value) || 0;
    const receipt = parseFloat(document.getElementById('receipt_amount').value) || 0;
    document.getElementById('remaining_amount_display').value = Math.max(0, total - receipt).toFixed(2);
}
</script>
@endsection
