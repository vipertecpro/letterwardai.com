<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\TestAiProviderRequest;
use App\Services\AI\AiAnswerProvider;
use App\Services\Platform\PlatformSettingsService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Throwable;

class AiProviderTestController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('super-admin.settings.ai.edit');
    }

    public function store(
        TestAiProviderRequest $request,
        AiAnswerProvider $answerProvider,
        PlatformSettingsService $settings,
    ): RedirectResponse {
        $aiSettings = $settings->aiSettings();
        $startedAt = hrtime(true);

        try {
            $answer = $answerProvider->answer(
                'You are validating Letterward AI platform provider configuration. Answer the test prompt directly and concisely.',
                (string) $request->validated('prompt'),
                [
                    'model' => $aiSettings['ai_chat_model'],
                    'temperature' => $aiSettings['ai_temperature'],
                    'max_tokens' => 500,
                ],
            );

            $result = [
                'status' => 'success',
                'answer' => $answer,
                'error' => null,
                'error_type' => null,
                'http_status' => null,
                'model' => $aiSettings['ai_chat_model'],
                'response_time_ms' => $this->responseTime($startedAt),
                'tested_at' => now()->toIso8601String(),
            ];
        } catch (Throwable $exception) {
            $result = [
                'status' => 'failed',
                'answer' => null,
                'error' => $this->exceptionMessage($exception),
                'error_type' => $this->exceptionType($exception),
                'http_status' => $exception instanceof RequestException
                    ? $exception->response->status()
                    : null,
                'model' => $aiSettings['ai_chat_model'],
                'response_time_ms' => $this->responseTime($startedAt),
                'tested_at' => now()->toIso8601String(),
            ];
        }

        return back()->with('aiProviderTestResult', $result);
    }

    private function responseTime(int $startedAt): int
    {
        return (int) ((hrtime(true) - $startedAt) / 1_000_000);
    }

    private function exceptionType(Throwable $exception): string
    {
        if ($exception instanceof RequestException && $exception->response->status() === 429) {
            return 'quota_or_rate_limit';
        }

        if ($exception instanceof RequestException) {
            return 'provider_http_error';
        }

        return 'provider_error';
    }

    private function exceptionMessage(Throwable $exception): string
    {
        if ($exception instanceof RequestException) {
            $message = $exception->response->json('error.message');

            if (is_string($message) && $message !== '') {
                return Str::limit($message, 700);
            }
        }

        return Str::limit($exception->getMessage(), 700);
    }
}
