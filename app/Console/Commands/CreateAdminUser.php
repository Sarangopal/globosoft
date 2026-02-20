<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    protected $signature = 'user:create-admin {email=admin@example.com} {password=password}';
    protected $description = 'Create an admin user with Admin role';

    public function handle()
    {
        $email = $this->argument('email');
        $password = $this->argument('password');

        // Check if user already exists
        if (User::where('email', $email)->exists()) {
            $this->warn("User with email '{$email}' already exists.");
            $user = User::where('email', $email)->first();
        } else {
            $user = User::create([
                'name' => 'Admin User',
                'email' => $email,
                'password' => Hash::make($password),
            ]);
            $this->info("Created new user: {$email}");
        }

        // Assign Admin role
        $user->assignRole('Admin');
        $this->info("✓ Assigned 'Admin' role to user");

        $this->line('');
        $this->info('═══════════════════════════════════════');
        $this->info('  Login Credentials:');
        $this->info('═══════════════════════════════════════');
        $this->line("  Email: {$email}");
        $this->line("  Password: {$password}");
        $this->line("  URL: http://localhost:8000/admin");
        $this->info('═══════════════════════════════════════');

        return 0;
    }
}
