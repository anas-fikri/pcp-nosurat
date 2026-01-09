# NoSurat v4.0 - Database Design (FINAL UPDATE)
*Updated: January 9, 2026*
*Version: 1.3*

## Overview
NoSurat v4.0 menggunakan Laravel 12 dengan MySQL 8.0+ dan dirancang untuk multi-organization dengan struktur users yang terkait langsung ke departments, bukan branches. Sistem penomoran surat telah diperbarui dengan format yang lebih komprehensif dan pemisahan akses antara admin dan user.

## Updated Requirements
1. **User Structure**: Users belong to departments (bukan branches)
2. **Letter Numbering**: Format baru dengan kode perusahaan
3. **Role Separation**: Admin untuk master data, User untuk letters
4. **Department-Driven**: Department adalah primary assignment untuk users
5. **Company Codes**: Tambahan kode perusahaan dalam penomoran

## Database Schema (Updated)

#### 1. Organizations Table
```sql
CREATE TABLE organizations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(3) UNIQUE NOT NULL COMMENT 'Organization code (3 letters)',
    short_name VARCHAR(100) NOT NULL COMMENT 'Organization short name',
    full_name VARCHAR(255) NOT NULL COMMENT 'Organization full legal name',
    logo_path VARCHAR(500) NULL COMMENT 'Organization logo file path',
    address TEXT NULL COMMENT 'Organization address',
    phone VARCHAR(50) NULL COMMENT 'Organization phone',
    email VARCHAR(100) NULL COMMENT 'Organization email',
    settings JSON NULL COMMENT 'Organization-specific settings',
    management_code VARCHAR(3) UNIQUE NOT NULL COMMENT 'Management code for letters',
    is_active BOOLEAN DEFAULT TRUE COMMENT 'Organization status',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    UNIQUE KEY uk_organizations_code (code),
    UNIQUE KEY uk_organizations_management_code (management_code),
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
    
    UNIQUE KEY uk_departments_org_code (organization_id, code),
    UNIQUE KEY uk_departments_management_code (management_code),
    INDEX idx_departments_org (organization_id),
    INDEX idx_departments_parent (parent_id),
    INDEX idx_departments_head (head_user_id),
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
    
    UNIQUE KEY uk_branches_org_code (organization_id, code),
    UNIQUE KEY uk_branches_management_code (management_code),
    INDEX idx_branches_org (organization_id),
    INDEX idx_branches_manager (manager_user_id),
    INDEX idx_branches_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Data
INSERT INTO branches VALUES
(1, 1, 'JKT', 'Jakarta', 'Jakarta Head Office', '021-1111111', 'jakarta@ytp.co.id', NULL, 'JKT', TRUE, NOW(), NOW(), NULL),
(2, 1, 'SBY', 'Surabaya', 'Surabaya Branch', '031-2222222', 'surabaya@ytp.co.id', NULL, 'SBY', TRUE, NOW(), NOW(), NULL),
(3, 2, 'HBO', 'Head Office', 'Jakarta Head Office PBA', '021-3333333', 'hq@pba.co.id', NULL, 'HBO', TRUE, NOW(), NOW(), NULL);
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
(1, 1, 'SKP', 'Surat Keputusan', 'Surat keputusan pimpinan', NULL, 'SKP', TRUE, '[1,2,3]', '#007bff', TRUE, NOW(), NOW(), NULL),
(2, 1, 'SPT', 'Surat Perintah Tugas', 'Surat perintah tugas/perjalanan dinas', NULL, 'SPT', TRUE, '[1,2]', '#28a745', TRUE, NOW(), NOW(), NULL),
(3, 1, 'MEM', 'Memo Internal', 'Memo komunikasi internal', NULL, 'MEM', FALSE, NULL, '#ffc107', TRUE, NOW(), NOW(), NULL),
(4, 1, 'SPK', 'Surat Perintah Kerja', 'Surat perintah kerja/projek', NULL, 'SPK', TRUE, '[1,2,3]', '#dc3545', TRUE, NOW(), NOW(), NULL);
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
```

#### 6. Users Table (Updated - Department Primary)
```sql
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL COMMENT 'Organization ownership',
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
    password_changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Last password change',
    failed_login_attempts INT DEFAULT 0 COMMENT 'Failed login counter',
    locked_until TIMESTAMP NULL COMMENT 'Account lock expiry',
    settings JSON NULL COMMENT 'User preferences/settings',
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
    FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE RESTRICT,
    
    UNIQUE KEY uk_users_username (username),
    UNIQUE KEY uk_users_email (email),
    UNIQUE KEY uk_users_employee_id (employee_id),
    UNIQUE KEY uk_users_management_code (management_code),
    INDEX idx_users_org (organization_id),
    INDEX idx_users_dept (department_id),
    INDEX idx_users_branch (branch_id),
    INDEX idx_users_position (position_id),
    INDEX idx_users_active (is_active),
    INDEX idx_users_admin_flags (is_admin, is_super_admin),
    INDEX idx_users_employment (employment_status),
    INDEX idx_users_login (username, password),
    INDEX idx_users_email_verified (email_verified_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### 7. Letters Table (Updated)
```sql
CREATE TABLE letters (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    department_id BIGINT UNSIGNED NOT NULL COMMENT 'Originating department',
    branch_id BIGINT UNSIGNED NOT NULL COMMENT 'Originating branch',
    letter_type_id BIGINT UNSIGNED NOT NULL,
    number VARCHAR(50) NOT NULL COMMENT 'Generated letter number',
    subject VARCHAR(500) NOT NULL COMMENT 'Letter subject/title',
    content LONGTEXT NOT NULL COMMENT 'Letter content/body',
    from_user_id BIGINT UNSIGNED NOT NULL COMMENT 'Letter creator',
    to_recipients JSON NOT NULL COMMENT 'Primary recipients list',
    cc_recipients JSON NULL COMMENT 'Copy recipients list',
    bcc_recipients JSON NULL COMMENT 'Blind copy recipients list',
    letter_date DATE NOT NULL COMMENT 'Official letter date',
    due_date DATE NULL COMMENT 'Response due date',
    priority ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
    status ENUM('draft', 'pending_approval', 'approved', 'signed', 'sent', 'cancelled') DEFAULT 'draft',
    approval_flow JSON NULL COMMENT 'Approval workflow data',
    current_approver_id BIGINT UNSIGNED NULL COMMENT 'Current pending approver',
    signed_by_id BIGINT UNSIGNED NULL COMMENT 'Final signer',
    signed_at TIMESTAMP NULL COMMENT 'Signature timestamp',
    sent_at TIMESTAMP NULL COMMENT 'Send timestamp',
    attachments JSON NULL COMMENT 'File attachments list',
    metadata JSON NULL COMMENT 'Additional letter metadata',
    management_code VARCHAR(3) UNIQUE NOT NULL COMMENT 'Letter management code',
    reference_letter_id BIGINT UNSIGNED NULL COMMENT 'Reference to other letters',
    template_used VARCHAR(255) NULL COMMENT 'Template file used',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
    FOREIGN KEY (letter_type_id) REFERENCES letter_types(id) ON DELETE RESTRICT,
    FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (current_approver_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (signed_by_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (reference_letter_id) REFERENCES letters(id) ON DELETE SET NULL,
    
    UNIQUE KEY uk_letters_number (organization_id, number),
    UNIQUE KEY uk_letters_management_code (management_code),
    INDEX idx_letters_org_dept (organization_id, department_id),
    INDEX idx_letters_status_date (status, letter_date),
    INDEX idx_letters_type (letter_type_id),
    INDEX idx_letters_from_user (from_user_id),
    INDEX idx_letters_priority_due (priority, due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Letter Numbering System (FINAL UPDATE)

**Format**: `{5 angka nomor urut perdepartemen per perusahaan}/{3 huruf kode surat}/{3 huruf kode perusahaan}/{3 huruf kode departemen}/{3 huruf kode cabang}/{angka romawi bulan}/{4 angka tahun}`

**Contoh**:
- `00001/SKP/YTP/HRD/JKT/I/2026` (YTP - SK No. 1 dari HRD Jakarta Januari 2026)
- `00002/SPT/YTP/FIN/SBY/II/2026` (YTP - SPT No. 2 dari Finance Surabaya Februari 2026)
- `00001/SPK/PBA/ADM/HBO/III/2026` (PBA - SPK No. 1 dari Admin Head Office Maret 2026)
- `00003/MEM/YTP/OPS/JKT/XII/2026` (YTP - Memo No. 3 dari Operations Jakarta Desember 2026)

#### Letter Numbering Config Table
```sql
CREATE TABLE letter_numbering_configs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    department_id BIGINT UNSIGNED NOT NULL,
    current_year YEAR NOT NULL,
    current_counter INT UNSIGNED DEFAULT 0 COMMENT 'Current sequential number',
    last_reset_date DATE NOT NULL COMMENT 'Last counter reset date',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    
    UNIQUE KEY uk_numbering_org_dept_year (organization_id, department_id, current_year),
    INDEX idx_numbering_org_dept (organization_id, department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### User Access Control (FINAL UPDATE)

#### Role Separation:
1. **Super Admin**: System-wide access (semua organization)
2. **Admin**: Organization-wide access (master data only)  
3. **User**: Regular user access (letters only)

#### Permission Matrix:

| Feature | Super Admin | Admin | User |
|---------|-------------|-------|------|
| Organizations | ✅ | ❌ | ❌ |
| Departments | ✅ | ✅ | ❌ |
| Branches | ✅ | ✅ | ❌ |
| Positions | ✅ | ✅ | ❌ |
| Letter Types | ✅ | ✅ | ❌ |
| Users | ✅ | ✅ | ❌ |
| Settings | ✅ | ✅ | ❌ |
| Create Letters | ✅ | ✅ | ✅ |
| View Own Letters | ✅ | ✅ | ✅ |
| View Dept Letters | ✅ | ✅ | ✅* |
| Approve Letters | ✅ | ✅ | ✅* |
| Reports | ✅ | ✅ | ❌ |

*✅ = Conditional based on position hierarchy

### Model Relationships Summary

```php
// Primary Relationships (Updated)
Organization::class -> hasMany(Department::class)
Organization::class -> hasMany(Branch::class)  
Organization::class -> hasMany(User::class)

Department::class -> belongsTo(Organization::class)
Department::class -> hasMany(User::class) // PRIMARY RELATIONSHIP
Department::class -> hasMany(Letter::class)

User::class -> belongsTo(Department::class) // PRIMARY
User::class -> belongsTo(Branch::class, nullable: true) // OPTIONAL
User::class -> belongsTo(Organization::class)
User::class -> belongsTo(Position::class)

Letter::class -> belongsTo(Organization::class)
Letter::class -> belongsTo(Department::class) // PRIMARY DEPT
Letter::class -> belongsTo(Branch::class)
Letter::class -> belongsTo(LetterType::class)
Letter::class -> belongsTo(User::class, 'from_user_id')
```

## Implementation Notes

### 1. Letter Numbering Service
```php
class LetterNumberingService
{
    /**
     * Generate letter number with new format:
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
            // Get current year
            $year = $letterDate->format('Y');
            $month = $letterDate->format('n'); // 1-12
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
            
            // Get codes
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
}
```

### 2. Authorization Gates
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
```

### 3. Migration Priority
1. ✅ Organizations
2. ✅ Departments 
3. ✅ Branches
4. ✅ Letter Types
5. ✅ Positions
6. ✅ Users (with admin flags)
7. ✅ Letters
8. ✅ Letter Numbering Configs

---
*Database design ini siap untuk implementasi Laravel 12 dengan Herozi template dan telah mengakomodasi semua requirement terbaru termasuk format penomoran dengan kode perusahaan dan pemisahan akses admin/user.*