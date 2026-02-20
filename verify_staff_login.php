<?php

/**
 * Verify Staff Login Credentials
 * Run: php verify_staff_login.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

echo "=== Staff Login Verification ===\n\n";

$email = 'staff@example.com';
$password = 'password';

$user = User::where('email', $email)->first();

if (!$user) {
    echo "❌ Staff user NOT found!\n";
    echo "Run: php artisan user:create-staff staff@example.com password\n";
    exit(1);
}

echo "✅ User found: {$user->email}\n";
echo "   Name: {$user->name}\n";
echo "   Roles: " . $user->roles->pluck('name')->join(', ') . "\n";

// Test password
if (Hash::check($password, $user->password)) {
    echo "✅ Password '{$password}' is CORRECT\n";
} else {
    echo "❌ Password '{$password}' does NOT match!\n";
    echo "   Current hash: " . substr($user->password, 0, 30) . "...\n";
}

// Check role
if ($user->hasRole('Staff')) {
    echo "✅ User has Staff role\n";
} else {
    echo "❌ User does NOT have Staff role\n";
    echo "   Run: php artisan user:assign-role staff@example.com Staff\n";
}

echo "\n=== Login Test ===\n";
echo "URL: http://localhost:8000/staff/login\n";
echo "Email: {$email}\n";
echo "Password: {$password}\n";

if ($user->hasRole('Staff') && Hash::check($password, $user->password)) {
    echo "\n✅ All checks passed! Login should work.\n";
} else {
    echo "\n❌ Some checks failed. Fix the issues above.\n";
}
