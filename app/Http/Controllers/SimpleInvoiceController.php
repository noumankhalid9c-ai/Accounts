<?php

namespace App\Http\Controllers;

use App\Models\SimpleInvoice;
use Illuminate\Http\Request;

class SimpleInvoiceController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $query = SimpleInvoice::query()->latest();

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('voucher_no', 'like', "%{$s}%")
                  ->orWhere('account_name', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%")
                  ->orWhere('reference_number', 'like', "%{$s}%");
            });
        }

        $invoices = $query->paginate(20)->withQueryString();
        return view('simple_invoices.index', compact('invoices'));
    }

    public function create()
    {
        $nextId = (SimpleInvoice::max('id') ?? 0) + 1;
        $defaultVoucherNo = 'CV-' . $nextId;
        return view('simple_invoices.create', compact('defaultVoucherNo'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'voucher_no' => 'required|string|max:50|unique:simple_invoices,voucher_no',
            'invoice_date' => 'required|date',
            'account_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'total_amount' => 'required|numeric|min:0',
            'receipt_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|string|max:100',
            'reference_number' => 'nullable|string|max:150',
        ]);

        $total = (float) $validated['total_amount'];
        $receipt = min($total, (float) $validated['receipt_amount']);
        $remaining = max(0, $total - $receipt);

        $invoice = SimpleInvoice::create([
            'voucher_no' => strtoupper(trim($validated['voucher_no'])),
            'invoice_date' => $validated['invoice_date'],
            'account_name' => strtoupper(trim($validated['account_name'])),
            'description' => $validated['description'] ?? null,
            'total_amount' => $total,
            'receipt_amount' => $receipt,
            'remaining_amount' => $remaining,
            'payment_method' => $validated['payment_method'],
            'reference_number' => $validated['reference_number'] ?? null,
            'status' => $remaining <= 0 && $total > 0 ? 'Paid' : ($receipt > 0 ? 'Partial' : 'Active'),
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('simple-invoices.show', $invoice->id)
            ->with('success', 'Invoice created successfully.');
    }

    public function show(SimpleInvoice $simpleInvoice)
    {
        return view('simple_invoices.print', ['invoice' => $simpleInvoice]);
    }

    public function edit(SimpleInvoice $simpleInvoice)
    {
        return view('simple_invoices.edit', ['invoice' => $simpleInvoice]);
    }

    public function update(Request $request, SimpleInvoice $simpleInvoice)
    {
        $validated = $request->validate([
            'voucher_no' => 'required|string|max:50|unique:simple_invoices,voucher_no,' . $simpleInvoice->id,
            'invoice_date' => 'required|date',
            'account_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'total_amount' => 'required|numeric|min:0',
            'receipt_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|string|max:100',
            'reference_number' => 'nullable|string|max:150',
        ]);

        $total = (float) $validated['total_amount'];
        $receipt = min($total, (float) $validated['receipt_amount']);
        $remaining = max(0, $total - $receipt);

        $simpleInvoice->update([
            'voucher_no' => strtoupper(trim($validated['voucher_no'])),
            'invoice_date' => $validated['invoice_date'],
            'account_name' => strtoupper(trim($validated['account_name'])),
            'description' => $validated['description'] ?? null,
            'total_amount' => $total,
            'receipt_amount' => $receipt,
            'remaining_amount' => $remaining,
            'payment_method' => $validated['payment_method'],
            'reference_number' => $validated['reference_number'] ?? null,
            'status' => $remaining <= 0 && $total > 0 ? 'Paid' : ($receipt > 0 ? 'Partial' : 'Active'),
        ]);

        return redirect()->route('simple-invoices.show', $simpleInvoice->id)
            ->with('success', 'Invoice updated successfully.');
    }

    public function addPayment(Request $request, SimpleInvoice $simpleInvoice)
    {
        $remaining = (float) $simpleInvoice->remaining_amount;
        if ($remaining <= 0) {
            return back()->with('error', 'This invoice is already paid in full.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:' . $remaining],
            'payment_method' => 'required|string|max:100',
            'reference_number' => 'nullable|string|max:150',
        ]);

        $newReceipt = (float) $simpleInvoice->receipt_amount + (float) $validated['amount'];
        $newRemaining = max(0, (float) $simpleInvoice->total_amount - $newReceipt);

        $simpleInvoice->update([
            'receipt_amount' => $newReceipt,
            'remaining_amount' => $newRemaining,
            'payment_method' => $validated['payment_method'],
            'reference_number' => $validated['reference_number'] ?: $simpleInvoice->reference_number,
            'status' => $newRemaining <= 0 ? 'Paid' : 'Partial',
        ]);

        return back()->with('success', 'Partial payment recorded. Remaining payment: Rs ' . number_format($newRemaining, 2));
    }

    public function destroy(SimpleInvoice $simpleInvoice)
    {
        $simpleInvoice->delete();
        return redirect()->route('simple-invoices.index')->with('success', 'Invoice deleted successfully.');
    }
}
