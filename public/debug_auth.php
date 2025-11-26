<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

use App\Models\User;
use Illuminate\Support\Facades\Hash;

$user = User::where('username', 'putra')->first();

if ($user) {
    echo "Updating password for user: " . $user->username . "\n";
    $user->password_hash = Hash::make('putra123');
    $user->is_active = 1;
    $user->is_approved = 1;
    $user->is_rejected = 0;
    $user->save();
    
    echo "Password updated.\n";
    echo "New Hash: " . $user->password_hash . "\n";
    echo "Password Check (putra123): " . (Hash::check('putra123', $user->password_hash) ? 'Pass' : 'Fail') . "\n";
} else {
    echo "User 'putra' not found.\n";
}
