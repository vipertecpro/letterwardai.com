<?php

namespace App\Models;

use App\Enums\GeneratedVideoStatus;
use Database\Factories\GeneratedVideoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $post_id
 * @property string|null $title
 * @property string|null $aspect_ratio
 * @property int|null $duration_seconds
 * @property string|null $caption_style
 * @property bool $include_captions
 * @property bool $include_music
 * @property bool $include_voiceover
 * @property string|null $video_path
 * @property string|null $video_url
 * @property GeneratedVideoStatus $status
 * @property string|null $error_message
 * @property array<string, mixed>|null $metadata
 */
#[Fillable([
    'post_id',
    'title',
    'aspect_ratio',
    'duration_seconds',
    'caption_style',
    'include_captions',
    'include_music',
    'include_voiceover',
    'video_path',
    'video_url',
    'status',
    'error_message',
    'metadata',
])]
class GeneratedVideo extends Model
{
    /** @use HasFactory<GeneratedVideoFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => GeneratedVideoStatus::Draft->value,
        'include_captions' => true,
        'include_music' => false,
        'include_voiceover' => false,
    ];

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'include_captions' => 'boolean',
            'include_music' => 'boolean',
            'include_voiceover' => 'boolean',
            'metadata' => 'array',
            'status' => GeneratedVideoStatus::class,
        ];
    }
}
