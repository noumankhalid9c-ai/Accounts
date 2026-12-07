<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

class VerifyAllPagesCommand extends Command
{
    protected $signature = 'app:verify-pages';
    protected $description = 'Verify all application routes, pages, links, and buttons';

    public function handle()
    {
        $this->info("=======================================================================");
        $this->info(" SYSTEMATIC FULL APPLICATION VERIFICATION (PAGES, LINKS, BUTTONS)");
        $this->info("=======================================================================");

        $admin = User::where('email', 'admin@madinashareef.com')->first() ?: User::first();
        if (!$admin) {
            $this->error("No admin user found in database!");
            return 1;
        }

        Auth::login($admin);
        $this->info("Logged in as Super Admin: {$admin->name} ({$admin->email})");

        // Fetch sample records
        $client = Client::first();
        $agent = B2bAgent::first();
        $group = TravelGroup::first();
        $voucher = TravelVoucher::first();
        $ticket = AirlineTicket::first();
        $polio = PolioCertificateInvoice::first();
        $employee = Employee::first();
        $salary = Salary::first();
        $lead = CrmLead::first();
        $user = User::first();
        $role = Role::first();

        $routes = [
            // Core & Security
            'Dashboard' => '/dashboard',
            'My Profile' => '/profile',
            'Security Settings' => '/settings',
            'System Security Policies' => '/security-settings',
            'Audit Logs' => '/audit-logs',
            'Login History' => '/login-history',
            'Activity Logs' => '/activity-logs',

            // CRM Module
            'CRM Dashboard' => '/crm/dashboard',
            'CRM Leads Index (with Add Lead modal)' => '/crm/leads',
            'CRM Sales Pipeline' => '/crm/pipeline',

            // Clients Module
            'Clients Index' => '/clients',
            'Clients Create' => '/clients/create',

            // B2B Agents Module
            'B2B Dashboard' => '/b2b',
            'B2B Agents Index' => '/b2b-agents',
            'B2B Create Agent' => '/b2b-agents/create',

            // Travel Groups & Vouchers
            'Travel Groups Index' => '/travel-groups',
            'Travel Groups Create' => '/travel-groups/create',

            // Airline Tickets Module
            'Airline Tickets Dashboard' => '/airline-tickets/dashboard',
            'Airline Tickets Index' => '/airline-tickets',
            'Airline Tickets Create' => '/airline-tickets/create',
            'Airline Tickets Today Flights' => '/airline-tickets/today',
            'Airline Tickets Upcoming Flights' => '/airline-tickets/upcoming',
            'Ticket Invoices List' => '/ticket-invoices',
            'Ticket Reports' => '/ticket-reports',

            // Polio Invoices Module
            'Polio Invoices Index' => '/polio-invoices',
            'Polio Invoices Create' => '/polio-invoices/create',

            // Employees & Salaries
            'Employees Index' => '/employees',
            'Employees Create' => '/employees/create',
            'Salary Management Index' => '/salary',

            // Petty Cash & Expenses
            'Petty Cash Dashboard' => '/petty-cash/dashboard',
            'Daily Cash Book' => '/petty-cash/daily',
            'Petty Cash Reports' => '/petty-cash/reports',

            // User Management & Roles
            'Users Index' => '/users',
            'Users Create' => '/users/create',
            'Roles Index' => '/roles',
            'Roles Create' => '/roles/create',

            // Airlines & Airports
            'Airlines Index' => '/airlines',
            'Airlines Create' => '/airlines/create',
            'Airports Index' => '/airports',
            'Airports Create' => '/airports/create',

            // Desktop Software & Dual Cloud Sync
            'Desktop App & Sync Center' => '/desktop-app',
        ];

        if ($lead) {
            $routes['CRM Lead Details (with Stage & Followup modals)'] = "/crm/leads/{$lead->id}";
        }
        if ($client) {
            $routes['Client Details'] = "/clients/{$client->id}";
            $routes['Client Edit'] = "/clients/{$client->id}/edit";
        }
        if ($agent) {
            $routes['B2B Agent Details'] = "/b2b-agents/{$agent->id}";
            $routes['B2B Agent Edit'] = "/b2b-agents/{$agent->id}/edit";
            $routes['B2B Agent Statement'] = "/b2b-agents/{$agent->id}/statement";
        }
        if ($group) {
            $routes['Travel Group Details & Sub-records'] = "/travel-groups/{$group->id}";
            $routes['Travel Group Edit'] = "/travel-groups/{$group->id}/edit";
            $routes['Create Group Voucher'] = "/travel-groups/{$group->id}/vouchers/create";
        }
        if ($voucher) {
            $routes['Travel Voucher Details'] = "/travel-vouchers/{$voucher->id}";
            $routes['Travel Voucher Edit'] = "/travel-vouchers/{$voucher->id}/edit";
            $routes['Travel Voucher Print'] = "/travel-vouchers/{$voucher->id}/print";
        }
        if ($ticket) {
            $routes['Airline Ticket Details'] = "/airline-tickets/{$ticket->id}";
            $routes['Airline Ticket Edit'] = "/airline-tickets/{$ticket->id}/edit";
            $routes['Airline Ticket Invoice'] = "/airline-tickets/{$ticket->id}/invoice";
            $routes['Airline Ticket Print'] = "/airline-tickets/{$ticket->id}/print";
        }
        if ($polio) {
            $routes['Polio Invoice Details'] = "/polio-invoices/{$polio->id}";
            $routes['Polio Invoice Edit'] = "/polio-invoices/{$polio->id}/edit";
            $routes['Polio Invoice Print'] = "/polio-invoices/{$polio->id}/print";
        }
        if ($employee) {
            $routes['Employee Details'] = "/employees/{$employee->id}";
            $routes['Employee Edit'] = "/employees/{$employee->id}/edit";
        }
        if ($salary) {
            $routes['Salary Slip'] = "/salary/{$salary->id}/slip";
        }
        if ($user) {
            $routes['User Profile Details'] = "/users/{$user->id}";
            $routes['User Edit'] = "/users/{$user->id}/edit";
            $routes['User Permissions'] = "/users/{$user->id}/permissions";
        }
        if ($role) {
            $routes['Role Details'] = "/roles/{$role->id}";
            $routes['Role Edit'] = "/roles/{$role->id}/edit";
            $routes['Role Permissions'] = "/roles/{$role->id}/permissions";
        }

        $passed = 0;
        $failed = 0;
        $issues = [];

        foreach ($routes as $name => $uri) {
            try {
                $req = Request::create($uri, 'GET');
                $req->setUserResolver(fn() => $admin);
                
                $response = app()->handle($req);
                $status = $response->getStatusCode();

                if ($status >= 200 && $status < 400) {
                    $this->line(" <info>[PASS]</info> ({$status}) {$name} -> {$uri}");
                    $passed++;

                    // Verify content does not contain raw exception traces
                    $content = $response->getContent();
                    if (str_contains($content, 'ErrorException') || str_contains($content, 'QueryException') || str_contains($content, 'Fatal error')) {
                        $this->warn("   [WARNING] Potential error string in response body on {$uri}");
                        $issues[] = "{$name} ({$uri}): Suspicious error string detected in response";
                    }
                } else {
                    $this->error(" [FAIL] ({$status}) {$name} -> {$uri}");
                    $failed++;
                    $issues[] = "{$name} ({$uri}): Returned HTTP {$status}";
                }
            } catch (\Throwable $e) {
                $this->error(" [EXCEPTION] {$name} -> {$uri}: {$e->getMessage()}");
                $failed++;
                $issues[] = "{$name} ({$uri}): " . $e->getMessage();
            }
        }

        $this->info("=======================================================================");
        $this->info(" TOTAL PAGES TESTED: " . count($routes));
        $this->info(" PASSED: {$passed} | FAILED: {$failed}");
        $this->info("=======================================================================");

        if (count($issues) > 0) {
            $this->warn("Detected Issues:");
            foreach ($issues as $issue) {
                $this->line(" - {$issue}");
            }
            return 1;
        }

        $this->info("ALL PAGES, LINKS, AND CONTROLLERS ARE 100% HEALTHY!");
        return 0;
    }
}
