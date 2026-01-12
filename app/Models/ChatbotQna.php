<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChatbotQna extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'chatbot_qnas';

    protected $fillable = [
        'organization_id',
        'category',
        'question',
        'keywords',
        'answer',
        'priority',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'keywords' => 'array',
        'is_active' => 'boolean',
        'priority' => 'integer',
    ];

    /**
     * Relationship to organization.
     */
    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Relationship to creator.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope for active Q&As.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Calculate similarity score with a given text.
     */
    public function getSimilarityScore(string $text): float
    {
        $text = strtolower(trim($text));
        $score = 0;

        // Check exact question match
        if (str_contains(strtolower($this->question), $text) || 
            str_contains($text, strtolower($this->question))) {
            $score += 50;
        }

        // Check keywords
        if ($this->keywords) {
            foreach ($this->keywords as $keyword) {
                if (str_contains($text, strtolower($keyword))) {
                    $score += 10;
                }
            }
        }

        // Word overlap
        $questionWords = explode(' ', strtolower($this->question));
        $textWords = explode(' ', $text);
        $commonWords = array_intersect($questionWords, $textWords);
        $score += count($commonWords) * 5;

        return $score;
    }
}
