<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AiRequestLog;
use App\Support\SensitiveDataRedactor;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AiUsageLogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/ai-usage-logs/index', [
            'logs' => AiRequestLog::query()
                ->with(['workspace:id,name', 'user:id,name,email'])
                ->latest()
                ->paginate(20)
                ->through(fn (AiRequestLog $log): array => [
                    'id' => $log->id,
                    'company' => $log->workspace?->name,
                    'user' => $log->user?->name,
                    'question_preview' => Str::limit($this->redactSensitiveText($log->question), 120),
                    'question' => $this->redactSensitiveText($log->question),
                    'model' => $log->model,
                    'status' => $log->status,
                    'response_time_ms' => $log->response_time_ms,
                    'error_message' => $this->redactSensitiveText($log->error_message),
                    'created_at' => $log->created_at,
                ]),
        ]);
    }

    private function redactSensitiveText(?string $value): ?string
    {
        return SensitiveDataRedactor::text($value);
    }
}
