# NoSurat v4.0 - Security Framework & OWASP Compliance

## Security Architecture Overview

NoSurat v4.0 mengimplementasikan **comprehensive security framework** yang mengikuti standar **OWASP Top 10** dan industry best practices untuk melindungi data sensitif organisasi dan memastikan compliance dengan regulasi keamanan.

## OWASP Top 10 Mitigation Strategy

### 1. Broken Access Control (A01:2021)

**Implementation:**
```php
<?php
// Role-Based Access Control (RBAC)
class AccessControlMiddleware
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = $request->user();
        
        // Check organization context
        if (!$this->validateOrganizationAccess($user, $request)) {
            abort(403, 'Organization access denied');
        }
        
        // Check hierarchical permissions
        if (!$this->userHasPermission($user, $permission)) {
            abort(403, 'Insufficient permissions');
        }
        
        // Check object-level permissions
        if ($request->route('id')) {
            if (!$this->validateObjectAccess($user, $request->route('id'), $permission)) {
                abort(403, 'Object access denied');
            }
        }
        
        return $next($request);
    }
    
    private function validateOrganizationAccess(User $user, Request $request): bool
    {
        $requestedOrgId = $request->input('organization_id') ?? 
                         $request->route('organization_id');
        
        return $requestedOrgId === null || $user->organization_id === $requestedOrgId;
    }
    
    private function userHasPermission(User $user, string $permission): bool
    {
        // Check direct permissions
        if ($user->permissions->contains('name', $permission)) {
            return true;
        }
        
        // Check hierarchical permissions
        return $user->position?->hierarchy_level <= $this->getRequiredHierarchyLevel($permission);
    }
}

// Hierarchical data access control
class HierarchicalPolicy
{
    public function viewLetter(User $user, Letter $letter): bool
    {
        // Same organization required
        if ($user->organization_id !== $letter->organization_id) {
            return false;
        }
        
        // Creator can always view
        if ($user->id === $letter->created_by) {
            return true;
        }
        
        // Department head can view department letters
        if ($user->id === $letter->department->head_user_id) {
            return true;
        }
        
        // Higher hierarchy can view lower hierarchy letters
        $creatorHierarchy = $letter->creator->position?->hierarchy_level ?? 10;
        $userHierarchy = $user->position?->hierarchy_level ?? 10;
        
        return $userHierarchy <= $creatorHierarchy;
    }
}
```

**Configuration:**
```php
// config/permissions.php
return [
    'letter' => [
        'create' => ['hierarchy_level' => 8, 'department' => 'same_or_subordinate'],
        'approve' => ['hierarchy_level' => 6, 'approval_required' => true],
        'view_all' => ['hierarchy_level' => 4, 'scope' => 'organization'],
        'delete' => ['hierarchy_level' => 3, 'creator_only' => true],
    ],
    'user' => [
        'create' => ['hierarchy_level' => 5, 'role' => 'admin'],
        'edit' => ['hierarchy_level' => 5, 'scope' => 'same_or_lower'],
        'view_salary' => ['hierarchy_level' => 3, 'hr_only' => true],
    ],
];
```

### 2. Cryptographic Failures (A02:2021)

**Implementation:**
```php
<?php
class EncryptionService
{
    private const CIPHER = 'AES-256-GCM';
    
    public function encryptSensitiveData(string $data): array
    {
        $key = base64_decode(config('app.encryption_key'));
        $iv = random_bytes(12); // GCM recommended IV length
        $tag = '';
        
        $encrypted = openssl_encrypt($data, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);
        
        return [
            'data' => base64_encode($encrypted),
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
            'cipher' => self::CIPHER,
        ];
    }
    
    public function decryptSensitiveData(array $encryptedData): string
    {
        $key = base64_decode(config('app.encryption_key'));
        $iv = base64_decode($encryptedData['iv']);
        $tag = base64_decode($encryptedData['tag']);
        $data = base64_decode($encryptedData['data']);
        
        $decrypted = openssl_decrypt($data, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);
        
        if ($decrypted === false) {
            throw new DecryptionException('Failed to decrypt data');
        }
        
        return $decrypted;
    }
}

// Database encryption for sensitive fields
class User extends Model
{
    protected $casts = [
        'phone' => EncryptedCast::class,
        'personal_data' => EncryptedJsonCast::class,
    ];
}

// Password security
class PasswordService
{
    public function hashPassword(string $password): string
    {
        // Use Argon2id with strong parameters
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,  // 64 MB
            'time_cost' => 4,        // 4 iterations
            'threads' => 3,          // 3 threads
        ]);
    }
    
    public function validatePasswordStrength(string $password): array
    {
        $errors = [];
        
        if (strlen($password) < 12) {
            $errors[] = 'Password must be at least 12 characters long';
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter';
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain at least one lowercase letter';
        }
        
        if (!preg_match('/\d/', $password)) {
            $errors[] = 'Password must contain at least one number';
        }
        
        if (!preg_match('/[^a-zA-Z\d]/', $password)) {
            $errors[] = 'Password must contain at least one special character';
        }
        
        return $errors;
    }
}
```

### 3. Injection Attacks (A03:2021)

**Implementation:**
```php
<?php
// SQL Injection Prevention
class SecureRepository
{
    public function findLettersWithFilters(array $filters): Collection
    {
        $query = Letter::query()
            ->where('organization_id', auth()->user()->organization_id);
        
        // Use parameter binding for all user inputs
        if (isset($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('subject', 'LIKE', '%' . addslashes($filters['search']) . '%')
                  ->orWhere('content', 'LIKE', '%' . addslashes($filters['search']) . '%');
            });
        }
        
        if (isset($filters['department_id'])) {
            $query->where('department_id', (int) $filters['department_id']);
        }
        
        if (isset($filters['date_from'])) {
            $query->where('letter_date', '>=', Carbon::parse($filters['date_from']));
        }
        
        return $query->get();
    }
}

// NoSQL Injection Prevention (for JSON fields)
class JsonFilterService
{
    public function sanitizeJsonFilter(array $filter): array
    {
        $sanitized = [];
        
        foreach ($filter as $key => $value) {
            // Whitelist allowed keys
            if (!in_array($key, ['tags', 'metadata', 'settings'])) {
                continue;
            }
            
            // Sanitize values
            if (is_string($value)) {
                $sanitized[$key] = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->sanitizeJsonFilter($value);
            } elseif (is_numeric($value)) {
                $sanitized[$key] = $value;
            }
        }
        
        return $sanitized;
    }
}

// Command Injection Prevention
class FileProcessingService
{
    public function processUploadedFile(UploadedFile $file): array
    {
        // Validate file type using MIME detection
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file->getPathname());
        finfo_close($finfo);
        
        $allowedTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];
        
        if (!in_array($mimeType, $allowedTypes)) {
            throw new InvalidFileTypeException('File type not allowed');
        }
        
        // Sanitize filename
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
        $safeName = substr($safeName, 0, 100); // Limit length
        
        // Use safe path construction
        $storage_path = storage_path('app/uploads/' . auth()->user()->organization_id);
        $filename = time() . '_' . $safeName;
        
        // Move file safely without shell execution
        $file->move($storage_path, $filename);
        
        return [
            'original_name' => $file->getClientOriginalName(),
            'stored_name' => $filename,
            'path' => $storage_path . '/' . $filename,
            'mime_type' => $mimeType,
            'size' => $file->getSize(),
        ];
    }
}
```

### 4. Insecure Design (A04:2021)

**Implementation:**
```php
<?php
// Secure workflow design
class LetterWorkflowService
{
    public function createApprovalWorkflow(Letter $letter, User $creator): void
    {
        $requiredApprovers = $this->determineRequiredApprovers($letter, $creator);
        
        foreach ($requiredApprovers as $index => $approver) {
            LetterWorkflow::create([
                'letter_id' => $letter->id,
                'step_order' => $index + 1,
                'approver_position_id' => $approver['position_id'],
                'organization_id' => $letter->organization_id,
                'status' => 'pending',
            ]);
        }
        
        // Audit trail
        AuditLog::create([
            'organization_id' => $letter->organization_id,
            'user_id' => $creator->id,
            'event_type' => 'workflow_created',
            'entity_type' => 'Letter',
            'entity_id' => $letter->id,
            'context' => [
                'required_approvers' => count($requiredApprovers),
                'creator_hierarchy' => $creator->position?->hierarchy_level,
            ],
        ]);
    }
    
    private function determineRequiredApprovers(Letter $letter, User $creator): array
    {
        $approvers = [];
        $creatorLevel = $creator->position?->hierarchy_level ?? 10;
        
        // Business rule: letters require approval from 1 level higher
        // Unless creator is already at top 3 levels
        if ($creatorLevel > 3) {
            // Find immediate supervisor
            $supervisor = Position::where('organization_id', $creator->organization_id)
                ->where('hierarchy_level', $creatorLevel - 1)
                ->where('department_id', $creator->department_id)
                ->first();
            
            if ($supervisor) {
                $approvers[] = ['position_id' => $supervisor->id];
            }
            
            // For sensitive documents, require additional approval
            if (in_array($letter->classification, ['confidential', 'secret'])) {
                $seniorManager = Position::where('organization_id', $creator->organization_id)
                    ->where('hierarchy_level', '<=', 3)
                    ->where('can_approve_letters', true)
                    ->first();
                
                if ($seniorManager) {
                    $approvers[] = ['position_id' => $seniorManager->id];
                }
            }
        }
        
        return $approvers;
    }
}

// Rate limiting design
class RateLimitingService
{
    public function checkRateLimit(string $action, User $user): void
    {
        $limits = [
            'letter_creation' => ['count' => 50, 'window' => 3600], // 50 per hour
            'login_attempts' => ['count' => 5, 'window' => 900],    // 5 per 15 minutes
            'api_requests' => ['count' => 1000, 'window' => 3600],  // 1000 per hour
        ];
        
        if (!isset($limits[$action])) {
            return;
        }
        
        $limit = $limits[$action];
        $key = "rate_limit:{$action}:{$user->id}";
        
        $current = Cache::get($key, 0);
        
        if ($current >= $limit['count']) {
            throw new RateLimitExceededException("Rate limit exceeded for {$action}");
        }
        
        Cache::put($key, $current + 1, $limit['window']);
    }
}
```

### 5. Security Misconfiguration (A05:2021)

**Configuration:**
```php
<?php
// config/security.php
return [
    // Content Security Policy
    'csp' => [
        'default-src' => "'self'",
        'script-src' => "'self' 'unsafe-inline' cdn.jsdelivr.net",
        'style-src' => "'self' 'unsafe-inline' fonts.googleapis.com",
        'img-src' => "'self' data: https:",
        'font-src' => "'self' fonts.gstatic.com",
        'connect-src' => "'self'",
        'frame-ancestors' => "'none'",
    ],
    
    // Security headers
    'headers' => [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'X-XSS-Protection' => '1; mode=block',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains',
    ],
    
    // Session security
    'session' => [
        'lifetime' => 480,  // 8 hours
        'expire_on_close' => true,
        'encrypt' => true,
        'http_only' => true,
        'same_site' => 'strict',
        'secure' => env('SESSION_SECURE_COOKIE', true),
    ],
    
    // CORS settings
    'cors' => [
        'paths' => ['api/*'],
        'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE'],
        'allowed_origins' => [env('APP_URL')],
        'allowed_origins_patterns' => [],
        'allowed_headers' => ['Content-Type', 'Authorization'],
        'exposed_headers' => [],
        'max_age' => 0,
        'supports_credentials' => true,
    ],
];

// Security middleware configuration
class SecurityMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // Apply security headers
        $response = $next($request);
        
        foreach (config('security.headers') as $key => $value) {
            $response->headers->set($key, $value);
        }
        
        // Content Security Policy
        $csp = collect(config('security.csp'))
            ->map(fn($value, $key) => "{$key} {$value}")
            ->join('; ');
        
        $response->headers->set('Content-Security-Policy', $csp);
        
        return $response;
    }
}
```

### 6. Vulnerable and Outdated Components (A06:2021)

**Security Monitoring:**
```php
<?php
// Component vulnerability monitoring
class SecurityAuditCommand extends Command
{
    public function handle()
    {
        // Check for outdated dependencies
        $this->info('Checking for security vulnerabilities...');
        
        // Run composer audit
        $auditOutput = shell_exec('composer audit --format=json 2>/dev/null');
        $vulnerabilities = json_decode($auditOutput, true);
        
        if (!empty($vulnerabilities['advisories'])) {
            foreach ($vulnerabilities['advisories'] as $package => $advisories) {
                foreach ($advisories as $advisory) {
                    SecurityAlert::create([
                        'type' => 'vulnerability',
                        'severity' => $this->mapSeverity($advisory['severity']),
                        'component' => $package,
                        'description' => $advisory['title'],
                        'cve' => $advisory['cve'] ?? null,
                        'fixed_version' => $advisory['affected_versions'] ?? null,
                        'detected_at' => now(),
                    ]);
                }
            }
        }
        
        // Check Laravel version
        $laravelVersion = app()->version();
        $latestVersion = $this->getLatestLaravelVersion();
        
        if (version_compare($laravelVersion, $latestVersion, '<')) {
            SecurityAlert::create([
                'type' => 'outdated_framework',
                'severity' => 'medium',
                'component' => 'Laravel',
                'description' => "Laravel {$laravelVersion} is outdated. Latest: {$latestVersion}",
                'detected_at' => now(),
            ]);
        }
        
        $this->info('Security audit completed.');
    }
}

// Automated dependency updates
class DependencyUpdateService
{
    public function checkAndUpdateDependencies(): array
    {
        $updates = [];
        
        // Get current dependencies
        $composer = json_decode(file_get_contents(base_path('composer.json')), true);
        
        foreach ($composer['require'] as $package => $version) {
            if (strpos($package, 'laravel/') === 0 || 
                in_array($package, ['php', 'ext-*'])) {
                continue;
            }
            
            $latestVersion = $this->getLatestVersionFromPackagist($package);
            
            if ($latestVersion && version_compare($version, $latestVersion, '<')) {
                $updates[] = [
                    'package' => $package,
                    'current' => $version,
                    'latest' => $latestVersion,
                    'security_related' => $this->hasSecurityUpdates($package, $version, $latestVersion),
                ];
            }
        }
        
        return $updates;
    }
}
```

### 7. Identification and Authentication Failures (A07:2021)

**Implementation:**
```php
<?php
// Multi-factor authentication
class MFAService
{
    public function generateMFASecret(User $user): string
    {
        $secret = $this->generateRandomSecret(32);
        
        $encryptedSecret = app(EncryptionService::class)->encryptSensitiveData($secret);
        
        $user->update([
            'mfa_secret' => json_encode($encryptedSecret),
            'mfa_enabled' => true,
        ]);
        
        return $secret;
    }
    
    public function verifyMFAToken(User $user, string $token): bool
    {
        if (!$user->mfa_enabled || !$user->mfa_secret) {
            return false;
        }
        
        $encryptedSecret = json_decode($user->mfa_secret, true);
        $secret = app(EncryptionService::class)->decryptSensitiveData($encryptedSecret);
        
        return $this->validateTOTP($secret, $token);
    }
    
    private function validateTOTP(string $secret, string $token): bool
    {
        $timeStep = floor(time() / 30);
        
        // Allow for clock skew (±30 seconds)
        for ($i = -1; $i <= 1; $i++) {
            $expectedToken = $this->generateTOTP($secret, $timeStep + $i);
            if (hash_equals($expectedToken, $token)) {
                return true;
            }
        }
        
        return false;
    }
}

// Account lockout and brute force protection
class LoginAttemptService
{
    public function recordFailedAttempt(string $username, string $ip): void
    {
        // Record attempt in database
        LoginAttempt::create([
            'username' => $username,
            'ip_address' => $ip,
            'success' => false,
            'attempted_at' => now(),
        ]);
        
        // Increment failed attempts counter
        $user = User::where('username', $username)->first();
        if ($user) {
            $user->increment('failed_login_attempts');
            
            // Lock account after 5 failed attempts
            if ($user->failed_login_attempts >= 5) {
                $user->update([
                    'locked_until' => now()->addMinutes(30),
                ]);
                
                // Notify security team
                $this->notifySecurityTeam($user, $ip);
            }
        }
        
        // Rate limit by IP
        $this->rateLimitByIP($ip);
    }
    
    public function recordSuccessfulLogin(User $user, string $ip): void
    {
        // Reset failed attempts
        $user->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $ip,
        ]);
        
        // Record successful attempt
        LoginAttempt::create([
            'user_id' => $user->id,
            'username' => $user->username,
            'ip_address' => $ip,
            'success' => true,
            'attempted_at' => now(),
        ]);
    }
    
    private function rateLimitByIP(string $ip): void
    {
        $key = "login_attempts:{$ip}";
        $attempts = Cache::get($key, 0);
        
        if ($attempts >= 10) {
            // Block IP for 1 hour after 10 failed attempts
            Cache::put("blocked_ip:{$ip}", true, 3600);
            
            // Log security event
            AuditLog::create([
                'event_type' => 'ip_blocked',
                'context' => ['ip_address' => $ip, 'reason' => 'excessive_login_attempts'],
                'created_at' => now(),
            ]);
        }
        
        Cache::put($key, $attempts + 1, 900); // 15 minutes window
    }
}

// Session management
class SessionSecurityService
{
    public function createSecureSession(User $user): string
    {
        // Regenerate session ID to prevent fixation
        session()->regenerate();
        
        // Create session record
        $sessionId = session()->getId();
        
        UserSession::create([
            'user_id' => $user->id,
            'session_id' => $sessionId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'last_activity' => now(),
            'expires_at' => now()->addMinutes(config('session.lifetime')),
        ]);
        
        return $sessionId;
    }
    
    public function validateSession(): bool
    {
        $sessionId = session()->getId();
        $session = UserSession::where('session_id', $sessionId)
            ->where('expires_at', '>', now())
            ->first();
        
        if (!$session) {
            return false;
        }
        
        // Update last activity
        $session->update(['last_activity' => now()]);
        
        return true;
    }
}
```

### 8. Software and Data Integrity Failures (A08:2021)

**Implementation:**
```php
<?php
// File integrity monitoring
class FileIntegrityService
{
    public function calculateFileChecksum(string $filePath): string
    {
        return hash_file('sha256', $filePath);
    }
    
    public function verifyUploadedFile(UploadedFile $file): array
    {
        $checksum = $this->calculateFileChecksum($file->getPathname());
        
        // Check against known malicious file signatures
        if ($this->isKnownMaliciousFile($checksum)) {
            throw new MaliciousFileException('File detected as malicious');
        }
        
        return [
            'checksum' => $checksum,
            'verified' => true,
            'scan_result' => 'clean',
        ];
    }
    
    private function isKnownMaliciousFile(string $checksum): bool
    {
        $maliciousHashes = Cache::remember('malicious_file_hashes', 3600, function () {
            // Load from external threat intelligence feed
            return $this->loadMaliciousFileHashes();
        });
        
        return in_array($checksum, $maliciousHashes);
    }
}

// Digital signatures for critical operations
class DigitalSignatureService
{
    public function signLetter(Letter $letter, User $signer): string
    {
        $data = [
            'letter_id' => $letter->id,
            'content_hash' => hash('sha256', $letter->content),
            'signer_id' => $signer->id,
            'timestamp' => now()->toISOString(),
        ];
        
        $privateKey = $this->getUserPrivateKey($signer);
        $signature = '';
        
        openssl_sign(json_encode($data), $signature, $privateKey, OPENSSL_ALGO_SHA256);
        
        return base64_encode($signature);
    }
    
    public function verifySignature(Letter $letter, string $signature, User $signer): bool
    {
        $data = [
            'letter_id' => $letter->id,
            'content_hash' => hash('sha256', $letter->content),
            'signer_id' => $signer->id,
            'timestamp' => $letter->approved_at->toISOString(),
        ];
        
        $publicKey = $this->getUserPublicKey($signer);
        
        return openssl_verify(
            json_encode($data),
            base64_decode($signature),
            $publicKey,
            OPENSSL_ALGO_SHA256
        ) === 1;
    }
}
```

### 9. Security Logging and Monitoring Failures (A09:2021)

**Implementation:**
```php
<?php
// Comprehensive audit logging
class SecurityAuditService
{
    public function logSecurityEvent(string $eventType, array $context = []): void
    {
        $user = auth()->user();
        
        AuditLog::create([
            'organization_id' => $user?->organization_id,
            'user_id' => $user?->id,
            'event_type' => $eventType,
            'entity_type' => $context['entity_type'] ?? null,
            'entity_id' => $context['entity_id'] ?? null,
            'old_values' => $context['old_values'] ?? null,
            'new_values' => $context['new_values'] ?? null,
            'context' => [
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'url' => request()->fullUrl(),
                'method' => request()->method(),
                'session_id' => session()->getId(),
                ...$context,
            ],
            'created_at' => now(),
        ]);
        
        // Real-time security monitoring
        $this->checkForSuspiciousActivity($eventType, $context);
    }
    
    private function checkForSuspiciousActivity(string $eventType, array $context): void
    {
        $suspiciousEvents = [
            'multiple_failed_logins',
            'privilege_escalation_attempt',
            'data_access_outside_hours',
            'bulk_data_export',
        ];
        
        if (in_array($eventType, $suspiciousEvents)) {
            // Create security alert
            SecurityAlert::create([
                'type' => 'suspicious_activity',
                'severity' => $this->calculateSeverity($eventType, $context),
                'description' => "Suspicious activity detected: {$eventType}",
                'context' => $context,
                'detected_at' => now(),
                'status' => 'open',
            ]);
            
            // Notify security team if high severity
            if ($this->isHighSeverity($eventType)) {
                $this->notifySecurityTeam($eventType, $context);
            }
        }
    }
}

// Real-time security monitoring
class SecurityMonitoringService
{
    public function monitorUserActivity(User $user): void
    {
        $recentActivity = AuditLog::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subHour())
            ->get();
        
        // Check for unusual patterns
        $this->checkForUnusualPatterns($user, $recentActivity);
        
        // Geographic anomaly detection
        $this->checkForGeographicAnomalies($user);
        
        // Time-based anomaly detection
        $this->checkForTimeBasedAnomalies($user);
    }
    
    private function checkForUnusualPatterns(User $user, Collection $activities): void
    {
        // High volume of activities
        if ($activities->count() > 100) {
            $this->createSecurityAlert('high_volume_activity', [
                'user_id' => $user->id,
                'activity_count' => $activities->count(),
            ]);
        }
        
        // Multiple failed access attempts
        $failedAttempts = $activities->where('event_type', 'access_denied')->count();
        if ($failedAttempts > 10) {
            $this->createSecurityAlert('multiple_access_denied', [
                'user_id' => $user->id,
                'failed_attempts' => $failedAttempts,
            ]);
        }
    }
}

// Security metrics and reporting
class SecurityMetricsService
{
    public function generateSecurityReport(): array
    {
        $period = now()->subDays(30);
        
        return [
            'security_events' => [
                'total' => AuditLog::where('created_at', '>=', $period)->count(),
                'by_type' => AuditLog::where('created_at', '>=', $period)
                    ->groupBy('event_type')
                    ->selectRaw('event_type, count(*) as count')
                    ->pluck('count', 'event_type'),
            ],
            'authentication' => [
                'successful_logins' => LoginAttempt::where('success', true)
                    ->where('attempted_at', '>=', $period)
                    ->count(),
                'failed_logins' => LoginAttempt::where('success', false)
                    ->where('attempted_at', '>=', $period)
                    ->count(),
                'locked_accounts' => User::whereNotNull('locked_until')
                    ->where('locked_until', '>=', $period)
                    ->count(),
            ],
            'security_alerts' => [
                'total' => SecurityAlert::where('detected_at', '>=', $period)->count(),
                'by_severity' => SecurityAlert::where('detected_at', '>=', $period)
                    ->groupBy('severity')
                    ->selectRaw('severity, count(*) as count')
                    ->pluck('count', 'severity'),
            ],
        ];
    }
}
```

### 10. Server-Side Request Forgery (A10:2021)

**Implementation:**
```php
<?php
// SSRF protection
class HTTPClientService
{
    private array $allowedDomains = [
        'api.company.com',
        'secure-api.partner.com',
    ];
    
    private array $blockedIPs = [
        '127.0.0.1',
        '::1',
        '10.0.0.0/8',
        '172.16.0.0/12',
        '192.168.0.0/16',
        '169.254.0.0/16',  // AWS metadata
        'fd00::/8',        // Private IPv6
    ];
    
    public function makeSecureRequest(string $url, array $options = []): Response
    {
        // Validate URL
        $this->validateUrl($url);
        
        // Create HTTP client with security restrictions
        $client = new Client([
            'timeout' => 10,
            'allow_redirects' => [
                'max' => 3,
                'strict' => true,
                'referer' => false,
                'protocols' => ['https'], // Only HTTPS
            ],
            'verify' => true, // SSL certificate verification
        ]);
        
        return $client->request('GET', $url, $options);
    }
    
    private function validateUrl(string $url): void
    {
        $parsed = parse_url($url);
        
        if (!$parsed || !isset($parsed['scheme'], $parsed['host'])) {
            throw new InvalidUrlException('Invalid URL format');
        }
        
        // Only allow HTTPS
        if ($parsed['scheme'] !== 'https') {
            throw new InvalidUrlException('Only HTTPS URLs are allowed');
        }
        
        // Check if domain is in allowlist
        if (!in_array($parsed['host'], $this->allowedDomains)) {
            throw new InvalidUrlException('Domain not in allowlist');
        }
        
        // Resolve IP and check against blocklist
        $ip = gethostbyname($parsed['host']);
        if ($this->isIPBlocked($ip)) {
            throw new InvalidUrlException('IP address is blocked');
        }
    }
    
    private function isIPBlocked(string $ip): bool
    {
        foreach ($this->blockedIPs as $blocked) {
            if (strpos($blocked, '/') !== false) {
                // CIDR notation
                if ($this->ipInRange($ip, $blocked)) {
                    return true;
                }
            } else {
                // Direct IP match
                if ($ip === $blocked) {
                    return true;
                }
            }
        }
        
        return false;
    }
}
```

## Security Configuration Files

### Environment Security

```bash
# .env.production
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:GENERATED_32_BYTE_KEY

# Database encryption
DB_ENCRYPTION_KEY=base64:ANOTHER_32_BYTE_KEY

# Session security
SESSION_DRIVER=redis
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=strict

# Security headers
SECURITY_HEADERS_ENABLED=true
CONTENT_SECURITY_POLICY_ENABLED=true

# Rate limiting
RATE_LIMITING_ENABLED=true
LOGIN_RATE_LIMIT=5
API_RATE_LIMIT=1000

# MFA settings
MFA_REQUIRED_FOR_ADMIN=true
MFA_ISSUER=NoSurat_v4
```

### Security Headers Configuration

```php
<?php
// config/security-headers.php
return [
    'content-security-policy' => [
        'default-src' => "'self'",
        'script-src' => "'self' 'nonce-{nonce}' cdnjs.cloudflare.com",
        'style-src' => "'self' 'unsafe-inline' fonts.googleapis.com",
        'img-src' => "'self' data: https:",
        'font-src' => "'self' fonts.gstatic.com",
        'connect-src' => "'self' api.company.com",
        'media-src' => "'none'",
        'object-src' => "'none'",
        'child-src' => "'none'",
        'frame-ancestors' => "'none'",
        'base-uri' => "'self'",
        'form-action' => "'self'",
    ],
    
    'permissions-policy' => [
        'accelerometer' => '()',
        'camera' => '()',
        'geolocation' => '()',
        'gyroscope' => '()',
        'magnetometer' => '()',
        'microphone' => '()',
        'payment' => '()',
        'usb' => '()',
    ],
];
```

---
**Document Version**: 1.0  
**Last Updated**: January 9, 2026  
**Next Review**: User Interface Design & Experience  