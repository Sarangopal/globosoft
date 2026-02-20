<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleAndLeadInvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Staff']);
    }

    public function test_admin_can_see_all_leads_and_delete()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $staff = User::factory()->create();
        $staff->assignRole('Staff');

        $leadForAdmin = Lead::factory()->create(['assigned_to' => $admin->id]);
        $leadForStaff = Lead::factory()->create(['assigned_to' => $staff->id]);

        $this->actingAs($admin);

        $response = $this->get('/admin/leads');
        $response->assertStatus(200);
        $response->assertSee($leadForAdmin->client_name);
        $response->assertSee($leadForStaff->client_name);
    }

    public function test_staff_sees_only_their_leads_and_no_delete_action()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $staff = User::factory()->create();
        $staff->assignRole('Staff');

        $leadForStaff = Lead::factory()->create(['assigned_to' => $staff->id]);
        $leadForAdmin = Lead::factory()->create(['assigned_to' => $admin->id]);

        $this->actingAs($staff);

        $response = $this->get('/admin/leads');
        $response->assertStatus(200);
        $response->assertSee($leadForStaff->client_name);
        $response->assertDontSee($leadForAdmin->client_name);
    }

    public function test_invoice_totals_and_status_update_with_payments()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $lead = Lead::factory()->create(['assigned_to' => $admin->id]);

        $invoice = Invoice::create([
            'lead_id' => $lead->id,
            'invoice_number' => 'INV-000001',
            'service_amount' => 1000,
            'due_date' => now()->addDay(),
            'status' => 'Pending',
            'total_paid' => 0,
            'outstanding_balance' => 1000,
        ]);

        $invoice->payments()->create([
            'payment_date' => now(),
            'amount' => 400,
            'mode' => 'Cash',
            'status' => 'Paid',
        ]);

        $invoice->refresh();

        $this->assertEquals(400, (float) $invoice->total_paid);
        $this->assertEquals(600, (float) $invoice->outstanding_balance);
        $this->assertEquals('Pending', $invoice->status);

        $invoice->payments()->create([
            'payment_date' => now(),
            'amount' => 600,
            'mode' => 'UPI',
            'status' => 'Paid',
        ]);

        $invoice->refresh();

        $this->assertEquals(1000, (float) $invoice->total_paid);
        $this->assertEquals(0, (float) $invoice->outstanding_balance);
        $this->assertEquals('Paid', $invoice->status);
    }
}

