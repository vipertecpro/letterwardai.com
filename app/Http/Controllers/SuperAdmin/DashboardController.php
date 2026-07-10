<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\GeneratedVideoStatus;
use App\Http\Controllers\Controller;
use App\Models\AiRequestLog;
use App\Models\CompanyUsageRecord;
use App\Models\GeneratedImage;
use App\Models\GeneratedVideo;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Services\System\SystemLogReader;
use App\Support\SensitiveDataRedactor;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SystemLogReader $systemLogs): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $aiFailureStatuses = ['failed', 'provider_quota_exceeded'];
        $recentSystemLogs = $systemLogs->latest(8);

        return Inertia::render('super-admin/dashboard', [
            'stats' => [
                'total_companies' => Workspace::count(),
                'active_companies' => Workspace::where('status', 'active')->count(),
                'inactive_companies' => Workspace::where('status', 'inactive')->count(),
                'total_users' => User::count(),
                'total_projects' => Project::count(),
                'total_generated_assets' => GeneratedImage::count() + GeneratedVideo::count(),
                'creative_credits_used' => CompanyUsageRecord::where('type', 'ai_credits_used')->sum('quantity'),
                'failed_asset_generations' => GeneratedImage::where('status', 'failed')->count() + GeneratedVideo::where('status', GeneratedVideoStatus::Failed->value)->count(),
                'failed_ai_requests' => AiRequestLog::whereIn('status', $aiFailureStatuses)->count(),
                'creative_credits_this_month' => CompanyUsageRecord::where('type', 'ai_credits_used')
                    ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                    ->sum('quantity'),
            ],
            'systemHealth' => [
                'failed_asset_generations' => GeneratedImage::where('status', 'failed')->count() + GeneratedVideo::where('status', GeneratedVideoStatus::Failed->value)->count(),
                'failed_ai_requests' => AiRequestLog::whereIn('status', $aiFailureStatuses)->count(),
                'quota_failures' => AiRequestLog::where('status', 'provider_quota_exceeded')->count(),
                'recent_system_logs' => count($recentSystemLogs),
            ],
            'recentCompanies' => Workspace::latest()->limit(8)->get(['id', 'name', 'company_email', 'status', 'plan_name', 'created_at']),
            'recentAiActivity' => AiRequestLog::with(['workspace:id,name', 'user:id,name,email'])
                ->latest()
                ->limit(10)
                ->get(['id', 'workspace_id', 'user_id', 'question', 'model', 'status', 'response_time_ms', 'created_at'])
                ->map(fn (AiRequestLog $log): array => $this->aiLogPayload($log)),
            'recentAiFailures' => AiRequestLog::with(['workspace:id,name', 'user:id,name,email'])
                ->whereIn('status', $aiFailureStatuses)
                ->latest()
                ->limit(8)
                ->get(['id', 'workspace_id', 'user_id', 'question', 'model', 'status', 'error_message', 'response_time_ms', 'created_at'])
                ->map(fn (AiRequestLog $log): array => $this->aiLogPayload($log)),
            'recentVideoFailures' => GeneratedVideo::query()
                ->with(['post:id,project_id,title', 'post.project:id,workspace_id,name'])
                ->where('status', GeneratedVideoStatus::Failed->value)
                ->latest()
                ->limit(8)
                ->get(['id', 'post_id', 'title', 'status', 'error_message', 'metadata', 'created_at'])
                ->map(fn (GeneratedVideo $video): array => $this->videoFailurePayload($video)),
            'recentSystemLogs' => $recentSystemLogs,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function aiLogPayload(AiRequestLog $log): array
    {
        return [
            'id' => $log->id,
            'question' => $this->redactSensitiveText($log->question),
            'model' => $log->model,
            'status' => $log->status,
            'error_message' => $this->redactSensitiveText($log->error_message),
            'response_time_ms' => $log->response_time_ms,
            'created_at' => $log->created_at,
            'workspace' => $log->workspace,
            'user' => $log->user,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function videoFailurePayload(GeneratedVideo $video): array
    {
        $metadata = SensitiveDataRedactor::value($video->metadata ?? []);

        return [
            'id' => $video->id,
            'post_id' => $video->post_id,
            'project_id' => $video->post?->project_id,
            'project_name' => $video->post?->project?->name,
            'post_title' => $video->post?->title,
            'title' => $video->title,
            'status' => $video->status->value,
            'error_message' => $this->redactSensitiveText($video->error_message),
            'metadata' => $metadata,
            'metadata_json' => json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}',
            'created_at' => $video->created_at,
        ];
    }

    private function redactSensitiveText(?string $value): ?string
    {
        return SensitiveDataRedactor::text($value);
    }
}
