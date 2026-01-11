<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LetterType extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tipe_surat';

    protected $fillable = [
        'organization_id',
        'code',
        'name',
        'description',
        'template_path',
        'management_code',
        'requires_approval',
        'approval_levels',
        'color',
        'is_active',
    ];

    protected $casts = [
        'approval_levels' => 'array',
        'requires_approval' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Get the organization that owns the letter type.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Get all letters of this type.
     */
    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class);
    }

    /**
     * Scope active letter types.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get badge class based on color.
     */
    public function getBadgeClassAttribute(): string
    {
        $colorMap = [
            '#007bff' => 'bg-primary',
            '#28a745' => 'bg-success',
            '#ffc107' => 'bg-warning',
            '#dc3545' => 'bg-danger',
            '#17a2b8' => 'bg-info',
            '#6c757d' => 'bg-secondary',
        ];

        return $colorMap[$this->color] ?? 'bg-secondary';
    }
}
