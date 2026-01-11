<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Position extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'department_id',
        'code',
        'name',
        'description',
        'hierarchy_level',
        'management_code',
        'permissions',
        'is_active',
    ];

    protected $casts = [
        'permissions' => 'array',
        'is_active' => 'boolean',
        'hierarchy_level' => 'integer',
    ];

    /**
     * Get the organization that owns the position.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Get the department for this position.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get all users with this position.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Scope active positions.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Check if this is an executive position.
     */
    public function isExecutive(): bool
    {
        return $this->hierarchy_level <= 2;
    }

    /**
     * Check if this is a senior position.
     */
    public function isSenior(): bool
    {
        return $this->hierarchy_level <= 4;
    }

    /**
     * Check if this is a manager position.
     */
    public function isManager(): bool
    {
        return $this->hierarchy_level <= 6;
    }
}
