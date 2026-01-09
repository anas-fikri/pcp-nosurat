# NoSurat v4.0 - Development Prompt (FINAL UPDATE)
*Updated: January 9, 2026*
*Version: 1.3*

## PROJECT OVERVIEW

**Project Name**: NoSurat v4.0 - Letter Management System  
**Framework**: Laravel 12 with Herozi Admin Template  
**Database**: MySQL 8.0+  
**Template**: Herozi Laravel 12 Admin Dashboard  
**Architecture**: Department-based users with admin/user separation

## FINAL UPDATED REQUIREMENTS

### 1. Letter Numbering Format (UPDATED)
**NEW FORMAT**: `{5 angka nomor urut perdepartemen per perusahaan}/{3 huruf kode surat}/{3 huruf kode perusahaan}/{3 huruf kode departemen}/{3 huruf kode cabang}/{angka romawi bulan}/{4 angka tahun}`

**Examples**:
- `00001/SKP/YTP/HRD/JKT/I/2026` (YTP - SK No. 1 dari HRD Jakarta Januari 2026)
- `00002/SPT/YTP/FIN/SBY/II/2026` (YTP - SPT No. 2 dari Finance Surabaya Februari 2026)  
- `00001/SPK/PBA/ADM/HBO/III/2026` (PBA - SPK No. 1 dari Admin Head Office Maret 2026)
- `00003/MEM/YTP/OPS/JKT/XII/2026` (YTP - Memo No. 3 dari Operations Jakarta Desember 2026)

### 2. User Access Control (UPDATED)
**Admin vs User Separation**:
- **Admin**: Full access to master data (organizations, departments, branches, users, settings)
- **User**: Letters only (create, view own, approve based on hierarchy)
- **Super Admin**: System-wide access across all organizations

### 3. Database Structure (UPDATED)
- **Users belong to Departments** (PRIMARY relationship)
- **Branch assignment** is optional/secondary  
- **Company codes** integrated in letter numbering
- **Admin flags** in users table for access control

## DEVELOPMENT PHASES

### PHASE 1: PROJECT SETUP & FOUNDATION
**Duration**: 2-3 days

#### 1.1 Laravel 12 Installation
```bash
# Create new Laravel 12 project
composer create-project laravel/laravel nosurat-v4 "12.*"
cd nosurat-v4

# Install additional packages
composer require laravel/sanctum
composer require spatie/laravel-permission
composer require barryvdh/laravel-dompdf
composer require maatwebsite/excel

# Configure environment
cp .env.example .env
php artisan key:generate
```

#### 1.2 Herozi Template Integration
```bash
# Extract Herozi template files to resources/
# Copy from: /data/docker-data/nosurat-v4/Herozi_Laravel_v1.0.0/Admin/

# Key directories to integrate:
# - public/assets/ (CSS, JS, images)
# - resources/views/layouts/
# - resources/views/components/
# - resources/sass/
# - resources/js/
```

#### 1.3 Database Configuration
```php
// config/database.php - MySQL 8.0 optimization
'mysql' => [
    'driver' => 'mysql',
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '3306'),
    'database' => env('DB_DATABASE', 'nosurat_v4'),
    'username' => env('DB_USERNAME', 'forge'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'options' => [
        PDO::ATTR_STRINGIFY_FETCHES => false,
        PDO::ATTR_EMULATE_PREPARES => false,
    ],
]
```

### PHASE 2: DATABASE MIGRATIONS
**Duration**: 2 days

#### 2.1 Core Tables Migration
```php
// Create migrations in order:
php artisan make:migration create_organizations_table
php artisan make:migration create_departments_table  
php artisan make:migration create_branches_table
php artisan make:migration create_letter_types_table
php artisan make:migration create_positions_table
php artisan make:migration create_users_table --create=users
php artisan make:migration create_letters_table
php artisan make:migration create_letter_numbering_configs_table
```

#### 2.2 Key Migration Content (Updated)
```php
// migration: create_users_table.php
public function up()
{
    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->foreignId('organization_id')->constrained()->onDelete('cascade');
        $table->foreignId('department_id')->constrained()->onDelete('restrict'); // PRIMARY
        $table->foreignId('branch_id')->nullable()->constrained()->onDelete('set null');
        $table->foreignId('position_id')->constrained()->onDelete('restrict');
        $table->string('username', 50)->unique();
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->string('employee_id', 50)->nullable();
        $table->string('first_name', 50);
        $table->string('last_name', 50);
        $table->string('phone', 20)->nullable();
        $table->string('avatar_path', 500)->nullable();
        $table->date('hire_date')->nullable();
        $table->enum('employment_status', ['active', 'inactive', 'terminated', 'suspended'])->default('active');
        $table->enum('employment_type', ['permanent', 'contract', 'intern', 'consultant'])->default('permanent');
        $table->string('management_code', 3)->unique();
        $table->boolean('is_super_admin')->default(false); // SYSTEM-WIDE ACCESS
        $table->boolean('is_admin')->default(false);       // ORG-WIDE ADMIN ACCESS
        $table->boolean('is_active')->default(true);
        $table->boolean('mfa_enabled')->default(false);
        $table->string('mfa_secret', 100)->nullable();
        $table->timestamp('last_login_at')->nullable();
        $table->timestamp('password_changed_at')->useCurrent();
        $table->integer('failed_login_attempts')->default(0);
        $table->timestamp('locked_until')->nullable();
        $table->json('settings')->nullable();
        $table->rememberToken();
        $table->timestamps();
        $table->softDeletes();
        
        $table->index(['organization_id', 'department_id']);
        $table->index(['is_admin', 'is_super_admin']);
        $table->index(['employment_status', 'is_active']);
    });
}
```

### PHASE 3: CORE MODELS & RELATIONSHIPS
**Duration**: 3 days

#### 3.1 Model Creation
```bash
php artisan make:model Organization
php artisan make:model Department  
php artisan make:model Branch
php artisan make:model LetterType
php artisan make:model Position
php artisan make:model Letter
php artisan make:model LetterNumberingConfig
```

#### 3.2 Key Model Implementation (Updated)
```php
// app/Models/User.php
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'organization_id', 'department_id', 'branch_id', 'position_id',
        'username', 'email', 'password', 'employee_id', 'first_name', 
        'last_name', 'phone', 'avatar_path', 'hire_date', 
        'employment_status', 'employment_type', 'management_code',
        'is_super_admin', 'is_admin', 'is_active', 'mfa_enabled'
    ];

    protected $casts = [
        'is_super_admin' => 'boolean',
        'is_admin' => 'boolean', 
        'is_active' => 'boolean',
        'mfa_enabled' => 'boolean',
        'settings' => 'array',
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password_changed_at' => 'datetime',
        'locked_until' => 'datetime',
    ];

    // Relationships
    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class); // PRIMARY RELATIONSHIP
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    // Access control methods  
    public function isSuperAdmin(): bool
    {
        return $this->is_super_admin;
    }

    public function isAdmin(): bool
    {
        return $this->is_admin;
    }

    public function isRegularUser(): bool
    {
        return !$this->is_admin && !$this->is_super_admin;
    }

    public function canAccessMasterData(): bool
    {
        return $this->is_admin || $this->is_super_admin;
    }
}
```

### PHASE 4: LETTER NUMBERING SERVICE (UPDATED)
**Duration**: 2 days

#### 4.1 Service Implementation
```php
// app/Services/LetterNumberingService.php
<?php

namespace App\Services;

use App\Models\LetterNumberingConfig;
use App\Models\Organization;
use App\Models\Department;
use App\Models\Branch;
use App\Models\LetterType;
use Illuminate\Support\Facades\DB;

class LetterNumberingService
{
    /**
     * Generate letter number with UPDATED format:
     * {5 angka nomor urut perdepartemen per perusahaan}/{3 huruf kode surat}/{3 huruf kode perusahaan}/{3 huruf kode departemen}/{3 huruf kode cabang}/{angka romawi bulan}/{4 angka tahun}
     */
    public function generateLetterNumber(
        int $organizationId,
        int $departmentId,
        int $branchId,
        int $letterTypeId,
        \DateTime $letterDate
    ): array {
        return DB::transaction(function() use ($organizationId, $departmentId, $branchId, $letterTypeId, $letterDate) {
            $year = $letterDate->format('Y');
            $month = $letterDate->format('n');
            $romanMonth = $this->toRomanNumeral($month);
            
            // Get or create numbering config
            $config = LetterNumberingConfig::firstOrCreate(
                [
                    'organization_id' => $organizationId,
                    'department_id' => $departmentId,
                    'current_year' => $year
                ],
                [
                    'current_counter' => 0,
                    'last_reset_date' => $letterDate->format('Y-01-01')
                ]
            );
            
            // Increment counter
            $config->increment('current_counter');
            $sequentialNumber = $config->current_counter;
            
            // Get required data
            $organization = Organization::findOrFail($organizationId);
            $department = Department::findOrFail($departmentId);
            $branch = Branch::findOrFail($branchId);
            $letterType = LetterType::findOrFail($letterTypeId);
            
            // Format: 00001/SKP/YTP/HRD/JKT/I/2026
            $formattedNumber = sprintf(
                '%05d/%s/%s/%s/%s/%s/%s',
                $sequentialNumber,
                $letterType->code,      // SKP
                $organization->code,    // YTP  - NEW ADDITION
                $department->code,      // HRD
                $branch->code,          // JKT
                $romanMonth,            // I
                $year                   // 2026
            );
            
            return [
                'number' => $formattedNumber,
                'sequential_number' => $sequentialNumber,
                'management_code' => $this->generateManagementCode($organizationId, $departmentId, $sequentialNumber)
            ];
        });
    }
    
    private function toRomanNumeral(int $month): string
    {
        $romanNumerals = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];
        
        return $romanNumerals[$month];
    }
}
```

### PHASE 5: AUTHENTICATION & AUTHORIZATION (UPDATED)
**Duration**: 3 days

#### 5.1 Middleware Creation
```bash
php artisan make:middleware AdminOnly
php artisan make:middleware OrganizationScope  
php artisan make:middleware DepartmentScope
```

#### 5.2 Middleware Implementation (Updated)
```php
// app/Http/Middleware/AdminOnly.php
class AdminOnly
{
    public function handle($request, Closure $next)
    {
        if (!auth()->check() || !auth()->user()->canAccessMasterData()) {
            return response()->json(['error' => 'Access denied. Master data features are admin-only.'], 403);
        }

        return $next($request);
    }
}

// Register in app/Http/Kernel.php
protected $routeMiddleware = [
    'admin.only' => \App\Http\Middleware\AdminOnly::class,
    'org.scope' => \App\Http\Middleware\OrganizationScope::class,
    'dept.scope' => \App\Http\Middleware\DepartmentScope::class,
];
```

#### 5.3 Gates Definition (Updated)
```php
// app/Providers/AuthServiceProvider.php
public function boot()
{
    $this->registerPolicies();

    // Master data access (admin only)
    Gate::define('access-master-data', function (User $user) {
        return $user->canAccessMasterData();
    });

    // Organization management
    Gate::define('manage-organization', function (User $user, Organization $organization = null) {
        if ($user->is_super_admin) return true;
        if ($user->is_admin && (!$organization || $user->organization_id === $organization->id)) return true;
        return false;
    });

    // Letter operations
    Gate::define('create-letter', function (User $user, Department $department = null) {
        if (!$user->is_active) return false;
        if ($department && $user->department_id !== $department->id) return false;
        return true;
    });
}
```

### PHASE 6: CONTROLLERS (UPDATED SEPARATION)
**Duration**: 4 days

#### 6.1 Controller Structure
```bash
# Admin controllers (master data)
php artisan make:controller Admin/OrganizationController --resource
php artisan make:controller Admin/DepartmentController --resource  
php artisan make:controller Admin/BranchController --resource
php artisan make:controller Admin/UserController --resource
php artisan make:controller Admin/PositionController --resource
php artisan make:controller Admin/LetterTypeController --resource
php artisan make:controller Admin/SettingsController

# User controllers (letters)  
php artisan make:controller User/DashboardController
php artisan make:controller User/LetterController --resource
php artisan make:controller User/ProfileController
```

#### 6.2 Admin Controller Example (Updated)
```php
// app/Http/Controllers/Admin/OrganizationController.php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;

class OrganizationController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'admin.only']);
    }

    public function index()
    {
        $this->authorize('access-master-data');
        
        $organizations = auth()->user()->is_super_admin
            ? Organization::all()
            : Organization::where('id', auth()->user()->organization_id)->get();
            
        return view('admin.organizations.index', compact('organizations'));
    }

    public function create()
    {
        $this->authorize('access-master-data');
        
        if (!auth()->user()->is_super_admin) {
            abort(403, 'Only super admin can create organizations.');
        }
        
        return view('admin.organizations.create');
    }
}
```

#### 6.3 User Controller Example (Updated)
```php
// app/Http/Controllers/User/LetterController.php
namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterType;
use App\Services\LetterNumberingService;

class LetterController extends Controller
{
    protected $letterNumberingService;

    public function __construct(LetterNumberingService $letterNumberingService)
    {
        $this->middleware(['auth', 'org.scope']);
        $this->letterNumberingService = $letterNumberingService;
    }

    public function create()
    {
        $this->authorize('create-letter');
        
        $user = auth()->user();
        $letterTypes = LetterType::where('organization_id', $user->organization_id)
            ->where('is_active', true)
            ->get();
            
        return view('user.letters.create', compact('letterTypes'));
    }

    public function store(Request $request)
    {
        $this->authorize('create-letter');
        
        $user = auth()->user();
        
        // Generate letter number with UPDATED format
        $numberData = $this->letterNumberingService->generateLetterNumber(
            $user->organization_id,
            $user->department_id,
            $user->branch_id ?: 1, // Default branch if null
            $request->letter_type_id,
            new \DateTime($request->letter_date)
        );
        
        $letter = Letter::create([
            'organization_id' => $user->organization_id,
            'department_id' => $user->department_id,
            'branch_id' => $user->branch_id ?: 1,
            'letter_type_id' => $request->letter_type_id,
            'number' => $numberData['number'], // Format: 00001/SKP/YTP/HRD/JKT/I/2026
            'subject' => $request->subject,
            'content' => $request->content,
            'from_user_id' => $user->id,
            'to_recipients' => json_encode($request->to_recipients),
            'letter_date' => $request->letter_date,
            'management_code' => $numberData['management_code'],
            'status' => 'draft'
        ]);
        
        return redirect()->route('user.letters.show', $letter)
            ->with('success', "Letter created with number: {$numberData['number']}");
    }
}
```

### PHASE 7: VIEWS & HEROZI INTEGRATION
**Duration**: 5 days

#### 7.1 Layout Structure (Updated)
```php
// resources/views/admin/layouts/app.blade.php
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'NoSurat Admin')</title>
    
    <!-- Herozi CSS -->
    <link href="{{ asset('herozi/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('herozi/css/herozi.min.css') }}" rel="stylesheet">
    <link href="{{ asset('herozi/css/admin.css') }}" rel="stylesheet">
</head>
<body>
    <div id="wrapper">
        <!-- Herozi Sidebar -->
        @include('admin.partials.sidebar')
        
        <!-- Page Content -->
        <div id="page-wrapper">
            @include('admin.partials.header')
            
            <div class="container-fluid">
                @yield('content')
            </div>
        </div>
    </div>
    
    <!-- Herozi JS -->
    <script src="{{ asset('herozi/js/jquery.min.js') }}"></script>
    <script src="{{ asset('herozi/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('herozi/js/herozi.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
```

#### 7.2 Admin Sidebar (Updated)
```php
// resources/views/admin/partials/sidebar.blade.php
<div class="navbar-default sidebar" role="navigation">
    <div class="sidebar-nav navbar-collapse">
        <ul class="nav" id="side-menu">
            <li class="sidebar-search">
                <h4>NoSurat Admin</h4>
                <p class="text-muted">Master Data Management</p>
            </li>
            
            @can('access-master-data')
                <li>
                    <a href="#"><i class="fa fa-database fa-fw"></i> Master Data<span class="fa arrow"></span></a>
                    <ul class="nav nav-second-level">
                        @can('manage-organization')
                            <li><a href="{{ route('admin.organizations.index') }}">Organizations</a></li>
                        @endcan
                        <li><a href="{{ route('admin.departments.index') }}">Departments</a></li>
                        <li><a href="{{ route('admin.branches.index') }}">Branches</a></li>
                        <li><a href="{{ route('admin.positions.index') }}">Positions</a></li>
                        <li><a href="{{ route('admin.letter-types.index') }}">Letter Types</a></li>
                        <li><a href="{{ route('admin.users.index') }}">Users</a></li>
                    </ul>
                </li>
                <li>
                    <a href="{{ route('admin.settings.index') }}"><i class="fa fa-gear fa-fw"></i> Settings</a>
                </li>
            @endcan
            
            <li>
                <a href="{{ route('user.dashboard') }}"><i class="fa fa-file-text fa-fw"></i> Switch to Letters</a>
            </li>
        </ul>
    </div>
</div>
```

#### 7.3 User Sidebar (Updated)
```php
// resources/views/user/partials/sidebar.blade.php  
<div class="navbar-default sidebar" role="navigation">
    <div class="sidebar-nav navbar-collapse">
        <ul class="nav" id="side-menu">
            <li class="sidebar-search">
                <h4>NoSurat User</h4>
                <p class="text-muted">{{ auth()->user()->department->name }}</p>
            </li>
            
            <li>
                <a href="{{ route('user.dashboard') }}"><i class="fa fa-dashboard fa-fw"></i> Dashboard</a>
            </li>
            
            <li>
                <a href="#"><i class="fa fa-file-text fa-fw"></i> Letters<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    <li><a href="{{ route('user.letters.index') }}">My Letters</a></li>
                    <li><a href="{{ route('user.letters.create') }}">Create New</a></li>
                    <li><a href="{{ route('user.letters.index', ['status' => 'pending_approval']) }}">Pending Approval</a></li>
                </ul>
            </li>
            
            <li>
                <a href="{{ route('user.profile.show') }}"><i class="fa fa-user fa-fw"></i> Profile</a>
            </li>
            
            @if(auth()->user()->canAccessMasterData())
                <li>
                    <a href="{{ route('admin.organizations.index') }}"><i class="fa fa-database fa-fw"></i> Switch to Admin</a>
                </li>
            @endif
        </ul>
    </div>
</div>
```

### PHASE 8: ROUTES & FINAL CONFIGURATION
**Duration**: 2 days

#### 8.1 Routes Implementation (Updated)
```php
// routes/web.php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin;
use App\Http\Controllers\User;

Route::get('/', function () {
    if (!auth()->check()) {
        return redirect()->route('login');
    }
    
    return auth()->user()->canAccessMasterData() 
        ? redirect()->route('admin.dashboard')
        : redirect()->route('user.dashboard');
});

Route::middleware(['auth', 'verified'])->group(function () {
    
    // Admin Routes (Master Data Only)
    Route::middleware(['admin.only'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', function() {
            return view('admin.dashboard');
        })->name('dashboard');
        
        Route::resource('organizations', Admin\OrganizationController::class);
        Route::resource('departments', Admin\DepartmentController::class);
        Route::resource('branches', Admin\BranchController::class);
        Route::resource('positions', Admin\PositionController::class);
        Route::resource('letter-types', Admin\LetterTypeController::class);
        Route::resource('users', Admin\UserController::class);
        Route::get('settings', [Admin\SettingsController::class, 'index'])->name('settings.index');
    });
    
    // User Routes (Letters & Profile)  
    Route::prefix('user')->name('user.')->group(function () {
        Route::get('dashboard', [User\DashboardController::class, 'index'])->name('dashboard');
        Route::resource('letters', User\LetterController::class);
        Route::get('profile', [User\ProfileController::class, 'show'])->name('profile.show');
        Route::put('profile', [User\ProfileController::class, 'update'])->name('profile.update');
    });
});

require __DIR__.'/auth.php';
```

#### 8.2 Seeder Implementation (Updated)
```php
// database/seeders/DatabaseSeeder.php
public function run()
{
    $this->call([
        OrganizationSeeder::class,
        DepartmentSeeder::class,
        BranchSeeder::class,
        PositionSeeder::class,
        LetterTypeSeeder::class,
        UserSeeder::class, // With admin flags
    ]);
}

// database/seeders/UserSeeder.php
public function run()
{
    // Super Admin
    User::create([
        'organization_id' => 1,
        'department_id' => 1,
        'branch_id' => 1,
        'position_id' => 1,
        'username' => 'superadmin',
        'email' => 'superadmin@nosurat.com',
        'password' => bcrypt('password'),
        'first_name' => 'Super',
        'last_name' => 'Administrator',
        'management_code' => 'SA1',
        'is_super_admin' => true,
        'is_admin' => true,
        'is_active' => true,
    ]);

    // Organization Admin  
    User::create([
        'organization_id' => 1,
        'department_id' => 1,
        'branch_id' => 1,
        'position_id' => 2,
        'username' => 'admin',
        'email' => 'admin@ytp.co.id',
        'password' => bcrypt('password'),
        'first_name' => 'Admin',
        'last_name' => 'YTP',
        'management_code' => 'A01',
        'is_super_admin' => false,
        'is_admin' => true,
        'is_active' => true,
    ]);

    // Regular User
    User::create([
        'organization_id' => 1,
        'department_id' => 1,
        'branch_id' => 1,
        'position_id' => 3,
        'username' => 'user',
        'email' => 'user@ytp.co.id',
        'password' => bcrypt('password'),
        'first_name' => 'Regular',
        'last_name' => 'User',
        'management_code' => 'U01',
        'is_super_admin' => false,
        'is_admin' => false,
        'is_active' => true,
    ]);
}
```

## CRITICAL SUCCESS CRITERIA

### ✅ Letter Numbering (UPDATED)
- **Format**: `00001/SKP/YTP/HRD/JKT/I/2026` (dengan kode perusahaan)
- **Sequential**: Per department per organization per year
- **Company codes**: Terintegrasi dalam penomoran

### ✅ User Access Control (UPDATED)  
- **Admin**: Full master data access
- **User**: Letters only access
- **Super Admin**: Cross-organization access

### ✅ Department-Based Structure
- **Users**: Belong to departments (PRIMARY)
- **Letters**: Generated from user's department
- **Branches**: Optional assignment

### ✅ Herozi Integration
- **UI/UX**: Consistent Herozi styling
- **Components**: Reusable Herozi components
- **Responsive**: Mobile-friendly design

### ✅ Zero V3 Impact
- **Preservation**: NoSurat v3 tetap utuh
- **Separation**: V4 sebagai aplikasi terpisah
- **Migration**: Data dapat dipindahkan jika diperlukan

## TESTING CHECKLIST

### User Access Testing
- [ ] Admin can access all master data
- [ ] User cannot access master data  
- [ ] User can create/view letters only
- [ ] Super admin has cross-org access

### Letter Numbering Testing
- [ ] Format: `00001/SKP/YTP/HRD/JKT/I/2026`
- [ ] Sequential per department per org
- [ ] Company code included correctly
- [ ] Counter resets annually

### Department Structure Testing  
- [ ] Users assigned to departments
- [ ] Letters generated from user department
- [ ] Branch assignment optional

### Herozi Integration Testing
- [ ] All views use Herozi components
- [ ] Responsive design works
- [ ] Admin/User layouts different
- [ ] Navigation permissions correct

---

**DEVELOPMENT START**: Mulai dengan Phase 1 setup, kemudian lanjut sequential hingga Phase 8. Fokus pada implementasi yang akurat sesuai requirement terbaru dengan format penomoran yang sudah diupdate dan pemisahan akses admin/user yang jelas.

**DEPLOYMENT READY**: Setelah Phase 8 selesai, aplikasi siap untuk testing dan deployment dengan semua requirement terpenuhi termasuk format penomoran baru dengan kode perusahaan.