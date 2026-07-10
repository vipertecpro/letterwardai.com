<?php

namespace App\Models;

use App\Enums\PostStatus;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $project_id
 * @property int $user_id
 * @property string $title
 * @property string $body
 * @property string|null $improved_title
 * @property string|null $improved_body
 * @property string|null $target_platform
 * @property string|null $tone
 * @property string|null $content_type
 * @property string|null $call_to_action
 * @property string|null $global_style
 * @property array<int, string>|null $hashtags
 * @property PostStatus $status
 * @property string|null $error_message
 * @property string $image_status
 * @property string|null $image_error_message
 */
#[Fillable([
    'user_id',
    'project_id',
    'title',
    'body',
    'improved_title',
    'improved_body',
    'target_platform',
    'tone',
    'content_type',
    'call_to_action',
    'global_style',
    'hashtags',
    'status',
    'error_message',
    'image_status',
    'image_error_message',
])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => PostStatus::Draft->value,
        'image_status' => self::IMAGE_STATUS_NOT_STARTED,
    ];

    public const IMAGE_STATUS_NOT_STARTED = 'not_started';

    public const IMAGE_STATUS_QUEUED = 'queued';

    public const IMAGE_STATUS_GENERATING = 'generating';

    public const IMAGE_STATUS_COMPLETED = 'completed';

    public const IMAGE_STATUS_PARTIAL = 'partial';

    public const IMAGE_STATUS_FAILED = 'failed';

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<PostScene, $this>
     */
    public function scenes(): HasMany
    {
        return $this->hasMany(PostScene::class)->orderBy('scene_order');
    }

    /**
     * @return HasMany<GeneratedImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(GeneratedImage::class);
    }

    /**
     * @return HasMany<GeneratedVideo, $this>
     */
    public function videos(): HasMany
    {
        return $this->hasMany(GeneratedVideo::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hashtags' => 'array',
            'status' => PostStatus::class,
        ];
    }
}
