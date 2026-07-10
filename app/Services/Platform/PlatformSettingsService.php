<?php

namespace App\Services\Platform;

use App\Models\PlatformSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class PlatformSettingsService
{
    public const GROUP_AI = 'ai';

    public const KEY_AI_SETTINGS = 'settings';

    /**
     * @return array{
     *     ai_provider: string,
     *     openai_api_key_configured: bool,
     *     openai_base_url: string,
     *     ai_text_model: string,
     *     ai_chat_model: string,
     *     ai_image_model: string,
     *     ai_video_model: string,
     *     ai_temperature: float
     * }
     */
    public function aiSettings(): array
    {
        return $this->publicAiSettings($this->storedAiSettings());
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array{
     *     ai_provider: string,
     *     openai_api_key_configured: bool,
     *     openai_base_url: string,
     *     ai_text_model: string,
     *     ai_chat_model: string,
     *     ai_image_model: string,
     *     ai_video_model: string,
     *     ai_temperature: float
     * }
     */
    public function updateAiSettings(array $settings): array
    {
        $existing = $this->storedAiSettings();
        $apiKey = $settings['openai_api_key'] ?? null;
        unset($settings['openai_api_key']);

        $normalized = $this->normalizeAiSettings([...$existing, ...$settings]);

        if (is_string($apiKey) && trim($apiKey) !== '') {
            $normalized['openai_api_key'] = Crypt::encryptString(trim($apiKey));
        } elseif (isset($existing['openai_api_key'])) {
            $normalized['openai_api_key'] = $existing['openai_api_key'];
        }

        PlatformSetting::query()->updateOrCreate(
            ['group' => self::GROUP_AI, 'key' => self::KEY_AI_SETTINGS],
            ['value' => $normalized],
        );

        return $this->publicAiSettings($normalized);
    }

    public function openAiApiKey(): ?string
    {
        $encryptedKey = $this->storedAiSettings()['openai_api_key'] ?? null;

        if (is_string($encryptedKey) && $encryptedKey !== '') {
            try {
                $decrypted = Crypt::decryptString($encryptedKey);

                return $decrypted !== '' ? $decrypted : null;
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }

    public function openAiBaseUrl(): string
    {
        $baseUrl = $this->storedAiSettings()['openai_base_url'] ?? null;

        if (is_string($baseUrl) && trim($baseUrl) !== '') {
            return rtrim(trim($baseUrl), '/');
        }

        return rtrim((string) config('services.openai.base_url', 'https://api.openai.com'), '/');
    }

    /**
     * @return array{
     *     status: 'loaded'|'missing_key'|'error',
     *     models: array<int, array{id: string, label: string}>,
     *     error: string|null,
     *     fetched_at: string|null
     * }
     */
    public function openAiChatModels(): array
    {
        $apiKey = $this->openAiApiKey();

        if (! is_string($apiKey) || $apiKey === '') {
            return [
                'status' => 'missing_key',
                'models' => [],
                'error' => 'Save an OpenAI API key to load available text models.',
                'fetched_at' => null,
            ];
        }

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(10)
                ->get($this->openAiBaseUrl().'/v1/models');
        } catch (ConnectionException) {
            return [
                'status' => 'error',
                'models' => [],
                'error' => 'Could not connect to OpenAI to load models.',
                'fetched_at' => now()->toIso8601String(),
            ];
        }

        if (! $response->successful()) {
            $message = $response->json('error.message');

            return [
                'status' => 'error',
                'models' => [],
                'error' => is_string($message) && $message !== ''
                    ? Str::limit($message, 180)
                    : 'OpenAI returned status '.$response->status().' while loading models.',
                'fetched_at' => now()->toIso8601String(),
            ];
        }

        $modelIds = [];
        $responseModels = $response->json('data', []);

        if (is_array($responseModels)) {
            foreach ($responseModels as $model) {
                if (! is_array($model) || ! isset($model['id']) || ! is_string($model['id'])) {
                    continue;
                }

                if ($this->isOpenAiTextModel($model['id'])) {
                    $modelIds[$model['id']] = $model['id'];
                }
            }
        }

        uasort($modelIds, fn (string $left, string $right): int => $this->openAiModelSortKey($left) <=> $this->openAiModelSortKey($right));

        $models = array_map(
            fn (string $id): array => ['id' => $id, 'label' => $id],
            array_values($modelIds),
        );

        return [
            'status' => 'loaded',
            'models' => $models,
            'error' => null,
            'fetched_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array<string, bool|string|null>
     */
    public function stripeStatus(): array
    {
        $publishableKey = config('services.stripe.publishable_key');
        $secretKey = config('services.stripe.secret_key');
        $webhookSecret = config('services.stripe.webhook_secret');

        return [
            'publishable_key_configured' => is_string($publishableKey) && $publishableKey !== '',
            'secret_key_configured' => is_string($secretKey) && $secretKey !== '',
            'webhook_secret_configured' => is_string($webhookSecret) && $webhookSecret !== '',
            'default_currency' => config('services.stripe.currency'),
            'webhook_url' => route('stripe.webhook'),
            'mode' => $this->stripeMode(is_string($publishableKey) ? $publishableKey : null),
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array{
     *     ai_provider: string,
     *     openai_base_url: string,
     *     ai_text_model: string,
     *     ai_chat_model: string,
     *     ai_image_model: string,
     *     ai_video_model: string,
     *     ai_temperature: float
     * }
     */
    private function normalizeAiSettings(array $settings): array
    {
        $defaults = $this->defaultAiSettings();
        $provider = (string) ($settings['ai_provider'] ?? $defaults['ai_provider']);
        $textModel = (string) ($settings['ai_text_model'] ?? $settings['ai_chat_model'] ?? $defaults['ai_text_model']);

        return [
            'ai_provider' => $provider === 'openai' ? $provider : $defaults['ai_provider'],
            'openai_base_url' => rtrim((string) ($settings['openai_base_url'] ?? $defaults['openai_base_url']), '/'),
            'ai_text_model' => $textModel,
            'ai_chat_model' => $textModel,
            'ai_image_model' => (string) ($settings['ai_image_model'] ?? $defaults['ai_image_model']),
            'ai_video_model' => (string) ($settings['ai_video_model'] ?? $defaults['ai_video_model']),
            'ai_temperature' => (float) ($settings['ai_temperature'] ?? $defaults['ai_temperature']),
        ];
    }

    /**
     * @return array{
     *     ai_provider: string,
     *     openai_base_url: string,
     *     ai_text_model: string,
     *     ai_chat_model: string,
     *     ai_image_model: string,
     *     ai_video_model: string,
     *     ai_temperature: float
     * }
     */
    private function defaultAiSettings(): array
    {
        return [
            'ai_provider' => 'openai',
            'openai_base_url' => (string) config('services.openai.base_url', 'https://api.openai.com'),
            'ai_text_model' => (string) config('services.openai.text_model', 'gpt-5.5'),
            'ai_chat_model' => (string) config('services.openai.text_model', 'gpt-5.5'),
            'ai_image_model' => (string) config('services.openai.image_model', 'gpt-image-1'),
            'ai_video_model' => (string) config('services.openai.video_model', 'sora-2'),
            'ai_temperature' => (float) config('services.openai.temperature', 0.1),
        ];
    }

    private function stripeMode(?string $publishableKey): ?string
    {
        return match (true) {
            $publishableKey === null || $publishableKey === '' => null,
            str_starts_with($publishableKey, 'pk_live_') => 'live',
            str_starts_with($publishableKey, 'pk_test_') => 'test',
            default => 'configured',
        };
    }

    private function isOpenAiTextModel(string $id): bool
    {
        $normalized = Str::lower($id);

        if (Str::contains($normalized, [
            'audio',
            'babbage',
            'codex',
            'davinci',
            'dall-e',
            'embedding',
            'image',
            'moderation',
            'realtime',
            'search',
            'transcribe',
            'tts',
            'whisper',
        ])) {
            return false;
        }

        return Str::startsWith($normalized, ['gpt-', 'chatgpt-', 'o1', 'o3', 'o4']);
    }

    /**
     * @return array{int, int, string}
     */
    private function openAiModelSortKey(string $id): array
    {
        $normalized = Str::lower($id);

        return match (true) {
            Str::startsWith($normalized, 'gpt-5.5') => [0, 0, $normalized],
            Str::startsWith($normalized, 'gpt-5.4') => [0, 1, $normalized],
            Str::startsWith($normalized, 'gpt-5') => [0, 2, $normalized],
            Str::startsWith($normalized, 'gpt-4') => [1, 0, $normalized],
            Str::startsWith($normalized, ['o4', 'o3', 'o1']) => [2, 0, $normalized],
            default => [3, 0, $normalized],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function storedAiSettings(): array
    {
        $setting = PlatformSetting::query()
            ->where('group', self::GROUP_AI)
            ->where('key', self::KEY_AI_SETTINGS)
            ->first();

        $value = $setting?->getAttribute('value');

        return is_array($value) ? $value : [];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array{
     *     ai_provider: string,
     *     openai_api_key_configured: bool,
     *     openai_base_url: string,
     *     ai_text_model: string,
     *     ai_chat_model: string,
     *     ai_image_model: string,
     *     ai_video_model: string,
     *     ai_temperature: float
     * }
     */
    private function publicAiSettings(array $settings): array
    {
        return [
            ...$this->normalizeAiSettings($settings),
            'openai_api_key_configured' => $this->hasOpenAiApiKey($settings),
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function hasOpenAiApiKey(array $settings): bool
    {
        $encryptedKey = $settings['openai_api_key'] ?? null;

        if (is_string($encryptedKey) && $encryptedKey !== '') {
            try {
                return Crypt::decryptString($encryptedKey) !== '';
            } catch (Throwable) {
                return false;
            }
        }

        return false;
    }
}
