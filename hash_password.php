<?php
require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

$password = '#1bsmlLLAH1.0.1';
$hashedPassword = Hash::make($password);

echo "Password: " . $password . "\n";
echo "Hashed: " . $hashedPassword . "\n\n";

// Update user langsung
$updated = DB::table('users')
    ->where('username', 'anas.fikri')
    ->update(['password' => $hashedPassword]);

if ($updated) {
    echo "SUCCESS! Password untuk anas.fikri sudah di-update dengan hash bcrypt.\n";
    echo "Sekarang bisa login dengan:\n";
    echo "  Username: anas.fikri\n";
    echo "  Password: #1bsmlLLAH1.0.1\n";
} else {
    echo "GAGAL update. User tidak ditemukan.\n";
}
