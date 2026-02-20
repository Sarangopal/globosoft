<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateStaffUser extends Command
{
    protected $signature = 'user:create-staff {email=staff@example.com} {password=password}';
    protected $description = 'Create a staff user with Staff role';

    public function handle()
    {
        $email = $this->argument('email');
        $password = $this->argument('password');

        // Check if user already exists
        if (User::where('email', $email)->exists()) {
            $this->warn("User with email '{$email}' already exists.");
            $user = User::where('email', $email)->first();
            
            // Update password if needed
            if (!Hash::check($password, $user->password)) {
                $user->update(['password' => Hash::make($password)]);
                $this->info("✓ Updated password for existing user");
            }
        } else {
            $user = User::create([
                'name' => 'Staff User',
                'email' => $email,
                'password' => Hash::make($password),
            ]);
            $this->info("Created new user: {$email}");
        }

        // Remove Admin role if exists and assign Staff role
        if ($user->hasRole('Admin')) {
            $user->removeRole('Admin');
            $this->info("✓ Removed Admin role");
        }
        
        $user->assignRole('Staff');
        $this->info("✓ Assigned 'Staff' role to user");

        $this->line('');
        $this->info('═══════════════════════════════════════');
        $this->info('  Staff Login Credentials:');
        $this->info('═══════════════════════════════════════');
        $this->line("  Email: {$email}");
        $this->line("  Password: {$password}");
        $this->line("  URL: http://localhost:8000/staff/login");
        $this->info('═══════════════════════════════════════');

        return 0;
    }
}
