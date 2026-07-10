<?php

namespace App\Services\Mvp\ImageProviders;

use App\Services\Platform\PlatformSettingsService;
use Illuminate\Http\Client\Factory as HttpFactory;
use RuntimeException;

class OpenAiImageProvider implements ImageProvider
{
    public function __construct(
        private HttpFactory $http,
        private PlatformSettingsService $platformSettings,
    ) {}

    /**
     * @param  array{size?: string, quality?: string, output_format?: string, user?: string|null}  $options
     */
    public function generate(string $prompt, array $options = []): GeneratedImageResult
    {
        $aiSettings = $this->platformSettings->aiSettings();

        if ($aiSettings['ai_provider'] !== 'openai') {
            throw new ImageProviderUnavailableException('The configured AI provider does not support image generation.');
        }

        $apiKey = $this->platformSettings->openAiApiKey();

        if (! is_string($apiKey) || $apiKey === '') {
            throw new ImageProviderUnavailableException('OpenAI image generation is unavailable because no API key is configured.');
        }

        $model = (string) $aiSettings['ai_image_model'];
        $outputFormat = (string) ($options['output_format'] ?? 'png');
        $payload = [
            'model' => $model,
            'prompt' => $prompt,
            'n' => 1,
            'size' => $options['size'] ?? '1024x1024',
            'quality' => $options['quality'] ?? 'medium',
            'output_format' => $outputFormat,
        ];

        if (is_string($options['user'] ?? null) && $options['user'] !== '') {
            $payload['user'] = $options['user'];
        }

        if (in_array($model, ['dall-e-2', 'dall-e-3'], true)) {
            unset($payload['output_format']);
            $payload['response_format'] = 'b64_json';
            $payload['quality'] = 'standard';
            $outputFormat = 'png';
        }

        $response = $this->http
            ->withToken($apiKey)
            ->acceptJson()
            ->timeout(60)
            ->connectTimeout(10)
            ->retry([250, 1000])
            ->post($this->platformSettings->openAiBaseUrl().'/v1/images/generations', $payload)
            ->throw();

        $image = $response->json('data.0');

        if (! is_array($image)) {
            throw new RuntimeException('OpenAI returned an empty image response.');
        }

        $base64 = $image['b64_json'] ?? null;
        $url = $image['url'] ?? null;
        $revisedPrompt = $image['revised_prompt'] ?? null;

        if (! is_string($base64) && ! is_string($url)) {
            throw new RuntimeException('OpenAI returned no usable image payload.');
        }

        return new GeneratedImageResult(
            base64Image: is_string($base64) ? $base64 : null,
            url: is_string($url) ? $url : null,
            mimeType: 'image/'.$outputFormat,
            revisedPrompt: is_string($revisedPrompt) ? $revisedPrompt : null,
            metadata: [
                'provider' => 'openai',
                'model' => $model,
                'response_created' => $response->json('created'),
            ],
        );
    }
}
