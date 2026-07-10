<?php

namespace App\Models;

use Database\Factories\PostSceneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $post_id
 * @property int $scene_order
 * @property string $title
 * @property string|null $description
 * @property string $image_prompt
 * @property string|null $on_screen_text
 * @property string|null $caption
 * @property string|null $visual_style
 */
#[Fillable([
    'post_id',
    'scene_order',
    'title',
    'description',
    'image_prompt',
    'on_screen_text',
    'caption',
    'visual_style',
])]
class PostScene extends Model
{
    /** @use HasFactory<PostSceneFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * @return HasMany<GeneratedImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(GeneratedImage::class);
    }
}
