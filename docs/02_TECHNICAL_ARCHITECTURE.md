# NoSurat v4.0 - Technical Architecture Blueprint

## Architecture Overview

NoSurat v4.0 menggunakan modern **3-tier architecture** dengan **microservice-oriented** design patterns, dibangun di atas Laravel 11.x LTS framework.

```
┌─────────────────────────────────────────────────────────┐
│                  PRESENTATION LAYER                     │
├─────────────────────────────────────────────────────────┤
│  Web UI (Vue.js + Heroizi)  │  API Endpoints (REST)     │
│  - Dashboard                │  - Authentication API     │
│  - Letter Management        │  - Letter API             │
│  - User Management          │  - Reports API             │
│  - Administration           │  - Bulk Operations API     │
└─────────────────────────────────────────────────────────┘
                              │
┌─────────────────────────────────────────────────────────┐
│                   APPLICATION LAYER                     │
├─────────────────────────────────────────────────────────┤
│               Laravel Application Core                  │
│  ┌─────────────┬─────────────┬─────────────┬──────────┐ │
│  │ Controllers │ Middleware  │  Services   │ Commands │ │
│  │             │             │             │          │ │
│  │ - Auth      │ - CORS      │ - Letter    │ - Backup │ │
│  │ - Letter    │ - Rate      │ - User      │ - Import │ │
│  │ - User      │ - Auth      │ - Org       │ - Export │ │
│  │ - Admin     │ - Audit     │ - Workflow  │ - Cleanup│ │
│  └─────────────┴─────────────┴─────────────┴──────────┘ │
└─────────────────────────────────────────────────────────┘
                              │
┌─────────────────────────────────────────────────────────┐
│                     DATA LAYER                          │
├─────────────────────────────────────────────────────────┤
│  MySQL 8.0 Database  │  Redis Cache    │ File Storage   │
│  - Organizations     │  - Sessions     │ - Uploads      │
│  - Users & Hierarchy │  - Cache        │ - Backups      │
│  - Letters & Workflow│  - Rate Limits  │ - Logs         │
│  - Audit Logs        │  - Queue Jobs   │ - Templates    │
└─────────────────────────────────────────────────────────┘
```

## Core Components Architecture

### 1. Laravel Application Structure

```
app/
├── Console/
│   ├── Commands/
│   │   ├── BackupCommand.php
│   │   ├── ImportCommand.php
│   │   ├── MigrateV3Command.php
│   │   └── CleanupCommand.php
│   └── Kernel.php
├── Events/
│   ├── LetterCreated.php
│   ├── UserLoggedIn.php
│   └── WorkflowApproved.php
├── Http/
│   ├── Controllers/
│   │   ├── Auth/
│   │   ├── Api/
│   │   ├── Admin/
│   │   └── Web/
│   ├── Middleware/
│   │   ├── EnsureTokenIsValid.php
│   │   ├── AuditMiddleware.php
│   │   ├── OrganizationContext.php
│   │   └── HierarchyAccess.php
│   ├── Requests/
│   └── Resources/
├── Jobs/
│   ├── ProcessBulkImport.php
│   ├── GenerateReports.php
│   └── BackupDatabase.php
├── Listeners/
├── Mail/
├── Models/
│   ├── Organization.php
│   ├── User.php
│   ├── Department.php
│   ├── Position.php
│   ├── Letter.php
│   ├── Workflow.php
│   └── AuditLog.php
├── Notifications/
├── Policies/
├── Providers/
├── Rules/
└── Services/
    ├── LetterService.php
    ├── UserService.php
    ├── OrganizationService.php
    ├── WorkflowService.php
    ├── ImportService.php
    └── BackupService.php
```

### 2. Service Layer Architecture

```php
<?php
// Example: LetterService.php architecture
namespace App\Services;

class LetterService
{
    public function __construct(
        private LetterRepository $repository,
        private WorkflowService $workflow,
        private AuditService $audit,
        private NumberingService $numbering
    ) {}
    
    public function createLetter(array $data, User $user): Letter
    {
        // 1. Validate organization context
        $this->validateOrganizationAccess($user, $data['organization_id']);
        
        // 2. Generate letter number
        $letterNumber = $this->numbering->generateNumber(
            $data['organization_id'],
            $data['department_id'],
            $data['type']
        );
        
        // 3. Create letter
        $letter = $this->repository->create([
            ...$data,
            'number' => $letterNumber,
            'created_by' => $user->id,
            'status' => 'draft'
        ]);
        
        // 4. Initialize workflow
        $this->workflow->initiate($letter, $user);
        
        // 5. Audit log
        $this->audit->log('letter_created', $letter, $user);
        
        return $letter;
    }
}
```

## Multi-Organization Architecture

### Organization Context Management

```php
<?php
namespace App\Http\Middleware;

class OrganizationContext
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        
        // Set organization context
        if ($user && $user->organization) {
            app()->singleton('current_organization', function () use ($user) {
                return $user->organization;
            });
            
            // Add organization-specific configuration
            config(['app.org_settings' => $user->organization->settings]);
        }
        
        return $next($request);
    }
}
```

### Database Multi-Tenancy Strategy

**Shared Database with Organization Isolation**

```sql
-- All tables include organization_id for data isolation
CREATE TABLE letters (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    organization_id BIGINT NOT NULL,
    number VARCHAR(50) NOT NULL,
    -- other fields
    INDEX idx_org_number (organization_id, number),
    FOREIGN KEY (organization_id) REFERENCES organizations(id)
);

-- Automatic organization filtering in models
class Letter extends Model
{
    protected static function booted()
    {
        static::addGlobalScope('organization', function (Builder $builder) {
            if ($org = app('current_organization')) {
                $builder->where('organization_id', $org->id);
            }
        });
    }
}
```

## Security Architecture

### 1. Authentication & Authorization

```php
<?php
// Multi-factor authentication flow
class AuthenticationService
{
    public function authenticate(string $username, string $password): AuthResult
    {
        // 1. Validate credentials
        $user = $this->validateCredentials($username, $password);
        
        // 2. Check organization status
        if (!$user->organization->is_active) {
            throw new OrganizationInactiveException();
        }
        
        // 3. Initiate MFA if enabled
        if ($user->mfa_enabled) {
            return $this->initiateMFA($user);
        }
        
        // 4. Create session
        return $this->createSession($user);
    }
}

// Role-based access control
class HierarchyAccess
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = $request->user();
        
        // Check if user has permission based on hierarchy
        if (!$this->userHasPermission($user, $permission)) {
            abort(403, 'Insufficient hierarchy level');
        }
        
        return $next($request);
    }
    
    private function userHasPermission(User $user, string $permission): bool
    {
        return $user->position->permissions->contains('name', $permission) ||
               $user->hasHigherHierarchyLevel($permission);
    }
}
```

### 2. OWASP Security Implementation

```php
<?php
// Security middleware stack
class SecurityMiddleware
{
    // 1. CSRF Protection
    public function csrfProtection(Request $request)
    {
        if (!$request->session()->token() === $request->input('_token')) {
            abort(419, 'CSRF token mismatch');
        }
    }
    
    // 2. XSS Protection
    public function xssProtection(Request $request)
    {
        $input = $request->all();
        array_walk_recursive($input, function (&$value) {
            $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        });
        $request->merge($input);
    }
    
    // 3. SQL Injection Prevention (Eloquent ORM + Prepared Statements)
    // 4. Rate Limiting
    public function rateLimiting(Request $request)
    {
        $key = $request->ip() . '|' . $request->user()->id ?? 'anonymous';
        
        if (RateLimiter::tooManyAttempts($key, 100)) {
            abort(429, 'Too many requests');
        }
        
        RateLimiter::hit($key);
    }
}
```

## Performance Architecture

### 1. Caching Strategy

```php
<?php
// Multi-level caching
class CacheService
{
    public function getUserHierarchy(User $user): Collection
    {
        return Cache::tags(['user', 'hierarchy'])
            ->remember("user.{$user->id}.hierarchy", 3600, function () use ($user) {
                return $user->getHierarchyData();
            });
    }
    
    public function getOrganizationSettings(Organization $org): array
    {
        return Cache::tags(['organization', 'settings'])
            ->remember("org.{$org->id}.settings", 7200, function () use ($org) {
                return $org->settings->toArray();
            });
    }
}
```

### 2. Database Optimization

```sql
-- Optimized indexes for common queries
CREATE INDEX idx_letters_org_status_date ON letters(organization_id, status, created_at);
CREATE INDEX idx_users_org_dept_active ON users(organization_id, department_id, is_active);
CREATE INDEX idx_workflows_letter_status ON workflows(letter_id, status);

-- Partitioning for large tables (letters by year)
CREATE TABLE letters_2026 PARTITION OF letters
FOR VALUES FROM ('2026-01-01') TO ('2027-01-01');
```

### 3. Queue System

```php
<?php
// Asynchronous processing for heavy operations
class BulkImportJob implements ShouldQueue
{
    public function handle(ImportService $service)
    {
        $service->processLargeImport($this->filePath, $this->organizationId);
    }
}

// Queue configuration
'redis' => [
    'driver' => 'redis',
    'connection' => 'default',
    'queue' => env('REDIS_QUEUE', 'default'),
    'retry_after' => 90,
    'block_for' => null,
],
```

## API Architecture

### RESTful API Design

```php
<?php
// API versioning and structure
Route::prefix('api/v1')->group(function () {
    // Authentication
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::post('auth/refresh', [AuthController::class, 'refresh']);
    
    Route::middleware('auth:sanctum')->group(function () {
        // Letters API
        Route::apiResource('letters', LetterController::class);
        Route::post('letters/{letter}/approve', [LetterController::class, 'approve']);
        Route::post('letters/{letter}/reject', [LetterController::class, 'reject']);
        
        // Bulk operations
        Route::post('bulk/import', [BulkController::class, 'import']);
        Route::get('bulk/export', [BulkController::class, 'export']);
        
        // Administration
        Route::prefix('admin')->group(function () {
            Route::apiResource('users', UserController::class);
            Route::apiResource('departments', DepartmentController::class);
            Route::apiResource('positions', PositionController::class);
        });
    });
});
```

### API Response Standards

```php
<?php
// Standardized API responses
class ApiResponse
{
    public static function success($data = null, string $message = 'Success', int $code = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => now()->toISOString()
        ], $code);
    }
    
    public static function error(string $message, int $code = 500, $errors = null)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'timestamp' => now()->toISOString()
        ], $code);
    }
}
```

## Deployment Architecture

### Environment Configuration

```bash
# Production environment structure
/var/www/nosurat-v4/
├── current/                    # Current release symlink
├── releases/                   # All releases
│   ├── 20260109120000/        # Release timestamp
│   └── 20260108100000/
├── shared/                     # Shared files across releases
│   ├── storage/
│   ├── .env
│   └── uploads/
└── scripts/
    ├── deploy.sh
    ├── backup.sh
    └── rollback.sh
```

### Docker Configuration

```yaml
# docker-compose.yml for development/staging
version: '3.8'
services:
  app:
    build:
      context: .
      dockerfile: Dockerfile
    ports:
      - "8000:80"
    environment:
      - APP_ENV=local
      - DB_HOST=db
    volumes:
      - ./:/var/www/html
    depends_on:
      - db
      - redis

  db:
    image: mysql:8.0
    environment:
      MYSQL_DATABASE: nosurat_v4
      MYSQL_ROOT_PASSWORD: secret
    ports:
      - "3306:3306"
    volumes:
      - mysql_data:/var/lib/mysql

  redis:
    image: redis:alpine
    ports:
      - "6379:6379"

volumes:
  mysql_data:
```

## Monitoring & Logging Architecture

### Application Monitoring

```php
<?php
// Custom metrics collection
class MetricsService
{
    public function recordLetterCreated(Letter $letter)
    {
        Metrics::increment('letters.created', [
            'organization' => $letter->organization->code,
            'department' => $letter->department->code,
            'type' => $letter->type
        ]);
    }
    
    public function recordUserLogin(User $user)
    {
        Metrics::increment('users.login', [
            'organization' => $user->organization->code
        ]);
        
        Metrics::histogram('login.response_time', microtime(true) - LARAVEL_START);
    }
}
```

### Centralized Logging

```php
<?php
// Structured logging
class AuditService
{
    public function log(string $action, $subject, User $user, array $context = [])
    {
        Log::channel('audit')->info($action, [
            'user_id' => $user->id,
            'organization_id' => $user->organization_id,
            'subject_type' => get_class($subject),
            'subject_id' => $subject->id ?? null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'context' => $context,
            'timestamp' => now()->toISOString()
        ]);
    }
}
```

## Integration Points

### Legacy System Integration

```php
<?php
// v3.0 data migration service
class V3MigrationService
{
    public function migrateLetters(int $batchSize = 100): void
    {
        $v3Database = DB::connection('nosurat_v3');
        
        $v3Database->table('nosurat')
            ->orderBy('counter')
            ->chunk($batchSize, function ($letters) {
                foreach ($letters as $v3Letter) {
                    $this->migrateSingleLetter($v3Letter);
                }
            });
    }
    
    private function migrateSingleLetter($v3Letter): Letter
    {
        return Letter::create([
            'organization_id' => $this->mapOrganization($v3Letter->cabang),
            'department_id' => $this->mapDepartment($v3Letter->departemen),
            'number' => $v3Letter->nomor,
            'type' => $v3Letter->jenis,
            'subject' => $v3Letter->perihal,
            'legacy_id' => $v3Letter->counter,
            'migrated_at' => now()
        ]);
    }
}
```

---
**Document Version**: 1.0  
**Last Updated**: January 9, 2026  
**Next Review**: Database Design & Schema  