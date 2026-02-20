<?php

/**
 * Quick Login Test Script
 * Run this from command line: php test_login.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use Spatie\Permission\Models\Role;

echo "=== Login Test Verification ===\n\n";

// Check if roles exist
$adminRole = Role::where('name', 'Admin')->first();
$staffRole = Role::where('name', 'Staff')->first();

if (!$adminRole) {
    echo "❌ Admin role not found. Run: php artisan db:seed --class=RoleSeeder\n";
} else {
    echo "✅ Admin role exists\n";
}

if (!$staffRole) {
    echo "❌ Staff role not found. Run: php artisan db:seed --class=RoleSeeder\n";
} else {
    echo "✅ Staff role exists\n";
}

// Check Admin user
$admin = User::where('email', 'admin@example.com')->first();
if (!$admin) {
    echo "❌ Admin user not found. Run: php artisan user:create-admin\n";
} else {
    echo "✅ Admin user exists: {$admin->email}\n";
    if ($admin->hasRole('Admin')) {
        echo "   ✅ Admin has Admin role\n";
    } else {
        echo "   ❌ Admin does NOT have Admin role. Run: php artisan user:assign-role admin@example.com Admin\n";
    }
}

// Check Staff user
$staff = User::where('email', 'staff@example.com')->first();
if (!$staff) {
    echo "⚠️  Staff user not found. Run: php artisan user:create-admin staff@example.com password\n";
    echo "   Then: php artisan user:assign-role staff@example.com Staff\n";
} else {
    echo "✅ Staff user exists: {$staff->email}\n";
    if ($staff->hasRole('Staff')) {
        echo "   ✅ Staff has Staff role\n";
    } else {
        echo "   ❌ Staff does NOT have Staff role. Run: php artisan user:assign-role staff@example.com Staff\n";
    }
}

echo "\n=== Login URLs ===\n";
echo "Admin Login: http://localhost:8000/admin/login\n";
echo "Staff Login: http://localhost:8000/staff/login\n";

echo "\n=== Test Credentials ===\n";
if ($admin) {
    echo "Admin Email: admin@example.com\n";
    echo "Admin Password: password\n";
}
if ($staff) {
    echo "Staff Email: staff@example.com\n";
    echo "Staff Password: password\n";
}

echo "\n=== Server Status ===\n";
$ch = curl_init('http://localhost:8000/admin/login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_NOBODY, true);
$result = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode == 200) {
    echo "✅ Server is running on http://localhost:8000\n";
} else {
    echo "❌ Server is NOT running. Start with: php artisan serve\n";
}

echo "\n=== Verification Complete ===\n";
