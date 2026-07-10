<?php

namespace App\Services\Mvp\VideoProviders;

use App\Services\Platform\PlatformSettingsService;
use App\Support\SensitiveDataRedactor;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OpenAiVideoProvider implements VideoProvider
{
    private const ALLOWED_MODELS = [
        'sora-2',
        'sora-2-pro',
        'sora-2-2025-10-06',
        'sora-2-pro-2025-10-06',
        'sora-2-2025-12-08',
    ];

    private const ALLOWED_SECONDS = ['4', '8', '12'];

    private const ALLOWED_SIZES = ['720x1280', '1280x720', '1024x1792', '1792x1024'];

    public function __construct(
        private HttpFactory $http,
        private PlatformSettingsService $platformSettings,
    ) {}

    /**
     * @param  array<int, array{id: int, url: string|null, prompt: string|null, prepared_path?: string|null, original_url?: string|null}>  $references
     * @param  array{user?: string|null, size?: string, seconds?: int|string}  $options
     */
    public function generate(string $prompt, array $references = [], array $options = []): GeneratedVideoResult
    {
        $aiSettings = $this->platformSettings->aiSettings();

        if ($aiSettings['ai_provider'] !== 'openai') {
            throw new VideoProviderUnavailableException('The configured AI provider does not support video generation.');
        }

        $apiKey = $this->platformSettings->openAiApiKey();

        if (! is_string($apiKey) || $apiKey === '') {
            throw new VideoProviderUnavailableException('OpenAI video generation is unavailable because no API key is configured.');
        }

        $reference = collect($references)
            ->first(fn (array $image): bool => is_string($image['url'] ?? null) && $image['url'] !== '');

        if (! is_array($reference)) {
            throw new VideoProviderUnavailableException('OpenAI video generation needs at least one selected image with a public URL.');
        }

        $model = $this->validateModel((string) $aiSettings['ai_video_model']);
        $seconds = $this->validateSeconds($options['seconds'] ?? config('services.openai.video_seconds', 4));
        $size = $this->validateSize((string) ($options['size'] ?? config('services.openai.video_size', '720x1280')));
        $imageUrl = (string) $reference['url'];

        if (! $this->isPublicHttpsUrl($imageUrl)) {
            throw new VideoProviderException(
                'Video generation failed because the selected image URL is not a public HTTPS URL.',
                [
                    'provider' => 'openai',
                    'provider_status' => 'failed',
                    'provider_error_type' => 'invalid_image_url',
                    'provider_error_message' => 'The selected image URL must be a public HTTPS URL before it can be sent to OpenAI.',
                    'reference_image_id' => $reference['id'],
                    'reference_image_url' => SensitiveDataRedactor::text($imageUrl),
                ],
            );
        }

        $payload = [
            'model' => $model,
            'prompt' => $prompt,
            'seconds' => $seconds,
            'size' => $size,
            'input_reference' => [
                'image_url' => $imageUrl,
            ],
        ];

        try {
            $response = $this->http
                ->withToken($apiKey)
                ->acceptJson()
                ->timeout(60)
                ->connectTimeout(10)
                ->retry([250, 1000])
                ->post($this->platformSettings->openAiBaseUrl().'/v1/videos', $payload)
                ->throw();
        } catch (RequestException $exception) {
            throw $this->exceptionFromRequest('OpenAI video creation failed', $exception, [
                'provider' => 'openai',
                'model' => $model,
                'seconds' => $seconds,
                'size' => $size,
                'reference_image_id' => $reference['id'],
                'reference_image_url' => SensitiveDataRedactor::text($imageUrl),
                ...($this->optionalMetadata($reference, 'prepared_path', 'reference_image_path')),
                ...($this->optionalMetadata($reference, 'original_url', 'original_reference_image_url')),
            ]);
        }

        $body = $response->json();

        if (! is_array($body)) {
            throw new RuntimeException('OpenAI returned an empty video response.');
        }

        return $this->resultFromBody($body, [
            'provider' => 'openai',
            'model' => $model,
            'seconds' => $seconds,
            'size' => $size,
            'reference_image_id' => $reference['id'],
            'reference_image_url' => SensitiveDataRedactor::text($imageUrl),
            ...($this->optionalMetadata($reference, 'prepared_path', 'reference_image_path')),
            ...($this->optionalMetadata($reference, 'original_url', 'original_reference_image_url')),
        ]);
    }

    public function retrieve(string $providerVideoId): GeneratedVideoResult
    {
        $apiKey = $this->platformSettings->openAiApiKey();

        if (! is_string($apiKey) || $apiKey === '') {
            throw new VideoProviderUnavailableException('OpenAI video generation is unavailable because no API key is configured.');
        }

        try {
            $response = $this->http
                ->withToken($apiKey)
                ->acceptJson()
                ->timeout(30)
                ->connectTimeout(10)
                ->retry([250, 1000])
                ->get($this->platformSettings->openAiBaseUrl().'/v1/videos/'.$providerVideoId)
                ->throw();
        } catch (RequestException $exception) {
            throw $this->exceptionFromRequest('OpenAI video retrieval failed', $exception, [
                'provider' => 'openai',
                'provider_video_id' => $providerVideoId,
            ]);
        }

        $body = $response->json();

        if (! is_array($body)) {
            throw new RuntimeException('OpenAI returned an empty video response.');
        }

        return $this->resultFromBody($body, [
            'provider' => 'openai',
            'retrieved_at' => now()->toIso8601String(),
        ]);
    }

    public function downloadContent(string $providerVideoId): string
    {
        $apiKey = $this->platformSettings->openAiApiKey();

        if (! is_string($apiKey) || $apiKey === '') {
            throw new VideoProviderUnavailableException('OpenAI video generation is unavailable because no API key is configured.');
        }

        try {
            $response = $this->http
                ->withToken($apiKey)
                ->accept('video/mp4')
                ->timeout(120)
                ->connectTimeout(10)
                ->retry([500, 1500])
                ->get($this->platformSettings->openAiBaseUrl().'/v1/videos/'.$providerVideoId.'/content')
                ->throw();
        } catch (RequestException $exception) {
            throw $this->exceptionFromRequest('OpenAI video content download failed', $exception, [
                'provider' => 'openai',
                'provider_video_id' => $providerVideoId,
                'provider_error_type' => 'video_download_failed',
            ]);
        }

        $body = $response->body();

        if ($body === '') {
            throw new RuntimeException('OpenAI returned empty video content.');
        }

        return $body;
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, mixed>  $metadata
     */
    private function resultFromBody(array $body, array $metadata): GeneratedVideoResult
    {
        $providerVideoId = $body['id'] ?? null;
        $status = $body['status'] ?? 'queued';
        $videoUrl = $body['video_url'] ?? $body['url'] ?? null;
        $providerError = is_array($body['error'] ?? null) ? $body['error'] : null;
        $errorMessage = is_array($providerError) ? ($providerError['message'] ?? null) : null;
        $errorCode = is_array($providerError) ? ($providerError['code'] ?? null) : null;

        if (! is_string($providerVideoId) && ! is_string($videoUrl)) {
            throw new RuntimeException('OpenAI returned no usable video job identifier.');
        }

        return new GeneratedVideoResult(
            providerVideoId: is_string($providerVideoId) ? $providerVideoId : null,
            status: is_string($status) ? $status : 'queued',
            videoUrl: is_string($videoUrl) ? $videoUrl : null,
            metadata: [
                ...$metadata,
                ...($providerError !== null ? [
                    'provider_error' => SensitiveDataRedactor::value($providerError),
                    'provider_error_code' => is_string($errorCode) ? $errorCode : null,
                    'provider_error_message' => is_string($errorMessage)
                        ? SensitiveDataRedactor::text($errorMessage)
                        : null,
                ] : []),
            ],
            errorMessage: is_string($errorMessage) ? $this->userMessageFromProviderError($errorMessage) : null,
        );
    }

    private function validateModel(string $model): string
    {
        if (in_array($model, self::ALLOWED_MODELS, true)) {
            return $model;
        }

        throw new VideoProviderUnavailableException('OpenAI video generation is unavailable because OPENAI_VIDEO_MODEL must be a supported Sora video model.');
    }

    private function validateSeconds(int|string $seconds): string
    {
        $value = (string) $seconds;

        if (in_array($value, self::ALLOWED_SECONDS, true)) {
            return $value;
        }

        throw new VideoProviderUnavailableException('OpenAI video generation is unavailable because OPENAI_VIDEO_SECONDS must be one of 4, 8, or 12.');
    }

    private function validateSize(string $size): string
    {
        if (in_array($size, self::ALLOWED_SIZES, true)) {
            return $size;
        }

        throw new VideoProviderUnavailableException('OpenAI video generation is unavailable because OPENAI_VIDEO_SIZE must be one of 720x1280, 1280x720, 1024x1792, or 1792x1024.');
    }

    private function isPublicHttpsUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && parse_url($url, PHP_URL_SCHEME) === 'https'
            && is_string(parse_url($url, PHP_URL_HOST));
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function exceptionFromRequest(string $message, RequestException $exception, array $metadata): VideoProviderException
    {
        $response = $exception->response;
        $body = $response->json();
        $body = is_array($body) ? $body : ['body' => $response->body()];
        $sanitizedBody = SensitiveDataRedactor::value($body);
        $providerMessage = $this->extractProviderMessage($sanitizedBody) ?? $exception->getMessage();

        $sanitizedMetadata = [
            ...$metadata,
            'provider_status' => 'failed',
            'provider_http_status' => $response->status(),
            'provider_error_message' => SensitiveDataRedactor::text($providerMessage),
            'provider_error' => $sanitizedBody,
        ];

        Log::warning($message, $sanitizedMetadata);

        $userMessage = ($metadata['provider_error_type'] ?? null) === 'video_download_failed'
            ? 'Video refresh failed because the final MP4 could not be downloaded from the provider.'
            : $this->userMessageFromProviderError($providerMessage);

        return new VideoProviderException($userMessage, $sanitizedMetadata);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function extractProviderMessage(array $body): ?string
    {
        $message = data_get($body, 'error.message') ?? data_get($body, 'message') ?? data_get($body, 'body');

        return is_string($message) && $message !== '' ? $message : null;
    }

    private function userMessageFromProviderError(string $message): string
    {
        $message = SensitiveDataRedactor::text($message) ?? 'The provider rejected the request.';
        $lower = strtolower($message);

        if (str_contains($lower, 'download') || str_contains($lower, 'access') || str_contains($lower, 'fetch') || str_contains($lower, 'image')) {
            return 'Video generation failed because the provider could not access the selected image.';
        }

        if (str_contains($lower, 'size') || str_contains($lower, 'resolution') || str_contains($lower, 'payload') || str_contains($lower, 'parameter')) {
            return 'Video generation failed because the provider rejected the request payload.';
        }

        return 'Video generation failed: '.$message;
    }

    /**
     * @param  array<string, mixed>  $source
     * @return array<string, mixed>
     */
    private function optionalMetadata(array $source, string $sourceKey, string $metadataKey): array
    {
        $value = $source[$sourceKey] ?? null;

        return is_string($value) && $value !== ''
            ? [$metadataKey => SensitiveDataRedactor::text($value)]
            : [];
    }
}
