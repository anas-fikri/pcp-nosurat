<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Jenssegers\Agent\Agent; // Or just use manual parsing if package not available

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth-signin');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required',
        ]);

        // Check if user exists
        $user = User::where('username', $credentials['username'])->first();

        // 1. Check if user exists and is active
        if ($user && !$user->is_active) {
            return back()->withErrors(['username' => 'Akun Anda nonaktif. Silakan hubungi admin.'])->onlyInput('username');
        }

        // 2. Check Lockout
        if ($user && $user->locked_until && now()->lessThan($user->locked_until)) {
            $minutes = now()->diffInMinutes($user->locked_until) + 1;
            return back()->withErrors(['username' => "Akun terkunci karena terlalu banyak percobaan gagal. Coba lagi dalam {$minutes} menit."])->onlyInput('username');
        }

        // 3. Verify Credentials (Legacy + Standard)
        $valid = false;
        
        // Legacy Check
        $legacyUser = DB::table('userlogin')
            ->where('username', $credentials['username'])
            ->where('textpass', $credentials['password'])
            ->first();

        if ($legacyUser) {
            $valid = true;
            // Sync user if needed (omitted for brevity, handled in previous code)
            if (!$user) {
                $user = User::create([
                    'username' => $legacyUser->username,
                    'name' => $legacyUser->name ?? $legacyUser->username,
                    'password' => Hash::make($credentials['password']),
                    'tlc' => $legacyUser->branch ?? 'YTP',
                    'is_active' => true,
                    'is_admin' => strtoupper($legacyUser->level ?? '') === 'ADMIN',
                    'is_super_admin' => strtoupper($legacyUser->level ?? '') === 'SUPERADMIN',
                    'organization_id' => \App\Models\Organization::first()?->id,
                ]);
            } else {
                 if (!str_starts_with($user->password, '$2y$')) {
                    $user->update(['password' => Hash::make($credentials['password'])]);
                }
            }
        } elseif ($user && Hash::check($credentials['password'], $user->password)) {
            $valid = true;
        }

        if (!$valid) {
             // Handle Failure
            if ($user) {
                $user->increment('failed_login_attempts');
                if ($user->failed_login_attempts >= 5) {
                    $user->update(['locked_until' => now()->addMinutes(30)]);
                    return back()->withErrors(['username' => 'Akun terkunci selama 30 menit karena 5x percobaan gagal.'])->onlyInput('username');
                }
            }
            return back()->withErrors(['username' => 'Username atau password salah.'])->onlyInput('username');
        }

        // --- SINGLE SESSION CHECK ---
        $existingSession = DB::table('sessions')
            ->where('user_id', $user->id)
            ->first();

        if ($existingSession && !$request->has('force_login')) {
            // Check if it's the same session (unlikely if they are logging in again, but effectively this means another device)
            // Actually, if they are logging in, they don't have a session ID yet, or it's a new one.
            
            // Allow force login via hidden input or button
            
            // Format session details
            $lastActivity = \Carbon\Carbon::createFromTimestamp($existingSession->last_activity)->diffForHumans();
            $ipAddress = $existingSession->ip_address;
            $userAgent = $existingSession->user_agent;
            
            // Simple parsing for display (Can use a library like jenssegers/agent if available, otherwise just show string)
            $browser = $userAgent; 

            return view('auth-session-conflict', [
                'user' => $user,
                'ip_address' => $ipAddress,
                'last_activity' => $lastActivity,
                'browser' => $browser,
                'username' => $credentials['username'],
                'password' => $credentials['password'], // Pass back to re-submit
            ]);
        }
        
        // If force login or no existing session, clear old sessions
        if ($existingSession) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        // --- PROCEED LOGIN ---
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        
        $user->update([
            'failed_login_attempts' => 0, 
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip()
        ]);

        return $user->canAccessMasterData() 
            ? redirect()->route('admin.dashboard')
            : redirect()->route('user.dashboard');
    }
    
    public function logout(Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
