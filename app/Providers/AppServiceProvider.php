<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Disabled modules are registered too. Each one decides what its own flag switches off.
        foreach (config('modules') as $module) {
            $this->app->register($module['provider']);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            // This runs before validation, so the email can be anything, even an array.
            $email = is_string($request->input('email')) ? $request->input('email') : '';

            // MySQL ignores case and accents when it compares emails, so the key must too.
            // Otherwise "JOHN@..." or "jöhn@..." would get a fresh set of attempts for the same user.
            $email = Str::lower(Str::transliterate($email));

            return [
                Limit::perMinute(5)->by('login-email:'.$email.'|'.$request->ip()),
                Limit::perMinute(20)->by('login-ip:'.$request->ip()),
            ];
        });
    }
}
