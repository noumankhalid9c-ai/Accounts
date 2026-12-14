<?php

namespace Tests\Feature;

use App\Models\ExpenseCategory;
use App\Models\MonthlyExpense;
use App\Models\SimpleInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SimpleInvoiceAndExpenseStatusTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('email', 'admin@madinashareef.com')->first() ?: User::first();
    }

    public function test_monthly_expense_status_updates_from_pending_to_paid(): void
    {
        $cat = ExpenseCategory::first();

        $expense = MonthlyExpense::create([
            'expense_code' => 'EXP-TEST-999',
            'expense_title' => 'Office Electricity Bill',
            'category_id' => $cat->id,
            'expense_month' => 12,
            'expense_year' => 2026,
            'expense_date' => '2026-12-14',
            'amount' => 15000,
            'paid_amount' => 0,
            'payment_status' => 'Pending',
            'payment_method' => 'Cash',
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->put(route('monthly_expenses.update', $expense->id), [
            'expense_title' => 'Office Electricity Bill',
            'category_id' => $cat->id,
            'expense_month' => 12,
            'expense_year' => 2026,
            'expense_date' => '2026-12-14',
            'amount' => 15000,
            'payment_status' => 'Paid',
            'payment_method' => 'Cash',
        ])->assertRedirect(route('monthly_expenses.show', $expense->id));

        $expense->refresh();
        $this->assertSame('Paid', $expense->payment_status);
        $this->assertEquals(15000.00, (float) $expense->paid_amount);
    }

    public function test_simple_invoice_create_partial_payment_and_clean_print_view(): void
    {
        $this->actingAs($this->admin)->get(route('simple-invoices.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('simple-invoices.create'))->assertOk();

        $this->actingAs($this->admin)->post(route('simple-invoices.store'), [
            'voucher_no' => 'CV-18',
            'invoice_date' => '2026-12-14',
            'account_name' => 'MUHAMMAD USMAN',
            'description' => "UMRAH PACKAGE 4 PAX\nPER PERSON = 295,000",
            'total_amount' => 1180000,
            'receipt_amount' => 500000,
            'payment_method' => 'Online Payment',
            'reference_number' => 'IBFT-5566',
        ])->assertRedirect();

        $inv = SimpleInvoice::where('voucher_no', 'CV-18')->firstOrFail();
        $this->assertEquals(500000.00, (float) $inv->receipt_amount);
        $this->assertEquals(680000.00, (float) $inv->remaining_amount);
        $this->assertSame('Partial', $inv->status);

        $this->actingAs($this->admin)
            ->get(route('simple-invoices.show', $inv->id))
            ->assertOk()
            ->assertSee('MUHAMMAD USMAN')
            ->assertSee('500,000')
            ->assertSee('680,000')
            ->assertSee('1,180,000')
            ->assertSee('IBFT-5566')
            ->assertSee('Prepared By')
            ->assertSee('Approved By');

        // Add remaining partial payment
        $this->actingAs($this->admin)
            ->post(route('simple-invoices.add_payment', $inv->id), [
                'amount' => 680000,
                'payment_method' => 'Cash',
                'reference_number' => 'CASH-01',
            ])
            ->assertSessionHas('success');

        $inv->refresh();
        $this->assertEquals(1180000.00, (float) $inv->receipt_amount);
        $this->assertEquals(0.00, (float) $inv->remaining_amount);
        $this->assertSame('Paid', $inv->status);
    }
}
