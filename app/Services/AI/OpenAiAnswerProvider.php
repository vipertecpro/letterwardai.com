<?php

namespace App\Services\AI;

use App\Services\Platform\PlatformSettingsService;
use Illuminate\Http\Client\Factory as HttpFactory;
use RuntimeException;

class OpenAiAnswerProvider implements AiAnswerProvider
{
    public function __construct(
        private HttpFactory $http,
        private PlatformSettingsService $platformSettings,
    ) {}

    /**
     * @param  array{model?: string|null, temperature?: float|int|null, max_tokens?: int|null}  $options
     */
    public function answer(string $systemPrompt, string $userPrompt, array $options = []): string
    {
        $apiKey = $this->platformSettings->openAiApiKey();

        if (! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        $aiSettings = $this->platformSettings->aiSettings();

        $model = (string) ($options['model'] ?? $aiSettings['ai_text_model']);
        $payload = [
            'model' => $model,
            'instructions' => $systemPrompt,
            'input' => $userPrompt,
            'max_output_tokens' => $options['max_tokens'] ?? 900,
        ];

        if ($this->supportsTemperature($model)) {
            $payload['temperature'] = $options['temperature'] ?? 0.1;
        }

        $response = $this->http
            ->withToken($apiKey)
            ->acceptJson()
            ->timeout(30)
            ->retry(2, 250)
            ->post($this->platformSettings->openAiBaseUrl().'/v1/responses', $payload)
            ->throw();

        $content = $this->extractText($response->json());

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('OpenAI returned an empty answer.');
        }

        return trim($content);
    }

    private function supportsTemperature(string $model): bool
    {
        return ! str_starts_with($model, 'gpt-5');
    }

    /**
     * @param  array<string, mixed>|null  $response
     */
    private function extractText(?array $response): ?string
    {
        $outputText = $response['output_text'] ?? null;

        if (is_string($outputText) && trim($outputText) !== '') {
            return $outputText;
        }

        $output = $response['output'] ?? [];

        if (! is_array($output)) {
            return null;
        }

        foreach ($output as $item) {
            if (! is_array($item)) {
                continue;
            }

            $content = $item['content'] ?? [];

            if (! is_array($content)) {
                continue;
            }

            foreach ($content as $part) {
                if (! is_array($part)) {
                    continue;
                }

                $text = $part['text'] ?? null;

                if (is_string($text) && trim($text) !== '') {
                    return $text;
                }
            }
        }

        return null;
    }
}
