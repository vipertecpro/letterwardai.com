<?php

namespace App\Services\Mvp;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\PostScene;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class PostService
{
    public const GLOBAL_STYLES = [
        'Minimal editorial',
        'Cinematic',
        'Product photography',
        'Social media modern',
        'Dark premium',
        'Clean corporate',
        'Storytelling illustration',
    ];

    public const TARGET_PLATFORMS = [
        'LinkedIn',
        'Instagram',
        'YouTube Shorts',
        'TikTok',
        'X / Twitter',
        'Blog',
        'General',
    ];

    public const TONES = [
        'Professional',
        'Friendly',
        'Bold',
        'Educational',
        'Storytelling',
        'Promotional',
    ];

    public const CONTENT_TYPES = [
        'Short post',
        'Long post',
        'Educational post',
        'Product post',
        'Personal brand post',
        'Announcement',
        'Tutorial',
    ];

    /**
     * @return array<int, string>
     */
    public function hashtagsFromInput(mixed $hashtags): array
    {
        $raw = $hashtags;

        if (is_string($raw)) {
            $raw = preg_split('/[\n,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
        }

        if (! is_array($raw)) {
            return [];
        }

        return collect($raw)
            ->map(fn (mixed $tag): string => is_string($tag) ? trim(strtolower(trim($tag))) : '')
            ->filter(fn (string $tag): bool => $tag !== '')
            ->unique()
            ->values()
            ->map(fn (string $tag): string => ltrim($tag, '#'))
            ->map(fn (string $tag): string => '#'.ltrim($tag, '#'))
            ->all();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<int, string>
     */
    private function normalizeHashtags(array $attributes): array
    {
        return $this->hashtagsFromInput($attributes['hashtags'] ?? []);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createDraft(User $user, array $attributes): Post
    {
        return Post::query()->create([
            'user_id' => $user->id,
            'title' => (string) $attributes['title'],
            'body' => (string) $attributes['body'],
            'improved_title' => null,
            'improved_body' => null,
            'target_platform' => $attributes['target_platform'] ?? null,
            'tone' => $attributes['tone'] ?? null,
            'content_type' => $attributes['content_type'] ?? null,
            'call_to_action' => $attributes['call_to_action'] ?? null,
            'global_style' => $attributes['global_style'] ?? null,
            'hashtags' => $this->normalizeHashtags($attributes),
            'status' => PostStatus::Draft,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateDraft(Post $post, array $attributes): Post
    {
        $post->fill([
            'title' => (string) $attributes['title'],
            'body' => (string) $attributes['body'],
            'target_platform' => $attributes['target_platform'] ?? null,
            'tone' => $attributes['tone'] ?? null,
            'content_type' => $attributes['content_type'] ?? null,
            'call_to_action' => $attributes['call_to_action'] ?? null,
            'global_style' => $attributes['global_style'] ?? null,
            'hashtags' => $this->normalizeHashtags($attributes),
            'status' => PostStatus::Draft,
        ]);

        $post->save();

        return $post;
    }

    public function assertOwnedByUser(Post $post, User $user): void
    {
        if ($post->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'post' => 'You do not have access to the requested post.',
            ]);
        }
    }

    public function touchSceneOrder(Post $post): void
    {
        $post->scenes()
            ->orderBy('scene_order')
            ->get()
            ->each(static function (PostScene $scene, int $index): void {
                $scene->fill(['scene_order' => $index + 1])->save();
            });
    }

    public function activePost(User $user, ?int $postId = null): ?Post
    {
        return Post::query()
            ->where('user_id', $user->id)
            ->when($postId !== null, fn (Builder $query) => $query->whereKey($postId))
            ->with(['scenes' => static function ($query): void {
                $query->orderBy('scene_order');
            }])
            ->latest()
            ->first();
    }

    /**
     * @return Collection<int, Post>
     */
    public function listForUser(User $user): Collection
    {
        return Post::query()
            ->where('user_id', $user->id)
            ->withCount(['scenes', 'images'])
            ->with(['scenes', 'videos'])
            ->latest()
            ->take(20)
            ->get();
    }

    public function markReady(Post $post): Post
    {
        $post->status = PostStatus::Ready;
        $post->save();

        return $post;
    }
}
