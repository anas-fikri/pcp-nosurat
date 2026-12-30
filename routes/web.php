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
    | Admin Routes - Split by permission level
    |--------------------------------------------------------------------------
    | Admin can access: User Management, Chatbot Q&A
    | Super Admin can access: All Master Data + Admin features
    |
    */
    
    // Admin Routes - User Management & Chatbot Q&A
    Route::middleware(['App\Http\Middleware\AdminOnly'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            
            // Admin Dashboard
            Route::get('dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');
            
            // User Management (Admin & Super Admin)
            Route::resource('users', Admin\UserManagementController::class)->except(['create', 'show']);
            Route::get('users/{user}/organizations', [Admin\UserManagementController::class, 'getUserOrganizations'])->name('users.organizations');

            // Chatbot Q&A Management (Admin & Super Admin)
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
        });

    // Super Admin Only Routes - Master Data & Full System Access
    Route::middleware(['App\Http\Middleware\SuperAdminOnly'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            
            // Master Data Resources (Super Admin Only)
            Route::resource('organizations', Admin\OrganizationController::class);
            Route::resource('departments', Admin\DepartmentController::class)->except(['show']);
            Route::resource('branches', Admin\BranchController::class)->except(['show']);
            Route::resource('letter-types', Admin\LetterTypeController::class)->except(['show']);
            Route::resource('positions', Admin\PositionController::class)->except(['create', 'show']);
            Route::resource('approvers', Admin\ApproverController::class)->except(['show']);

            // Reports Index (Super Admin Only)
            Route::prefix('reports')->name('reports.')->group(function () {
                Route::get('/', [Admin\ReportController::class, 'index'])->name('index');
            });

            // Settings (Super Admin Only)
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

    /*
    |--------------------------------------------------------------------------
    | Export/Import Routes (All Authenticated Users)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')
        ->name('admin.')
        ->group(function () {
            // Reports Export - accessible by all users
            Route::get('/reports/export', [Admin\ReportController::class, 'export'])->name('reports.export');

            // Letter Import - accessible by all users
            Route::prefix('letters/import')->name('letters.import.')->middleware(['json.cleanup'])->group(function () {
                Route::get('/', [Admin\LetterImportController::class, 'index'])->name('index')->withoutMiddleware(['json.cleanup']);
                Route::get('/template', [Admin\LetterImportController::class, 'downloadTemplate'])->name('template')->withoutMiddleware(['json.cleanup']);
                Route::post('/preview', [Admin\LetterImportController::class, 'preview'])->name('preview');
                Route::post('/store', [Admin\LetterImportController::class, 'store'])->name('store');
            });
        });
});

/*
|--------------------------------------------------------------------------
| Authentication Routes (Laravel Breeze/Fortify style)
|--------------------------------------------------------------------------
*/
// Authentication Routes
use App\Http\Controllers\Auth\LoginController;

Route::get('login', [LoginController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::post('login', [LoginController::class, 'login'])->middleware('guest');
Route::post('logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');