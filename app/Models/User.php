<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'department_id',
        'branch_id',
        'position_id',
        'name',
        'username',
        'email',
        'password',
        'employee_id',
        'first_name',
        'last_name',
        'phone',
        'avatar_path',
        'hire_date',
        'employment_status',
        'employment_type',
        'management_code',
        'is_super_admin',
        'is_admin',
        'is_active',
        'mfa_enabled',
        'mfa_secret',
        'last_login_at',
        'password_changed_at',
        'failed_login_attempts',
        'locked_until',
        'settings',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'mfa_secret',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            // 'password' => 'hashed', // Disabled: we hash passwords manually in login
            'hire_date' => 'date',
            'is_super_admin' => 'boolean',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
            'mfa_enabled' => 'boolean',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'locked_until' => 'datetime',
            'settings' => 'array',
        ];
    }

    /**
     * Get the organization that owns the user (primary/default organization).
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Get all organizations this user belongs to (many-to-many).
     */
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'user_organization')
            ->withTimestamps();
    }

    /**
     * Get the department (PRIMARY RELATIONSHIP).
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Unit yang suratnya boleh dilihat user: unitnya sendiri dan semua di bawahnya.
     */
    public function accessibleUnitIds(): array
    {
        return Department::idsWithDescendants($this->department_id);
    }

    /**
     * Id organisasi utama dan organisasi tambahan milik user.
     */
    public function accessibleOrganizationIds(): array
    {
        return $this->organizations()->pluck('organizations.id')
            ->push($this->organization_id)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Get the branch (optional).
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the position.
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    /**
     * Get all letters created by this user.
     */
    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class, 'from_user_id');
    }

    /**
     * Get letters pending approval from this user.
     */
    public function pendingApprovals(): HasMany
    {
        return $this->hasMany(Letter::class, 'current_approver_id')
            ->where('status', 'pending_approval');
    }

    /**
     * Check if user is a super admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->is_super_admin === true;
    }

    /**
     * Check if user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->is_admin === true;
    }

    /**
     * Check if user is a regular user.
     */
    public function isRegularUser(): bool
    {
        return !$this->is_admin && !$this->is_super_admin;
    }

    /**
     * Check if user can access master data.
     */
    public function canAccessMasterData(): bool
    {
        return $this->is_admin || $this->is_super_admin;
    }

    /**
     * Check if user is active.
     */
    public function isActiveUser(): bool
    {
        return $this->is_active && $this->employment_status === 'active';
    }

    /**
     * Get full name attribute.
     */
    public function getFullNameAttribute(): string
    {
        if ($this->first_name || $this->last_name) {
            return trim("{$this->first_name} {$this->last_name}");
        }
        return $this->name ?? '';
    }

    /**
     * Get display name (for backwards compatibility).
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->full_name ?: $this->email;
    }

    /**
     * Check if user can approve a letter based on hierarchy.
     */
    public function canApproveLetter(Letter $letter): bool
    {
        // Must be in same organization
        if ($this->organization_id !== $letter->organization_id) {
            return false;
        }

        // Check position hierarchy
        if ($this->position) {
            return $this->position->hierarchy_level <= 5; // Senior positions only
        }

        return false;
    }

    /**
     * Scope active users.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where('employment_status', 'active');
    }

    /**
     * Scope by organization.
     */
    public function scopeInOrganization($query, $organizationId)
    {
        return $query->where('organization_id', $organizationId);
    }

    /**
     * Scope by department.
     */
    public function scopeInDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    /**
     * Scope admins only.
     */
    public function scopeAdmins($query)
    {
        return $query->where(function ($q) {
            $q->where('is_admin', true)
              ->orWhere('is_super_admin', true);
        });
    }
}
