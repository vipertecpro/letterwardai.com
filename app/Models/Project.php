<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int $user_id
 * @property string $name
 * @property string|null $description
 * @property string|null $target_platform
 * @property string|null $tone
 * @property string $status
 * @property string $current_step
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'workspace_id',
    'user_id',
    'name',
    'description',
    'target_platform',
    'tone',
    'status',
    'current_step',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ARCHIVED = 'archived';

    public const STEP_PROJECT = 'project';

    public const STEP_GENERATE_POST = 'generate_post';

    public const STEP_GENERATE_IMAGES = 'generate_images';

    public const STEP_GENERATE_VIDEO = 'generate_video';

    public const STEP_DOWNLOADS = 'downloads';

    public const STEP_COMPLETED = 'completed';

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
        'current_step' => self::STEP_PROJECT,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deleted_at' => 'datetime',
        ];
    }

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
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * @return BelongsToMany<Channel, $this, ProjectChannel>
     */
    public function channels(): BelongsToMany
    {
        return $this->belongsToMany(Channel::class, 'project_channels')
            ->using(ProjectChannel::class)
            ->withPivot(['status', 'settings_snapshot', 'metadata'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<ProjectChannel, $this>
     */
    public function projectChannels(): HasMany
    {
        return $this->hasMany(ProjectChannel::class);
    }

    /**
     * @return HasOne<Post, $this>
     */
    public function latestPost(): HasOne
    {
        return $this->hasOne(Post::class)->latestOfMany();
    }

    /**
     * @return HasManyThrough<GeneratedImage, Post, $this>
     */
    public function generatedImages(): HasManyThrough
    {
        return $this->hasManyThrough(GeneratedImage::class, Post::class);
    }

    /**
     * @return HasManyThrough<GeneratedVideo, Post, $this>
     */
    public function generatedVideos(): HasManyThrough
    {
        return $this->hasManyThrough(GeneratedVideo::class, Post::class);
    }
}
