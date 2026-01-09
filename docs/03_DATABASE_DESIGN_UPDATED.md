# NoSurat v4.0 - Updated Database Design (Laravel 12)

## Database Architecture Overview

NoSurat v4.0 menggunakan **Laravel 12** dengan MySQL 8.0+ yang mendukung multiple organizations (YTP & PBA) dengan department-based user structure dan format penomoran surat baru.

## Updated Requirements

1. **Department and User Structure**: Users belongs to departments, NOT branches
2. **New Letter Numbering Format**: `{5 angka nomor urut perdepartemen per perusahaan}/{3 huruf kode surat}/{3 huruf kode departemen}/{3 huruf kode cabang}/{angka romawi bulan}/{4 angka tahun}`
3. **Management Codes**: Setiap entitas memiliki kode management untuk tracking
4. **Letter Types Management**: Pengelolaan jenis surat dengan kodenya
5. **Laravel 12 + Herozi Template**: UI menggunakan Herozi admin template

## Database Schema Design (Updated)

### Core Tables Structure

#### 1. Organizations Table
```sql
CREATE TABLE organizations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(3) UNIQUE NOT NULL COMMENT 'Organization code (YTP, PBA)',
    name VARCHAR(100) NOT NULL COMMENT 'Short name',
    full_name VARCHAR(255) NOT NULL COMMENT 'Full company name',
    logo_path VARCHAR(500) NULL COMMENT 'Company logo file path',
    address TEXT NULL COMMENT 'Company address',
    phone VARCHAR(50) NULL COMMENT 'Contact phone',
    email VARCHAR(100) NULL COMMENT 'Contact email',
    settings JSON NULL COMMENT 'Organization-specific settings',
    management_code VARCHAR(3) UNIQUE NOT NULL COMMENT 'Management code for letters',
    is_active BOOLEAN DEFAULT TRUE COMMENT 'Organization status',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    INDEX idx_organizations_code (code),
    INDEX idx_organizations_management_code (management_code),
    INDEX idx_organizations_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Data
INSERT INTO organizations VALUES 
(1, 'YTP', 'Yapindo Transportama', 'PT Yapindo Transportama', NULL, 'Jakarta', '021-1234567', 'info@ytp.co.id', '{"timezone":"Asia/Jakarta"}', 'YTP', TRUE, NOW(), NOW(), NULL),
(2, 'PBA', 'Pinastika Berkah Andalan', 'PT Pinastika Berkah Andalan', NULL, 'Jakarta', '021-7654321', 'info@pba.co.id', '{"timezone":"Asia/Jakarta"}', 'PBA', TRUE, NOW(), NOW(), NULL);
```

#### 2. Departments Table (Updated Structure)
```sql
CREATE TABLE departments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    parent_id BIGINT UNSIGNED NULL COMMENT 'For hierarchical departments',
    code VARCHAR(3) NOT NULL COMMENT 'Department code (3 letters)',
    name VARCHAR(100) NOT NULL COMMENT 'Department name',
    description TEXT NULL COMMENT 'Department description',
    head_user_id BIGINT UNSIGNED NULL COMMENT 'Department head',
    management_code VARCHAR(3) UNIQUE NOT NULL COMMENT 'Management code for letters',
    letter_counter INT UNSIGNED DEFAULT 0 COMMENT 'Current letter counter per year per organization',
    counter_reset_year YEAR DEFAULT NULL COMMENT 'Last counter reset year',
    settings JSON NULL COMMENT 'Department-specific settings',
    is_active BOOLEAN DEFAULT TRUE COMMENT 'Department status',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES departments(id) ON DELETE SET NULL,
    FOREIGN KEY (head_user_id) REFERENCES users(id) ON DELETE SET NULL,
    
    UNIQUE KEY uk_departments_org_code (organization_id, code),
    UNIQUE KEY uk_departments_management_code (management_code),
    INDEX idx_departments_org (organization_id),
    INDEX idx_departments_parent (parent_id),
    INDEX idx_departments_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Data
INSERT INTO departments VALUES 
(1, 1, NULL, 'HRD', 'Human Resources', 'Human Resources Department', NULL, 'HRD', 0, NULL, '{}', TRUE, NOW(), NOW(), NULL),
(2, 1, NULL, 'FIN', 'Finance', 'Finance Department', NULL, 'FIN', 0, NULL, '{}', TRUE, NOW(), NOW(), NULL),
(3, 1, NULL, 'OPS', 'Operations', 'Operations Department', NULL, 'OPS', 0, NULL, '{}', TRUE, NOW(), NOW(), NULL),
(4, 2, NULL, 'ADM', 'Administration', 'Administration Department', NULL, 'ADM', 0, NULL, '{}', TRUE, NOW(), NOW(), NULL),
(5, 2, NULL, 'MKT', 'Marketing', 'Marketing Department', NULL, 'MKT', 0, NULL, '{}', TRUE, NOW(), NOW(), NULL);
```

#### 3. Branches Table
```sql
CREATE TABLE branches (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(3) NOT NULL COMMENT 'Branch code (3 letters)',
    name VARCHAR(100) NOT NULL COMMENT 'Branch name',
    address TEXT NULL COMMENT 'Branch address',
    phone VARCHAR(50) NULL COMMENT 'Branch phone',
    email VARCHAR(100) NULL COMMENT 'Branch email',
    manager_user_id BIGINT UNSIGNED NULL COMMENT 'Branch manager',
    management_code VARCHAR(3) UNIQUE NOT NULL COMMENT 'Management code for letters',
    is_active BOOLEAN DEFAULT TRUE COMMENT 'Branch status',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (manager_user_id) REFERENCES users(id) ON DELETE SET NULL,
    
    UNIQUE KEY uk_branches_org_code (organization_id, code),
    UNIQUE KEY uk_branches_management_code (management_code),
    INDEX idx_branches_org (organization_id),
    INDEX idx_branches_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Data
INSERT INTO branches VALUES 
(1, 1, 'JKT', 'Jakarta Office', 'Jl. Sudirman No. 1, Jakarta', '021-1234567', 'jakarta@ytp.co.id', NULL, 'JKT', TRUE, NOW(), NOW(), NULL),
(2, 1, 'SBY', 'Surabaya Branch', 'Jl. Pemuda No. 2, Surabaya', '031-1234567', 'surabaya@ytp.co.id', NULL, 'SBY', TRUE, NOW(), NOW(), NULL),
(3, 2, 'HO', 'Head Office', 'Jl. Gatot Subroto No. 3, Jakarta', '021-7654321', 'headoffice@pba.co.id', NULL, 'HBO', TRUE, NOW(), NOW(), NULL),
(4, 2, 'BDG', 'Bandung Branch', 'Jl. Asia Afrika No. 4, Bandung', '022-7654321', 'bandung@pba.co.id', NULL, 'BDG', TRUE, NOW(), NOW(), NULL);
```

#### 4. Letter Types Table (New)
```sql
CREATE TABLE letter_types (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(3) UNIQUE NOT NULL COMMENT 'Letter type code (3 letters)',
    name VARCHAR(100) NOT NULL COMMENT 'Letter type name',
    description TEXT NULL COMMENT 'Type description',
    template_path VARCHAR(500) NULL COMMENT 'Default template file path',
    management_code VARCHAR(3) UNIQUE NOT NULL COMMENT 'Management code for numbering',
    requires_approval BOOLEAN DEFAULT TRUE COMMENT 'Requires approval workflow',
    approval_levels JSON NULL COMMENT 'Required approval hierarchy levels',
    color VARCHAR(7) DEFAULT '#6c757d' COMMENT 'Display color (hex)',
    is_active BOOLEAN DEFAULT TRUE COMMENT 'Type status',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    
    UNIQUE KEY uk_letter_types_code (code),
    UNIQUE KEY uk_letter_types_management_code (management_code),
    INDEX idx_letter_types_org (organization_id),
    INDEX idx_letter_types_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Data
INSERT INTO letter_types VALUES 
(1, 1, 'SKP', 'Surat Keputusan', 'Surat Keputusan Management', NULL, 'SKP', TRUE, '[3,2,1]', '#dc3545', TRUE, NOW(), NOW(), NULL),
(2, 1, 'SPT', 'Surat Perintah Tugas', 'Surat Perintah Tugas Karyawan', NULL, 'SPT', TRUE, '[4,3]', '#28a745', TRUE, NOW(), NOW(), NULL),
(3, 1, 'MEM', 'Memo Internal', 'Memo Internal Perusahaan', NULL, 'MEM', FALSE, '[]', '#ffc107', TRUE, NOW(), NOW(), NULL),
(4, 2, 'SPK', 'Surat Perjanjian Kerja', 'Surat Perjanjian Kerja', NULL, 'SPK', TRUE, '[2,1]', '#17a2b8', TRUE, NOW(), NOW(), NULL),
(5, 2, 'SRT', 'Surat Resmi', 'Surat Resmi Perusahaan', NULL, 'SRT', TRUE, '[3,2]', '#6f42c1', TRUE, NOW(), NOW(), NULL);
```

#### 5. Positions Table
```sql
CREATE TABLE positions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    department_id BIGINT UNSIGNED NULL COMMENT 'Department if position is department-specific',
    code VARCHAR(3) NOT NULL COMMENT 'Position code (3 letters)',
    name VARCHAR(100) NOT NULL COMMENT 'Position name',
    description TEXT NULL COMMENT 'Position description',
    hierarchy_level TINYINT UNSIGNED DEFAULT 10 COMMENT 'Lower number = higher authority',
    management_code VARCHAR(3) UNIQUE NOT NULL COMMENT 'Management code for letters',
    permissions JSON NULL COMMENT 'Position-specific permissions',
    is_active BOOLEAN DEFAULT TRUE COMMENT 'Position status',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    
    UNIQUE KEY uk_positions_org_code (organization_id, code),
    UNIQUE KEY uk_positions_management_code (management_code),
    INDEX idx_positions_org (organization_id),
    INDEX idx_positions_dept (department_id),
    INDEX idx_positions_hierarchy (hierarchy_level),
    INDEX idx_positions_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Data
INSERT INTO positions VALUES 
(1, 1, NULL, 'CEO', 'Chief Executive Officer', 'Direktur Utama', 1, 'CEO', '["all"]', TRUE, NOW(), NOW(), NULL),
(2, 1, NULL, 'DIR', 'Director', 'Direktur', 2, 'DIR', '["manage_departments","approve_letters"]', TRUE, NOW(), NOW(), NULL),
(3, 1, 1, 'HRM', 'HR Manager', 'Manager Human Resources', 3, 'HRM', '["manage_users","approve_hr_letters"]', TRUE, NOW(), NOW(), NULL),
(4, 1, 2, 'FMG', 'Finance Manager', 'Manager Finance', 3, 'FMG', '["manage_finance","approve_finance_letters"]', TRUE, NOW(), NOW(), NULL),
(5, 1, NULL, 'STF', 'Staff', 'Staff', 8, 'STF', '["create_letters"]', TRUE, NOW(), NOW(), NULL),
(6, 2, NULL, 'CEO', 'Chief Executive Officer', 'Direktur Utama PBA', 1, 'PC1', '["all"]', TRUE, NOW(), NOW(), NULL),
(7, 2, 4, 'ADM', 'Admin Manager', 'Manager Administration', 3, 'PA1', '["manage_admin","approve_admin_letters"]', TRUE, NOW(), NOW(), NULL);
```

#### 6. Users Table (Updated - Department-based)
```sql
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    department_id BIGINT UNSIGNED NOT NULL COMMENT 'PRIMARY department assignment - USERS BELONG TO DEPARTMENTS',
    branch_id BIGINT UNSIGNED NULL COMMENT 'Branch assignment (optional)',
    position_id BIGINT UNSIGNED NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL COMMENT 'Login username',
    email VARCHAR(100) UNIQUE NOT NULL COMMENT 'Email address',
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL COMMENT 'Hashed password',
    employee_id VARCHAR(50) NULL COMMENT 'Employee ID/NIP',
    first_name VARCHAR(50) NOT NULL COMMENT 'First name',
    last_name VARCHAR(50) NOT NULL COMMENT 'Last name',
    phone VARCHAR(20) NULL COMMENT 'Phone number',
    avatar_path VARCHAR(500) NULL COMMENT 'Profile picture path',
    hire_date DATE NULL COMMENT 'Employment start date',
    employment_status ENUM('active', 'inactive', 'terminated', 'suspended') DEFAULT 'active',
    employment_type ENUM('permanent', 'contract', 'intern', 'consultant') DEFAULT 'permanent',
    management_code VARCHAR(3) UNIQUE NOT NULL COMMENT 'User management code for tracking',
    is_super_admin BOOLEAN DEFAULT FALSE COMMENT 'Super admin flag (system-wide access)',
    is_admin BOOLEAN DEFAULT FALSE COMMENT 'Admin flag (organization-wide access)',
    is_active BOOLEAN DEFAULT TRUE COMMENT 'Account active status',
    mfa_enabled BOOLEAN DEFAULT FALSE COMMENT 'Multi-factor authentication',
    mfa_secret VARCHAR(100) NULL COMMENT 'TOTP secret key',
    last_login_at TIMESTAMP NULL COMMENT 'Last login timestamp',
    last_login_ip VARCHAR(45) NULL COMMENT 'Last login IP address',
    password_changed_at TIMESTAMP NULL COMMENT 'Last password change',
    failed_login_attempts TINYINT UNSIGNED DEFAULT 0 COMMENT 'Failed login count',
    locked_until TIMESTAMP NULL COMMENT 'Account lock expiry',
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
    FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE CASCADE,
    
    UNIQUE KEY uk_users_management_code (management_code),
    INDEX idx_users_org (organization_id),
    INDEX idx_users_dept (department_id),
    INDEX idx_users_branch (branch_id),
    INDEX idx_users_position (position_id),
    INDEX idx_users_employee_id (employee_id),
    INDEX idx_users_active (is_active),
    INDEX idx_users_last_login (last_login_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### 7. Letters Table (Updated Numbering Format)
```sql
CREATE TABLE letters (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    department_id BIGINT UNSIGNED NOT NULL,
    branch_id BIGINT UNSIGNED NULL COMMENT 'Branch for letter numbering',
    letter_type_id BIGINT UNSIGNED NOT NULL,
    number VARCHAR(100) NOT NULL COMMENT 'Generated letter number',
    sequential_number INT UNSIGNED NOT NULL COMMENT '5-digit sequential number per dept per org',
    subject TEXT NOT NULL COMMENT 'Letter subject',
    content LONGTEXT NOT NULL COMMENT 'Letter content/body',
    priority ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
    letter_date DATE NOT NULL COMMENT 'Official letter date',
    due_date DATE NULL COMMENT 'Due date if applicable',
    from_user_id BIGINT UNSIGNED NOT NULL COMMENT 'Letter creator/sender',
    to_recipients JSON NOT NULL COMMENT 'Letter recipients',
    cc_recipients JSON NULL COMMENT 'CC recipients',
    attachments JSON NULL COMMENT 'File attachments metadata',
    status ENUM('draft', 'pending_approval', 'approved', 'rejected', 'cancelled', 'archived') DEFAULT 'draft',
    requires_approval BOOLEAN DEFAULT TRUE,
    approved_by BIGINT UNSIGNED NULL,
    approved_at TIMESTAMP NULL,
    approval_notes TEXT NULL,
    classification ENUM('public', 'internal', 'confidential', 'secret') DEFAULT 'internal',
    tags JSON NULL COMMENT 'Letter tags for categorization',
    management_code VARCHAR(10) UNIQUE NOT NULL COMMENT 'Unique management tracking code',
    legacy_counter INT UNSIGNED NULL COMMENT 'For migration from v3',
    migrated_from VARCHAR(50) NULL COMMENT 'Migration source identifier',
    created_by BIGINT UNSIGNED NOT NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,\n    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,\n    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,\n    FOREIGN KEY (letter_type_id) REFERENCES letter_types(id) ON DELETE CASCADE,\n    FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE CASCADE,\n    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,\n    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,\n    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,\n    \n    UNIQUE KEY uk_letters_number (organization_id, number),\n    UNIQUE KEY uk_letters_management_code (management_code),\n    INDEX idx_letters_org_dept (organization_id, department_id),\n    INDEX idx_letters_status_date (status, letter_date),\n    INDEX idx_letters_type (letter_type_id),\n    INDEX idx_letters_from_user (from_user_id),\n    INDEX idx_letters_priority_due (priority, due_date)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n```\n\n### Letter Numbering System (Updated)\n\n**Format**: `{5 angka nomor urut perdepartemen per perusahaan}/{3 huruf kode surat}/{3 huruf kode departemen}/{3 huruf kode cabang}/{angka romawi bulan}/{4 angka tahun}`\n\n**Contoh**:\n- `00001/SKP/HRD/JKT/I/2026` (YTP - SK No. 1 dari HRD Jakarta Januari 2026)\n- `00002/SPT/FIN/SBY/II/2026` (YTP - SPT No. 2 dari Finance Surabaya Februari 2026)\n- `00001/SPK/ADM/HBO/III/2026` (PBA - SPK No. 1 dari Admin Head Office Maret 2026)\n\n#### Letter Numbering Config Table\n```sql\nCREATE TABLE letter_numbering_configs (\n    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,\n    organization_id BIGINT UNSIGNED NOT NULL,\n    department_id BIGINT UNSIGNED NOT NULL,\n    current_year YEAR NOT NULL,\n    current_counter INT UNSIGNED DEFAULT 0 COMMENT 'Current sequential number for the year',\n    last_reset_date DATE NULL COMMENT 'Last counter reset date',\n    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n    \n    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,\n    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,\n    \n    UNIQUE KEY uk_numbering_org_dept_year (organization_id, department_id, current_year),\n    INDEX idx_numbering_org_dept (organization_id, department_id)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n```\n\n## Laravel 12 Eloquent Models\n\n### Organization Model\n```php\n<?php\n// app/Models/Organization.php\nnamespace App\\Models;\n\nuse Illuminate\\Database\\Eloquent\\Factories\\HasFactory;\nuse Illuminate\\Database\\Eloquent\\Model;\nuse Illuminate\\Database\\Eloquent\\SoftDeletes;\nuse Illuminate\\Database\\Eloquent\\Relations\\HasMany;\n\nclass Organization extends Model\n{\n    use HasFactory, SoftDeletes;\n\n    protected $fillable = [\n        'code', 'name', 'full_name', 'logo_path',\n        'address', 'phone', 'email', 'settings',\n        'management_code', 'is_active'\n    ];\n\n    protected $casts = [\n        'settings' => 'array',\n        'is_active' => 'boolean',\n    ];\n\n    // Relationships\n    public function departments(): HasMany\n    {\n        return $this->hasMany(Department::class);\n    }\n\n    public function branches(): HasMany\n    {\n        return $this->hasMany(Branch::class);\n    }\n\n    public function users(): HasMany\n    {\n        return $this->hasMany(User::class);\n    }\n\n    public function letterTypes(): HasMany\n    {\n        return $this->hasMany(LetterType::class);\n    }\n\n    public function letters(): HasMany\n    {\n        return $this->hasMany(Letter::class);\n    }\n\n    // Scopes\n    public function scopeActive($query)\n    {\n        return $query->where('is_active', true);\n    }\n}\n```\n\n### User Model (Updated)\n```php\n<?php\n// app/Models/User.php\nnamespace App\\Models;\n\nuse Illuminate\\Database\\Eloquent\\Factories\\HasFactory;\nuse Illuminate\\Foundation\\Auth\\User as Authenticatable;\nuse Illuminate\\Notifications\\Notifiable;\nuse Illuminate\\Database\\Eloquent\\SoftDeletes;\nuse Laravel\\Sanctum\\HasApiTokens;\n\nclass User extends Authenticatable\n{\n    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;\n\n    protected $fillable = [\n        'organization_id', 'department_id', 'branch_id', 'position_id',\n        'username', 'email', 'password', 'employee_id',\n        'first_name', 'last_name', 'phone', 'avatar_path',\n        'hire_date', 'employment_status', 'employment_type',\n        'management_code', 'is_admin', 'is_active', 'mfa_enabled'\n    ];\n\n    protected $hidden = [\n        'password', 'remember_token', 'mfa_secret'\n    ];\n\n    protected $casts = [\n        'hire_date' => 'date',\n        'is_admin' => 'boolean',\n        'is_active' => 'boolean',\n        'mfa_enabled' => 'boolean',\n        'email_verified_at' => 'datetime',\n        'last_login_at' => 'datetime',\n        'password_changed_at' => 'datetime',\n        'locked_until' => 'datetime',\n    ];\n\n    // Relationships - USERS BELONG TO DEPARTMENTS\n    public function organization()\n    {\n        return $this->belongsTo(Organization::class);\n    }\n\n    public function department()\n    {\n        return $this->belongsTo(Department::class);\n    }\n\n    public function branch()\n    {\n        return $this->belongsTo(Branch::class);\n    }\n\n    public function position()\n    {\n        return $this->belongsTo(Position::class);\n    }\n\n    public function createdLetters()\n    {\n        return $this->hasMany(Letter::class, 'created_by');\n    }\n\n    public function fromLetters()\n    {\n        return $this->hasMany(Letter::class, 'from_user_id');\n    }\n\n    // Accessors\n    public function getFullNameAttribute()\n    {\n        return $this->first_name . ' ' . $this->last_name;\n    }\n\n    // Scopes\n    public function scopeActive($query)\n    {\n        return $query->where('is_active', true);\n    }\n\n    public function scopeByOrganization($query, $organizationId)\n    {\n        return $query->where('organization_id', $organizationId);\n    }\n\n    public function scopeByDepartment($query, $departmentId)\n    {\n        return $query->where('department_id', $departmentId);\n    }\n}\n```\n\n### Letter Model (Updated)\n```php\n<?php\n// app/Models/Letter.php\nnamespace App\\Models;\n\nuse Illuminate\\Database\\Eloquent\\Factories\\HasFactory;\nuse Illuminate\\Database\\Eloquent\\Model;\nuse Illuminate\\Database\\Eloquent\\SoftDeletes;\n\nclass Letter extends Model\n{\n    use HasFactory, SoftDeletes;\n\n    protected $fillable = [\n        'organization_id', 'department_id', 'branch_id', 'letter_type_id',\n        'number', 'sequential_number', 'subject', 'content',\n        'priority', 'letter_date', 'due_date',\n        'from_user_id', 'to_recipients', 'cc_recipients',\n        'attachments', 'status', 'requires_approval',\n        'approved_by', 'approved_at', 'approval_notes',\n        'classification', 'tags', 'management_code',\n        'legacy_counter', 'migrated_from', 'created_by', 'updated_by'\n    ];\n\n    protected $casts = [\n        'letter_date' => 'date',\n        'due_date' => 'date',\n        'to_recipients' => 'array',\n        'cc_recipients' => 'array',\n        'attachments' => 'array',\n        'tags' => 'array',\n        'requires_approval' => 'boolean',\n        'approved_at' => 'datetime',\n    ];\n\n    // Relationships\n    public function organization()\n    {\n        return $this->belongsTo(Organization::class);\n    }\n\n    public function department()\n    {\n        return $this->belongsTo(Department::class);\n    }\n\n    public function branch()\n    {\n        return $this->belongsTo(Branch::class);\n    }\n\n    public function letterType()\n    {\n        return $this->belongsTo(LetterType::class);\n    }\n\n    public function fromUser()\n    {\n        return $this->belongsTo(User::class, 'from_user_id');\n    }\n\n    public function creator()\n    {\n        return $this->belongsTo(User::class, 'created_by');\n    }\n\n    public function updater()\n    {\n        return $this->belongsTo(User::class, 'updated_by');\n    }\n\n    public function approver()\n    {\n        return $this->belongsTo(User::class, 'approved_by');\n    }\n\n    // Scopes\n    public function scopeByOrganization($query, $organizationId)\n    {\n        return $query->where('organization_id', $organizationId);\n    }\n\n    public function scopeByStatus($query, $status)\n    {\n        return $query->where('status', $status);\n    }\n\n    public function scopePendingApproval($query)\n    {\n        return $query->where('status', 'pending_approval');\n    }\n}\n```\n\n## New Letter Numbering Service\n\n```php\n<?php\n// app/Services/LetterNumberingService.php\nnamespace App\\Services;\n\nuse App\\Models\\Letter;\nuse App\\Models\\LetterNumberingConfig;\nuse App\\Models\\Department;\nuse App\\Models\\Branch;\nuse App\\Models\\LetterType;\nuse Illuminate\\Support\\Facades\\DB;\n\nclass LetterNumberingService\n{\n    /**\n     * Generate letter number with new format:\n     * {5 angka nomor urut perdepartemen per perusahaan}/{3 huruf kode surat}/{3 huruf kode departemen}/{3 huruf kode cabang}/{angka romawi bulan}/{4 angka tahun}\n     */\n    public function generateLetterNumber(\n        int $organizationId,\n        int $departmentId,\n        int $branchId,\n        int $letterTypeId,\n        \\DateTime $letterDate\n    ): array {\n        return DB::transaction(function() use ($organizationId, $departmentId, $branchId, $letterTypeId, $letterDate) {\n            // Get current year\n            $year = $letterDate->format('Y');\n            $month = $letterDate->format('n'); // 1-12\n            $romanMonth = $this->toRomanNumeral($month);\n            \n            // Get or create numbering config\n            $config = LetterNumberingConfig::firstOrCreate(\n                [\n                    'organization_id' => $organizationId,\n                    'department_id' => $departmentId,\n                    'current_year' => $year\n                ],\n                [\n                    'current_counter' => 0,\n                    'last_reset_date' => $letterDate->format('Y-01-01')\n                ]\n            );\n            \n            // Increment counter\n            $config->increment('current_counter');\n            $sequentialNumber = $config->current_counter;\n            \n            // Get codes\n            $department = Department::findOrFail($departmentId);\n            $branch = Branch::findOrFail($branchId);\n            $letterType = LetterType::findOrFail($letterTypeId);\n            \n            // Format: 00001/SKP/HRD/JKT/I/2026\n            $formattedNumber = sprintf(\n                '%05d/%s/%s/%s/%s/%s',\n                $sequentialNumber,\n                $letterType->code,\n                $department->code,\n                $branch->code,\n                $romanMonth,\n                $year\n            );\n            \n            return [\n                'number' => $formattedNumber,\n                'sequential_number' => $sequentialNumber,\n                'management_code' => $this->generateManagementCode($organizationId, $departmentId, $sequentialNumber)\n            ];\n        });\n    }\n    \n    private function toRomanNumeral(int $number): string\n    {\n        $romans = [\n            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',\n            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'\n        ];\n        \n        return $romans[$number] ?? (string)$number;\n    }\n    \n    private function generateManagementCode(int $organizationId, int $departmentId, int $sequentialNumber): string\n    {\n        return sprintf('L%d%d%05d', $organizationId, $departmentId, $sequentialNumber);\n    }\n}\n```\n\n---\n**Document Version**: 2.0 (Updated)  \n**Last Updated**: January 9, 2026  \n**Laravel Version**: 12  \n**Template**: Herozi Admin Dashboard