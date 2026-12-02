<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // In production every URL must use https.
        if (config('security.force_https')) {
            URL::forceScheme('https');
        }

        $this->configureRateLimiting();
    }

    /**
     * Rate limits against brute force and spam.
     * Use them in routes with ->middleware('throttle:name').
     */
    private function configureRateLimiting(): void
    {
        $limits = config('security.rate_limits');

        // Login: limited per email + IP, and also per IP alone.
        RateLimiter::for('login', fn (Request $request) => [
            $this->limit($limits['login'])->by(strtolower((string) $request->input('email')) . '|' . $request->ip()),
            $this->limit($limits['login'] * 4)->by($request->ip()),
        ]);

        // Second step of login (6-digit code).
        RateLimiter::for('mfa', fn (Request $request) => [
            $this->limit($limits['mfa'])->by($request->input('user_id') . '|' . $request->ip()),
            $this->limit($limits['mfa'] * 4)->by($request->ip()),
        ]);

        // Ask for a recovery code and use it to set a new password.
        RateLimiter::for('password-reset', fn (Request $request) => [
            $this->limit($limits['password_reset'])->by(strtolower((string) $request->input('email')) . '|' . $request->ip()),
            $this->limit($limits['password_reset'] * 4)->by($request->ip()),
        ]);

        RateLimiter::for('register', fn (Request $request) => $this->limit($limits['register'])->by($request->ip()));

        // Public forms (contact form, convocatoria sign-up).
        RateLimiter::for('contact', fn (Request $request) => $this->limit($limits['contact'])->by($request->ip()));

        RateLimiter::for('captcha', fn (Request $request) => $this->limit($limits['captcha'])->by($request->ip()));
    }

    private function limit(int $perMinute): Limit
    {
        return Limit::perMinute($perMinute)->response(function (Request $request, array $headers) {
            return response()->json([
                'message' => 'Demasiados intentos. Espera un minuto e inténtalo de nuevo.',
            ], 429, $headers);
        });
    }
}
