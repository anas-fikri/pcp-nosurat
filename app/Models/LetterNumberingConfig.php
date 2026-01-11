<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterNumberingConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'department_id',
        'current_year',
        'current_counter',
        'last_reset_date',
    ];

    protected $casts = [
        'current_counter' => 'integer',
        'last_reset_date' => 'date',
    ];

    /**
     * Get the organization.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Get the department.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Scope by year.
     */
    public function scopeForYear($query, $year)
    {
        return $query->where('current_year', $year);
    }

    /**
     * Get next number and increment counter.
     */
    public function getNextNumber(): int
    {
        $this->increment('current_counter');
        return $this->current_counter;
    }
}
