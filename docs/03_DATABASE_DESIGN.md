# NoSurat v4.0 - Database Design & Migration Strategy

## Database Architecture Overview

NoSurat v4.0 menggunakan **enhanced multi-tenant architecture** dengan MySQL 8.0+ yang mendukung multiple organizations dalam single database instance dengan complete data isolation dan optimized performance.

## Core Design Principles

1. **Multi-Tenancy**: Shared database with organization-level data isolation
2. **Hierarchical Structure**: Flexible organizational hierarchy support
3. **Audit Trail**: Complete transaction logging for compliance
4. **Scalability**: Horizontal scaling support with proper indexing
5. **Data Integrity**: Referential integrity with cascade controls
6. **Migration Safety**: Zero data loss during v3 → v4 migration

## Database Schema Design

### 1. Organizations & Structure Tables

```sql
-- Organizations table (YTP & PBA)
CREATE TABLE organizations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE COMMENT 'YTP, PBA',
    name VARCHAR(100) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    logo_path VARCHAR(255) NULL,
    address TEXT NULL,
    phone VARCHAR(50) NULL,
    email VARCHAR(100) NULL,
    settings JSON NULL COMMENT 'Organization-specific configurations',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    INDEX idx_code (code),
    INDEX idx_active (is_active)
) ENGINE=InnoDB COMMENT='Multi-organization support';

-- Departments table with hierarchical support
CREATE TABLE departments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(20) NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    parent_id BIGINT UNSIGNED NULL COMMENT 'For hierarchical departments',
    head_user_id BIGINT UNSIGNED NULL COMMENT 'Department head',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES departments(id) ON DELETE SET NULL,
    UNIQUE KEY unique_org_dept_code (organization_id, code),
    INDEX idx_org_active (organization_id, is_active),
    INDEX idx_parent (parent_id)
) ENGINE=InnoDB COMMENT='Departmental structure with hierarchy';

-- Branches table for geographical locations
CREATE TABLE branches (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(20) NOT NULL,
    name VARCHAR(100) NOT NULL,
    address TEXT NULL,
    phone VARCHAR(50) NULL,
    head_user_id BIGINT UNSIGNED NULL COMMENT 'Branch manager',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    UNIQUE KEY unique_org_branch_code (organization_id, code),
    INDEX idx_org_active (organization_id, is_active)
) ENGINE=InnoDB COMMENT='Branch/location management';

-- Positions table for job hierarchy
CREATE TABLE positions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    department_id BIGINT UNSIGNED NULL COMMENT 'Department-specific positions',
    code VARCHAR(20) NOT NULL,
    name VARCHAR(100) NOT NULL,
    hierarchy_level TINYINT NOT NULL COMMENT '1=Highest (CEO), 10=Lowest (Staff)',
    can_approve_letters BOOLEAN DEFAULT FALSE,
    max_approval_amount DECIMAL(15,2) NULL COMMENT 'For financial approvals',
    reports_to_position_id BIGINT UNSIGNED NULL COMMENT 'Hierarchical reporting',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
    FOREIGN KEY (reports_to_position_id) REFERENCES positions(id) ON DELETE SET NULL,
    UNIQUE KEY unique_org_position_code (organization_id, code),
    INDEX idx_org_dept (organization_id, department_id),
    INDEX idx_hierarchy (hierarchy_level),
    INDEX idx_reports_to (reports_to_position_id)
) ENGINE=InnoDB COMMENT='Job positions with approval hierarchy';
```

### 2. User Management Tables

```sql
-- Enhanced users table
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    department_id BIGINT UNSIGNED NULL,
    branch_id BIGINT UNSIGNED NULL,
    position_id BIGINT UNSIGNED NULL,
    
    username VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    
    -- Personal Information
    employee_id VARCHAR(50) NULL COMMENT 'Employee ID from HR system',
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    full_name VARCHAR(100) GENERATED ALWAYS AS (CONCAT(first_name, ' ', last_name)) STORED,
    phone VARCHAR(50) NULL,
    avatar_path VARCHAR(255) NULL,
    
    -- Employment Information
    hire_date DATE NULL,
    employment_status ENUM('active', 'inactive', 'terminated', 'resigned') DEFAULT 'active',
    employment_type ENUM('permanent', 'contract', 'intern') DEFAULT 'permanent',
    
    -- System Access
    is_admin BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    last_login_at TIMESTAMP NULL,
    last_login_ip VARCHAR(45) NULL,
    
    -- Security
    mfa_enabled BOOLEAN DEFAULT FALSE,
    mfa_secret VARCHAR(255) NULL,
    password_changed_at TIMESTAMP NULL,
    failed_login_attempts INT DEFAULT 0,
    locked_until TIMESTAMP NULL,
    
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
    FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE SET NULL,
    
    UNIQUE KEY unique_org_username (organization_id, username),
    UNIQUE KEY unique_org_email (organization_id, email),
    INDEX idx_org_dept_active (organization_id, department_id, is_active),
    INDEX idx_employment_status (employment_status),
    INDEX idx_last_login (last_login_at)
) ENGINE=InnoDB COMMENT='Enhanced user management with hierarchy';

-- User history for tracking position/department changes
CREATE TABLE user_histories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    organization_id BIGINT UNSIGNED NOT NULL,
    department_id BIGINT UNSIGNED NULL,
    branch_id BIGINT UNSIGNED NULL,
    position_id BIGINT UNSIGNED NULL,
    
    change_type ENUM('hired', 'promoted', 'transferred', 'demoted', 'resigned', 'terminated') NOT NULL,
    reason TEXT NULL,
    effective_date DATE NOT NULL,
    
    previous_department_id BIGINT UNSIGNED NULL,
    previous_branch_id BIGINT UNSIGNED NULL,
    previous_position_id BIGINT UNSIGNED NULL,
    
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX idx_user_date (user_id, effective_date),
    INDEX idx_change_type (change_type)
) ENGINE=InnoDB COMMENT='User employment history tracking';

-- Role-based permissions
CREATE TABLE roles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(50) NOT NULL,
    display_name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    permissions JSON NOT NULL COMMENT 'Array of permissions',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    UNIQUE KEY unique_org_role_name (organization_id, name),
    INDEX idx_org_active (organization_id, is_active)
) ENGINE=InnoDB COMMENT='Role-based access control';

CREATE TABLE user_roles (
    user_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    assigned_by BIGINT UNSIGNED NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL,
    
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES users(id),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB COMMENT='User role assignments';
```

### 3. Letter Management Tables

```sql
-- Letter numbering configuration
CREATE TABLE letter_numbering_configs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    department_id BIGINT UNSIGNED NULL,
    letter_type ENUM('SK', 'SP', 'MEMO', 'OTHER') NOT NULL,
    
    -- Numbering format: {counter}/{type}/{dept}/{org}/{month}/{year}
    format_template VARCHAR(100) NOT NULL DEFAULT '{counter:04d}/{type}/{from_dept}/{org}/{month_roman}/{year}',
    counter_reset_period ENUM('yearly', 'monthly', 'never') DEFAULT 'yearly',
    current_counter INT DEFAULT 0,
    last_reset_date DATE NULL,
    
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    UNIQUE KEY unique_org_dept_type (organization_id, department_id, letter_type),
    INDEX idx_org_type (organization_id, letter_type)
) ENGINE=InnoDB COMMENT='Dynamic letter numbering configuration';

-- Main letters table
CREATE TABLE letters (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    department_id BIGINT UNSIGNED NOT NULL,
    branch_id BIGINT UNSIGNED NULL,
    
    -- Letter Identification
    number VARCHAR(100) NOT NULL COMMENT 'Generated letter number',
    type ENUM('SK', 'SP', 'MEMO', 'OTHER') NOT NULL,
    subject TEXT NOT NULL,
    priority ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
    
    -- Dates
    letter_date DATE NOT NULL,
    due_date DATE NULL,
    
    -- From/To Information
    from_user_id BIGINT UNSIGNED NOT NULL,
    from_position_id BIGINT UNSIGNED NULL,
    to_recipients TEXT NOT NULL COMMENT 'JSON array of recipients',
    cc_recipients TEXT NULL COMMENT 'JSON array of CC recipients',
    
    -- Content
    content LONGTEXT NOT NULL,
    attachments JSON NULL COMMENT 'Array of file attachments',
    
    -- Workflow
    status ENUM('draft', 'pending_approval', 'approved', 'rejected', 'cancelled', 'archived') DEFAULT 'draft',
    requires_approval BOOLEAN DEFAULT TRUE,
    approved_by BIGINT UNSIGNED NULL,
    approved_at TIMESTAMP NULL,
    approval_notes TEXT NULL,
    
    -- Metadata
    reference_number VARCHAR(100) NULL COMMENT 'External reference',
    classification ENUM('public', 'internal', 'confidential', 'secret') DEFAULT 'internal',
    tags JSON NULL COMMENT 'Searchable tags',
    
    -- Migration data
    legacy_counter INT NULL COMMENT 'v3.0 counter for migration',
    migrated_from VARCHAR(50) NULL COMMENT 'Source system identifier',
    
    created_by BIGINT UNSIGNED NOT NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id),
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
    FOREIGN KEY (from_user_id) REFERENCES users(id),
    FOREIGN KEY (approved_by) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id),
    
    UNIQUE KEY unique_org_number (organization_id, number),
    INDEX idx_org_status_date (organization_id, status, letter_date),
    INDEX idx_dept_type (department_id, type),
    INDEX idx_from_user (from_user_id),
    INDEX idx_priority_date (priority, due_date),
    INDEX idx_legacy_migration (legacy_counter, migrated_from)
) ENGINE=InnoDB COMMENT='Main letters table with enhanced features';

-- Letter approval workflows
CREATE TABLE letter_workflows (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    letter_id BIGINT UNSIGNED NOT NULL,
    organization_id BIGINT UNSIGNED NOT NULL,
    
    step_order INT NOT NULL COMMENT 'Approval sequence',
    approver_position_id BIGINT UNSIGNED NOT NULL,
    approver_user_id BIGINT UNSIGNED NULL,
    
    status ENUM('pending', 'approved', 'rejected', 'skipped') DEFAULT 'pending',
    action_date TIMESTAMP NULL,
    comments TEXT NULL,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (letter_id) REFERENCES letters(id) ON DELETE CASCADE,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (approver_position_id) REFERENCES positions(id),
    FOREIGN KEY (approver_user_id) REFERENCES users(id) ON DELETE SET NULL,
    
    UNIQUE KEY unique_letter_step (letter_id, step_order),
    INDEX idx_org_status (organization_id, status),
    INDEX idx_approver (approver_user_id, status)
) ENGINE=InnoDB COMMENT='Letter approval workflow tracking';

-- Letter templates
CREATE TABLE letter_templates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    department_id BIGINT UNSIGNED NULL,
    
    name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    type ENUM('SK', 'SP', 'MEMO', 'OTHER') NOT NULL,
    template_content LONGTEXT NOT NULL COMMENT 'HTML template with placeholders',
    variables JSON NULL COMMENT 'Available template variables',
    
    is_active BOOLEAN DEFAULT TRUE,
    usage_count INT DEFAULT 0,
    
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id),
    
    INDEX idx_org_type (organization_id, type),
    INDEX idx_dept_active (department_id, is_active)
) ENGINE=InnoDB COMMENT='Reusable letter templates';
```

### 4. System Tables

```sql
-- Audit logging
CREATE TABLE audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    
    event_type VARCHAR(50) NOT NULL COMMENT 'login, letter_created, user_updated, etc.',
    entity_type VARCHAR(50) NULL COMMENT 'Letter, User, Department, etc.',
    entity_id BIGINT UNSIGNED NULL,
    
    old_values JSON NULL,
    new_values JSON NULL,
    context JSON NULL COMMENT 'Additional context data',
    
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_org_event_date (organization_id, event_type, created_at),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_user_date (user_id, created_at)
) ENGINE=InnoDB COMMENT='Comprehensive audit trail';

-- File uploads tracking
CREATE TABLE file_uploads (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size BIGINT NOT NULL,
    checksum VARCHAR(64) NOT NULL COMMENT 'File integrity check',
    
    entity_type VARCHAR(50) NULL COMMENT 'Letter, User, etc.',
    entity_id BIGINT UNSIGNED NULL,
    
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id),
    
    INDEX idx_org_entity (organization_id, entity_type, entity_id),
    INDEX idx_checksum (checksum),
    INDEX idx_uploaded_by (uploaded_by)
) ENGINE=InnoDB COMMENT='File upload management';

-- System settings
CREATE TABLE system_settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NULL COMMENT 'NULL for global settings',
    
    category VARCHAR(50) NOT NULL COMMENT 'backup, notification, security, etc.',
    setting_key VARCHAR(100) NOT NULL,
    setting_value JSON NOT NULL,
    description TEXT NULL,
    
    is_active BOOLEAN DEFAULT TRUE,
    updated_by BIGINT UNSIGNED NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    
    UNIQUE KEY unique_org_category_key (organization_id, category, setting_key),
    INDEX idx_category (category)
) ENGINE=InnoDB COMMENT='Configurable system settings';
```

## Data Migration Strategy

### Migration from NoSurat v3.0

```sql
-- Migration mapping tables
CREATE TABLE migration_mappings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    v3_table VARCHAR(50) NOT NULL,
    v3_field VARCHAR(50) NOT NULL,
    v3_value VARCHAR(100) NOT NULL,
    v4_table VARCHAR(50) NOT NULL,
    v4_field VARCHAR(50) NOT NULL,
    v4_value VARCHAR(100) NOT NULL,
    mapping_type ENUM('organization', 'department', 'branch', 'user', 'position') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_v3_mapping (v3_table, v3_field, v3_value),
    INDEX idx_mapping_type (mapping_type)
) ENGINE=InnoDB COMMENT='v3 to v4 data mapping references';

-- Migration status tracking
CREATE TABLE migration_status (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    table_name VARCHAR(50) NOT NULL,
    total_records INT NOT NULL DEFAULT 0,
    migrated_records INT NOT NULL DEFAULT 0,
    failed_records INT NOT NULL DEFAULT 0,
    migration_status ENUM('pending', 'in_progress', 'completed', 'failed') DEFAULT 'pending',
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    error_details JSON NULL,
    
    UNIQUE KEY unique_table (table_name),
    INDEX idx_status (migration_status)
) ENGINE=InnoDB COMMENT='Migration progress tracking';
```

### Migration SQL Scripts

```sql
-- Step 1: Migrate Organizations (Manual setup)
INSERT INTO organizations (code, name, full_name, settings, is_active) VALUES
('YTP', 'Yapindo Transportama', 'PT Yapindo Transportama', '{"timezone": "Asia/Jakarta", "currency": "IDR"}', 1),
('PBA', 'Pinastika Berkah Andalan', 'PT Pinastika Berkah Andalan', '{"timezone": "Asia/Jakarta", "currency": "IDR"}', 1);

-- Step 2: Migrate Departments
INSERT INTO departments (organization_id, code, name, is_active)
SELECT 
    CASE 
        WHEN v3_cabang.kode IN ('KPO', 'SUB', 'DJJ') THEN 1  -- YTP
        ELSE 2  -- PBA (example)
    END as organization_id,
    v3_dept.dept_code as code,
    v3_dept.dept as name,
    1 as is_active
FROM nosurat_v3.dept v3_dept
CROSS JOIN (SELECT DISTINCT kode FROM nosurat_v3.cabang LIMIT 1) v3_cabang;

-- Step 3: Migrate Users with position mapping
INSERT INTO users (
    organization_id, department_id, username, email, password, 
    first_name, last_name, phone, is_admin, is_active, created_at
)
SELECT 
    CASE 
        WHEN v3.level = 'ADMIN' THEN 1  -- Default to YTP for admins
        ELSE org.id
    END as organization_id,
    dept.id as department_id,
    v3.username,
    COALESCE(v3.email, CONCAT(v3.username, '@company.com')) as email,
    v3.password,
    SUBSTRING_INDEX(v3.name, ' ', 1) as first_name,
    TRIM(SUBSTRING(v3.name, LOCATE(' ', v3.name))) as last_name,
    v3.phone,
    CASE WHEN v3.level = 'ADMIN' THEN 1 ELSE 0 END as is_admin,
    1 as is_active,
    NOW() as created_at
FROM nosurat_v3.userlogin v3
LEFT JOIN departments dept ON dept.code = v3.dept
LEFT JOIN organizations org ON org.code = 'YTP'  -- Default mapping
WHERE v3.username IS NOT NULL;

-- Step 4: Migrate Letters with enhanced data
INSERT INTO letters (
    organization_id, department_id, number, type, subject, letter_date,
    from_user_id, to_recipients, content, status, legacy_counter,
    migrated_from, created_by, created_at
)
SELECT 
    org.id as organization_id,
    dept.id as department_id,
    v3.nomor as number,
    v3.jenis as type,
    v3.perihal as subject,
    v3.tanggal as letter_date,
    u.id as from_user_id,
    JSON_ARRAY(v3.kepada) as to_recipients,
    CONCAT('Perihal: ', v3.perihal, '\nKepada: ', v3.kepada) as content,
    CASE WHEN v3.status = 'active' THEN 'approved' ELSE 'archived' END as status,
    v3.counter as legacy_counter,
    'nosurat_v3' as migrated_from,
    u.id as created_by,
    COALESCE(v3.tanggal_buat, v3.tanggal) as created_at
FROM nosurat_v3.nosurat v3
LEFT JOIN organizations org ON org.code = 'YTP'  -- Map based on branch logic
LEFT JOIN departments dept ON dept.code = (
    SELECT dept_code FROM nosurat_v3.dept WHERE dept = v3.departemen LIMIT 1
)
LEFT JOIN users u ON u.username = v3.user
WHERE v3.nomor IS NOT NULL;
```

## Performance Optimization

### Indexing Strategy

```sql
-- Composite indexes for common query patterns
CREATE INDEX idx_letters_org_status_date ON letters(organization_id, status, letter_date DESC);
CREATE INDEX idx_letters_dept_type_date ON letters(department_id, type, created_at DESC);
CREATE INDEX idx_letters_user_status ON letters(from_user_id, status);

-- Full-text search indexes
CREATE FULLTEXT INDEX idx_letters_content_search ON letters(subject, content);
CREATE FULLTEXT INDEX idx_users_name_search ON users(first_name, last_name, username);

-- Partitioning for letters table (by year)
ALTER TABLE letters PARTITION BY RANGE (YEAR(created_at)) (
    PARTITION p2025 VALUES LESS THAN (2026),
    PARTITION p2026 VALUES LESS THAN (2027),
    PARTITION p2027 VALUES LESS THAN (2028),
    PARTITION p_future VALUES LESS THAN MAXVALUE
);
```

### Query Optimization Examples

```sql
-- Optimized letter listing query
SELECT 
    l.id, l.number, l.subject, l.type, l.status, l.letter_date,
    CONCAT(u.first_name, ' ', u.last_name) as creator_name,
    d.name as department_name,
    COUNT(w.id) as pending_approvals
FROM letters l
JOIN users u ON l.from_user_id = u.id
JOIN departments d ON l.department_id = d.id
LEFT JOIN letter_workflows w ON l.id = w.letter_id AND w.status = 'pending'
WHERE l.organization_id = ?
  AND l.status IN ('draft', 'pending_approval', 'approved')
  AND l.created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
GROUP BY l.id
ORDER BY l.created_at DESC, l.priority DESC
LIMIT 50;

-- Dashboard statistics query
SELECT 
    l.status,
    l.type,
    COUNT(*) as count,
    DATE(l.created_at) as date
FROM letters l
WHERE l.organization_id = ?
  AND l.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
GROUP BY l.status, l.type, DATE(l.created_at)
ORDER BY date DESC;
```

## Backup & Recovery Strategy

### Database Backup Configuration

```sql
-- Backup metadata table
CREATE TABLE backup_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    backup_type ENUM('full', 'incremental', 'differential') NOT NULL,
    backup_size BIGINT NULL,
    backup_path VARCHAR(500) NOT NULL,
    compression_ratio DECIMAL(5,2) NULL,
    
    status ENUM('started', 'completed', 'failed') NOT NULL,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    error_message TEXT NULL,
    
    mysqldump_version VARCHAR(50) NULL,
    database_size BIGINT NULL,
    
    INDEX idx_type_status (backup_type, status),
    INDEX idx_completed_date (completed_at)
) ENGINE=InnoDB COMMENT='Database backup tracking';
```

### Backup Scripts for v4.0

```bash
#!/bin/bash
# Enhanced backup script for NoSurat v4.0

BACKUP_DATE=$(date +%Y%m%d_%H%M%S)
DB_NAME="nosurat_v4"
BACKUP_DIR="/backup/nosurat-v4"

# Organization-specific backups for large datasets
mysqldump --single-transaction \
  --routines --triggers --events \
  --where="organization_id=1" \
  $DB_NAME > "${BACKUP_DIR}/ytp_${BACKUP_DATE}.sql"

mysqldump --single-transaction \
  --routines --triggers --events \
  --where="organization_id=2" \
  $DB_NAME > "${BACKUP_DIR}/pba_${BACKUP_DATE}.sql"

# Full system backup
mysqldump --single-transaction \
  --routines --triggers --events \
  --hex-blob \
  $DB_NAME | gzip > "${BACKUP_DIR}/full_${BACKUP_DATE}.sql.gz"
```

## Data Validation & Integrity

### Validation Rules

```sql
-- Add constraints for data integrity
ALTER TABLE users 
ADD CONSTRAINT chk_email_format 
CHECK (email REGEXP '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$');

ALTER TABLE letters 
ADD CONSTRAINT chk_letter_date_valid 
CHECK (letter_date <= CURDATE());

ALTER TABLE positions 
ADD CONSTRAINT chk_hierarchy_level_range 
CHECK (hierarchy_level BETWEEN 1 AND 10);

-- Triggers for automatic data maintenance
DELIMITER //
CREATE TRIGGER update_letter_numbering_counter 
    AFTER INSERT ON letters
    FOR EACH ROW
BEGIN
    UPDATE letter_numbering_configs 
    SET current_counter = current_counter + 1
    WHERE organization_id = NEW.organization_id 
      AND department_id = NEW.department_id 
      AND letter_type = NEW.type;
END//

CREATE TRIGGER log_user_changes
    AFTER UPDATE ON users
    FOR EACH ROW
BEGIN
    IF OLD.department_id != NEW.department_id 
    OR OLD.position_id != NEW.position_id 
    OR OLD.branch_id != NEW.branch_id THEN
        INSERT INTO user_histories (
            user_id, organization_id, department_id, 
            branch_id, position_id, change_type, 
            effective_date, previous_department_id,
            previous_branch_id, previous_position_id,
            created_by
        ) VALUES (
            NEW.id, NEW.organization_id, NEW.department_id,
            NEW.branch_id, NEW.position_id, 'transferred',
            CURDATE(), OLD.department_id,
            OLD.branch_id, OLD.position_id,
            @current_user_id
        );
    END IF;
END//
DELIMITER ;
```

---
**Document Version**: 1.0  
**Last Updated**: January 9, 2026  
**Next Review**: Security Implementation Framework  