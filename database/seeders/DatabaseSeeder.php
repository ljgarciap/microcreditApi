<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Admin User
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin System',
                'password' => bcrypt('password'), // Use a secure password in production
                'role' => 'admin',
                'active' => true,
            ]
        );

        // 2. Collector User
        $collector = User::firstOrCreate(
            ['email' => 'collector@example.com'],
            [
                'name' => 'Collector One',
                'password' => bcrypt('password'),
                'role' => 'collector',
                'active' => true,
            ]
        );

        // 3. Clients
        $client1 = \App\Models\Client::create([
            'name' => 'Carlos Perez',
            'address' => 'Av. Central 123',
            'phone' => '555-0001',
            'dni' => '10000001A',
        ]);

        $client2 = \App\Models\Client::create([
            'name' => 'Maria Ramirez',
            'address' => 'Calle 2 456',
            'phone' => '555-0002',
            'dni' => '10000002B',
        ]);

        // 4. Loans
        \App\Models\Loan::create([
            'client_id' => $client1->id,
            'amount' => 500,
            'interest_rate' => 10,
            'total_to_pay' => 550,
            'payment_period' => 'daily',
            'status' => 'active',
            'start_date' => now(),
            'end_date' => now()->addDays(30),
        ]);
        
        // No payments yet, let the user test that.
    }
}
