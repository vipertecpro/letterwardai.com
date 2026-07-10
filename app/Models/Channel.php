<?php

namespace App\Models;

use Database\Factories\ChannelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Channel extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    /** @use HasFactory<ChannelFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'logo_path',
        'color',
        'character_limit',
        'caption_limit',
        'recommended_hashtags',
        'recommended_image_count',
        'recommended_video_duration_seconds',
        'recommended_tone',
        'aspect_ratio',
        'description_limit',
        'display_order',
        'status',
        'future_api_credentials_enabled',
        'future_oauth_enabled',
        'future_auto_publishing_enabled',
        'metadata',
    ];

    protected $attributes = [
        'display_order' => 0,
        'status' => self::STATUS_ACTIVE,
        'future_api_credentials_enabled' => false,
        'future_oauth_enabled' => false,
        'future_auto_publishing_enabled' => false,
    ];

    /**
     * @return HasMany<ChannelSetting, $this>
     */
    public function settings(): HasMany
    {
        return $this->hasMany(ChannelSetting::class)->orderBy('display_order')->orderBy('id');
    }

    /**
     * @return HasMany<ProjectChannel, $this>
     */
    public function projectChannels(): HasMany
    {
        return $this->hasMany(ProjectChannel::class);
    }

    /**
     * @return BelongsToMany<Project, $this, ProjectChannel>
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_channels')
            ->using(ProjectChannel::class)
            ->withPivot(['status', 'settings_snapshot', 'metadata'])
            ->withTimestamps();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'character_limit' => 'integer',
            'caption_limit' => 'integer',
            'recommended_hashtags' => 'array',
            'recommended_image_count' => 'integer',
            'recommended_video_duration_seconds' => 'integer',
            'description_limit' => 'integer',
            'display_order' => 'integer',
            'future_api_credentials_enabled' => 'boolean',
            'future_oauth_enabled' => 'boolean',
            'future_auto_publishing_enabled' => 'boolean',
            'metadata' => 'array',
        ];
    }
}
