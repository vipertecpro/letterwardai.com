<?php

namespace App\Models;

use Database\Factories\ProjectChannelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ProjectChannel extends Pivot
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    /** @use HasFactory<ProjectChannelFactory> */
    use HasFactory;

    protected $table = 'project_channels';

    public $incrementing = true;

    protected $fillable = [
        'project_id',
        'channel_id',
        'status',
        'settings_snapshot',
        'metadata',
    ];

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
    ];

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<Channel, $this>
     */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settings_snapshot' => 'array',
            'metadata' => 'array',
        ];
    }
}
