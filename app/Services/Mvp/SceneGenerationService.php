<?php

namespace App\Services\Mvp;

use App\Models\Post;
use App\Models\PostScene;
use App\Services\AI\AiAnswerProvider;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SceneGenerationService
{
    private const SCENE_PROMPT = <<<'PROMPT'
You are an AI content production assistant.

Your task is to convert the user's saved post into a sequence of visual scenes for image generation.

Create 3 to 6 scenes depending on the post length.

Each scene must include:
1. title
2. description
3. image_prompt
4. on_screen_text
5. caption
6. visual_style

Keep the scenes coherent, visually consistent, and suitable for polished social content.

Do not invent unrelated topics. Stay faithful to the user's post.

Return structured JSON only using this exact schema:
{
  "scenes": [
    {
      "title": "Short scene title",
      "description": "What the image should communicate",
      "image_prompt": "Detailed prompt for image generation",
      "on_screen_text": "Optional short text overlay",
      "caption": "Optional caption",
      "visual_style": "Consistent visual style"
    }
  ]
}
PROMPT;

    public function __construct(private AiAnswerProvider $provider) {}

    /**
     * @return Collection<int, PostScene>
     */
    public function generate(Post $post, ?string $globalStyle = null): Collection
    {
        $prompt = $this->buildPrompt($post, $globalStyle);

        try {
            $response = $this->provider->answer(self::SCENE_PROMPT, $prompt);
        } catch (Throwable $exception) {
            Log::warning('Scene generation failed', [
                'post_id' => $post->id,
                'exception' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'post' => 'AI scene generation is temporarily unavailable. Please try again shortly.',
            ]);
        }

        $payload = $this->extractJson($response);
        $items = $this->extractScenes($payload);

        if ($items === null || $items === []) {
            Log::warning('Scene generation returned malformed JSON', [
                'post_id' => $post->id,
                'response' => $response,
            ]);

            throw ValidationException::withMessages([
                'post' => 'Unable to parse scene output. Please retry with a clearer post body.',
            ]);
        }

        return $this->replaceScenes($post, $items);
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return array<int, array<string, mixed>>|null
     */
    private function extractScenes(?array $payload): ?array
    {
        if (! is_array($payload)) {
            return null;
        }

        $scenes = Arr::get($payload, 'scenes', $payload);

        if (! is_array($scenes)) {
            return null;
        }

        $items = collect($scenes)
            ->filter(fn (mixed $value): bool => is_array($value))
            ->map(fn (array $scene): array => $this->normalizeScene($scene))
            ->filter(fn (array $scene): bool => $scene['title'] !== '' && $scene['image_prompt'] !== '')
            ->values()
            ->take(6)
            ->all();

        if (count($items) < 3) {
            return null;
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $scene
     * @return array{title: string, description: mixed, image_prompt: string, on_screen_text: mixed, caption: mixed, visual_style: string}
     */
    private function normalizeScene(array $scene): array
    {
        return [
            'title' => trim((string) Arr::get($scene, 'title', Arr::get($scene, 'scene_title', ''))),
            'description' => Arr::get($scene, 'description', Arr::get($scene, 'scene_description')),
            'image_prompt' => trim((string) Arr::get($scene, 'image_prompt', Arr::get($scene, 'image_generation_prompt', ''))),
            'on_screen_text' => Arr::get($scene, 'on_screen_text', Arr::get($scene, 'suggested_on_screen_text')),
            'caption' => Arr::get($scene, 'caption', Arr::get($scene, 'suggested_caption')),
            'visual_style' => trim((string) Arr::get($scene, 'visual_style', '')),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, PostScene>
     */
    private function replaceScenes(Post $post, array $items): Collection
    {
        $post->images()->delete();
        $post->scenes()->delete();

        $scenes = collect($items)
            ->map(function (array $item, int $index) use ($post): PostScene {
                $style = trim((string) ($item['visual_style'] ?: 'Minimal editorial'));
                $prompt = trim((string) $item['image_prompt']);

                return $post->scenes()->create([
                    'scene_order' => $index + 1,
                    'title' => Str::limit(trim((string) $item['title']), 120),
                    'description' => is_string($item['description']) ? trim($item['description']) : null,
                    'image_prompt' => $prompt === '' ? 'Visual direction from post content.' : $prompt,
                    'on_screen_text' => is_string($item['on_screen_text']) ? trim($item['on_screen_text']) : null,
                    'caption' => is_string($item['caption']) ? trim($item['caption']) : null,
                    'visual_style' => $style,
                ]);
            });

        return $scenes;
    }

    private function buildPrompt(Post $post, ?string $globalStyle): string
    {
        $base = $post->improved_body !== null
            ? trim((string) $post->improved_body)
            : trim((string) $post->body);

        $style = trim((string) ($globalStyle ?: 'Clean corporate'));

        return implode("\n", [
            'Post title: '.trim((string) $post->title),
            'Post body:',
            $base === '' ? '(empty)' : $base,
            "Use a consistent visual style: {$style}",
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractJson(string $response): ?array
    {
        $clean = $this->stripCodeFence(trim($response));
        $decoded = null;
        try {
            $decoded = json_decode($clean, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            Log::warning('Scene generation returned invalid JSON', [
                'exception' => $exception->getMessage(),
                'response' => $response,
            ]);

            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    private function stripCodeFence(string $response): string
    {
        $trimmed = preg_replace('/^\s*```(?:json)?\s*\n?/i', '', $response);
        $trimmed = preg_replace('/\n?```\s*$/', '', (string) $trimmed);

        return (string) $trimmed;
    }
}
