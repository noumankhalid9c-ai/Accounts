<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\Role;
use App\Models\Permission;

class ModuleRolesSeeder extends Seeder
{
    public function run(): void
    {
        $map = [
            'Client Management' => ['clients'],
            'Groups / Travel' => ['travel_groups', 'travel_vouchers'],
            'Hotel Vouchers' => ['hotel_vouchers', 'travel_vouchers'],
            'B2B Agents' => ['b2b_agents', 'b2b'],
            'Airline Tickets' => ['airline_tickets', 'tickets'],
            'Team / Employees' => ['employees', 'team'],
            'Team Salary' => ['salaries', 'salary'],
            'Monthly Expenses' => ['monthly_expenses', 'expenses'],
            'Invoices' => ['invoices', 'simple_invoices'],
            'Daily Expenses / Petty Cash' => ['petty_cash', 'daily_cash'],
            'CRM / Sales' => ['crm', 'leads', 'inquiries'],
        ];

        foreach ($map as $name => $mods) {
            $slug = Str::slug($name);
            $role = Role::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $name . ' module access', 'is_system' => false]
            );
            $permIds = Permission::whereIn('module', $mods)->pluck('id')->toArray();
            if (!empty($permIds)) {
                $role->permissions()->syncWithoutDetaching($permIds);
            }
        }
    }
}
