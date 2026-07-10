<?php

use App\Http\Middleware\EnsureCompanyIsActive;
use App\Http\Middleware\EnsureCompanyUser;
use App\Http\Middleware\EnsurePlanLimitNotExceeded;
use App\Http\Middleware\EnsureSubscriptionActive;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureUserHasCompany;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PreventCompanyUserFromSuperAdminRoutes;
use App\Http\Middleware\PreventSuperAdminFromCompanyRoutes;
use App\Http\Middleware\SecureHeaders;
use App\Http\Middleware\SetCurrentCompany;
use App\Http\Middleware\ThrottleAuthForms;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);
        $middleware->validateCsrfTokens(except: ['stripe/webhook']);
        $middleware->redirectGuestsTo(fn (Request $request): string => $request->is('super-admin*')
            ? route('super-admin.login')
            : route('login'));
        $middleware->redirectUsersTo(fn (Request $request): string => $request->user()?->isSuperAdmin() === true
            ? route('super-admin.dashboard')
            : route('app.create-post.index'));

        $middleware->alias([
            'active-user' => EnsureUserIsActive::class,
            'company-user' => EnsureCompanyUser::class,
            'super-admin' => EnsureSuperAdmin::class,
            'has-company' => EnsureUserHasCompany::class,
            'company-active' => EnsureCompanyIsActive::class,
            'current-company' => SetCurrentCompany::class,
            'no-super-admin-company' => PreventSuperAdminFromCompanyRoutes::class,
            'no-company-super-admin' => PreventCompanyUserFromSuperAdminRoutes::class,
            'subscription-active' => EnsureSubscriptionActive::class,
            'plan-limit' => EnsurePlanLimitNotExceeded::class,
        ]);

        $middleware->web(append: [
            SecureHeaders::class,
            ThrottleAuthForms::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if (! in_array($response->getStatusCode(), [403, 404, 419, 429, 500, 503], true)) {
                return $response;
            }

            if ($request->expectsJson() || $request->is('health')) {
                return $response;
            }

            return Inertia::render('error', [
                'status' => $response->getStatusCode(),
            ])->toResponse($request)->setStatusCode($response->getStatusCode());
        });
    })->create();
