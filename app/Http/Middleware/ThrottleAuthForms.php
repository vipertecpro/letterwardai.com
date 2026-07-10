<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleAuthForms
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $limiter = $this->limiterFor($request);

        if ($limiter === null) {
            return $next($request);
        }

        $key = $limiter.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, $limiter === 'register' ? 3 : 5)) {
            $seconds = RateLimiter::availableIn($key);

            return back()
                ->withErrors(['email' => 'Too many attempts. Please try again later.'])
                ->withHeaders(['Retry-After' => (string) $seconds]);
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }

    private function limiterFor(Request $request): ?string
    {
        if (! $request->isMethod('POST')) {
            return null;
        }

        return match ($request->path()) {
            'register' => 'register',
            'forgot-password', 'reset-password' => 'password-reset',
            default => null,
        };
    }
}
