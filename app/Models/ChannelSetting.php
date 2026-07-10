<?php

namespace App\Models;

use Database\Factories\ChannelSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChannelSetting extends Model
{
    /** @use HasFactory<ChannelSettingFactory> */
    use HasFactory;

    protected $fillable = [
        'channel_id',
        'key',
        'value',
        'value_type',
        'is_public',
        'display_order',
        'description',
    ];

    protected $attributes = [
        'value_type' => 'string',
        'is_public' => true,
        'display_order' => 0,
    ];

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
            'value' => 'array',
            'is_public' => 'boolean',
            'display_order' => 'integer',
        ];
    }
}
