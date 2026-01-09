# NoSurat v4.0 - Development Prompt & Implementation Guide

## 🚀 **DEVELOPMENT PROMPT - NoSurat v4.0**

**Project**: Document Management System Upgrade  
**Framework**: Laravel 12 + Herozi Admin Dashboard Template  
**Source Template**: `/data/docker-data/nosurat-v4/Herozi_Laravel_v1.0.0/Admin/`  
**Target**: `/data/docker-data/nosurat-v4/` (SEPARATE from v3)  
**Requirements**: CRITICAL - Do NOT disturb NoSurat v3 in any way

---

## 📋 **PROJECT REQUIREMENTS SUMMARY**

### 1. **Core Structure Changes**
- **Users belong to DEPARTMENTS, not branches** (primary relationship)
- **New Letter Numbering Format**: `{5 angka nomor urut}/{3 huruf kode surat}/{3 huruf kode departemen}/{3 huruf kode cabang}/{angka romawi bulan}/{4 angka tahun}`
- **Management Codes**: Every entity has a 3-character management code for tracking
- **Letter Types Management**: Complete CRUD for letter types with codes

### 2. **Database Requirements**
- **Multi-organization**: YTP and PBA support
- **Department-based user assignment** (users.department_id is PRIMARY)
- **Letter numbering per department per organization per year**
- **Management codes for all entities** (organizations, departments, branches, positions, users, letter_types)
- **Letter types table** with organization-specific types

### 3. **UI/UX Requirements**
- **MUST use Herozi template**: `/data/docker-data/nosurat-v4/Herozi_Laravel_v1.0.0/Admin/resources/views/`
- **All layouts from**: `partials/Layouts/master.blade.php`
- **Use Herozi components**: Forms, tables, cards, modals from existing views
- **Bootstrap 5 + Remix Icons** (already included in Herozi)

### 4. **Technical Stack**
- **Laravel 12** (latest)
- **PHP 8.3+**
- **MySQL 8.0+**
- **Redis** (caching & sessions)
- **Herozi Admin Template** (pre-installed)

---

## 🎯 **DEVELOPMENT TASKS**

### **Phase 1: Laravel 12 Project Setup (Week 1)**

#### Task 1.1: Initialize Laravel 12 Project
```bash
# In /data/docker-data/nosurat-v4/ (NOT in v3 directory!)
composer create-project laravel/laravel nosurat-v4-app
cd nosurat-v4-app

# Install required packages
composer require laravel/sanctum predis/predis laravel/telescope
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
```

#### Task 1.2: Copy Herozi Template Resources
```bash
# Copy from extracted Herozi template to new Laravel project
cp -r /data/docker-data/nosurat-v4/Herozi_Laravel_v1.0.0/Admin/resources/* ./resources/
cp -r /data/docker-data/nosurat-v4/Herozi_Laravel_v1.0.0/Admin/public/* ./public/
cp /data/docker-data/nosurat-v4/Herozi_Laravel_v1.0.0/Admin/package.json ./
cp /data/docker-data/nosurat-v4/Herozi_Laravel_v1.0.0/Admin/vite.config.js ./
```

#### Task 1.3: Configure Environment
```env
# .env file
APP_NAME="NoSurat v4.0"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8080  # Different port from v3

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=nosurat_v4  # Different database from v3
DB_USERNAME=nosurat_v4
DB_PASSWORD=secure_password

CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

REDIS_HOST=redis
REDIS_PORT=6379
```

### **Phase 2: Database Implementation (Week 2)**

#### Task 2.1: Create Migrations (Use Updated Database Design)
Reference: `/data/docker-data/nosurat-v4/docs/03_DATABASE_DESIGN_UPDATED.md`

```bash
# Create all migrations
php artisan make:migration create_organizations_table
php artisan make:migration create_departments_table
php artisan make:migration create_branches_table
php artisan make:migration create_positions_table
php artisan make:migration create_letter_types_table
php artisan make:migration create_users_table
php artisan make:migration create_letters_table
php artisan make:migration create_letter_numbering_configs_table
```

**CRITICAL**: Follow exact table structure from updated database design document.

#### Task 2.2: Create Eloquent Models
```bash
php artisan make:model Organization
php artisan make:model Department
php artisan make:model Branch
php artisan make:model Position
php artisan make:model LetterType  # NEW
php artisan make:model User
php artisan make:model Letter
php artisan make:model LetterNumberingConfig  # NEW
```

**Key Relationships**:
- `User belongsTo Department` (PRIMARY relationship)
- `User belongsTo Branch` (OPTIONAL relationship)
- `Letter belongsTo LetterType` (NEW relationship)

#### Task 2.3: Create Seeders
```bash
php artisan make:seeder OrganizationSeeder
php artisan make:seeder DepartmentSeeder
php artisan make:seeder BranchSeeder
php artisan make:seeder LetterTypeSeeder  # NEW
php artisan make:seeder PositionSeeder
php artisan make:seeder UserSeeder
```

### **Phase 3: Core Services (Week 3)**

#### Task 3.1: Letter Numbering Service
```bash
php artisan make:service LetterNumberingService
```

**Requirements**:
- Format: `{5 angka}/{3 huruf kode surat}/{3 huruf dept}/{3 huruf cabang}/{romawi bulan}/{4 tahun}`
- Counter per department per organization per year
- Generate management codes for tracking

#### Task 3.2: Letter Management Service
```bash
php artisan make:service LetterManagementService
```

#### Task 3.3: User Management Service
```bash
php artisan make:service UserManagementService
```

### **Phase 4: API Controllers (Week 4)**

#### Task 4.1: Create API Controllers
```bash
php artisan make:controller Api/OrganizationController --api
php artisan make:controller Api/DepartmentController --api
php artisan make:controller Api/UserController --api
php artisan make:controller Api/LetterTypeController --api  # NEW
php artisan make:controller Api/LetterController --api
```

#### Task 4.2: API Routes
File: `routes/api.php`
- RESTful routes for all resources
- Department-based filtering for users
- Organization-based filtering for departments and letter types

### **Phase 5: Web Controllers & Herozi Views (Week 5-6)**

#### Task 5.1: Create Web Controllers
```bash
php artisan make:controller Web/DashboardController
php artisan make:controller Web/LetterManagementController --resource
php artisan make:controller Web/UserManagementController --resource
php artisan make:controller Web/DepartmentManagementController --resource
php artisan make:controller Web/LetterTypeManagementController --resource  # NEW
```

#### Task 5.2: Create Views Using Herozi Template

**CRITICAL**: All views MUST use components from:
`/data/docker-data/nosurat-v4/Herozi_Laravel_v1.0.0/Admin/resources/views/`

**Views to Create**:

1. **Dashboard** (`resources/views/nosurat/dashboard.blade.php`)
   - Extend: `partials.Layouts.master`
   - Use dashboard cards from `index.blade.php`
   - Show letters statistics, pending approvals

2. **Letter Management** (`resources/views/nosurat/letters/`)
   - `index.blade.php` - List with DataTables (use `ui-tables-datatables.blade.php` reference)
   - `create.blade.php` - Create form (use `ui-form-elements.blade.php` reference)
   - `edit.blade.php` - Edit form
   - `show.blade.php` - Letter view/print

3. **User Management** (`resources/views/nosurat/users/`)
   - `index.blade.php` - User list
   - `create.blade.php` - User creation form
   - `edit.blade.php` - User edit form
   - `show.blade.php` - User profile

4. **Department Management** (`resources/views/nosurat/departments/`)
   - `index.blade.php` - Department list
   - `create.blade.php` - Department form
   - `edit.blade.php` - Department edit

5. **Letter Type Management** (`resources/views/nosurat/letter-types/`) **NEW**
   - `index.blade.php` - Letter types list
   - `create.blade.php` - Create letter type
   - `edit.blade.php` - Edit letter type

#### Task 5.3: Customize Sidebar Navigation

Edit: `resources/views/partials/sidebar.blade.php`

Add NoSurat menu items:
```blade
<li class="nav-item">
    <a class="nav-link menu-link" href="{{ route('dashboard') }}">
        <i class="ri-dashboard-2-line"></i> <span>Dashboard</span>
    </a>
</li>

<li class="nav-item">
    <a class="nav-link menu-link" href="#sidebarLetters" data-bs-toggle="collapse">
        <i class="ri-file-text-line"></i> <span>Letter Management</span>
    </a>
    <div class="collapse menu-dropdown" id="sidebarLetters">
        <ul class="nav nav-sm flex-column">
            <li class="nav-item">
                <a href="{{ route('letters.index') }}" class="nav-link">All Letters</a>
            </li>
            <li class="nav-item">
                <a href="{{ route('letters.create') }}" class="nav-link">Create Letter</a>
            </li>
            <li class="nav-item">
                <a href="{{ route('letter-types.index') }}" class="nav-link">Letter Types</a>
            </li>
        </ul>
    </div>
</li>

<li class="nav-item">
    <a class="nav-link menu-link" href="#sidebarAdmin" data-bs-toggle="collapse">
        <i class="ri-settings-3-line"></i> <span>Administration</span>
    </a>
    <div class="collapse menu-dropdown" id="sidebarAdmin">
        <ul class="nav nav-sm flex-column">
            <li class="nav-item">
                <a href="{{ route('users.index') }}" class="nav-link">Users</a>
            </li>
            <li class="nav-item">
                <a href="{{ route('departments.index') }}" class="nav-link">Departments</a>
            </li>
        </ul>
    </div>
</li>
```

### **Phase 6: Authentication & Authorization (Week 7)**

#### Task 6.1: Authentication Setup
```bash
composer require laravel/breeze
php artisan breeze:install blade
```

#### Task 6.2: Customize Auth Views with Herozi
- Use `auth-signin.blade.php` from Herozi as reference
- Customize login form to match Herozi design

#### Task 6.3: Policies
```bash
php artisan make:policy OrganizationPolicy
php artisan make:policy DepartmentPolicy
php artisan make:policy UserPolicy
php artisan make:policy LetterPolicy
php artisan make:policy LetterTypePolicy
```

**Department-based authorization**:
- Users can only access their organization data
- Users can manage their department users (if department head)
- Hierarchical approval system

### **Phase 7: Frontend Assets & Integration (Week 8)**

#### Task 7.1: Asset Compilation
```bash
npm install
npm run build
```

#### Task 7.2: JavaScript Integration
- Use existing Herozi JS libraries
- DataTables for letter and user lists
- Form validation
- AJAX for dynamic forms

#### Task 7.3: SCSS Customization
Edit: `resources/assets/scss/custom/_custom-variables.scss`
- Brand colors for YTP and PBA
- Custom styling for letter statuses

### **Phase 8: Testing & Documentation (Week 9)**

#### Task 8.1: Feature Testing
```bash
php artisan make:test LetterManagementTest
php artisan make:test UserManagementTest
php artisan make:test DepartmentManagementTest
php artisan make:test LetterTypeManagementTest
```

#### Task 8.2: API Testing
```bash
php artisan make:test Api/LetterApiTest
php artisan make:test Api/UserApiTest
```

---

## 🔧 **IMPLEMENTATION GUIDELINES**

### **1. File Structure**
```
/data/docker-data/nosurat-v4/nosurat-v4-app/  # New Laravel app
├── app/
│   ├── Models/
│   │   ├── Organization.php
│   │   ├── Department.php
│   │   ├── User.php (department-based)
│   │   ├── LetterType.php (NEW)
│   │   └── Letter.php (updated numbering)
│   ├── Http/Controllers/
│   │   ├── Api/
│   │   └── Web/
│   ├── Services/
│   │   └── LetterNumberingService.php (NEW format)
│   └── Policies/
├── resources/views/nosurat/  # NoSurat specific views
├── database/migrations/      # Updated schema
└── routes/
    ├── api.php              # RESTful API
    └── web.php              # Herozi web routes
```

### **2. Critical Rules**

#### **MUST DO**:
✅ Use department-based user structure (users belong to departments)  
✅ Implement new letter numbering format exactly as specified  
✅ Use Herozi template components for ALL views  
✅ Create separate database (nosurat_v4, NOT nosurat_v3)  
✅ Add management codes to all entities  
✅ Implement letter types management  

#### **MUST NOT DO**:
❌ Touch NoSurat v3 files in any way  
❌ Use same database as v3  
❌ Use same ports as v3  
❌ Create custom UI components (use Herozi)  
❌ Modify Herozi core files  

### **3. Code Examples**

#### User Model (Department-based)
```php
class User extends Authenticatable
{
    protected $fillable = [
        'organization_id', 'department_id', 'branch_id', 'position_id',
        'username', 'email', 'password', 'management_code',
        'first_name', 'last_name', 'is_active'
    ];

    // PRIMARY relationship
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    // OPTIONAL relationship
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
```

#### Letter Numbering Service
```php
class LetterNumberingService
{
    public function generateLetterNumber(
        int $organizationId,
        int $departmentId,
        int $branchId,
        int $letterTypeId,
        DateTime $letterDate
    ): array {
        // Format: 00001/SKP/HRD/JKT/I/2026
        // Return: ['number' => '...', 'sequential_number' => 1, 'management_code' => '...']
    }
}
```

#### Herozi View Structure
```blade
@extends('partials.Layouts.master')

@section('title', 'Letters')

@section('content')
<div class="container-fluid">
    {{-- Use Herozi card component --}}
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Letters</h4>
        </div>
        <div class="card-body">
            {{-- Use Herozi table component --}}
        </div>
    </div>
</div>
@endsection

@section('script')
{{-- Include Herozi scripts --}}
@endsection
```

---

## 📊 **SUCCESS METRICS**

### **Phase Completion Criteria**

✅ **Phase 1**: Laravel 12 project running with Herozi template  
✅ **Phase 2**: Database migrations working with updated schema  
✅ **Phase 3**: Letter numbering service generating correct format  
✅ **Phase 4**: API endpoints returning correct department-based data  
✅ **Phase 5**: All Herozi views displaying and working correctly  
✅ **Phase 6**: Authentication and authorization working  
✅ **Phase 7**: Frontend assets compiled and interactive  
✅ **Phase 8**: All tests passing, documentation updated  

### **Final Acceptance Criteria**

1. ✅ **Letter numbering** follows exact format: `00001/SKP/HRD/JKT/I/2026`
2. ✅ **Users are department-based** (primary relationship to departments)
3. ✅ **All views use Herozi components** (no custom UI)
4. ✅ **NoSurat v3 untouched** and still working
5. ✅ **Management codes** implemented for all entities
6. ✅ **Letter types management** fully functional
7. ✅ **Multi-organization** support (YTP & PBA) working

---

## 🚀 **START DEVELOPMENT COMMAND**

```bash
# Execute in this exact order:
cd /data/docker-data/nosurat-v4/
composer create-project laravel/laravel nosurat-v4-app
cd nosurat-v4-app
composer require laravel/sanctum predis/predis laravel/telescope
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"

# Copy Herozi resources
cp -r ../Herozi_Laravel_v1.0.0/Admin/resources/* ./resources/
cp -r ../Herozi_Laravel_v1.0.0/Admin/public/assets ./public/
cp ../Herozi_Laravel_v1.0.0/Admin/package.json ./
cp ../Herozi_Laravel_v1.0.0/Admin/vite.config.js ./

# Set up environment
cp .env.example .env
php artisan key:generate

# Install frontend dependencies
npm install

echo "✅ NoSurat v4.0 Laravel 12 project initialized!"
echo "📁 Project location: /data/docker-data/nosurat-v4/nosurat-v4-app/"
echo "📚 Follow the phase-by-phase development guide above"
```

---

**🎯 Ready to start development! Follow the phases sequentially for successful implementation.**