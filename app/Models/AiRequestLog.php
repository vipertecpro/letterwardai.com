<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int|null $user_id
 * @property string $question
 * @property array<int, int>|null $selected_chunk_ids
 * @property string|null $model
 * @property int|null $prompt_tokens
 * @property int|null $completion_tokens
 * @property int|null $total_tokens
 * @property int|null $response_time_ms
 * @property string $status
 * @property string|null $error_message
 */
#[Fillable([
    'workspace_id',
    'user_id',
    'question',
    'selected_chunk_ids',
    'model',
    'prompt_tokens',
    'completion_tokens',
    'total_tokens',
    'response_time_ms',
    'status',
    'error_message',
])]
class AiRequestLog extends Model
{
    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'selected_chunk_ids' => 'array',
        ];
    }
}
