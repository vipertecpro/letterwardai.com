<?php

namespace App\Services\Mvp;

use App\Models\Post;
use App\Models\Project;
use App\Services\AI\AiAnswerProvider;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PostAiService
{
    private const GENERATE_PROMPT = <<<'PROMPT'
You are LetterWard AI, an expert social content strategist.

Create a polished post from the user's raw idea.

Return structured JSON only with:
{
  "title": "short compelling title",
  "improved_body": "ready-to-publish post body",
  "hashtags": ["#tag"]
}

Rules:
- Keep claims grounded in the user's idea and project context.
- Match the requested platform, tone, and call to action.
- Do not invent customer names, metrics, awards, or guarantees.
- Use concise formatting that works well on the target platform.
PROMPT;

    private const IMPROVE_PROMPT = <<<'PROMPT'
You are an AI writing assistant for content creators and businesses.

Improve the user's post while preserving the original meaning.

Return:
1. Improved title
2. Improved body
3. Strong opening hook
4. Suggested call to action
5. Suggested hashtags

Keep the tone aligned with the selected tone and target platform.

Do not add false claims.
Return structured JSON only.
PROMPT;

    public function __construct(private AiAnswerProvider $provider) {}

    /**
     * @param  array{raw_idea:string, target_platform?:string|null, tone?:string|null, call_to_action?:string|null}  $attributes
     * @return array{title:string, improved_body:string, hashtags:array<int, string>, raw:string}
     */
    public function generate(Project $project, array $attributes): array
    {
        $targetPlatform = $attributes['target_platform'] ?? null;
        $tone = $attributes['tone'] ?? null;
        $callToAction = $attributes['call_to_action'] ?? null;
        $channelGuidance = $this->channelGuidance($project, $targetPlatform);

        $prompt = implode("\n", [
            'Project: '.$project->name,
            'Project Description: '.($project->description ?: 'No project description provided.'),
            'Raw Idea: '.$attributes['raw_idea'],
            'Target Platform: '.($targetPlatform ?: $project->target_platform ?: 'General'),
            'Tone: '.($tone ?: $project->tone ?: 'Professional'),
            'Call To Action: '.($callToAction ?: 'No specific call to action.'),
            'Channel Settings: '.$channelGuidance,
        ]);

        try {
            $response = $this->provider->answer(self::GENERATE_PROMPT, $prompt, [
                'temperature' => 0.4,
                'max_tokens' => 900,
            ]);
        } catch (Throwable $exception) {
            Log::warning('Project post generation failed', [
                'project_id' => $project->id,
                'exception' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'provider' => 'AI post generation is unavailable. Ask a super admin to review the AI provider settings.',
            ]);
        }

        $payload = $this->extractJsonObject($response);

        if (! $this->isValidGenerationPayload($payload)) {
            Log::warning('Project post generation returned malformed JSON', [
                'project_id' => $project->id,
                'response' => $response,
            ]);

            throw ValidationException::withMessages([
                'provider' => 'The AI response could not be used. Please try generating the post again.',
            ]);
        }

        return [
            'title' => trim((string) $payload['title']),
            'improved_body' => trim((string) $payload['improved_body']),
            'hashtags' => $this->normalizeHashtags($payload['hashtags'] ?? []),
            'raw' => $response,
        ];
    }

    /**
     * @return array{improved_title:string, improved_body:string, suggested_hook:string, suggested_call_to_action:string, suggested_hashtags:array<int, string>, raw:string}
     */
    public function improve(Post $post): array
    {
        $text = $this->safePrompt($post);

        try {
            $response = $this->provider->answer(self::IMPROVE_PROMPT, $text);
        } catch (Throwable $exception) {
            Log::warning('Post AI improvement failed', [
                'post_id' => $post->id,
                'exception' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'post' => 'AI post improvement is temporarily unavailable. Please try again shortly.',
            ]);
        }

        $payload = $this->extractJsonObject($response);

        if (! $this->isValidPayload($payload)) {
            Log::warning('Post AI improvement returned malformed JSON', [
                'post_id' => $post->id,
                'response' => $response,
            ]);

            throw ValidationException::withMessages([
                'post' => 'The AI response is in an unexpected format. Please try again.',
            ]);
        }

        /** @var array<string, mixed> $payload */
        $payload = (array) $payload;

        return [
            'improved_title' => (string) ($payload['improved_title'] ?? $post->title),
            'improved_body' => (string) ($payload['improved_body'] ?? $post->body),
            'suggested_hook' => (string) ($payload['suggested_hook'] ?? ''),
            'suggested_call_to_action' => (string) ($payload['suggested_call_to_action'] ?? ''),
            'suggested_hashtags' => $this->normalizeHashtags($payload['suggested_hashtags'] ?? []),
            'raw' => (string) $response,
        ];
    }

    private function safePrompt(Post $post): string
    {
        $tone = trim((string) ($post->tone ?: 'professional'));
        $platform = trim((string) ($post->target_platform ?: 'General'));

        $body = $post->improved_body !== null
            ? trim((string) $post->improved_body)
            : trim((string) $post->body);

        return implode("\n", [
            'Title: '.trim((string) $post->title),
            'Body: '.($body === '' ? '(empty)' : $body),
            'Target Platform: '.$platform,
            'Tone: '.$tone,
        ]);
    }

    private function channelGuidance(Project $project, ?string $targetPlatform): string
    {
        $project->loadMissing('channels');

        $channel = $project->channels
            ->first(fn ($channel): bool => is_string($targetPlatform)
                && (
                    strcasecmp($channel->name, $targetPlatform) === 0
                    || strcasecmp($channel->slug, Str::slug($targetPlatform)) === 0
                ));

        if ($channel === null) {
            $channel = $project->channels->first();
        }

        if ($channel === null) {
            return 'No configured channel settings available.';
        }

        return json_encode([
            'name' => $channel->name,
            'character_limit' => $channel->character_limit,
            'caption_limit' => $channel->caption_limit,
            'recommended_hashtags' => $channel->recommended_hashtags ?? [],
            'recommended_image_count' => $channel->recommended_image_count,
            'recommended_video_duration_seconds' => $channel->recommended_video_duration_seconds,
            'recommended_tone' => $channel->recommended_tone,
            'aspect_ratio' => $channel->aspect_ratio,
            'description_limit' => $channel->description_limit,
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractJsonObject(string $response): ?array
    {
        $cleaned = trim($response);
        $cleaned = $this->stripCodeFence($cleaned);

        try {
            $payload = json_decode($cleaned, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            Log::warning('Post AI response invalid JSON', [
                'exception' => $exception->getMessage(),
                'response' => $response,
            ]);

            return null;
        }

        if (is_array($payload)) {
            return $payload;
        }

        return null;
    }

    private function isValidPayload(mixed $payload): bool
    {
        if (! is_array($payload)) {
            return false;
        }

        return Arr::has($payload, ['improved_title', 'improved_body'])
            && Arr::has($payload, ['suggested_hook', 'suggested_call_to_action', 'suggested_hashtags']);
    }

    private function isValidGenerationPayload(mixed $payload): bool
    {
        if (! is_array($payload)) {
            return false;
        }

        return isset($payload['title'], $payload['improved_body'])
            && is_string($payload['title'])
            && trim($payload['title']) !== ''
            && is_string($payload['improved_body'])
            && trim($payload['improved_body']) !== '';
    }

    /**
     * @param  array<int, mixed>|string  $hashtags
     * @return array<int, string>
     */
    private function normalizeHashtags(mixed $hashtags): array
    {
        if (is_string($hashtags)) {
            $hashtags = preg_split('/[\s,]+/', $hashtags, -1, PREG_SPLIT_NO_EMPTY);
        }

        if (! is_array($hashtags)) {
            return [];
        }

        return collect($hashtags)
            ->map(static fn (mixed $value): string => is_string($value) ? trim($value) : '')
            ->filter()
            ->map(fn (string $value): string => '#'.trim(Str::ltrim($value, '#')))
            ->unique()
            ->values()
            ->all();
    }

    private function stripCodeFence(string $response): string
    {
        $trimmed = preg_replace('/^\s*```(?:json)?\s*\n?/i', '', $response);
        $trimmed = preg_replace('/\n?```\s*$/', '', (string) $trimmed);

        return trim((string) $trimmed);
    }
}
