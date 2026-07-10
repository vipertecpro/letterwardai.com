<?php

namespace App\Models;

use App\Enums\GeneratedImageStatus;
use Database\Factories\GeneratedImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $post_id
 * @property int|null $post_scene_id
 * @property string $prompt
 * @property string|null $image_path
 * @property string|null $image_url
 * @property bool $is_selected
 * @property GeneratedImageStatus $status
 * @property string|null $error_message
 * @property array<string, mixed>|null $metadata
 */
#[Fillable([
    'post_id',
    'post_scene_id',
    'prompt',
    'image_path',
    'image_url',
    'is_selected',
    'status',
    'error_message',
    'metadata',
])]
class GeneratedImage extends Model
{
    /** @use HasFactory<GeneratedImageFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => GeneratedImageStatus::Pending->value,
    ];

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * @return BelongsTo<PostScene, $this>
     */
    public function scene(): BelongsTo
    {
        return $this->belongsTo(PostScene::class, 'post_scene_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_selected' => 'boolean',
            'metadata' => 'array',
            'status' => GeneratedImageStatus::class,
        ];
    }
}
