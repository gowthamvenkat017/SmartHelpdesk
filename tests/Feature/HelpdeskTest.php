<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Models\Ticket;
use App\Models\SlaPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Carbon\Carbon;

class HelpdeskTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test data isolation across tenants.
     */
    public function test_tenant_data_isolation(): void
    {
        // 1. Create two companies
        $companyA = Company::create(['name' => 'Company A', 'slug' => 'comp-a', 'support_email' => 'support@compa.com']);
        $companyB = Company::create(['name' => 'Company B', 'slug' => 'comp-b', 'support_email' => 'support@compb.com']);

        // 2. Create customer for Company A
        $customerA = User::create([
            'company_id' => $companyA->id,
            'name' => 'Customer A',
            'email' => 'cust@compa.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        // 3. Create customer for Company B
        $customerB = User::create([
            'company_id' => $companyB->id,
            'name' => 'Customer B',
            'email' => 'cust@compb.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        // 4. Create Ticket for Company A
        app()->instance('tenant', $companyA);
        $ticketA = Ticket::create([
            'ticket_number' => 1001,
            'customer_id' => $customerA->id,
            'subject' => 'VPN Issue Company A',
            'description' => 'VPN error description',
            'priority' => 'high',
        ]);

        // Unbind tenant
        app()->offsetUnset('tenant');

        // 5. Query tickets as Company B's customer
        $this->actingAs($customerB);
        $response = $this->get(route('tickets.show', $ticketA->id));
        // Should return 404 since Company B's TenantScope filters out Company A's ticket
        $response->assertStatus(404);

        // 6. Query tickets as Company A's customer
        $this->actingAs($customerA);
        $response = $this->get(route('tickets.show', $ticketA->id));
        $response->assertStatus(200);
        $response->assertSee('VPN Issue Company A');
    }

    /**
     * Test role-based protection.
     */
    public function test_role_protection(): void
    {
        $company = Company::create(['name' => 'Company A', 'slug' => 'comp-a', 'support_email' => 'support@compa.com']);
        $customer = User::create([
            'company_id' => $company->id,
            'name' => 'Customer A',
            'email' => 'cust@compa.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $this->actingAs($customer);

        // Customer attempts to access Admin dashboard
        $response = $this->get(route('admin.dashboard'));
        $response->assertStatus(403);
    }

    /**
     * Test SLA breach detector console command.
     */
    public function test_sla_breach_detection(): void
    {
        $company = Company::create(['name' => 'Company A', 'slug' => 'comp-a', 'support_email' => 'support@compa.com']);
        $customer = User::create([
            'company_id' => $company->id,
            'name' => 'Customer A',
            'email' => 'cust@compa.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);
        
        $admin = User::create([
            'company_id' => $company->id,
            'name' => 'Admin A',
            'email' => 'admin@compa.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        app()->instance('tenant', $company);
        
        // Create an overdue ticket
        $ticket = Ticket::create([
            'ticket_number' => 1001,
            'customer_id' => $customer->id,
            'subject' => 'Overdue Ticket',
            'description' => 'This is an overdue ticket.',
            'priority' => 'high',
            'sla_due_at' => Carbon::now()->subMinutes(10), // Overdue
            'sla_status' => 'active',
        ]);

        app()->offsetUnset('tenant');

        // Run the artisan console command
        $this->artisan('tickets:check-sla')
             ->expectsOutputToContain('1 tickets marked as breached.')
             ->assertExitCode(0);

        // Reload ticket status from database and assert it is breached
        $this->assertEquals('breached', $ticket->fresh()->sla_status);
        
        // Assert admin received database notification
        $this->assertCount(1, $admin->unreadNotifications);
        $this->assertStringContainsString('SLA BREACH', $admin->unreadNotifications->first()->data['message']);
    }
}
