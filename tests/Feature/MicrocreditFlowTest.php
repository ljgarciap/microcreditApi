<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

use App\Models\User;
use App\Models\Client;
use App\Models\Loan;


class MicrocreditFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_microcredit_flow()
    {
        // 1. Setup Admin
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        // 2. Admin creates a Collector
        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/users', [
            'name' => 'Collector User',
            'email' => 'collector@example.com',
            'password' => 'password',
            'role' => 'collector',
        ]);
        $response->assertStatus(201);
        $collectorId = $response->json('id');

        // 3. Admin creates a Client
        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/clients', [
            'name' => 'John Doe',
            'address' => '123 Main St',
            'phone' => '555-1234',
            'dni' => '12345678A',
        ]);
        $response->assertStatus(201);
        $clientId = $response->json('id');

        // 4. Admin creates a Loan
        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/loans', [
            'client_id' => $clientId,
            'amount' => 1000,
            'interest_rate' => 10, // 10%
            'payment_period' => 'daily',
            'start_date' => now()->toDateString(),
            'duration_days' => 30,
        ]);
        $response->assertStatus(201);
        $loanId = $response->json('id');
        $this->assertEquals(1100, $response->json('total_to_pay')); // 1000 + 10%

        // 5. Collector Login (Sanctum)
        $collector = User::find($collectorId);

        // 6. Collector makes a Payment
        $response = $this->actingAs($collector, 'sanctum')->postJson('/api/payments', [
            'loan_id' => $loanId,
            'amount' => 100,
        ]);
        $response->assertStatus(201);

        // 7. Verify Loan Status (Should be active, unpaid)
        $loan = Loan::find($loanId);
        $this->assertEquals('active', $loan->status);
        $this->assertEquals(1, $loan->payments()->count());

        // 8. Collector pays the remaining (1000)
        $response = $this->actingAs($collector, 'sanctum')->postJson('/api/payments', [
            'loan_id' => $loanId,
            'amount' => 1000,
        ]);
        $response->assertStatus(201);

        // 9. Verify Loan Status (Should be paid)
        $loan->refresh();
        $this->assertEquals('paid', $loan->status);
    }
}
