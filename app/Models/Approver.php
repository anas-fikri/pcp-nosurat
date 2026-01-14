<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Approver extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'approvers';

    protected $fillable = [
        'name',
        'organization_id',
        'hierarchy_level',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'hierarchy_level' => 'integer',
    ];

    /**
     * Get the organization that owns the approver.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Scope active approvers.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
