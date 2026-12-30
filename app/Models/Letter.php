<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Letter extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'nosurat';

    protected $fillable = [
        'organization_id',
        'department_id',
        'branch_id',
        'letter_type_id',
        'number',
        'subject',
        'content',
        'from_user_id',
        'to_recipients',
        'cc_recipients',
        'bcc_recipients',
        'letter_date',
        'due_date',
        'priority',
        'status',
        'approval_flow',
        'current_approver_id',
        'signed_by_id',
        'signed_at',
        'sent_at',
        'attachments',
        'metadata',
        'management_code',
        'reference_letter_id',
        'template_used',
        'approved_by',
        'approved_at',
        'is_imported',
        'sequential_number',
        'letter_number', 
        'to_name',
        'to_address',
    ];

    protected $casts = [
        'to_recipients' => 'array',
        'cc_recipients' => 'array',
        'bcc_recipients' => 'array',
        'approval_flow' => 'array',
        'attachments' => 'array',
        'metadata' => 'array',
        'letter_date' => 'date',
        'due_date' => 'date',
        'signed_at' => 'datetime',
        'sent_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    /**
     * Get the organization that owns the letter.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Get the department that created the letter.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get the branch that created the letter.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the letter type.
     */
    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    /**
     * Get the user who created the letter.
     */
    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /**
     * Get the current approver.
     */
    public function currentApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_approver_id');
    }

    /**
     * Get the user who signed the letter.
     */
    public function signedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by_id');
    }

    /**
     * Get the reference letter.
     */
    public function referenceLetter(): BelongsTo
    {
        return $this->belongsTo(Letter::class, 'reference_letter_id');
    }

    /**
     * Check if letter is a draft.
     */
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Check if letter is pending approval.
     */
    public function isPendingApproval(): bool
    {
        return $this->status === 'pending_approval';
    }

    /**
     * Check if letter is approved.
     */
    public function isApproved(): bool
    {
        return in_array($this->status, ['approved', 'signed', 'sent']);
    }

    /**
     * Get status badge class.
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match($this->status) {
            'draft' => 'bg-secondary',
            'pending_approval' => 'bg-warning',
            'approved' => 'bg-info',
            'signed' => 'bg-primary',
            'sent' => 'bg-success',
            'cancelled' => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    /**
     * Get priority badge class.
     */
    public function getPriorityBadgeClassAttribute(): string
    {
        return match($this->priority) {
            'low' => 'bg-secondary',
            'normal' => 'bg-info',
            'high' => 'bg-warning',
            'urgent' => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    /**
     * Scope by status.
     */
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Kondisi untuk surat milik unit user dan semua unit di bawahnya. Surat lama
     * tanpa department_id dicocokkan lewat nama departemennya.
     */
    public static function unitScope(User $user): \Closure
    {
        $ids = $user->accessibleUnitIds();
        $names = Department::withTrashed()->whereIn('id', $ids)->pluck('name')->all();

        return fn ($query) => $query
            ->whereIn('nosurat.department_id', $ids)
            ->orWhere(fn ($q) => $q->whereNull('nosurat.department_id')->whereIn('nosurat.departemen', $names));
    }

    /**
     * Scope by department.
     */
    public function scopeInDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    /**
     * Scope by organization.
     */
    public function scopeInOrganization($query, $organizationId)
    {
        return $query->where('organization_id', $organizationId);
    }
}
