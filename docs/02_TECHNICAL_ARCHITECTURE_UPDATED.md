# NoSurat v4.0 - Updated Technical Architecture (Laravel 12 + Herozi)

## System Architecture Overview

NoSurat v4.0 dibangun menggunakan **Laravel 12** dengan **Herozi Admin Dashboard Template** sebagai foundation UI/UX. System ini menggunakan department-based user structure dengan format penomoran surat yang telah diperbarui.

## Technology Stack (Updated)

### Backend Framework
```yaml
Framework: Laravel 12
PHP Version: 8.3+
Database: MySQL 8.0+
Cache: Redis 7.0+
Queue: Redis-based queues
Authentication: Laravel Sanctum
API: RESTful API design
```

### Frontend Framework (Herozi Template)
```yaml
Template: Herozi Laravel 12 Admin Dashboard
CSS Framework: Bootstrap 5.3+
JavaScript: Vanilla JS + jQuery
Icons: Remix Icons + Bootstrap Icons
Build Tool: Laravel Vite
HTTP Client: Axios
Components: Pre-built Herozi components
```

### Template Structure Reference
```
/data/docker-data/nosurat-v4/Herozi_Laravel_v1.0.0/Admin/
├── resources/
│   ├── views/               # Blade templates (MUST USE THESE)
│   │   ├── partials/        # Reusable components
│   │   │   ├── Layouts/     # Master layouts
│   │   │   ├── sidebar.blade.php
│   │   │   ├── header.blade.php
│   │   │   └── footer.blade.php
│   │   ├── auth-*.blade.php # Authentication pages
│   │   ├── apps-*.blade.php # Application pages
│   │   ├── ui-*.blade.php   # UI components
│   │   └── index.blade.php  # Dashboard
│   ├── assets/              # CSS/JS/Libraries
│   │   ├── css/
│   │   ├── js/
│   │   ├── libs/            # Third-party libraries
│   │   └── scss/            # SCSS source files
│   └── css/app.css          # Compiled CSS
└── public/                  # Static assets
```

## Updated System Architecture

### 1. Multi-Organization Structure (Department-Based)

```mermaid
graph TB
    subgraph "Organizations"
        YTP[YTP - Yapindo Transportama]
        PBA[PBA - Pinastika Berkah Andalan]
    end

    subgraph "Department Structure (Primary)"
        YTP_HRD[YTP - HRD Department]
        YTP_FIN[YTP - Finance Department]
        YTP_OPS[YTP - Operations Department]
        PBA_ADM[PBA - Administration Department]
        PBA_MKT[PBA - Marketing Department]
    end

    subgraph "Users Assignment"
        USER1[User belongs to Department]
        USER2[User assigned to Branch (optional)]
    end

    YTP --> YTP_HRD
    YTP --> YTP_FIN
    YTP --> YTP_OPS
    PBA --> PBA_ADM
    PBA --> PBA_MKT
    
    YTP_HRD --> USER1
    USER1 --> USER2
```

### 2. Updated Letter Numbering System

**Format**: `{5 angka}/{3 huruf kode surat}/{3 huruf dept}/{3 huruf cabang}/{romawi bulan}/{4 tahun}`

**Flow**:
```mermaid
sequenceDiagram
    participant U as User
    participant S as Letter Service
    participant N as Numbering Service
    participant D as Database
    
    U->>S: Create Letter Request
    S->>N: Generate Letter Number
    N->>D: Get/Update Counter (per dept per org)
    N->>N: Format: 00001/SKP/HRD/JKT/I/2026
    N->>S: Return Number + Management Code
    S->>D: Save Letter with Number
    S->>U: Letter Created Successfully
```

### 3. Application Layers (Laravel 12)

#### Models Layer (Eloquent ORM)
```php
// Updated model relationships
Organization::class
├── hasMany(Department::class)
├── hasMany(Branch::class)
├── hasMany(User::class)
├── hasMany(LetterType::class)
└── hasMany(Letter::class)

Department::class  // PRIMARY user assignment
├── belongsTo(Organization::class)
├── hasMany(User::class)     // Users belong to departments
├── hasMany(Position::class)
└── hasMany(Letter::class)

User::class
├── belongsTo(Organization::class)
├── belongsTo(Department::class)  // PRIMARY relationship
├── belongsTo(Branch::class)      // OPTIONAL relationship
├── belongsTo(Position::class)
└── hasMany(Letter::class)

Letter::class
├── belongsTo(Organization::class)
├── belongsTo(Department::class)  // For numbering
├── belongsTo(Branch::class)      // For numbering
├── belongsTo(LetterType::class)  // NEW: Letter type management
├── belongsTo(User::class, 'from_user_id')
└── belongsTo(User::class, 'created_by')
```

#### Controllers Layer (API + Web)
```php
// API Controllers (RESTful)
Api/OrganizationController::class
Api/DepartmentController::class
Api/UserController::class
Api/LetterController::class
Api/LetterTypeController::class

// Web Controllers (Herozi Views)
Web/DashboardController::class
Web/LetterManagementController::class
Web/UserManagementController::class
Web/DepartmentManagementController::class
Web/LetterTypeManagementController::class
```

#### Services Layer
```php
Services/LetterNumberingService::class    // NEW numbering format
Services/LetterManagementService::class
Services/UserManagementService::class
Services/DepartmentManagementService::class
Services/LetterTypeManagementService::class  // NEW
Services/AuthenticationService::class
Services/MigrationService::class
```

## Herozi Template Integration

### 1. Layout Structure
```blade
{{-- resources/views/partials/Layouts/master.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.title-meta', ['title' => $title ?? 'NoSurat v4.0'])
    @include('partials.head-css')
</head>
<body>
    {{-- Preloader --}}
    @include('partials.preloader')
    
    {{-- Main Wrapper --}}
    <div class="main-wrapper">
        {{-- Header --}}
        @include('partials.header')
        
        {{-- Sidebar --}}
        @include('partials.sidebar')
        
        {{-- Main Content --}}
        <div class="main-content">
            <div class="page-content">
                <div class="container-fluid">
                    {{-- Breadcrumb --}}
                    @include('partials.breadcrumb')
                    
                    {{-- Page Content --}}
                    @yield('content')
                </div>
            </div>
            @include('partials.footer')
        </div>
    </div>
    
    {{-- Scripts --}}
    @include('partials.vendor-scripts')
    @yield('script')
</body>
</html>
```

### 2. NoSurat Specific Views (Using Herozi Components)

#### Dashboard View
```blade
{{-- resources/views/nosurat/dashboard.blade.php --}}
@extends('partials.Layouts.master')

@section('title', 'Dashboard - NoSurat v4.0')

@section('content')
{{-- Dashboard Cards --}}
<div class="row">
    <div class="col-xl-3 col-md-6">
        <div class="card card-h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <span class="text-muted mb-3 lh-1 d-block text-truncate">Total Letters</span>
                        <h4 class="mb-3">
                            <span class="counter-value" data-target="{{ $totalLetters }}">{{ $totalLetters }}</span>
                        </h4>
                    </div>
                    <div class="flex-shrink-0 text-end dash-widget">
                        <div id="mini-chart1" data-colors='["--bs-primary"]' class="apex-charts"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="card card-h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <span class="text-muted mb-3 lh-1 d-block text-truncate">Pending Approval</span>
                        <h4 class="mb-3">
                            <span class="counter-value" data-target="{{ $pendingApproval }}">{{ $pendingApproval }}</span>
                        </h4>
                    </div>
                    <div class="flex-shrink-0 text-end dash-widget">
                        <div id="mini-chart2" data-colors='["--bs-warning"]' class="apex-charts"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Recent Letters Table --}}
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0">Recent Letters</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-nowrap table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Number</th>
                                <th>Type</th>
                                <th>Subject</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentLetters as $letter)
                            <tr>
                                <td><span class="fw-medium">{{ $letter->number }}</span></td>
                                <td>
                                    <span class="badge" style="background-color: {{ $letter->letterType->color }}">
                                        {{ $letter->letterType->code }}
                                    </span>
                                </td>
                                <td>{{ Str::limit($letter->subject, 50) }}</td>
                                <td>{{ $letter->department->name }}</td>
                                <td>
                                    <span class="badge bg-{{ $letter->status_color }}">
                                        {{ ucfirst($letter->status) }}
                                    </span>
                                </td>
                                <td>{{ $letter->letter_date->format('d M Y') }}</td>
                                <td>
                                    <div class="dropdown">
                                        <a href="#" class="dropdown-toggle btn btn-light btn-sm" data-bs-toggle="dropdown">
                                            <i class="ri-more-fill"></i>
                                        </a>
                                        <div class="dropdown-menu">
                                            <a class="dropdown-item" href="{{ route('letters.show', $letter->id) }}">
                                                <i class="ri-eye-fill align-bottom me-2"></i> View
                                            </a>
                                            <a class="dropdown-item" href="{{ route('letters.edit', $letter->id) }}">
                                                <i class="ri-pencil-fill align-bottom me-2"></i> Edit
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
{{-- Dashboard specific scripts --}}
<script src="{{ URL::asset('assets/libs/apexcharts/apexcharts.min.js') }}"></script>
<script src="{{ URL::asset('assets/js/pages/dashboard-ecommerce.init.js') }}"></script>
@endsection
```

#### Letter Management Views
```blade
{{-- resources/views/nosurat/letters/index.blade.php --}}
@extends('partials.Layouts.master')

@section('title', 'Letter Management')

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h5 class="card-title mb-0 flex-grow-1">Letters</h5>
                    <div class="flex-shrink-0">
                        <a href="{{ route('letters.create') }}" class="btn btn-primary">
                            <i class="ri-add-line align-bottom me-1"></i> Create Letter
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                {{-- Filters --}}
                <div class="row g-3 mb-4">
                    <div class="col-sm-auto">
                        <select class="form-select" id="status-filter">
                            <option value="">All Status</option>
                            <option value="draft">Draft</option>
                            <option value="pending_approval">Pending Approval</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="col-sm-auto">
                        <select class="form-select" id="type-filter">
                            <option value="">All Types</option>
                            @foreach($letterTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-auto">
                        <input type="text" class="form-control" id="search-input" placeholder="Search letters...">
                    </div>
                </div>

                {{-- DataTable --}}
                <div class="table-responsive">
                    <table id="letters-table" class="table table-striped table-nowrap align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Number</th>
                                <th>Type</th>
                                <th>Subject</th>
                                <th>Department</th>
                                <th>From</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
@include('partials.datatable-script')
<script>
$(document).ready(function() {
    $('#letters-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("api.letters.index") }}',
            data: function(d) {
                d.status = $('#status-filter').val();
                d.letter_type_id = $('#type-filter').val();
                d.search = $('#search-input').val();
            }
        },
        columns: [
            { data: 'number', name: 'number' },
            { data: 'letter_type', name: 'letter_type.name' },
            { data: 'subject', name: 'subject' },
            { data: 'department', name: 'department.name' },
            { data: 'from_user', name: 'fromUser.first_name' },
            { data: 'status', name: 'status' },
            { data: 'letter_date', name: 'letter_date' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false }
        ],
        order: [[6, 'desc']]
    });

    // Filter events
    $('#status-filter, #type-filter').change(function() {
        $('#letters-table').DataTable().ajax.reload();
    });

    $('#search-input').on('keyup', function() {
        $('#letters-table').DataTable().ajax.reload();
    });
});
</script>
@endsection
```

### 3. API Routes (RESTful)
```php
// routes/api.php
Route::middleware(['auth:sanctum'])->group(function () {
    // Organizations
    Route::apiResource('organizations', OrganizationController::class);
    
    // Departments
    Route::apiResource('departments', DepartmentController::class);
    Route::get('organizations/{organization}/departments', [DepartmentController::class, 'byOrganization']);
    
    // Users (Department-based)
    Route::apiResource('users', UserController::class);
    Route::get('departments/{department}/users', [UserController::class, 'byDepartment']);
    
    // Letter Types
    Route::apiResource('letter-types', LetterTypeController::class);
    Route::get('organizations/{organization}/letter-types', [LetterTypeController::class, 'byOrganization']);
    
    // Letters (Updated numbering)
    Route::apiResource('letters', LetterController::class);
    Route::post('letters/{letter}/approve', [LetterController::class, 'approve']);
    Route::post('letters/{letter}/reject', [LetterController::class, 'reject']);
    Route::get('letters/{letter}/preview-number', [LetterController::class, 'previewNumber']);
});
```

### 4. Web Routes (Herozi Views)
```php
// routes/web.php
Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Letter Management
    Route::resource('letters', LetterManagementController::class);
    Route::get('letters/{letter}/print', [LetterManagementController::class, 'print'])->name('letters.print');
    
    // User Management
    Route::resource('users', UserManagementController::class);
    Route::get('users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('users.reset-password');
    
    // Department Management
    Route::resource('departments', DepartmentManagementController::class);
    
    // Letter Type Management (NEW)
    Route::resource('letter-types', LetterTypeManagementController::class);
    
    // Settings
    Route::get('settings', [SettingsController::class, 'index'])->name('settings');
    Route::post('settings', [SettingsController::class, 'update'])->name('settings.update');
});
```

## Security Architecture

### 1. Authentication (Laravel Sanctum)
```php
// API Authentication
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::post('/auth/refresh', [AuthController::class, 'refresh'])->middleware('auth:sanctum');
Route::post('/auth/mfa/verify', [AuthController::class, 'verifyMFA']);

// Web Authentication (Laravel Breeze/Fortify)
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
```

### 2. Authorization (Department-based)
```php
// app/Policies/LetterPolicy.php
class LetterPolicy
{
    public function view(User $user, Letter $letter): bool
    {
        // Users can view letters from their organization
        return $user->organization_id === $letter->organization_id;
    }
    
    public function create(User $user): bool
    {
        // Users can create letters in their department
        return $user->is_active && $user->department_id;
    }
    
    public function update(User $user, Letter $letter): bool
    {
        // Users can edit their own letters or if they're department head
        return $letter->created_by === $user->id || 
               $user->id === $letter->department->head_user_id ||
               in_array($letter->status, ['draft', 'rejected']);
    }
    
    public function approve(User $user, Letter $letter): bool
    {
        // Department heads and higher hierarchy can approve
        return $user->position->hierarchy_level <= 3 &&
               $user->organization_id === $letter->organization_id;
    }
}
```

## Deployment Architecture

### 1. Laravel 12 + Herozi Deployment
```yaml
# docker-compose.yml (Updated)
services:
  app:
    build:
      context: .
      dockerfile: Dockerfile
    volumes:
      - ./Herozi_Laravel_v1.0.0/Admin:/var/www/html
    environment:
      - APP_ENV=production
      - APP_KEY=${APP_KEY}
      - DB_HOST=mysql
      - REDIS_HOST=redis
    depends_on:
      - mysql
      - redis
  
  mysql:
    image: mysql:8.0
    environment:
      MYSQL_DATABASE: nosurat_v4
      MYSQL_USER: nosurat
      MYSQL_PASSWORD: ${DB_PASSWORD}
    volumes:
      - mysql_data:/var/lib/mysql
  
  redis:
    image: redis:alpine
    volumes:
      - redis_data:/data
```

### 2. Asset Compilation (Vite)
```javascript
// vite.config.js (Herozi template)
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/assets/scss/app.scss',
                'resources/assets/js/app.js'
            ],
            refresh: true,
        }),
    ],
    build: {
        outDir: 'public/build',
    }
});
```

---
**Document Version**: 2.0 (Updated)  
**Last Updated**: January 9, 2026  
**Laravel Version**: 12  
**Template**: Herozi Admin Dashboard  
**Status**: Ready for Development