# NoSurat v4.0 - Development Roadmap & Implementation Plan

## Project Timeline & Milestones

### Overall Project Duration: 12 Months (Q1 2026 - Q4 2026)

```mermaid
gantt
    title NoSurat v4.0 Development Roadmap
    dateFormat  YYYY-MM-DD
    section Phase 1 - Foundation
    Project Setup & Planning    :done, planning, 2026-01-09, 2026-01-31
    Database Design & Schema    :active, database, 2026-02-01, 2026-02-28
    Core Authentication        :auth, 2026-02-15, 2026-03-15
    Basic CRUD Operations      :crud, 2026-03-01, 2026-03-31
    
    section Phase 2 - Core Features
    Letter Management System   :letter, 2026-04-01, 2026-05-15
    Workflow & Approval Engine :workflow, 2026-04-15, 2026-06-01
    User & Hierarchy Management :user-mgmt, 2026-05-01, 2026-06-15
    Multi-Organization Support :multi-org, 2026-05-15, 2026-06-30
    
    section Phase 3 - Advanced Features
    Data Migration Tools       :migration, 2026-07-01, 2026-08-15
    Bulk Operations & Import   :bulk-ops, 2026-07-15, 2026-08-31
    Self-Service Administration :self-service, 2026-08-01, 2026-09-15
    Security & Compliance      :security, 2026-08-15, 2026-09-30
    
    section Phase 4 - Deployment
    Testing & Quality Assurance :testing, 2026-10-01, 2026-10-31
    Production Deployment      :deployment, 2026-11-01, 2026-11-30
    User Training & Support    :training, 2026-11-15, 2026-12-31
    Monitoring & Optimization  :optimization, 2026-12-01, 2026-12-31
```

## Phase 1: Foundation (Q1 2026)

### Sprint 1: Project Setup & Infrastructure (2 weeks)

**Objectives:**
- Establish development environment
- Set up Laravel project structure
- Configure CI/CD pipeline
- Database server setup

**Deliverables:**

1. **Laravel Project Initialization**
```bash
# Project setup commands
composer create-project laravel/laravel nosurat-v4
cd nosurat-v4
composer require laravel/sanctum laravel/telescope predis/predis
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
```

2. **Development Environment Configuration**
```yaml
# docker-compose.dev.yml
version: '3.8'
services:
  app:
    build:
      context: .
      dockerfile: Dockerfile.dev
    ports:
      - "8000:80"
    volumes:
      - .:/var/www/html
    environment:
      APP_ENV: local
      APP_DEBUG: true
    depends_on:
      - mysql
      - redis

  mysql:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: secret
      MYSQL_DATABASE: nosurat_v4_dev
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

3. **CI/CD Pipeline Setup**
```yaml
# .github/workflows/ci.yml
name: CI/CD Pipeline
on:
  push:
    branches: [main, develop]
  pull_request:
    branches: [main]

jobs:
  tests:
    runs-on: ubuntu-latest
    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_ROOT_PASSWORD: secret
          MYSQL_DATABASE: nosurat_v4_test
        options: >-
          --health-cmd="mysqladmin ping"
          --health-interval=10s
          --health-timeout=5s
          --health-retries=3

    steps:
      - uses: actions/checkout@v3
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: 8.2
          extensions: mbstring, pdo, pdo_mysql
      - name: Install dependencies
        run: composer install --prefer-dist --no-progress
      - name: Run tests
        run: php artisan test
```

**Acceptance Criteria:**
- ✅ Laravel 11.x project successfully created
- ✅ Development environment running with Docker
- ✅ CI/CD pipeline executing tests
- ✅ Database connections established

### Sprint 2: Database Schema Implementation (3 weeks)

**Objectives:**
- Create complete database schema
- Implement Eloquent models
- Set up database relationships
- Create seeders for test data

**Key Models Implementation:**

```php
<?php
// app/Models/Organization.php
class Organization extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code', 'name', 'full_name', 'logo_path', 
        'address', 'phone', 'email', 'settings', 'is_active'
    ];

    protected $casts = [
        'settings' => 'array',
        'is_active' => 'boolean',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }
}

// app/Models/User.php (Enhanced)
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'organization_id', 'department_id', 'branch_id', 'position_id',
        'username', 'email', 'password', 'employee_id',
        'first_name', 'last_name', 'phone', 'avatar_path',
        'hire_date', 'employment_status', 'employment_type',
        'is_admin', 'is_active', 'mfa_enabled'
    ];

    protected $hidden = ['password', 'remember_token', 'mfa_secret'];

    protected $casts = [
        'hire_date' => 'date',
        'is_admin' => 'boolean',
        'is_active' => 'boolean',
        'mfa_enabled' => 'boolean',
        'last_login_at' => 'datetime',
        'password_changed_at' => 'datetime',
    ];

    // Relationships
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByOrganization($query, $organizationId)
    {
        return $query->where('organization_id', $organizationId);
    }
}
```

**Database Migration Examples:**

```php
<?php
// database/migrations/create_organizations_table.php
public function up()
{
    Schema::create('organizations', function (Blueprint $table) {
        $table->id();
        $table->string('code', 10)->unique();
        $table->string('name', 100);
        $table->string('full_name', 255);
        $table->string('logo_path')->nullable();
        $table->text('address')->nullable();
        $table->string('phone', 50)->nullable();
        $table->string('email', 100)->nullable();
        $table->json('settings')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
        $table->softDeletes();
        
        $table->index(['code']);
        $table->index(['is_active']);
    });
}

// database/migrations/create_letters_table.php
public function up()
{
    Schema::create('letters', function (Blueprint $table) {
        $table->id();
        $table->foreignId('organization_id')->constrained()->onDelete('cascade');
        $table->foreignId('department_id')->constrained();
        $table->foreignId('branch_id')->nullable()->constrained()->onDelete('set null');
        $table->string('number', 100);
        $table->enum('type', ['SK', 'SP', 'MEMO', 'OTHER']);
        $table->text('subject');
        $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
        $table->date('letter_date');
        $table->date('due_date')->nullable();
        $table->foreignId('from_user_id')->constrained('users');
        $table->json('to_recipients');
        $table->json('cc_recipients')->nullable();
        $table->longText('content');
        $table->json('attachments')->nullable();
        $table->enum('status', ['draft', 'pending_approval', 'approved', 'rejected', 'cancelled', 'archived'])->default('draft');
        $table->boolean('requires_approval')->default(true);
        $table->foreignId('approved_by')->nullable()->constrained('users');
        $table->timestamp('approved_at')->nullable();
        $table->text('approval_notes')->nullable();
        $table->enum('classification', ['public', 'internal', 'confidential', 'secret'])->default('internal');
        $table->json('tags')->nullable();
        $table->integer('legacy_counter')->nullable();
        $table->string('migrated_from', 50)->nullable();
        $table->foreignId('created_by')->constrained('users');
        $table->foreignId('updated_by')->nullable()->constrained('users');
        $table->timestamps();
        $table->softDeletes();
        
        $table->unique(['organization_id', 'number']);
        $table->index(['organization_id', 'status', 'letter_date']);
        $table->index(['department_id', 'type']);
        $table->index(['from_user_id']);
        $table->index(['priority', 'due_date']);
    });
}
```

**Test Data Seeders:**

```php
<?php
// database/seeders/OrganizationSeeder.php
class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        Organization::create([
            'code' => 'YTP',
            'name' => 'Yapindo Transportama',
            'full_name' => 'PT Yapindo Transportama',
            'settings' => [
                'timezone' => 'Asia/Jakarta',
                'currency' => 'IDR',
                'letter_numbering_format' => '{counter:04d}/{type}/{dept}/{org}/{month_roman}/{year}',
            ],
            'is_active' => true,
        ]);

        Organization::create([
            'code' => 'PBA',
            'name' => 'Pinastika Berkah Andalan',
            'full_name' => 'PT Pinastika Berkah Andalan',
            'settings' => [
                'timezone' => 'Asia/Jakarta',
                'currency' => 'IDR',
                'letter_numbering_format' => '{counter:04d}/{type}/{dept}/{org}/{month_roman}/{year}',
            ],
            'is_active' => true,
        ]);
    }
}
```

**Deliverables:**
- ✅ Complete database schema with 15+ tables
- ✅ All Eloquent models with relationships
- ✅ Database seeders for test data
- ✅ Unit tests for models

### Sprint 3: Authentication & Authorization (3 weeks)

**Objectives:**
- Implement multi-organization authentication
- Build hierarchical authorization system
- Add multi-factor authentication
- Create role-based access control

**Authentication Service Implementation:**

```php
<?php
// app/Services/AuthenticationService.php
class AuthenticationService
{
    public function authenticate(string $username, string $password, ?string $organizationCode = null): AuthResult
    {
        // 1. Find user by username and organization
        $user = User::with(['organization', 'position', 'department'])
            ->where('username', $username)
            ->when($organizationCode, function ($query, $orgCode) {
                $query->whereHas('organization', function ($q) use ($orgCode) {
                    $q->where('code', $orgCode);
                });
            })
            ->first();

        if (!$user) {
            throw new AuthenticationException('Invalid credentials');
        }

        // 2. Verify password
        if (!Hash::check($password, $user->password)) {
            $this->recordFailedAttempt($username, request()->ip());
            throw new AuthenticationException('Invalid credentials');
        }

        // 3. Check account status
        if (!$user->is_active) {
            throw new AuthenticationException('Account is inactive');
        }

        if ($user->locked_until && $user->locked_until->isFuture()) {
            throw new AuthenticationException('Account is temporarily locked');
        }

        // 4. Check organization status
        if (!$user->organization->is_active) {
            throw new AuthenticationException('Organization is inactive');
        }

        // 5. Handle MFA if enabled
        if ($user->mfa_enabled) {
            return new AuthResult(
                status: 'mfa_required',
                user: $user,
                mfaToken: $this->generateMFAToken($user)
            );
        }

        // 6. Create session
        $token = $user->createToken('api-token')->plainTextToken;
        
        $this->recordSuccessfulLogin($user, request()->ip());

        return new AuthResult(
            status: 'success',
            user: $user,
            token: $token
        );
    }

    public function verifyMFA(string $mfaToken, string $totpCode): AuthResult
    {
        $user = $this->getUserFromMFAToken($mfaToken);
        
        if (!$this->verifyTOTPCode($user, $totpCode)) {
            throw new AuthenticationException('Invalid MFA code');
        }

        $token = $user->createToken('api-token')->plainTextToken;
        
        return new AuthResult(
            status: 'success',
            user: $user,
            token: $token
        );
    }
}

// app/Http/Middleware/HierarchicalAuthorization.php
class HierarchicalAuthorization
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = $request->user();
        
        if (!$user) {
            abort(401, 'Unauthenticated');
        }

        // Check if user has explicit permission
        if ($this->userHasDirectPermission($user, $permission)) {
            return $next($request);
        }

        // Check hierarchical permissions
        if ($this->userHasHierarchicalPermission($user, $permission)) {
            return $next($request);
        }

        // Check context-specific permissions
        if ($this->userHasContextualPermission($user, $permission, $request)) {
            return $next($request);
        }

        abort(403, 'Insufficient permissions');
    }

    private function userHasHierarchicalPermission(User $user, string $permission): bool
    {
        $requiredLevel = config("permissions.{$permission}.hierarchy_level");
        
        if (!$requiredLevel) {
            return false;
        }

        $userLevel = $user->position?->hierarchy_level ?? 10;
        
        return $userLevel <= $requiredLevel;
    }

    private function userHasContextualPermission(User $user, string $permission, Request $request): bool
    {
        // Department-specific permissions
        if (str_contains($permission, 'department')) {
            $targetDepartmentId = $request->route('department_id') ?? $request->input('department_id');
            
            if ($targetDepartmentId && $user->department_id !== $targetDepartmentId) {
                // Check if user is department head or higher
                return $user->position?->hierarchy_level <= 5;
            }
        }

        // Organization-specific permissions
        $targetOrgId = $request->route('organization_id') ?? $request->input('organization_id');
        if ($targetOrgId && $user->organization_id !== $targetOrgId) {
            return false; // Cross-organization access denied
        }

        return false;
    }
}
```

**Deliverables:**
- ✅ Multi-organization authentication system
- ✅ Hierarchical authorization middleware
- ✅ MFA implementation with TOTP
- ✅ Security audit logging

## Phase 2: Core Features (Q2 2026)

### Sprint 4: Letter Management System (6 weeks)

**Objectives:**
- Build complete CRUD operations for letters
- Implement dynamic letter numbering
- Create letter templates system
- Add file attachment handling

**Letter Service Implementation:**

```php
<?php
// app/Services/LetterService.php
class LetterService
{
    public function __construct(
        private NumberingService $numberingService,
        private WorkflowService $workflowService,
        private AuditService $auditService,
        private FileService $fileService
    ) {}

    public function createLetter(array $data, User $creator): Letter
    {
        DB::beginTransaction();
        
        try {
            // Validate hierarchical permissions
            $this->validateLetterCreationPermissions($creator, $data);
            
            // Generate letter number
            $letterNumber = $this->numberingService->generateLetterNumber(
                $creator->organization_id,
                $data['department_id'],
                $data['type']
            );

            // Process attachments
            $attachments = [];
            if (isset($data['attachments'])) {
                $attachments = $this->fileService->processAttachments(
                    $data['attachments'],
                    $creator->organization_id
                );
            }

            // Create letter
            $letter = Letter::create([
                'organization_id' => $creator->organization_id,
                'number' => $letterNumber,
                'type' => $data['type'],
                'subject' => $data['subject'],
                'priority' => $data['priority'] ?? 'normal',
                'letter_date' => $data['letter_date'],
                'due_date' => $data['due_date'] ?? null,
                'department_id' => $data['department_id'],
                'branch_id' => $data['branch_id'] ?? $creator->branch_id,
                'from_user_id' => $data['from_user_id'],
                'to_recipients' => $data['to_recipients'],
                'cc_recipients' => $data['cc_recipients'] ?? null,
                'content' => $data['content'],
                'attachments' => $attachments,
                'classification' => $data['classification'] ?? 'internal',
                'tags' => $data['tags'] ?? null,
                'created_by' => $creator->id,
                'status' => 'draft',
            ]);

            // Initialize workflow if required
            if ($data['requires_approval'] ?? true) {
                $this->workflowService->initializeWorkflow($letter, $creator);
                $letter->update(['status' => 'pending_approval']);
            }

            // Audit log
            $this->auditService->log('letter_created', $letter, $creator);

            DB::commit();

            return $letter->load(['creator', 'department', 'workflows.approver']);

        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function updateLetter(Letter $letter, array $data, User $user): Letter
    {
        // Check if user can edit this letter
        if (!$this->canEditLetter($letter, $user)) {
            throw new AuthorizationException('Cannot edit this letter');
        }

        // Check if letter is in editable state
        if (!in_array($letter->status, ['draft', 'rejected'])) {
            throw new InvalidOperationException('Letter cannot be edited in current status');
        }

        $oldValues = $letter->getOriginal();

        // Update letter
        $letter->update(array_filter($data, fn($value) => $value !== null));

        // Reprocess workflow if approval-related fields changed
        if ($this->requiresWorkflowUpdate($oldValues, $data)) {
            $this->workflowService->resetWorkflow($letter);
            $this->workflowService->initializeWorkflow($letter, $user);
        }

        $this->auditService->log('letter_updated', $letter, $user, [
            'old_values' => $oldValues,
            'new_values' => $letter->getChanges(),
        ]);

        return $letter->fresh(['creator', 'department', 'workflows.approver']);
    }

    private function validateLetterCreationPermissions(User $creator, array $data): void
    {
        // Validate 'from_user_id' based on hierarchy
        if (isset($data['from_user_id']) && $data['from_user_id'] !== $creator->id) {
            $fromUser = User::findOrFail($data['from_user_id']);
            
            if (!$this->canUserSignFor($creator, $fromUser)) {
                throw new AuthorizationException('Cannot create letter for the specified user');
            }
        }

        // Validate department access
        if (isset($data['department_id']) && $data['department_id'] !== $creator->department_id) {
            if (!$this->canAccessDepartment($creator, $data['department_id'])) {
                throw new AuthorizationException('Cannot create letter for the specified department');
            }
        }
    }
}

// app/Services/NumberingService.php
class NumberingService
{
    public function generateLetterNumber(int $organizationId, int $departmentId, string $type): string
    {
        $config = $this->getNumberingConfig($organizationId, $departmentId, $type);
        
        // Reset counter if needed
        $this->resetCounterIfNeeded($config);
        
        // Increment counter
        $config->increment('current_counter');
        
        // Generate number based on template
        return $this->buildLetterNumber($config);
    }

    private function buildLetterNumber(LetterNumberingConfig $config): string
    {
        $template = $config->format_template;
        $organization = $config->organization;
        $department = $config->department;
        
        $replacements = [
            '{counter:04d}' => sprintf('%04d', $config->current_counter),
            '{counter}' => $config->current_counter,
            '{type}' => $config->letter_type,
            '{org}' => $organization->code,
            '{dept}' => $department->code,
            '{from_dept}' => $department->code,
            '{month}' => date('m'),
            '{month_roman}' => $this->toRomanNumeral(date('n')),
            '{year}' => date('Y'),
            '{year_short}' => date('y'),
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    private function resetCounterIfNeeded(LetterNumberingConfig $config): void
    {
        if ($config->counter_reset_period === 'yearly') {
            $lastResetYear = $config->last_reset_date?->year;
            $currentYear = now()->year;
            
            if ($lastResetYear !== $currentYear) {
                $config->update([
                    'current_counter' => 0,
                    'last_reset_date' => now()->startOfYear(),
                ]);
            }
        }
    }
}
```

**API Controllers:**

```php
<?php
// app/Http/Controllers/Api/LetterController.php
class LetterController extends Controller
{
    public function __construct(
        private LetterService $letterService,
        private LetterRepository $letterRepository
    ) {
        $this->middleware('auth:sanctum');
        $this->middleware('organization.context');
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|in:draft,pending_approval,approved,rejected,cancelled,archived',
            'type' => 'nullable|in:SK,SP,MEMO,OTHER',
            'department_id' => 'nullable|exists:departments,id',
            'priority' => 'nullable|in:low,normal,high,urgent',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $letters = $this->letterRepository->getFilteredLetters(
            $request->user(),
            $filters
        );

        return response()->json([
            'success' => true,
            'data' => $letters,
            'meta' => [
                'total' => $letters->total(),
                'per_page' => $letters->perPage(),
                'current_page' => $letters->currentPage(),
                'last_page' => $letters->lastPage(),
            ],
        ]);
    }

    public function store(CreateLetterRequest $request): JsonResponse
    {
        $letter = $this->letterService->createLetter(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Letter created successfully',
            'data' => $letter,
        ], 201);
    }

    public function show(Letter $letter): JsonResponse
    {
        $this->authorize('view', $letter);

        return response()->json([
            'success' => true,
            'data' => $letter->load([
                'creator',
                'department',
                'branch',
                'workflows.approver.position',
                'attachments'
            ]),
        ]);
    }

    public function update(UpdateLetterRequest $request, Letter $letter): JsonResponse
    {
        $updatedLetter = $this->letterService->updateLetter(
            $letter,
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Letter updated successfully',
            'data' => $updatedLetter,
        ]);
    }

    public function destroy(Letter $letter): JsonResponse
    {
        $this->authorize('delete', $letter);

        $this->letterService->deleteLetter($letter, request()->user());

        return response()->json([
            'success' => true,
            'message' => 'Letter deleted successfully',
        ]);
    }
}
```

### Sprint 5: Workflow & Approval Engine (6 weeks)

**Objectives:**
- Build dynamic approval workflow system
- Implement approval notifications
- Create workflow visualization
- Add delegation capabilities

**Workflow Service Implementation:**

```php
<?php
// app/Services/WorkflowService.php
class WorkflowService
{
    public function initializeWorkflow(Letter $letter, User $creator): void
    {
        $requiredApprovers = $this->determineApprovers($letter, $creator);
        
        foreach ($requiredApprovers as $index => $approverData) {
            LetterWorkflow::create([
                'letter_id' => $letter->id,
                'organization_id' => $letter->organization_id,
                'step_order' => $index + 1,
                'approver_position_id' => $approverData['position_id'],
                'approver_user_id' => $approverData['user_id'] ?? null,
                'status' => 'pending',
            ]);
        }

        // Send notification to first approver
        $this->notifyNextApprover($letter);
    }

    public function processApproval(Letter $letter, User $approver, string $action, ?string $comments = null): void
    {
        DB::beginTransaction();

        try {
            $currentStep = $this->getCurrentApprovalStep($letter, $approver);
            
            if (!$currentStep) {
                throw new InvalidOperationException('No pending approval step for this user');
            }

            // Update current step
            $currentStep->update([
                'status' => $action, // 'approved' or 'rejected'
                'approver_user_id' => $approver->id,
                'action_date' => now(),
                'comments' => $comments,
            ]);

            if ($action === 'approved') {
                $this->handleApprovalSuccess($letter, $currentStep);
            } else {
                $this->handleApprovalRejection($letter, $currentStep);
            }

            // Audit log
            app(AuditService::class)->log('workflow_action', $letter, $approver, [
                'action' => $action,
                'step_order' => $currentStep->step_order,
                'comments' => $comments,
            ]);

            DB::commit();

        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    private function handleApprovalSuccess(Letter $letter, LetterWorkflow $currentStep): void
    {
        $nextStep = LetterWorkflow::where('letter_id', $letter->id)
            ->where('step_order', '>', $currentStep->step_order)
            ->where('status', 'pending')
            ->orderBy('step_order')
            ->first();

        if ($nextStep) {
            // More approvals needed
            $this->notifyNextApprover($letter, $nextStep);
        } else {
            // All approvals completed
            $letter->update([
                'status' => 'approved',
                'approved_by' => $currentStep->approver_user_id,
                'approved_at' => now(),
            ]);

            // Notify letter creator
            $this->notifyLetterCreator($letter, 'approved');
        }
    }

    private function handleApprovalRejection(Letter $letter, LetterWorkflow $currentStep): void
    {
        // Mark letter as rejected
        $letter->update(['status' => 'rejected']);

        // Mark all pending steps as skipped
        LetterWorkflow::where('letter_id', $letter->id)
            ->where('status', 'pending')
            ->where('id', '!=', $currentStep->id)
            ->update(['status' => 'skipped']);

        // Notify letter creator
        $this->notifyLetterCreator($letter, 'rejected', $currentStep->comments);
    }

    private function determineApprovers(Letter $letter, User $creator): array
    {
        $approvers = [];
        $hierarchy = $creator->position?->hierarchy_level ?? 10;

        // Business rules for approval workflow
        $rules = [
            'classification' => [
                'confidential' => ['min_hierarchy' => 3],
                'secret' => ['min_hierarchy' => 2],
            ],
            'priority' => [
                'urgent' => ['additional_approver' => true],
            ],
            'amount_threshold' => [
                // If letter mentions financial amounts
                'high_value' => ['min_hierarchy' => 2],
            ],
        ];

        // Standard approval: one level up
        if ($hierarchy > 3) {
            $supervisor = $this->findSupervisor($creator);
            if ($supervisor) {
                $approvers[] = [
                    'position_id' => $supervisor->position_id,
                    'user_id' => $supervisor->id,
                ];
            }
        }

        // Additional approvals based on classification
        if ($letter->classification === 'confidential' && $hierarchy > 3) {
            $seniorManager = $this->findSeniorManager($creator->organization_id, 3);
            if ($seniorManager) {
                $approvers[] = [
                    'position_id' => $seniorManager->position_id,
                    'user_id' => $seniorManager->id,
                ];
            }
        }

        // CEO approval for secret documents
        if ($letter->classification === 'secret') {
            $ceo = $this->findCEO($creator->organization_id);
            if ($ceo && !in_array(['position_id' => $ceo->position_id], $approvers)) {
                $approvers[] = [
                    'position_id' => $ceo->position_id,
                    'user_id' => $ceo->id,
                ];
            }
        }

        return $approvers;
    }
}
```

**Deliverables:**
- ✅ Dynamic workflow engine
- ✅ Approval notification system
- ✅ Workflow delegation features
- ✅ Real-time workflow status updates

## Phase 3: Advanced Features (Q3 2026)

### Sprint 6: Data Migration Tools (6 weeks)

**Migration Command Implementation:**

```php
<?php
// app/Console/Commands/MigrateFromV3Command.php
class MigrateFromV3Command extends Command
{
    protected $signature = 'nosurat:migrate-v3 
                            {--dry-run : Run migration without making changes}
                            {--batch-size=100 : Number of records to process per batch}
                            {--table=all : Specific table to migrate}';

    public function handle(): int
    {
        $this->info('Starting NoSurat v3.0 to v4.0 migration...');

        $isDryRun = $this->option('dry-run');
        $batchSize = (int) $this->option('batch-size');
        $specificTable = $this->option('table');

        $migrationService = app(V3MigrationService::class);

        try {
            if ($specificTable === 'all') {
                $this->migrateAllTables($migrationService, $batchSize, $isDryRun);
            } else {
                $this->migrateSingleTable($migrationService, $specificTable, $batchSize, $isDryRun);
            }

            $this->info('Migration completed successfully!');
            return Command::SUCCESS;

        } catch (Exception $e) {
            $this->error("Migration failed: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }

    private function migrateAllTables(V3MigrationService $service, int $batchSize, bool $isDryRun): void
    {
        $tables = [
            'organizations' => 'migrateOrganizations',
            'departments' => 'migrateDepartments', 
            'branches' => 'migrateBranches',
            'positions' => 'migratePositions',
            'users' => 'migrateUsers',
            'letters' => 'migrateLetters',
        ];

        $progressBar = $this->output->createProgressBar(count($tables));
        $progressBar->start();

        foreach ($tables as $tableName => $method) {
            $this->line("\nMigrating {$tableName}...");
            
            $result = $service->$method($batchSize, $isDryRun);
            
            $this->table(
                ['Table', 'Total Records', 'Migrated', 'Failed', 'Skipped'],
                [[
                    $tableName,
                    $result['total'],
                    $result['migrated'],
                    $result['failed'],
                    $result['skipped']
                ]]
            );
            
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine();
    }
}

// app/Services/V3MigrationService.php
class V3MigrationService
{
    private string $v3Connection = 'nosurat_v3';

    public function migrateUsers(int $batchSize = 100, bool $isDryRun = false): array
    {
        $stats = ['total' => 0, 'migrated' => 0, 'failed' => 0, 'skipped' => 0];
        
        $v3Users = DB::connection($this->v3Connection)
            ->table('userlogin')
            ->orderBy('username');

        $stats['total'] = $v3Users->count();

        $v3Users->chunk($batchSize, function ($users) use (&$stats, $isDryRun) {
            foreach ($users as $v3User) {
                try {
                    if ($this->shouldSkipUser($v3User)) {
                        $stats['skipped']++;
                        continue;
                    }

                    $userData = $this->mapV3UserToV4($v3User);
                    
                    if (!$isDryRun) {
                        User::create($userData);
                    }

                    $stats['migrated']++;

                } catch (Exception $e) {
                    Log::warning("Failed to migrate user {$v3User->username}: {$e->getMessage()}");
                    $stats['failed']++;
                }
            }
        });

        return $stats;
    }

    private function mapV3UserToV4(stdClass $v3User): array
    {
        // Map organization
        $organizationId = $this->mapBranchToOrganization($v3User->branch ?? 'KPO');
        
        // Map department
        $departmentId = $this->mapDepartment($v3User->dept, $organizationId);
        
        // Map position
        $positionId = $this->mapPosition($v3User->position ?? 'Staff', $organizationId);

        return [
            'organization_id' => $organizationId,
            'department_id' => $departmentId,
            'position_id' => $positionId,
            'username' => $v3User->username,
            'email' => $v3User->email ?? "{$v3User->username}@company.com",
            'password' => $v3User->password, // Keep existing hash
            'first_name' => $this->extractFirstName($v3User->name),
            'last_name' => $this->extractLastName($v3User->name),
            'phone' => $v3User->phone,
            'is_admin' => $v3User->level === 'ADMIN',
            'is_active' => true,
            'employment_status' => 'active',
            'migrated_from' => 'nosurat_v3',
            'created_at' => $v3User->created_at ?? now(),
        ];
    }

    public function migrateLetters(int $batchSize = 100, bool $isDryRun = false): array
    {
        $stats = ['total' => 0, 'migrated' => 0, 'failed' => 0, 'skipped' => 0];

        $v3Letters = DB::connection($this->v3Connection)
            ->table('nosurat')
            ->where('nomor', '!=', '')
            ->orderBy('counter');

        $stats['total'] = $v3Letters->count();

        $v3Letters->chunk($batchSize, function ($letters) use (&$stats, $isDryRun) {
            foreach ($letters as $v3Letter) {
                try {
                    $letterData = $this->mapV3LetterToV4($v3Letter);
                    
                    if (!$isDryRun) {
                        Letter::create($letterData);
                    }

                    $stats['migrated']++;

                } catch (Exception $e) {
                    Log::warning("Failed to migrate letter {$v3Letter->counter}: {$e->getMessage()}");
                    $stats['failed']++;
                }
            }
        });

        return $stats;
    }

    private function mapV3LetterToV4(stdClass $v3Letter): array
    {
        return [
            'organization_id' => $this->mapBranchToOrganization($v3Letter->cabang),
            'department_id' => $this->mapDepartment($v3Letter->departemen, null),
            'number' => $v3Letter->nomor,
            'type' => $v3Letter->jenis,
            'subject' => $v3Letter->perihal,
            'letter_date' => $v3Letter->tanggal,
            'from_user_id' => $this->mapUser($v3Letter->user),
            'to_recipients' => json_encode([$v3Letter->kepada]),
            'content' => $this->buildContentFromV3($v3Letter),
            'status' => $v3Letter->status === 'active' ? 'approved' : 'archived',
            'legacy_counter' => $v3Letter->counter,
            'migrated_from' => 'nosurat_v3',
            'created_by' => $this->mapUser($v3Letter->user),
            'created_at' => $v3Letter->tanggal_buat ?? $v3Letter->tanggal,
        ];
    }

    private function buildContentFromV3(stdClass $v3Letter): string
    {
        return sprintf(
            "<h3>%s</h3>\n<p><strong>Kepada:</strong> %s</p>\n<p><strong>Dari:</strong> %s</p>\n<p><strong>Jabatan:</strong> %s</p>\n\n<p>%s</p>",
            $v3Letter->perihal,
            $v3Letter->kepada,
            $v3Letter->dari,
            $v3Letter->jabatan,
            nl2br($v3Letter->perihal)
        );
    }
}
```

### Sprint 7: Bulk Operations & Self-Service (6 weeks)

**Bulk Import Service:**

```php
<?php
// app/Services/BulkImportService.php
class BulkImportService
{
    public function processUserImport(UploadedFile $file, User $importer): ImportResult
    {
        $validator = new BulkUserValidator();
        $processor = new UserBatchProcessor();
        
        // Step 1: Parse file
        $data = $this->parseFile($file);
        
        // Step 2: Validate structure
        $validation = $validator->validate($data, $importer->organization_id);
        
        if ($validation->hasErrors()) {
            return new ImportResult(
                success: false,
                errors: $validation->getErrors(),
                summary: ['total' => count($data), 'processed' => 0]
            );
        }

        // Step 3: Process in batches
        $batchSize = 50;
        $batches = array_chunk($data, $batchSize);
        $summary = ['total' => 0, 'created' => 0, 'updated' => 0, 'failed' => 0];
        $errors = [];

        foreach ($batches as $batchIndex => $batch) {
            $batchResult = $processor->processBatch($batch, $importer);
            
            $summary['total'] += count($batch);
            $summary['created'] += $batchResult->created;
            $summary['updated'] += $batchResult->updated;
            $summary['failed'] += $batchResult->failed;
            
            if ($batchResult->errors) {
                $errors = array_merge($errors, $batchResult->errors);
            }

            // Progress tracking
            broadcast(new BulkImportProgress(
                importId: $this->importId,
                progress: (($batchIndex + 1) / count($batches)) * 100,
                summary: $summary
            ));
        }

        return new ImportResult(
            success: $summary['failed'] === 0,
            errors: $errors,
            summary: $summary
        );
    }
}

// app/Http/Controllers/Api/BulkOperationsController.php
class BulkOperationsController extends Controller
{
    public function importUsers(ImportUsersRequest $request): JsonResponse
    {
        $file = $request->file('file');
        $user = $request->user();

        // Check permissions
        if (!$user->can('bulk_import_users')) {
            abort(403, 'Insufficient permissions for bulk import');
        }

        // Validate file
        $validator = Validator::make(
            ['file' => $file],
            [
                'file' => 'required|mimes:xlsx,csv|max:10240', // 10MB max
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        // Queue import job for large files
        if ($file->getSize() > 1048576) { // 1MB
            $job = new ProcessBulkImportJob($file->store('imports'), 'users', $user->id);
            dispatch($job);

            return response()->json([
                'success' => true,
                'message' => 'Import queued for processing',
                'job_id' => $job->getId(),
            ]);
        }

        // Process immediately for small files
        $result = app(BulkImportService::class)->processUserImport($file, $user);

        return response()->json([
            'success' => $result->success,
            'message' => $result->success ? 'Import completed successfully' : 'Import completed with errors',
            'data' => $result->summary,
            'errors' => $result->errors,
        ]);
    }

    public function exportUsers(ExportUsersRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $user = $request->user();

        // Generate export
        $export = new UsersExport($filters, $user->organization_id);
        
        $filename = "users_export_" . now()->format('Y_m_d_His') . ".xlsx";
        $path = Excel::store($export, $filename, 'local');

        return response()->json([
            'success' => true,
            'message' => 'Export generated successfully',
            'download_url' => route('api.downloads.file', ['filename' => $filename]),
        ]);
    }
}
```

**Deliverables:**
- ✅ Complete data migration tools
- ✅ Interactive bulk import system
- ✅ Export capabilities
- ✅ Progress tracking and notifications

## Phase 4: Testing & Deployment (Q4 2026)

### Sprint 8: Testing & Quality Assurance (4 weeks)

**Test Strategy:**

1. **Unit Testing (PHPUnit)**
```php
<?php
// tests/Unit/Services/LetterServiceTest.php
class LetterServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->organization = Organization::factory()->create(['code' => 'TEST']);
        $this->department = Department::factory()->create(['organization_id' => $this->organization->id]);
        $this->user = User::factory()->create([
            'organization_id' => $this->organization->id,
            'department_id' => $this->department->id,
        ]);
    }

    public function test_can_create_letter_with_valid_data(): void
    {
        $letterData = [
            'type' => 'SP',
            'subject' => 'Test Letter',
            'content' => 'Test content',
            'to_recipients' => ['recipient@test.com'],
            'department_id' => $this->department->id,
            'from_user_id' => $this->user->id,
        ];

        $letter = app(LetterService::class)->createLetter($letterData, $this->user);

        $this->assertNotNull($letter->number);
        $this->assertEquals('SP', $letter->type);
        $this->assertEquals('Test Letter', $letter->subject);
        $this->assertEquals('pending_approval', $letter->status);
    }

    public function test_cannot_create_letter_for_different_organization(): void
    {
        $otherOrg = Organization::factory()->create(['code' => 'OTHER']);
        $otherUser = User::factory()->create(['organization_id' => $otherOrg->id]);

        $letterData = [
            'type' => 'SP',
            'subject' => 'Test Letter',
            'content' => 'Test content',
            'to_recipients' => ['recipient@test.com'],
            'department_id' => $this->department->id,
            'from_user_id' => $otherUser->id,
        ];

        $this->expectException(AuthorizationException::class);

        app(LetterService::class)->createLetter($letterData, $this->user);
    }
}
```

2. **Feature Testing (Laravel Dusk)**
```php
<?php
// tests/Browser/LetterManagementTest.php
class LetterManagementTest extends DuskTestCase
{
    public function test_user_can_create_and_submit_letter(): void
    {
        $user = User::factory()->create();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                   ->visit('/letters/create')
                   ->select('type', 'SP')
                   ->type('subject', 'Automated Test Letter')
                   ->type('content', 'This is a test letter created by automation')
                   ->press('Next')
                   ->waitForText('Recipients & Approval')
                   ->select('from_user_id', $user->id)
                   ->type('recipients[]', 'recipient@test.com')
                   ->press('Next')
                   ->waitForText('Review & Submit')
                   ->press('Submit for Approval')
                   ->waitForText('Letter submitted successfully')
                   ->assertPathIs('/letters');
        });

        $this->assertDatabaseHas('letters', [
            'subject' => 'Automated Test Letter',
            'created_by' => $user->id,
            'status' => 'pending_approval',
        ]);
    }
}
```

### Sprint 9: Production Deployment (4 weeks)

**Deployment Strategy:**

1. **Infrastructure Setup**
```yaml
# docker-compose.prod.yml
version: '3.8'
services:
  nginx:
    image: nginx:alpine
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./docker/nginx/conf.d:/etc/nginx/conf.d
      - ./ssl:/etc/ssl
      - app_static:/var/www/html/public
    depends_on:
      - app

  app:
    build:
      context: .
      dockerfile: Dockerfile.prod
    volumes:
      - app_static:/var/www/html/public
      - app_storage:/var/www/html/storage
    environment:
      APP_ENV: production
      APP_DEBUG: false
    depends_on:
      - mysql
      - redis

  mysql:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: ${MYSQL_ROOT_PASSWORD}
      MYSQL_DATABASE: nosurat_v4
    volumes:
      - mysql_data:/var/lib/mysql
    command: --innodb-buffer-pool-size=1G

  redis:
    image: redis:alpine
    command: redis-server --maxmemory 256mb

volumes:
  mysql_data:
  app_static:
  app_storage:
```

2. **Zero-Downtime Deployment Script**
```bash
#!/bin/bash
# deploy.sh

set -e

RELEASE_DIR="/var/www/nosurat-v4/releases/$(date +%Y%m%d%H%M%S)"
CURRENT_DIR="/var/www/nosurat-v4/current"
SHARED_DIR="/var/www/nosurat-v4/shared"

echo "🚀 Starting deployment..."

# Create release directory
mkdir -p $RELEASE_DIR
cd $RELEASE_DIR

# Clone repository
git clone --branch main --depth 1 https://github.com/company/nosurat-v4.git .

# Install dependencies
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build

# Link shared files
ln -s $SHARED_DIR/.env .env
ln -s $SHARED_DIR/storage/app/uploads storage/app/uploads

# Run migrations
php artisan migrate --force

# Clear caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Switch to new release
ln -sfn $RELEASE_DIR $CURRENT_DIR

# Restart services
sudo systemctl reload php8.2-fpm
sudo systemctl reload nginx

# Run health check
if curl -f http://localhost/health-check; then
    echo "✅ Deployment successful"
    
    # Cleanup old releases (keep last 3)
    cd /var/www/nosurat-v4/releases
    ls -t | tail -n +4 | xargs rm -rf
else
    echo "❌ Health check failed, rolling back"
    # Rollback logic here
    exit 1
fi
```

**Monitoring Setup:**

```php
<?php
// app/Http/Controllers/HealthCheckController.php
class HealthCheckController extends Controller
{
    public function check(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'redis' => $this->checkRedis(),
            'storage' => $this->checkStorage(),
            'queue' => $this->checkQueue(),
        ];

        $overallStatus = collect($checks)->every(fn($check) => $check['status'] === 'ok');

        return response()->json([
            'status' => $overallStatus ? 'ok' : 'error',
            'timestamp' => now()->toISOString(),
            'checks' => $checks,
        ], $overallStatus ? 200 : 503);
    }

    private function checkDatabase(): array
    {
        try {
            DB::connection()->getPdo();
            return ['status' => 'ok', 'message' => 'Database connection successful'];
        } catch (Exception $e) {
            return ['status' => 'error', 'message' => 'Database connection failed'];
        }
    }
}
```

## Success Metrics & KPIs

### Technical Metrics
- **Performance**: Page load time < 2 seconds
- **Availability**: 99.5% uptime
- **Security**: Zero critical vulnerabilities
- **Code Quality**: 90%+ test coverage

### Business Metrics
- **User Adoption**: 80% of users migrated within 3 months
- **Letter Processing**: 50% faster letter creation workflow
- **Administrative Efficiency**: 70% reduction in IT support tickets
- **Data Integrity**: 100% successful data migration

### User Satisfaction Metrics
- **System Usability Scale (SUS)**: Score > 75
- **Net Promoter Score (NPS)**: Score > 50
- **Task Completion Rate**: > 95%
- **Support Ticket Reduction**: > 60%

---
**Document Version**: 1.0  
**Last Updated**: January 9, 2026  
**Project Status**: Documentation Phase Complete