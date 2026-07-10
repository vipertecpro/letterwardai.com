<?php

use App\Services\AI\OpenAiAnswerProvider;
use App\Services\Platform\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);
uses(RefreshDatabase::class);

test('openai provider uses platform settings and returns answer text', function () {
    app(PlatformSettingsService::class)->updateAiSettings([
        'ai_provider' => 'openai',
        'openai_api_key' => 'platform-openai-key',
        'openai_base_url' => 'https://api.platform-openai.test',
        'ai_text_model' => 'gpt-platform-model',
        'ai_image_model' => 'gpt-image-test',
        'ai_video_model' => 'sora-test',
        'ai_temperature' => 0.1,
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'api.platform-openai.test/v1/responses' => Http::response([
            'output_text' => 'Use password rotation every 90 days. [1]',
        ]),
    ]);

    $answer = (new OpenAiAnswerProvider(app(HttpFactory::class), app(PlatformSettingsService::class)))
        ->answer(
            'You are a concise content generation assistant.',
            "User prompt:\nCreate a launch post about password rotation every 90 days.",
        );

    expect($answer)->toContain('90 days');

    Http::assertSent(fn ($request) => str_contains((string) $request->body(), 'password rotation every 90 days')
        && str_contains((string) $request->body(), 'gpt-platform-model')
        && in_array('Bearer platform-openai-key', $request->header('Authorization') ?? [], true)
        && ! str_contains((string) $request->body(), 'unrelated internal data'));
});

test('platform ai settings preserves configured api key when settings are updated without a new key', function () {
    $settings = app(PlatformSettingsService::class);

    $settings->updateAiSettings([
        'ai_provider' => 'openai',
        'openai_api_key' => 'persisted-openai-key',
        'openai_base_url' => 'https://api.openai.test',
        'ai_text_model' => 'gpt-initial',
        'ai_image_model' => 'gpt-image-initial',
        'ai_video_model' => 'sora-initial',
        'ai_temperature' => 0.1,
    ]);

    $settings->updateAiSettings([
        'ai_provider' => 'openai',
        'openai_api_key' => '',
        'openai_base_url' => 'https://api.second-openai.test',
        'ai_text_model' => 'gpt-updated',
        'ai_image_model' => 'gpt-image-updated',
        'ai_video_model' => 'sora-updated',
        'ai_temperature' => 0.2,
    ]);

    expect($settings->openAiApiKey())->toBe('persisted-openai-key')
        ->and($settings->openAiBaseUrl())->toBe('https://api.second-openai.test')
        ->and($settings->aiSettings()['openai_api_key_configured'])->toBeTrue();

    Http::preventStrayRequests();
    Http::fake([
        'api.second-openai.test/v1/responses' => Http::response([
            'output_text' => 'The answer came from the uploaded source. [1]',
        ]),
    ]);

    (new OpenAiAnswerProvider(app(HttpFactory::class), $settings))
        ->answer('System prompt', 'User prompt');

    Http::assertSent(fn ($request) => in_array('Bearer persisted-openai-key', $request->header('Authorization') ?? [], true)
        && str_contains((string) $request->body(), 'gpt-updated'));
});

test('openai provider omits temperature for gpt 5 responses models', function () {
    app(PlatformSettingsService::class)->updateAiSettings([
        'ai_provider' => 'openai',
        'openai_api_key' => 'platform-openai-key',
        'openai_base_url' => 'https://api.platform-openai.test',
        'ai_text_model' => 'gpt-5.5',
        'ai_image_model' => 'gpt-image-test',
        'ai_video_model' => 'sora-test',
        'ai_temperature' => 0.1,
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'api.platform-openai.test/v1/responses' => Http::response([
            'output_text' => 'The provider request is valid.',
        ]),
    ]);

    (new OpenAiAnswerProvider(app(HttpFactory::class), app(PlatformSettingsService::class)))
        ->answer('System prompt', 'User prompt');

    Http::assertSent(fn ($request) => str_contains((string) $request->body(), 'gpt-5.5')
        && ! str_contains((string) $request->body(), 'temperature'));
});

test('openai provider extracts text when reasoning output precedes message output', function () {
    app(PlatformSettingsService::class)->updateAiSettings([
        'ai_provider' => 'openai',
        'openai_api_key' => 'platform-openai-key',
        'openai_base_url' => 'https://api.platform-openai.test',
        'ai_text_model' => 'gpt-5.5',
        'ai_image_model' => 'gpt-image-test',
        'ai_video_model' => 'sora-test',
        'ai_temperature' => 0.1,
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'api.platform-openai.test/v1/responses' => Http::response([
            'output' => [
                [
                    'type' => 'reasoning',
                    'content' => [],
                    'summary' => [],
                ],
                [
                    'type' => 'message',
                    'status' => 'completed',
                    'role' => 'assistant',
                    'content' => [
                        [
                            'type' => 'output_text',
                            'text' => 'Vipul Walia built Laravel APIs, SaaS platforms, and reporting modules.',
                        ],
                    ],
                ],
            ],
        ]),
    ]);

    $answer = (new OpenAiAnswerProvider(app(HttpFactory::class), app(PlatformSettingsService::class)))
        ->answer('System prompt', 'User prompt');

    expect($answer)->toBe('Vipul Walia built Laravel APIs, SaaS platforms, and reporting modules.');
});
