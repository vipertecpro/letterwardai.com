<?php

namespace App\Providers;

use App\Models\AiRequestLog;
use App\Models\AuditLog;
use App\Models\CompanyInvitation;
use App\Models\CompanySubscription;
use App\Models\CompanyUsageRecord;
use App\Models\GeneratedImage;
use App\Models\GeneratedVideo;
use App\Models\Invoice;
use App\Models\PaymentRecord;
use App\Models\Plan;
use App\Models\Post;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Policies\GeneratedImagePolicy;
use App\Policies\GeneratedVideoPolicy;
use App\Policies\PlanPolicy;
use App\Policies\PostPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\UserPolicy;
use App\Policies\WorkspacePolicy;
use App\Policies\WorkspaceScopedPolicy;
use App\Services\AI\AiAnswerProvider;
use App\Services\AI\OpenAiAnswerProvider;
use App\Services\Mvp\ImageProviders\ImageProvider;
use App\Services\Mvp\ImageProviders\OpenAiImageProvider;
use App\Services\Mvp\VideoProviders\OpenAiVideoProvider;
use App\Services\Mvp\VideoProviders\VideoProvider;
use App\Services\Workspaces\WorkspaceProvisioner;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AiAnswerProvider::class, OpenAiAnswerProvider::class);
        $this->app->bind(ImageProvider::class, OpenAiImageProvider::class);
        $this->app->bind(VideoProvider::class, OpenAiVideoProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureRateLimiting();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    protected function configureAuthorization(): void
    {
        Gate::policy(Workspace::class, WorkspacePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Plan::class, PlanPolicy::class);
        Gate::policy(GeneratedImage::class, GeneratedImagePolicy::class);
        Gate::policy(GeneratedVideo::class, GeneratedVideoPolicy::class);
        Gate::policy(Post::class, PostPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(AiRequestLog::class, WorkspaceScopedPolicy::class);
        Gate::policy(AuditLog::class, WorkspaceScopedPolicy::class);
        Gate::policy(CompanyInvitation::class, WorkspaceScopedPolicy::class);
        Gate::policy(CompanySubscription::class, WorkspaceScopedPolicy::class);
        Gate::policy(CompanyUsageRecord::class, WorkspaceScopedPolicy::class);
        Gate::policy(Invoice::class, WorkspaceScopedPolicy::class);
        Gate::policy(PaymentRecord::class, WorkspaceScopedPolicy::class);

        Gate::define('view-platform', fn (User $user): bool => $user->isSuperAdmin());

        Gate::define('manage-team', function (User $user): bool {
            if ($user->isSuperAdmin()) {
                return true;
            }

            $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);

            return $user->isCompanyAdminFor($workspace);
        });

        Gate::define('manage-settings', function (User $user): bool {
            if ($user->isSuperAdmin()) {
                return true;
            }

            $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);

            return $user->isCompanyAdminFor($workspace);
        });

        Gate::define('manage-billing', function (User $user): bool {
            if ($user->isSuperAdmin()) {
                return true;
            }

            $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);

            return $user->isCompanyAdminFor($workspace);
        });
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('ai-chat', function (Request $request) {
            $user = $request->user();

            if ($user === null) {
                return Limit::perMinute(3)->by($request->ip());
            }

            $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);

            return Limit::perMinute(10)
                ->by($user->id.'|'.$workspace->id)
                ->response(fn () => back()
                    ->withErrors(['question' => 'You have reached the current AI usage limit. Please try again later.'])
                    ->withInput());
        });

        RateLimiter::for('team-invites', function (Request $request) {
            $user = $request->user();

            return Limit::perMinute(5)->by(($user?->id ?: $request->ip()).'|team-invites');
        });

        RateLimiter::for('document-upload', function (Request $request) {
            $user = $request->user();

            return Limit::perMinute(6)
                ->by(($user?->id ?: $request->ip()).'|document-upload')
                ->response(fn () => back()
                    ->withErrors(['document' => 'Please wait before uploading another document.'])
                    ->withInput());
        });

        RateLimiter::for('billing-checkout', function (Request $request) {
            $user = $request->user();

            return Limit::perMinute(5)
                ->by(($user?->id ?: $request->ip()).'|billing-checkout')
                ->response(fn () => back()
                    ->withErrors(['billing' => 'Please wait before starting another checkout session.']));
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip().'|register');
        });

        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip().'|password-reset');
        });

    }
}
