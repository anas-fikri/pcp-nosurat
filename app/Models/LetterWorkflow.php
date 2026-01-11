<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterWorkflow extends Model
{
    use HasFactory;

    protected $fillable = [
        'letter_id',
        'organization_id',
        'step_order',
        'approver_position_id',
        'approver_user_id',
        'status',
        'action_date',
        'comments',
    ];

    protected $casts = [
        'action_date' => 'datetime',
    ];

    /**
     * Get the letter for this workflow.
     */
    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }

    /**
     * Get the position that should approve.
     */
    public function approverPosition(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'approver_position_id');
    }

    /**
     * Get the user who approved/rejected (if any).
     */
    public function approverUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_user_id');
    }
}
