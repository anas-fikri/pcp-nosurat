<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Organization extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'short_name',
        'full_name',
        'logo_path',
        'address',
        'phone',
        'email',
        'settings',
        'management_code',
        'is_active',
    ];

    protected $casts = [
        'settings' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Get all departments for the organization.
     */
    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    /**
     * Get all branches for the organization.
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /**
     * Get all users for the organization (one-to-many, primary organization).
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get all users linked to this organization (many-to-many).
     */
    public function allUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_organization')
            ->withTimestamps();
    }

    /**
     * Get all positions for the organization.
     */
    public function positions(): HasMany
    {
        return $this->hasMany(Position::class);
    }

    /**
     * Get all letter types for the organization.
     */
    public function letterTypes(): HasMany
    {
        return $this->hasMany(LetterType::class);
    }

    /**
     * Get all letters for the organization.
     */
    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class);
    }

    /**
     * Get all active departments.
     */
    public function activeDepartments(): HasMany
    {
        return $this->departments()->where('is_active', true);
    }

    /**
     * Get all active branches.
     */
    public function activeBranches(): HasMany
    {
        return $this->branches()->where('is_active', true);
    }

    /**
     * Scope active organizations.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the organization's name (alias for full_name).
     */
    public function getNameAttribute(): string
    {
        return $this->full_name;
    }
}
