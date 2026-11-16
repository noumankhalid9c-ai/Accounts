<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Client;
use App\Models\B2bAgent;
use App\Models\TravelGroup;
use App\Models\TravelVoucher;
use App\Models\AirlineTicket;
use App\Models\PolioCertificateInvoice;
use App\Models\Employee;
use App\Models\Salary;
use App\Models\CrmLead;
use Tests\TestCase;

class CheckAllApplicationPagesTest extends TestCase
{
    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('email', 'admin@madinashareef.com')->first() ?: User::first();
    }

    public function test_dashboard_and_profile_pages()
    {
        $this->actingAs($this->admin)->get('/dashboard')->assertOk();
        $this->actingAs($this->admin)->get('/profile')->assertOk();
        $this->actingAs($this->admin)->get('/settings')->assertOk();
        $this->actingAs($this->admin)->get('/security-settings')->assertOk();
        $this->actingAs($this->admin)->get('/audit-logs')->assertRedirect('/activity-logs');
        $this->actingAs($this->admin)->get('/login-history')->assertOk();
        $this->actingAs($this->admin)->get('/activity-logs')->assertOk();
    }

    public function test_crm_module_pages()
    {
        $this->actingAs($this->admin)->get('/crm/dashboard')->assertOk();
        $this->actingAs($this->admin)->get('/crm/leads')->assertOk();
        $this->actingAs($this->admin)->get('/crm/pipeline')->assertOk();

        $lead = CrmLead::first();
        if ($lead) {
            $this->actingAs($this->admin)->get("/crm/leads/{$lead->id}")->assertOk();
        }
    }

    public function test_clients_module_pages()
    {
        $this->actingAs($this->admin)->get('/clients')->assertOk();
        $this->actingAs($this->admin)->get('/clients/create')->assertOk();

        $client = Client::first();
        if ($client) {
            $this->actingAs($this->admin)->get("/clients/{$client->id}")->assertOk();
            $this->actingAs($this->admin)->get("/clients/{$client->id}/edit")->assertOk();
        }
    }

    public function test_b2b_agents_module_pages()
    {
        $this->actingAs($this->admin)->get('/b2b')->assertOk();
        $this->actingAs($this->admin)->get('/b2b-agents')->assertOk();
        $this->actingAs($this->admin)->get('/b2b-agents/create')->assertOk();

        $agent = B2bAgent::first();
        if ($agent) {
            $this->actingAs($this->admin)->get("/b2b-agents/{$agent->id}")->assertOk();
            $this->actingAs($this->admin)->get("/b2b-agents/{$agent->id}/edit")->assertOk();
            $this->actingAs($this->admin)->get("/b2b-agents/{$agent->id}/statement")->assertOk();
        }
    }

    public function test_travel_groups_and_vouchers_pages()
    {
        $this->actingAs($this->admin)->get('/travel-groups')->assertOk();
        $this->actingAs($this->admin)->get('/travel-groups/create')->assertOk();

        $group = TravelGroup::first();
        if ($group) {
            $this->actingAs($this->admin)->get("/travel-groups/{$group->id}")->assertOk();
            $this->actingAs($this->admin)->get("/travel-groups/{$group->id}/edit")->assertOk();
            $this->actingAs($this->admin)->get("/travel-groups/{$group->id}/vouchers/create")->assertOk();
        }

        $voucher = TravelVoucher::first();
        if ($voucher) {
            $this->actingAs($this->admin)->get("/travel-vouchers/{$voucher->id}")->assertOk();
            $this->actingAs($this->admin)->get("/travel-vouchers/{$voucher->id}/edit")->assertOk();
            $this->actingAs($this->admin)->get("/travel-vouchers/{$voucher->id}/print")->assertOk();
        }
    }

    public function test_airline_tickets_pages()
    {
        $this->actingAs($this->admin)->get('/airline-tickets/dashboard')->assertOk();
        $this->actingAs($this->admin)->get('/airline-tickets')->assertOk();
        $this->actingAs($this->admin)->get('/airline-tickets/create')->assertOk();
        $this->actingAs($this->admin)->get('/airline-tickets/today')->assertOk();
        $this->actingAs($this->admin)->get('/airline-tickets/upcoming')->assertOk();
        $this->actingAs($this->admin)->get('/ticket-invoices')->assertOk();
        $this->actingAs($this->admin)->get('/ticket-reports')->assertOk();

        $ticket = AirlineTicket::first();
        if ($ticket) {
            $this->actingAs($this->admin)->get("/airline-tickets/{$ticket->id}")->assertOk();
            $this->actingAs($this->admin)->get("/airline-tickets/{$ticket->id}/edit")->assertOk();
            $this->actingAs($this->admin)->get("/airline-tickets/{$ticket->id}/invoice")->assertOk();
            $this->actingAs($this->admin)->get("/airline-tickets/{$ticket->id}/print")->assertOk();
        }
    }

    public function test_polio_invoices_pages()
    {
        $this->actingAs($this->admin)->get('/polio-invoices')->assertOk();
        $this->actingAs($this->admin)->get('/polio-invoices/create')->assertOk();

        $polio = PolioCertificateInvoice::first();
        if ($polio) {
            $this->actingAs($this->admin)->get("/polio-invoices/{$polio->id}")->assertOk();
            $this->actingAs($this->admin)->get("/polio-invoices/{$polio->id}/edit")->assertOk();
            $this->actingAs($this->admin)->get("/polio-invoices/{$polio->id}/print")->assertOk();
        }
    }

    public function test_employees_and_salary_pages()
    {
        $this->actingAs($this->admin)->get('/employees')->assertOk();
        $this->actingAs($this->admin)->get('/employees/create')->assertOk();

        $emp = Employee::first();
        if ($emp) {
            $this->actingAs($this->admin)->get("/employees/{$emp->id}")->assertOk();
            $this->actingAs($this->admin)->get("/employees/{$emp->id}/edit")->assertOk();
        }

        $this->actingAs($this->admin)->get('/salary')->assertOk();

        $salary = Salary::first();
        if ($salary) {
            $this->actingAs($this->admin)->get("/salary/{$salary->id}/slip")->assertOk();
        }
    }

    public function test_petty_cash_and_expenses_pages()
    {
        $this->actingAs($this->admin)->get('/petty-cash/dashboard')->assertOk();
        $this->actingAs($this->admin)->get('/petty-cash/daily')->assertOk();
        $this->actingAs($this->admin)->get('/petty-cash/reports')->assertOk();
        $this->actingAs($this->admin)->get('/expenses')->assertRedirect('/petty-cash/daily');
    }

    public function test_users_and_roles_pages()
    {
        $this->actingAs($this->admin)->get('/users')->assertOk();
        $this->actingAs($this->admin)->get('/users/create')->assertOk();

        $user = User::first();
        if ($user) {
            $this->actingAs($this->admin)->get("/users/{$user->id}")->assertOk();
            $this->actingAs($this->admin)->get("/users/{$user->id}/edit")->assertOk();
            $this->actingAs($this->admin)->get("/users/{$user->id}/permissions")->assertOk();
        }

        $this->actingAs($this->admin)->get('/roles')->assertOk();
        $this->actingAs($this->admin)->get('/roles/create')->assertOk();

        $role = Role::first();
        if ($role) {
            $this->actingAs($this->admin)->get("/roles/{$role->id}")->assertRedirect("/roles/{$role->id}/permissions");
            $this->actingAs($this->admin)->get("/roles/{$role->id}/edit")->assertOk();
            $this->actingAs($this->admin)->get("/roles/{$role->id}/permissions")->assertOk();
        }
    }

    public function test_airlines_and_airports_pages()
    {
        $this->actingAs($this->admin)->get('/airlines')->assertOk();
        $this->actingAs($this->admin)->get('/airlines/create')->assertOk();
        $this->actingAs($this->admin)->get('/airports')->assertOk();
        $this->actingAs($this->admin)->get('/airports/create')->assertOk();
    }
}
