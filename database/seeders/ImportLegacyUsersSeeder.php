<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Illuminate\Support\Str;

class ImportLegacyUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $legacyUsers = DB::table('userlogin')->get();

        foreach ($legacyUsers as $legacyUser) {
            if ($legacyUser->username !== 'bethie') continue; // DEBUG ONLY
            $username = $legacyUser->username;
            if (empty($username)) continue;

            $this->command->info("Processing: $username");

            $email = trim($legacyUser->email);
            if (empty($email)) {
                $email = $username . '.dummy.' . Str::random(5) . '@pcpexpress.com';
            } else {
                $email = strtolower($email);
                // Cek conflict
                $existing = User::withTrashed()->where('email', $email)->where('username', '!=', $username)->first();
                if ($existing) {
                    $this->command->warn("Email $email conflict with {$existing->username}. Fixing...");
                    $email = str_replace('@', '.' . Str::random(5) . '@', $email);
                }
            }

            $password = $legacyUser->password;
            if (!str_starts_with($password, '$2y$')) {
                $password = bcrypt('password'); 
            }

            try {
                User::withTrashed()->updateOrCreate(
                    ['username' => $username],
                    [
                        'name' => $legacyUser->name ?? $username,
                        'email' => $email,
                        'password' => $password,
                        'is_active' => ($legacyUser->status === 'Aktif'),
                        'role' => 'user', 
                    ]
                );
                $this->command->info("Success: $username");
            } catch (\Exception $e) {
                // Shorten error message for visibility
                $msg = $e->getMessage();
                if (strlen($msg) > 200) $msg = substr($msg, 0, 200) . '...';
                $this->command->error("FAIL $username: $msg");
            }
        }
    }
}
