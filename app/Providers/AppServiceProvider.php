<?php

namespace App\Providers;

use App\Support\ReportPhotoStorage;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ReportPhotoStorage::class);
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $email = mb_strtolower($request->string('email')->trim()->limit(254)->toString());

            return Limit::perMinute(6)->by($email.'|'.$request->ip());
        });
    }
}
