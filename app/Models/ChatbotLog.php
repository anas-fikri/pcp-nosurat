<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatbotLog extends Model
{
    use HasFactory;

    protected $table = 'chatbot_logs';

    protected $fillable = [
        'user_id',
        'organization_id',
        'message',
        'response',
        'is_match',
        'matched_qna_id',
        'confidence_score',
    ];

    protected $casts = [
        'is_match' => 'boolean',
        'confidence_score' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * Relationship to user.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relationship to matched Q&A.
     */
    public function matchedQna()
    {
        return $this->belongsTo(ChatbotQna::class, 'matched_qna_id');
    }
}
