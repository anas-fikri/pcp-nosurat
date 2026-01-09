# NoSurat v4.0 - Technical Architecture (FINAL UPDATE)
*Updated: January 9, 2026*
*Version: 1.3*

## Overview
NoSurat v4.0 menggunakan Laravel 12 dengan Herozi Admin Template, struktur department-based users, dan sistem penomoran surat yang telah diperbarui dengan kode perusahaan. Termasuk pemisahan akses yang jelas antara Admin dan User.

## Updated Requirements
1. **Letter Numbering**: Format baru dengan kode perusahaan
2. **Role Separation**: Admin untuk master data, User untuk letters  
3. **Department Focus**: Users terkait langsung ke departments
4. **Company Integration**: Kode perusahaan dalam semua penomoran
5. **Laravel 12**: Framework terbaru dengan Herozi template

## Technical Stack (Updated)

### Core Framework
- **Laravel**: 12.x LTS
- **PHP**: 8.2+
- **Database**: MySQL 8.0+
- **Frontend**: Herozi Admin Template (Laravel 12)
- **Authentication**: Laravel Sanctum + Custom Guards

### Frontend Components (Herozi Integration)
- **Admin Panel**: Herozi Laravel 12 Dashboard
- **UI Framework**: Bootstrap 5.3+ with Herozi styling
- **JavaScript**: Alpine.js + Herozi components
- **Icons**: Feather Icons + Custom icon set
- **Charts**: Chart.js integration

## Application Architecture

### 1. Directory Structure (Laravel 12 + Herozi)
```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/              # Admin-only controllers
│   │   │   ├── OrganizationController.php
│   │   │   ├── DepartmentController.php
│   │   │   ├── BranchController.php
│   │   │   ├── UserController.php
│   │   │   ├── PositionController.php
│   │   │   └── LetterTypeController.php
│   │   ├── User/               # Regular user controllers
│   │   │   ├── LetterController.php
│   │   │   ├── DashboardController.php
│   │   │   └── ProfileController.php
│   │   └── API/                # API endpoints
│   ├── Middleware/
│   │   ├── AdminOnly.php       # Admin access middleware
│   │   ├── OrganizationScope.php
│   │   └── DepartmentScope.php
│   └── Requests/
├── Models/
│   ├── Organization.php
│   ├── Department.php
│   ├── Branch.php
│   ├── Position.php
│   ├── User.php
│   ├── Letter.php
│   ├── LetterType.php
│   └── LetterNumberingConfig.php
├── Services/
│   ├── LetterNumberingService.php
│   ├── LetterApprovalService.php
│   └── ReportService.php
└── Policies/
    ├── LetterPolicy.php
    └── AdminPolicy.php

resources/
├── views/
│   ├── admin/                  # Admin views (Herozi)
│   │   ├── layouts/
│   │   │   └── app.blade.php   # Herozi admin layout
│   │   ├── organizations/
│   │   ├── departments/
│   │   ├── branches/
│   │   ├── users/
│   │   └── settings/
│   ├── user/                   # User views (Herozi)
│   │   ├── layouts/
│   │   │   └── app.blade.php   # Herozi user layout
│   │   ├── letters/
│   │   ├── dashboard/
│   │   └── profile/
│   └── components/             # Herozi components
│       ├── form/
│       ├── table/
│       └── modals/
└── js/
    ├── admin/                  # Admin-specific JS
    └── user/                   # User-specific JS
```

### 2. Model Relationships (Updated)

```php
// Organization.php
class Organization extends Model
{
    protected $fillable = [
        'code', 'short_name', 'full_name', 'logo_path', 
        'address', 'phone', 'email', 'settings', 
        'management_code', 'is_active'
    ];

    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    public function branches()
    {
        return $this->hasMany(Branch::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function letterTypes()
    {
        return $this->hasMany(LetterType::class);
    }
}

// Department.php - PRIMARY USER RELATIONSHIP
class Department extends Model
{
    protected $fillable = [
        'organization_id', 'parent_id', 'code', 'name', 
        'description', 'head_user_id', 'management_code', 
        'letter_counter', 'counter_reset_year', 'settings', 'is_active'
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function users()
    {
        return $this->hasMany(User::class); // PRIMARY RELATIONSHIP
    }

    public function letters()
    {
        return $this->hasMany(Letter::class);
    }

    public function head()
    {
        return $this->belongsTo(User::class, 'head_user_id');
    }
}

// User.php - DEPARTMENT-BASED
class User extends Model
{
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
    ];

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
        return $this->belongsTo(Branch::class)->nullable();
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function letters()
    {
        return $this->hasMany(Letter::class, 'from_user_id');
    }

    // Role checking methods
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

### 3. Letter Numbering Service (FINAL UPDATE)

```php
class LetterNumberingService
{
    /**
     * Generate letter number with new format:
     * {5 angka nomor urut perdepartemen per perusahaan}/{3 huruf kode surat}/{3 huruf kode perusahaan}/{3 huruf kode departemen}/{3 huruf kode cabang}/{angka romawi bulan}/{4 angka tahun}
     * 
     * Example: 00001/SKP/YTP/HRD/JKT/I/2026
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
                $organization->code,    // YTP  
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

    private function generateManagementCode(int $organizationId, int $departmentId, int $sequentialNumber): string
    {
        return sprintf(
            '%s%02d%03d',
            substr(Organization::find($organizationId)->code, 0, 1),
            $departmentId % 100,
            $sequentialNumber % 1000
        );
    }

    /**
     * Reset annual counter untuk department
     */
    public function resetYearlyCounter(int $organizationId, int $departmentId, int $year): void
    {
        LetterNumberingConfig::updateOrCreate(
            [
                'organization_id' => $organizationId,
                'department_id' => $departmentId,
                'current_year' => $year
            ],
            [
                'current_counter' => 0,
                'last_reset_date' => "{$year}-01-01"
            ]
        );
    }
}
```

### 4. Authorization & Permissions (FINAL UPDATE)

#### 1. Role-Based Access Control (RBAC)
```php
// User types
const USER_TYPES = [
    'super_admin',    // System-wide access (all organizations)
    'admin',          // Organization-wide admin access (master data)
    'user',           // Regular user access (letters only)
];

// Permission structure
const PERMISSIONS = [
    // Master Data (Admin Only)
    'organizations.manage',
    'departments.manage',
    'branches.manage',
    'positions.manage',
    'letter_types.manage',
    'users.manage',
    'settings.manage',
    
    // Letter Operations (User & Admin)
    'letters.create',
    'letters.edit_own',
    'letters.view_own',
    'letters.view_department',
    'letters.approve',
    'letters.sign',
    
    // Reports (Admin preferred)
    'reports.department',
    'reports.organization',
    'reports.export',
];
```

#### 2. Middleware Implementation
```php
// AdminOnly.php
class AdminOnly
{
    public function handle($request, Closure $next)
    {
        if (!auth()->check() || !auth()->user()->canAccessMasterData()) {
            abort(403, 'Akses ditolak. Fitur master data hanya untuk Admin.');
        }

        return $next($request);
    }
}

// OrganizationScope.php
class OrganizationScope
{
    public function handle($request, Closure $next)
    {
        $user = auth()->user();
        
        // Super admin bisa akses semua organization
        if ($user->is_super_admin) {
            return $next($request);
        }
        
        // Admin/User terbatas pada organization mereka
        if ($request->route('organization')) {
            $orgId = $request->route('organization');
            if ($user->organization_id != $orgId) {
                abort(403, 'Akses ditolak untuk organization ini.');
            }
        }

        return $next($request);
    }
}
```

#### 3. Gate Definitions
```php
// In AuthServiceProvider
Gate::define('access-master-data', function (User $user) {
    return $user->is_admin || $user->is_super_admin;
});

Gate::define('manage-organization', function (User $user, Organization $organization = null) {
    if ($user->is_super_admin) return true;
    if ($user->is_admin && (!$organization || $user->organization_id === $organization->id)) return true;
    return false;
});

Gate::define('create-letter', function (User $user, Department $department = null) {
    if (!$user->is_active) return false;
    if ($department && $user->department_id !== $department->id) return false;
    return true;
});

Gate::define('approve-letter', function (User $user, Letter $letter) {
    // Position hierarchy checking
    $userPosition = $user->position;
    $letterDepartment = $letter->department;
    
    return $user->department_id === $letter->department_id 
        && $userPosition->hierarchy_level <= 5; // Senior positions only
});
```

### 5. Controller Structure (Admin/User Separation)

```php
// Admin Controllers (Master Data)
namespace App\Http\Controllers\Admin;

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
}

// User Controllers (Letters)
namespace App\Http\Controllers\User;

class LetterController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'organization.scope']);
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
}
```

### 6. Routes Structure (Updated)

```php
// routes/web.php
Route::middleware(['auth', 'organization.scope'])->group(function () {
    
    // Admin Routes (Master Data Only)
    Route::middleware(['admin.only'])->prefix('admin')->name('admin.')->group(function () {
        Route::resource('organizations', Admin\OrganizationController::class);
        Route::resource('departments', Admin\DepartmentController::class);
        Route::resource('branches', Admin\BranchController::class);
        Route::resource('positions', Admin\PositionController::class);
        Route::resource('letter-types', Admin\LetterTypeController::class);
        Route::resource('users', Admin\UserController::class);
        Route::get('settings', Admin\SettingsController::class)->name('settings.index');
    });
    
    // User Routes (Letters & Profile)
    Route::prefix('user')->name('user.')->group(function () {
        Route::get('dashboard', [User\DashboardController::class, 'index'])->name('dashboard');
        Route::resource('letters', User\LetterController::class);
        Route::get('profile', [User\ProfileController::class, 'show'])->name('profile.show');
        Route::put('profile', [User\ProfileController::class, 'update'])->name('profile.update');
    });
    
    // Shared Routes
    Route::get('/', function () {
        return auth()->user()->canAccessMasterData() 
            ? redirect()->route('admin.dashboard')
            : redirect()->route('user.dashboard');
    });
});
```

### 7. Herozi Template Integration

#### Views Structure
```php
// resources/views/admin/layouts/app.blade.php
@extends('herozi::layouts.master')

@section('title', 'NoSurat Admin')
@section('page-header', 'Master Data Management')

@section('sidebar')
    @include('admin.partials.sidebar')
@endsection

@section('content')
    @yield('admin-content')
@endsection

// resources/views/user/layouts/app.blade.php  
@extends('herozi::layouts.master')

@section('title', 'NoSurat User')
@section('page-header', 'Letter Management')

@section('sidebar')
    @include('user.partials.sidebar')
@endsection

@section('content')
    @yield('user-content')
@endsection
```

#### Herozi Components Usage
```php
// Admin sidebar
// resources/views/admin/partials/sidebar.blade.php
<x-herozi::sidebar>
    <x-herozi::sidebar-section title="Master Data">
        <x-herozi::sidebar-item route="admin.organizations.index" icon="building" text="Organizations" />
        <x-herozi::sidebar-item route="admin.departments.index" icon="users" text="Departments" />
        <x-herozi::sidebar-item route="admin.branches.index" icon="map-pin" text="Branches" />
        <x-herozi::sidebar-item route="admin.users.index" icon="user" text="Users" />
        <x-herozi::sidebar-item route="admin.letter-types.index" icon="file-text" text="Letter Types" />
    </x-herozi::sidebar-section>
</x-herozi::sidebar>

// User sidebar  
// resources/views/user/partials/sidebar.blade.php
<x-herozi::sidebar>
    <x-herozi::sidebar-section title="Letters">
        <x-herozi::sidebar-item route="user.dashboard" icon="home" text="Dashboard" />
        <x-herozi::sidebar-item route="user.letters.index" icon="file-text" text="My Letters" />
        <x-herozi::sidebar-item route="user.letters.create" icon="plus" text="Create Letter" />
    </x-herozi::sidebar-section>
</x-herozi::sidebar>
```

### 8. Performance Optimizations

#### Database Indexes (Critical)
```sql
-- Performance critical indexes
CREATE INDEX idx_users_department_active ON users(department_id, is_active);
CREATE INDEX idx_letters_org_dept_status ON letters(organization_id, department_id, status);
CREATE INDEX idx_letters_from_user_date ON letters(from_user_id, letter_date);
CREATE INDEX idx_numbering_org_dept_year ON letter_numbering_configs(organization_id, department_id, current_year);
```

#### Caching Strategy
```php
// In LetterNumberingService
public function generateLetterNumber($organizationId, $departmentId, $branchId, $letterTypeId, $letterDate)
{
    $cacheKey = "org_codes_{$organizationId}_{$departmentId}_{$branchId}_{$letterTypeId}";
    
    $codes = Cache::remember($cacheKey, 3600, function() use ($organizationId, $departmentId, $branchId, $letterTypeId) {
        return [
            'organization' => Organization::find($organizationId)->code,
            'department' => Department::find($departmentId)->code,
            'branch' => Branch::find($branchId)->code,
            'letter_type' => LetterType::find($letterTypeId)->code,
        ];
    });
    
    // Continue with numbering logic...
}
```

---
*Technical architecture ini siap untuk implementasi dengan Laravel 12 + Herozi template dan mengakomodasi semua requirement terbaru termasuk format penomoran dengan kode perusahaan dan pemisahan akses admin/user yang jelas.*