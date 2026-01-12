<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin;
use App\Http\Controllers\User;
use App\Http\Controllers\DashboardController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Home route - redirect based on user role or to login
Route::get('/', function () {
    if (!auth()->check()) {
        return redirect()->route('login'); // Redirect to login if not authenticated
    }
    
    return auth()->user()->canAccessMasterData() 
        ? redirect()->route('admin.dashboard')
        : redirect()->route('user.dashboard');
})->name('home');

// Keep original Herozi template page routing for demo pages
Route::get('demo/{page}', [DashboardController::class, 'index'])->where('page', '[A-Za-z0-9\\-]+')->name('demo');

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    
    /*
    |--------------------------------------------------------------------------
    | Admin Routes (Master Data Only) - Requires admin.only middleware
    |--------------------------------------------------------------------------
    */
    Route::middleware(['App\Http\Middleware\AdminOnly'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            
            // Admin Dashboard
            Route::get('dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');
            
            // Master Data Resources
            Route::resource('organizations', Admin\OrganizationController::class);
            Route::resource('departments', Admin\DepartmentController::class);
            Route::resource('branches', Admin\BranchController::class);
            Route::resource('letter-types', Admin\LetterTypeController::class);
            Route::resource('positions', Admin\PositionController::class)->except(['create', 'show']);
            
            // User Management
            Route::resource('users', Admin\UserManagementController::class)->except(['create', 'show']);

            // Reports
            Route::prefix('reports')->name('reports.')->group(function () {
                Route::get('/', [Admin\ReportController::class, 'index'])->name('index');
                Route::get('/export', [Admin\ReportController::class, 'export'])->name('export');
            });

            // Chatbot Q&A Management
            Route::prefix('chatbot')->name('chatbot.')->group(function () {
                Route::get('/', [Admin\ChatbotController::class, 'index'])->name('index');
                Route::post('/', [Admin\ChatbotController::class, 'store'])->name('store');
                Route::get('/logs', [Admin\ChatbotController::class, 'logs'])->name('logs');
                Route::get('/settings', [Admin\ChatbotController::class, 'settings'])->name('settings');
                Route::put('/settings', [Admin\ChatbotController::class, 'updateSettings'])->name('settings.update');
                Route::get('/{chatbot}/edit', [Admin\ChatbotController::class, 'edit'])->name('edit');
                Route::put('/{chatbot}', [Admin\ChatbotController::class, 'update'])->name('update');
                Route::delete('/{chatbot}', [Admin\ChatbotController::class, 'destroy'])->name('destroy');
            });

            // Letter Import
            Route::prefix('letters/import')->name('letters.import.')->group(function () {
                Route::get('/', [Admin\LetterImportController::class, 'index'])->name('index');
                Route::post('/preview', [Admin\LetterImportController::class, 'preview'])->name('preview');
                Route::post('/store', [Admin\LetterImportController::class, 'store'])->name('store');
            });

            // Settings
            Route::prefix('settings')->name('settings.')->group(function () {
                Route::get('/', [Admin\SettingsController::class, 'index'])->name('index');
                Route::get('/logo', [Admin\SettingsController::class, 'logo'])->name('logo');
                Route::put('/logo', [Admin\SettingsController::class, 'updateLogo'])->name('logo.update');
                Route::delete('/logo', [Admin\SettingsController::class, 'removeLogo'])->name('logo.remove');
            });
        });
    
    /*
    |--------------------------------------------------------------------------
    | User Routes (Letters & Profile)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['App\Http\Middleware\OrganizationScope'])
        ->prefix('user')
        ->name('user.')
        ->group(function () {
            
            // User Dashboard
            Route::get('dashboard', [User\DashboardController::class, 'index'])->name('dashboard');
            
            // Letters
            Route::resource('letters', User\LetterController::class);
            Route::post('letters/{letter}/approve', [User\LetterController::class, 'approve'])->name('letters.approve');
            Route::post('letters/preview-number', [User\LetterController::class, 'previewNumber'])->name('letters.preview-number');
            
            // Profile
            Route::get('profile', [User\ProfileController::class, 'show'])->name('profile.show');
            Route::get('profile/edit', [User\ProfileController::class, 'edit'])->name('profile.edit');
            Route::put('profile', [User\ProfileController::class, 'update'])->name('profile.update');
            Route::put('profile/password', [User\ProfileController::class, 'updatePassword'])->name('profile.update-password');
        });
});

/*
|--------------------------------------------------------------------------
| Authentication Routes (Laravel Breeze/Fortify style)
|--------------------------------------------------------------------------
*/
// Simple login/logout for now - can be replaced with Laravel Breeze
Route::get('login', function () {
    return view('auth-signin');
})->name('login')->middleware('guest');

Route::post('login', function () {
    $credentials = request()->validate([
        'username' => 'required|string',
        'password' => 'required',
    ]);

    $user = \App\Models\User::where('username', $credentials['username'])->first();

    // 1. Check if user exists and is active
    if ($user && !$user->is_active) {
        return back()->withErrors(['username' => 'Akun Anda nonaktif. Silakan hubungi admin.'])->onlyInput('username');
    }

    // 2. Check Lockout
    if ($user && $user->locked_until && now()->lessThan($user->locked_until)) {
        $minutes = now()->diffInMinutes($user->locked_until) + 1;
        return back()->withErrors(['username' => "Akun terkunci karena terlalu banyak percobaan gagal. Coba lagi dalam {$minutes} menit."])->onlyInput('username');
    }

    // 3. Attempt Login (Custom Legacy Logic)
    // Check against legacy 'userlogin' table for password
    $legacyUser = \Illuminate\Support\Facades\DB::table('userlogin')
        ->where('username', $credentials['username'])
        ->where('textpass', $credentials['password']) // Assuming cleartext password as per legacy app
        ->first();

    if ($legacyUser) {
        // Legacy credentials valid.
        // If user profile doesn't exist in 'users', create it on the fly with HASHED password
        if (!$user) {
            $user = \App\Models\User::create([
                'username' => $legacyUser->username,
                'name' => $legacyUser->name ?? $legacyUser->username,
                'password' => \Illuminate\Support\Facades\Hash::make($credentials['password']), // Hash the password!
                'tlc' => $legacyUser->branch ?? 'YTP',
                'is_active' => true,
                'is_admin' => strtoupper($legacyUser->level ?? '') === 'ADMIN',
                'is_super_admin' => strtoupper($legacyUser->level ?? '') === 'SUPERADMIN',
                'organization_id' => \App\Models\Organization::first()?->id,
            ]);
        } else {
            // Update existing user's password to hashed version if still plaintext
            if (!str_starts_with($user->password, '$2y$')) {
                $user->update(['password' => \Illuminate\Support\Facades\Hash::make($credentials['password'])]);
            }
        }

        auth()->login($user, request()->boolean('remember'));
        request()->session()->regenerate();
        
        $user->update([
            'failed_login_attempts' => 0, 
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => request()->ip()
        ]);

        return auth()->user()->canAccessMasterData() 
            ? redirect()->route('admin.dashboard')
            : redirect()->route('user.dashboard');
    }
    
    // Fallback: Check hashed password in users table
    if ($user && \Illuminate\Support\Facades\Hash::check($credentials['password'], $user->password)) {
        auth()->login($user, request()->boolean('remember'));
        request()->session()->regenerate();
        
        $user->update([
            'failed_login_attempts' => 0, 
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => request()->ip()
        ]);

        return auth()->user()->canAccessMasterData() 
            ? redirect()->route('admin.dashboard')
            : redirect()->route('user.dashboard');
    }

    // 4. Handle Failure (Increment attempts)
    if ($user) {
        $user->increment('failed_login_attempts');
        
        // Lock out after 5 attempts
        if ($user->failed_login_attempts >= 5) {
            $user->update(['locked_until' => now()->addMinutes(30)]);
            return back()->withErrors(['username' => 'Akun terkunci selama 30 menit karena 5x percobaan gagal.'])->onlyInput('username');
        }
    }

    return back()->withErrors([
        'username' => 'Username atau password salah.',
    ])->onlyInput('username');
})->middleware('guest');

Route::post('logout', function () {
    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout')->middleware('auth');