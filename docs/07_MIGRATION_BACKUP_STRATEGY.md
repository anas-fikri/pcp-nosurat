# NoSurat v4.0 - Data Migration & Backup Strategy

## Migration Overview

### Migration Scope
- **Source System**: NoSurat v3.0 (PHP Native + MySQL)
- **Target System**: NoSurat v4.0 (Laravel 11.x + MySQL 8.0+)
- **Migration Type**: Complete system upgrade with data preservation
- **Estimated Data Volume**: 
  - Users: ~200 records
  - Letters: ~5,000-10,000 records
  - Organizational data: ~500 records

## Pre-Migration Analysis

### V3 Database Schema Analysis
Based on analysis of `/data/docker-data/nosurat-v3/u0793433_nosurat.sql`:

```sql
-- Key V3 tables identified:
-- 1. userlogin - User authentication and basic info
-- 2. nosurat - Letter records with hierarchical data
-- 3. Branch/departmental data embedded in user records
-- 4. Counter-based numbering system
```

#### V3 Data Structure Mapping

| V3 Table | V3 Key Fields | V4 Target Table | Mapping Notes |
|----------|---------------|-----------------|---------------|
| `userlogin` | username, password, name, level, branch, dept | `users` | Split into users + organizations |
| `nosurat` | counter, nomor, jenis, perihal, tanggal, user | `letters` | Enhanced with workflow data |
| Branch data | Embedded in userlogin.branch | `organizations`, `branches` | Normalize into separate tables |
| Department data | Embedded in userlogin.dept | `departments` | Create hierarchical structure |

## Migration Strategy

### Phase 1: Data Preparation & Validation

#### Step 1.1: Source Database Backup
```bash
#!/bin/bash
# backup_v3_source.sh

BACKUP_DIR="/data/docker-data/nosurat-v3/migration_backups"
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
BACKUP_FILE="nosurat_v3_pre_migration_${TIMESTAMP}.sql"

# Create backup directory
mkdir -p $BACKUP_DIR

# Export V3 database
mysqldump -h localhost -u nosurat_user -p \
  --single-transaction \
  --routines \
  --triggers \
  --add-drop-database \
  --databases u0793433_nosurat > "$BACKUP_DIR/$BACKUP_FILE"

# Compress backup
gzip "$BACKUP_DIR/$BACKUP_FILE"

echo "V3 Database backup completed: $BACKUP_DIR/${BACKUP_FILE}.gz"
```

#### Step 1.2: Data Quality Assessment
```php
<?php
// app/Console/Commands/AssessV3DataQualityCommand.php

class AssessV3DataQualityCommand extends Command
{
    protected $signature = 'nosurat:assess-v3-data';

    public function handle(): int
    {
        $this->info('Assessing V3 data quality...');
        
        $assessment = [
            'users' => $this->assessUsers(),
            'letters' => $this->assessLetters(),
            'organizational_data' => $this->assessOrganizationalData(),
        ];

        $this->displayAssessment($assessment);
        
        return Command::SUCCESS;
    }

    private function assessUsers(): array
    {
        $v3Db = DB::connection('nosurat_v3');
        
        $totalUsers = $v3Db->table('userlogin')->count();
        $activeUsers = $v3Db->table('userlogin')
            ->where('status', '!=', 'inactive')
            ->count();
        
        $usersWithoutEmail = $v3Db->table('userlogin')
            ->whereNull('email')
            ->orWhere('email', '')
            ->count();
            
        $duplicateUsernames = $v3Db->table('userlogin')
            ->select('username')
            ->groupBy('username')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        return [
            'total_users' => $totalUsers,
            'active_users' => $activeUsers,
            'users_without_email' => $usersWithoutEmail,
            'duplicate_usernames' => $duplicateUsernames,
            'quality_score' => $this->calculateQualityScore([
                $duplicateUsernames === 0 ? 100 : 0,
                $usersWithoutEmail === 0 ? 100 : ($totalUsers - $usersWithoutEmail) / $totalUsers * 100,
            ]),
        ];
    }

    private function assessLetters(): array
    {
        $v3Db = DB::connection('nosurat_v3');
        
        $totalLetters = $v3Db->table('nosurat')->count();
        $lettersWithNumbers = $v3Db->table('nosurat')
            ->whereNotNull('nomor')
            ->where('nomor', '!=', '')
            ->count();
            
        $lettersWithValidDates = $v3Db->table('nosurat')
            ->whereNotNull('tanggal')
            ->where('tanggal', '!=', '0000-00-00')
            ->count();

        return [
            'total_letters' => $totalLetters,
            'letters_with_numbers' => $lettersWithNumbers,
            'letters_with_valid_dates' => $lettersWithValidDates,
            'quality_score' => $this->calculateQualityScore([
                $lettersWithNumbers / $totalLetters * 100,
                $lettersWithValidDates / $totalLetters * 100,
            ]),
        ];
    }
}
```

### Phase 2: Schema Preparation

#### Step 2.1: V4 Database Setup
```bash
# Create V4 databases
mysql -u root -p << EOF
CREATE DATABASE nosurat_v4_production CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE nosurat_v4_staging CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'nosurat_v4'@'localhost' IDENTIFIED BY 'secure_password_here';
GRANT ALL PRIVILEGES ON nosurat_v4_production.* TO 'nosurat_v4'@'localhost';
GRANT ALL PRIVILEGES ON nosurat_v4_staging.* TO 'nosurat_v4'@'localhost';
FLUSH PRIVILEGES;
EOF
```

#### Step 2.2: Run V4 Migrations
```bash
# Setup V4 schema
cd /data/docker-data/nosurat-v4
php artisan migrate --database=nosurat_v4_staging
php artisan db:seed --class=OrganizationSeeder --database=nosurat_v4_staging
php artisan db:seed --class=MasterDataSeeder --database=nosurat_v4_staging
```

### Phase 3: Data Transformation & Migration

#### Step 3.1: Organization & Branch Mapping
```php
<?php
// app/Services/V3MigrationService.php

class V3MigrationService
{
    private array $branchToOrgMapping = [
        'KPO' => ['org_id' => 1, 'org_code' => 'YTP'], // Yapindo Transportama
        'TERMINAL' => ['org_id' => 1, 'org_code' => 'YTP'],
        'PBA' => ['org_id' => 2, 'org_code' => 'PBA'], // Pinastika Berkah Andalan
        'OFFICE' => ['org_id' => 2, 'org_code' => 'PBA'],
    ];

    private array $departmentMapping = [
        'HRD' => 'Human Resources',
        'IT' => 'Information Technology', 
        'OPS' => 'Operations',
        'FIN' => 'Finance',
        'ADMIN' => 'Administration',
        'MGMT' => 'Management',
    ];

    public function createOrganizationalStructure(): void
    {
        DB::beginTransaction();
        
        try {
            // Create organizations
            $ytp = Organization::create([
                'code' => 'YTP',
                'name' => 'Yapindo Transportama',
                'full_name' => 'PT Yapindo Transportama',
                'settings' => [
                    'letter_numbering_format' => '{counter:04d}/{type}/{dept}/{org}/{month_roman}/{year}',
                    'timezone' => 'Asia/Jakarta',
                ],
            ]);

            $pba = Organization::create([
                'code' => 'PBA',
                'name' => 'Pinastika Berkah Andalan',
                'full_name' => 'PT Pinastika Berkah Andalan',
                'settings' => [
                    'letter_numbering_format' => '{counter:04d}/{type}/{dept}/{org}/{month_roman}/{year}',
                    'timezone' => 'Asia/Jakarta',
                ],
            ]);

            // Create departments for each organization
            $this->createDepartments($ytp->id);
            $this->createDepartments($pba->id);

            // Create branches
            $this->createBranches($ytp->id, ['Jakarta Office', 'Terminal Operations']);
            $this->createBranches($pba->id, ['Head Office', 'Branch Operations']);

            DB::commit();
            
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function migrateUsers(): MigrationResult
    {
        $result = new MigrationResult();
        
        $v3Users = DB::connection('nosurat_v3')
            ->table('userlogin')
            ->get();

        foreach ($v3Users as $v3User) {
            try {
                $organizationMapping = $this->mapBranchToOrganization($v3User->branch);
                $departmentId = $this->mapDepartment($v3User->dept, $organizationMapping['org_id']);
                
                $userData = [
                    'organization_id' => $organizationMapping['org_id'],
                    'department_id' => $departmentId,
                    'username' => $v3User->username,
                    'email' => $v3User->email ?: $this->generateEmail($v3User->username, $organizationMapping['org_code']),
                    'password' => $v3User->password, // Keep existing hash
                    'first_name' => $this->extractFirstName($v3User->name),
                    'last_name' => $this->extractLastName($v3User->name),
                    'phone' => $v3User->phone,
                    'is_admin' => $this->mapUserLevel($v3User->level),
                    'is_active' => $v3User->status !== 'inactive',
                    'employment_status' => 'active',
                    'migrated_from' => 'nosurat_v3',
                    'legacy_user_id' => $v3User->id,
                ];

                $user = User::create($userData);
                $result->addSuccess('user', $v3User->username);

            } catch (Exception $e) {
                $result->addError('user', $v3User->username, $e->getMessage());
                Log::warning("Failed to migrate user {$v3User->username}: " . $e->getMessage());
            }
        }

        return $result;
    }

    public function migrateLetters(): MigrationResult
    {
        $result = new MigrationResult();
        
        $v3Letters = DB::connection('nosurat_v3')
            ->table('nosurat')
            ->whereNotNull('nomor')
            ->where('nomor', '!=', '')
            ->orderBy('counter')
            ->get();

        foreach ($v3Letters as $v3Letter) {
            try {
                // Map user
                $fromUser = User::where('migrated_from', 'nosurat_v3')
                    ->whereJsonContains('migration_metadata->legacy_username', $v3Letter->user)
                    ->first();

                if (!$fromUser) {
                    throw new Exception("User not found for letter: {$v3Letter->user}");
                }

                $letterData = [
                    'organization_id' => $fromUser->organization_id,
                    'department_id' => $fromUser->department_id,
                    'number' => $v3Letter->nomor,
                    'type' => $this->mapLetterType($v3Letter->jenis),
                    'subject' => $v3Letter->perihal,
                    'content' => $this->buildLetterContent($v3Letter),
                    'letter_date' => $v3Letter->tanggal,
                    'from_user_id' => $fromUser->id,
                    'to_recipients' => json_encode($this->parseRecipients($v3Letter->kepada)),
                    'status' => 'approved', // Assume migrated letters are approved
                    'classification' => 'internal',
                    'legacy_counter' => $v3Letter->counter,
                    'migrated_from' => 'nosurat_v3',
                    'created_by' => $fromUser->id,
                    'created_at' => $v3Letter->tanggal_buat ?: $v3Letter->tanggal,
                    'approved_at' => $v3Letter->tanggal,
                    'approved_by' => $fromUser->id,
                ];

                $letter = Letter::create($letterData);
                
                // Update numbering counters
                $this->updateNumberingCounter($letter);
                
                $result->addSuccess('letter', $v3Letter->counter);

            } catch (Exception $e) {
                $result->addError('letter', $v3Letter->counter, $e->getMessage());
                Log::warning("Failed to migrate letter {$v3Letter->counter}: " . $e->getMessage());
            }
        }

        return $result;
    }

    private function updateNumberingCounter(Letter $letter): void
    {
        $config = LetterNumberingConfig::firstOrCreate([
            'organization_id' => $letter->organization_id,
            'department_id' => $letter->department_id,
            'letter_type' => $letter->type,
        ], [
            'format_template' => '{counter:04d}/{type}/{dept}/{org}/{month_roman}/{year}',
            'current_counter' => 0,
            'counter_reset_period' => 'yearly',
            'last_reset_date' => now()->startOfYear(),
        ]);

        // Set counter to highest value from migrated data
        $maxLegacyCounter = Letter::where('organization_id', $letter->organization_id)
            ->where('department_id', $letter->department_id)
            ->where('type', $letter->type)
            ->whereNotNull('legacy_counter')
            ->max('legacy_counter');

        if ($maxLegacyCounter && $maxLegacyCounter > $config->current_counter) {
            $config->update(['current_counter' => $maxLegacyCounter]);
        }
    }
}
```

#### Step 3.2: Migration Execution Script
```bash
#!/bin/bash
# execute_migration.sh

set -e

MIGRATION_LOG_DIR="/data/docker-data/nosurat-v4/storage/logs/migration"
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")

mkdir -p $MIGRATION_LOG_DIR

echo "🚀 Starting NoSurat v3 to v4 migration at $(date)"
echo "📝 Logs will be written to: $MIGRATION_LOG_DIR"

# Step 1: Backup V3 database
echo "📦 Creating V3 backup..."
php artisan nosurat:backup-v3 --output="$MIGRATION_LOG_DIR/v3_backup_$TIMESTAMP.sql.gz"

# Step 2: Prepare V4 database
echo "🗄️ Setting up V4 schema..."
php artisan migrate --database=nosurat_v4_staging
php artisan db:seed --class=MasterDataSeeder --database=nosurat_v4_staging

# Step 3: Data quality assessment
echo "🔍 Assessing V3 data quality..."
php artisan nosurat:assess-v3-data --output="$MIGRATION_LOG_DIR/data_quality_$TIMESTAMP.json"

# Step 4: Execute migration
echo "⚡ Starting data migration..."

# Migrate organizational structure
php artisan nosurat:migrate-v3 --table=organizations --batch-size=50 \
  --log="$MIGRATION_LOG_DIR/migration_organizations_$TIMESTAMP.log"

# Migrate users
php artisan nosurat:migrate-v3 --table=users --batch-size=100 \
  --log="$MIGRATION_LOG_DIR/migration_users_$TIMESTAMP.log"

# Migrate letters
php artisan nosurat:migrate-v3 --table=letters --batch-size=200 \
  --log="$MIGRATION_LOG_DIR/migration_letters_$TIMESTAMP.log"

# Step 5: Validation
echo "✅ Validating migrated data..."
php artisan nosurat:validate-migration \
  --report="$MIGRATION_LOG_DIR/validation_report_$TIMESTAMP.json"

# Step 6: Update sequences and counters
echo "🔢 Updating numbering sequences..."
php artisan nosurat:update-sequences

echo "🎉 Migration completed successfully at $(date)"
echo "📊 Check reports in: $MIGRATION_LOG_DIR"
```

## Data Validation & Quality Assurance

### Validation Checklist

#### Pre-Migration Validation
- [ ] V3 database backup completed and verified
- [ ] V4 schema deployed and tested
- [ ] Migration scripts tested on sample data
- [ ] Rollback procedures prepared and tested

#### Post-Migration Validation
```php
<?php
// app/Console/Commands/ValidateMigrationCommand.php

class ValidateMigrationCommand extends Command
{
    protected $signature = 'nosurat:validate-migration 
                            {--report= : Output validation report to file}';

    public function handle(): int
    {
        $validation = [
            'record_counts' => $this->validateRecordCounts(),
            'data_integrity' => $this->validateDataIntegrity(), 
            'referential_integrity' => $this->validateReferentialIntegrity(),
            'business_rules' => $this->validateBusinessRules(),
        ];

        $overallStatus = collect($validation)->every(fn($check) => $check['status'] === 'passed');

        if ($this->option('report')) {
            file_put_contents($this->option('report'), json_encode($validation, JSON_PRETTY_PRINT));
        }

        $this->displayValidationResults($validation);

        return $overallStatus ? Command::SUCCESS : Command::FAILURE;
    }

    private function validateRecordCounts(): array
    {
        $v3Counts = [
            'users' => DB::connection('nosurat_v3')->table('userlogin')->count(),
            'letters' => DB::connection('nosurat_v3')->table('nosurat')
                ->whereNotNull('nomor')->where('nomor', '!=', '')->count(),
        ];

        $v4Counts = [
            'users' => User::where('migrated_from', 'nosurat_v3')->count(),
            'letters' => Letter::where('migrated_from', 'nosurat_v3')->count(),
        ];

        $status = ($v3Counts['users'] === $v4Counts['users'] && 
                  $v3Counts['letters'] === $v4Counts['letters']) ? 'passed' : 'failed';

        return [
            'status' => $status,
            'v3_counts' => $v3Counts,
            'v4_counts' => $v4Counts,
            'discrepancies' => [
                'users' => $v3Counts['users'] - $v4Counts['users'],
                'letters' => $v3Counts['letters'] - $v4Counts['letters'],
            ],
        ];
    }

    private function validateDataIntegrity(): array
    {
        $checks = [];

        // Check for orphaned records
        $orphanedLetters = Letter::whereDoesntHave('creator')->count();
        $orphanedWorkflows = LetterWorkflow::whereDoesntHave('letter')->count();

        // Check for invalid data
        $invalidEmails = User::whereNotNull('email')
            ->where('email', 'not regexp', '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$')
            ->count();

        $invalidDates = Letter::where('letter_date', '>', now()->addDay())->count();

        $checks['orphaned_data'] = [
            'letters' => $orphanedLetters,
            'workflows' => $orphanedWorkflows,
        ];

        $checks['invalid_data'] = [
            'emails' => $invalidEmails,
            'future_dates' => $invalidDates,
        ];

        $status = ($orphanedLetters + $orphanedWorkflows + $invalidEmails + $invalidDates) === 0 
            ? 'passed' : 'failed';

        return ['status' => $status, 'details' => $checks];
    }
}
```

## Backup Strategy

### Automated Backup System

#### Daily Incremental Backups
```bash
#!/bin/bash
# daily_backup.sh

BACKUP_DIR="/data/docker-data/nosurat-v4/backups/daily"
RETENTION_DAYS=30
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")

# Create backup directory
mkdir -p $BACKUP_DIR

# Database backup
mysqldump -h localhost -u nosurat_v4 -p \
  --single-transaction \
  --routines \
  --triggers \
  --quick \
  --lock-tables=false \
  nosurat_v4_production | gzip > "$BACKUP_DIR/db_$TIMESTAMP.sql.gz"

# File system backup (uploads, logs)
tar -czf "$BACKUP_DIR/files_$TIMESTAMP.tar.gz" \
  /data/docker-data/nosurat-v4/storage/app/uploads \
  /data/docker-data/nosurat-v4/storage/logs

# Cleanup old backups
find $BACKUP_DIR -name "*.gz" -mtime +$RETENTION_DAYS -delete

echo "Daily backup completed: $TIMESTAMP"
```

#### Weekly Full Backups
```bash
#!/bin/bash
# weekly_backup.sh

BACKUP_DIR="/data/docker-data/nosurat-v4/backups/weekly"
RETENTION_WEEKS=12
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")

mkdir -p $BACKUP_DIR

# Full application backup
tar -czf "$BACKUP_DIR/full_backup_$TIMESTAMP.tar.gz" \
  --exclude="node_modules" \
  --exclude=".git" \
  --exclude="storage/logs/*" \
  /data/docker-data/nosurat-v4/

# Database backup with structure
mysqldump -h localhost -u nosurat_v4 -p \
  --single-transaction \
  --routines \
  --triggers \
  --add-drop-database \
  --databases nosurat_v4_production | gzip > "$BACKUP_DIR/full_db_$TIMESTAMP.sql.gz"

# Cleanup old backups
find $BACKUP_DIR -name "*.tar.gz" -mtime +$((RETENTION_WEEKS * 7)) -delete

echo "Weekly backup completed: $TIMESTAMP"
```

#### Self-Service Backup Interface
```php
<?php
// app/Http/Controllers/Admin/BackupController.php

class BackupController extends Controller
{
    public function __construct(private BackupService $backupService)
    {
        $this->middleware(['auth', 'can:manage_backups']);
    }

    public function index(): View
    {
        $backups = $this->backupService->listBackups();
        
        return view('admin.backups.index', compact('backups'));
    }

    public function create(CreateBackupRequest $request): JsonResponse
    {
        $type = $request->input('type'); // 'database', 'files', 'full'
        $description = $request->input('description');

        $backup = $this->backupService->createBackup($type, $description, auth()->user());

        return response()->json([
            'success' => true,
            'message' => 'Backup created successfully',
            'backup_id' => $backup->id,
        ]);
    }

    public function download(Backup $backup): StreamedResponse
    {
        abort_unless($backup->status === 'completed', 404);

        return response()->streamDownload(function () use ($backup) {
            readfile($backup->file_path);
        }, $backup->filename);
    }

    public function restore(RestoreBackupRequest $request, Backup $backup): JsonResponse
    {
        if (!$backup->isRestorable()) {
            abort(422, 'This backup cannot be restored');
        }

        $job = new RestoreBackupJob($backup, auth()->user());
        dispatch($job);

        return response()->json([
            'success' => true,
            'message' => 'Restore process started',
            'job_id' => $job->getId(),
        ]);
    }
}

// app/Services/BackupService.php
class BackupService
{
    public function createBackup(string $type, ?string $description, User $user): Backup
    {
        $backup = Backup::create([
            'type' => $type,
            'description' => $description,
            'created_by' => $user->id,
            'organization_id' => $user->organization_id,
            'status' => 'pending',
        ]);

        dispatch(new CreateBackupJob($backup));

        return $backup;
    }

    public function listBackups(User $user = null): Collection
    {
        $query = Backup::with('creator')
            ->orderBy('created_at', 'desc');

        if ($user && !$user->is_admin) {
            $query->where('organization_id', $user->organization_id);
        }

        return $query->get();
    }
}
```

## Disaster Recovery

### Recovery Time Objectives (RTO)
- **Database Corruption**: < 4 hours
- **Server Failure**: < 8 hours  
- **Complete System Loss**: < 24 hours

### Recovery Point Objectives (RPO)
- **Database**: < 1 hour (incremental backups)
- **Files**: < 24 hours (daily backups)
- **System Configuration**: < 1 week (weekly backups)

### Recovery Procedures

#### Database Recovery
```bash
#!/bin/bash
# restore_database.sh

BACKUP_FILE=$1
RESTORE_DB="nosurat_v4_restore_$(date +%s)"

# Create restore database
mysql -u root -p -e "CREATE DATABASE $RESTORE_DB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Restore from backup
gunzip -c $BACKUP_FILE | mysql -u root -p $RESTORE_DB

# Verify restoration
php artisan nosurat:verify-backup --database=$RESTORE_DB

# Switch to restored database if verification passes
mysql -u root -p << EOF
DROP DATABASE nosurat_v4_production;
ALTER DATABASE $RESTORE_DB RENAME TO nosurat_v4_production;
EOF

echo "Database restoration completed"
```

#### Application Recovery
```bash
#!/bin/bash
# restore_application.sh

BACKUP_ARCHIVE=$1
RESTORE_DIR="/data/docker-data/nosurat-v4-restore"

# Extract backup
mkdir -p $RESTORE_DIR
tar -xzf $BACKUP_ARCHIVE -C $RESTORE_DIR

# Restore environment configuration
cp $RESTORE_DIR/.env.production $RESTORE_DIR/.env

# Install dependencies and clear caches
cd $RESTORE_DIR
composer install --no-dev --optimize-autoloader
php artisan config:cache
php artisan route:cache

# Switch to restored application
mv /data/docker-data/nosurat-v4 /data/docker-data/nosurat-v4-backup
mv $RESTORE_DIR /data/docker-data/nosurat-v4

# Restart services
systemctl restart php8.2-fpm
systemctl restart nginx

echo "Application restoration completed"
```

---
**Document Version**: 1.0  
**Last Updated**: January 9, 2026  
**Migration Status**: Ready for Execution