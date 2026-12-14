<?php

namespace App\Providers;

use App\Services\CollectionRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach (['register' => 10, 'password-email' => 5, 'password-form' => 30, 'password-update' => 10,
            'verification-send' => 1, 'verification-link' => 6, 'upload' => 30] as $name => $attempts) {
            \Illuminate\Support\Facades\RateLimiter::for($name, fn (\Illuminate\Http\Request $request) =>
                \Illuminate\Cache\RateLimiting\Limit::perMinute($attempts)->by($name.'|'.($request->user()?->id ?? $request->ip())));
        }
        // Email links always use the configured site origin rather than an incoming Host header.
        \Illuminate\Support\Facades\URL::forceRootUrl(config('app.url'));
        if (str_starts_with(config('app.url'), 'https://')) \Illuminate\Support\Facades\URL::forceScheme('https');
    }
    public function register(): void
    {
        $this->app->singleton(CollectionRepository::class);
    }
}
