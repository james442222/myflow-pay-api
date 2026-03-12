<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Models\Client::where('email', 'admin@myflowpay.app')->first();
if ($user) {
    echo "User found!\n";
    echo "ID: " . $user->id . "\n";
    echo "Email: " . $user->email . "\n";
    echo "Role: " . $user->role . "\n";
    echo "Password verifies (admin123)? : " . (\Hash::check('admin123', $user->password) ? 'YES' : 'NO') . "\n";
} else {
    echo "User not found in DB.\n";
}
