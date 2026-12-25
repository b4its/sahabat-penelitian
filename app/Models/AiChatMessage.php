<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiChatMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id',
        'role',
        'content',
        'provider_name',
        'model_used',
        'tokens_used',
        'generation_mode',
        'model_role',
    ];

    public function getReplyContextAttribute(): string
    {
        $mode = $this->generation_mode ?? (str_starts_with($this->content, 'Mode demo. Jawaban simulasi')
            ? 'Demo' : 'Mode tidak tercatat');

        return implode(' · ', array_filter([$this->model_used, $this->model_role, $mode]));
    }

    /**
     * Chat session relation.
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AiChatSession::class, 'session_id');
    }
}
