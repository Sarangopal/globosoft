<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompleteSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Staff']);
    }

    /** Test Admin can see all leads */
    public function test_admin_can_see_all_leads()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $staff1 = User::factory()->create();
        $staff1->assignRole('Staff');

        $staff2 = User::factory()->create();
        $staff2->assignRole('Staff');

        $lead1 = Lead::create([
            'client_name' => 'Client 1',
            'contact' => '1234567890',
            'service_type' => 'Repair',
            'estimated_amount' => 1000,
            'assigned_to' => $staff1->id,
            'status' => 'new',
        ]);

        $lead2 = Lead::create([
            'client_name' => 'Client 2',
            'contact' => '0987654321',
            'service_type' => 'Service',
            'estimated_amount' => 2000,
            'assigned_to' => $staff2->id,
            'status' => 'new',
        ]);

        $this->actingAs($admin);

        $response = $this->get('/admin/leads');
        $response->assertStatus(200);
        $response->assertSee('Client 1');
        $response->assertSee('Client 2');
    }

    /** Test Staff can only see their assigned leads */
    public function test_staff_can_only_see_assigned_leads()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $staff1 = User::factory()->create();
        $staff1->assignRole('Staff');

        $staff2 = User::factory()->create();
        $staff2->assignRole('Staff');

        $lead1 = Lead::create([
            'client_name' => 'My Client',
            'contact' => '1111111111',
            'service_type' => 'Repair',
            'estimated_amount' => 1000,
            'assigned_to' => $staff1->id,
            'status' => 'new',
        ]);

        $lead2 = Lead::create([
            'client_name' => 'Other Client',
            'contact' => '2222222222',
            'service_type' => 'Service',
            'estimated_amount' => 2000,
            'assigned_to' => $staff2->id,
            'status' => 'new',
        ]);

        $this->actingAs($staff1);

        $response = $this->get('/admin/leads');
        $response->assertStatus(200);
        $response->assertSee('My Client');
        $response->assertDontSee('Other Client');
    }

    /** Test Admin can delete leads */
    public function test_admin_can_delete_leads()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $lead = Lead::create([
            'client_name' => 'Test Client',
            'contact' => '1234567890',
            'service_type' => 'Repair',
            'estimated_amount' => 1000,
            'assigned_to' => $admin->id,
            'status' => 'new',
        ]);

        $this->actingAs($admin);

        $response = $this->delete("/admin/leads/{$lead->id}");
        $response->assertStatus(302); // Redirect after delete

        $this->assertDatabaseMissing('leads', ['id' => $lead->id]);
    }

    /** Test Staff cannot delete leads */
    public function test_staff_cannot_delete_leads()
    {
        $staff = User::factory()->create();
        $staff->assignRole('Staff');

        $lead = Lead::create([
            'client_name' => 'My Client',
            'contact' => '1234567890',
            'service_type' => 'Repair',
            'estimated_amount' => 1000,
            'assigned_to' => $staff->id,
            'status' => 'new',
        ]);

        $this->actingAs($staff);

        $response = $this->delete("/admin/leads/{$lead->id}");
        $response->assertStatus(403); // Forbidden
    }

    /** Test invoice creation with auto-generated number */
    public function test_invoice_creation_auto_generates_number()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $lead = Lead::create([
            'client_name' => 'Test Client',
            'contact' => '1234567890',
            'service_type' => 'Repair',
            'estimated_amount' => 1000,
            'assigned_to' => $admin->id,
            'status' => 'new',
        ]);

        $this->actingAs($admin);

        $response = $this->post('/admin/invoices', [
            'lead_id' => $lead->id,
            'service_amount' => 5000,
            'due_date' => now()->addDays(30)->format('Y-m-d'),
        ]);

        $invoice = Invoice::where('lead_id', $lead->id)->first();
        $this->assertNotNull($invoice);
        $this->assertStringStartsWith('INV-', $invoice->invoice_number);
        $this->assertEquals('Pending', $invoice->status);
        $this->assertEquals(5000, (float) $invoice->outstanding_balance);
    }

    /** Test payment recording updates invoice totals */
    public function test_payment_updates_invoice_totals()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $lead = Lead::create([
            'client_name' => 'Test Client',
            'contact' => '1234567890',
            'service_type' => 'Repair',
            'estimated_amount' => 1000,
            'assigned_to' => $admin->id,
            'status' => 'new',
        ]);

        $invoice = Invoice::create([
            'lead_id' => $lead->id,
            'invoice_number' => 'INV-000001',
            'service_amount' => 1000,
            'due_date' => now()->addDays(30),
            'status' => 'Pending',
            'total_paid' => 0,
            'outstanding_balance' => 1000,
        ]);

        // Add Cash payment
        $payment1 = Payment::create([
            'invoice_id' => $invoice->id,
            'payment_date' => now(),
            'amount' => 400,
            'mode' => 'Cash',
            'status' => 'Paid',
        ]);

        $invoice->refresh();
        $this->assertEquals(400, (float) $invoice->total_paid);
        $this->assertEquals(600, (float) $invoice->outstanding_balance);
        $this->assertEquals('Pending', $invoice->status);

        // Add Bank Transfer payment
        $payment2 = Payment::create([
            'invoice_id' => $invoice->id,
            'payment_date' => now(),
            'amount' => 300,
            'mode' => 'Bank Transfer',
            'status' => 'Paid',
        ]);

        $invoice->refresh();
        $this->assertEquals(700, (float) $invoice->total_paid);
        $this->assertEquals(300, (float) $invoice->outstanding_balance);

        // Add UPI payment to complete
        $payment3 = Payment::create([
            'invoice_id' => $invoice->id,
            'payment_date' => now(),
            'amount' => 300,
            'mode' => 'UPI',
            'status' => 'Paid',
        ]);

        $invoice->refresh();
        $this->assertEquals(1000, (float) $invoice->total_paid);
        $this->assertEquals(0, (float) $invoice->outstanding_balance);
        $this->assertEquals('Paid', $invoice->status);
    }

    /** Test invoice status becomes Overdue */
    public function test_invoice_status_becomes_overdue()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $lead = Lead::create([
            'client_name' => 'Test Client',
            'contact' => '1234567890',
            'service_type' => 'Repair',
            'estimated_amount' => 1000,
            'assigned_to' => $admin->id,
            'status' => 'new',
        ]);

        $invoice = Invoice::create([
            'lead_id' => $lead->id,
            'invoice_number' => 'INV-000001',
            'service_amount' => 1000,
            'due_date' => now()->subDays(5), // Past due date
            'status' => 'Pending',
            'total_paid' => 500,
            'outstanding_balance' => 500,
        ]);

        // Trigger recalculation
        $invoice->recalculateTotals();

        $this->assertEquals('Overdue', $invoice->status);
    }

    /** Test Staff can only see invoices for their leads */
    public function test_staff_can_only_see_their_invoices()
    {
        $staff1 = User::factory()->create();
        $staff1->assignRole('Staff');

        $staff2 = User::factory()->create();
        $staff2->assignRole('Staff');

        $lead1 = Lead::create([
            'client_name' => 'My Client',
            'contact' => '1111111111',
            'service_type' => 'Repair',
            'estimated_amount' => 1000,
            'assigned_to' => $staff1->id,
            'status' => 'new',
        ]);

        $lead2 = Lead::create([
            'client_name' => 'Other Client',
            'contact' => '2222222222',
            'service_type' => 'Service',
            'estimated_amount' => 2000,
            'assigned_to' => $staff2->id,
            'status' => 'new',
        ]);

        $invoice1 = Invoice::create([
            'lead_id' => $lead1->id,
            'invoice_number' => 'INV-000001',
            'service_amount' => 1000,
            'due_date' => now()->addDays(30),
            'status' => 'Pending',
            'total_paid' => 0,
            'outstanding_balance' => 1000,
        ]);

        $invoice2 = Invoice::create([
            'lead_id' => $lead2->id,
            'invoice_number' => 'INV-000002',
            'service_amount' => 2000,
            'due_date' => now()->addDays(30),
            'status' => 'Pending',
            'total_paid' => 0,
            'outstanding_balance' => 2000,
        ]);

        $this->actingAs($staff1);

        $response = $this->get('/admin/invoices');
        $response->assertStatus(200);
        $response->assertSee('INV-000001');
        $response->assertDontSee('INV-000002');
    }
}
