<?php

namespace App\Providers;

use App\Models\Setting;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->configureRateLimits();

        // the database stays in UTC; the admin reads and enters dates in Quito time
        FilamentTimezone::set(Setting::TIMEZONE);
    }

    /**
     * The public endpoints are open to anyone (a TikTok spike is the goal), so each gets a ceiling per visitor.
     * Keyed by session and IP together, so a whole school or office on one IP isn't blocked as one person.
     */
    private function configureRateLimits(): void
    {
        $visitor = fn (Request $request): string => $request->ip().'|'.$request->session()->getId();

        RateLimiter::for('search', fn (Request $request) => Limit::perMinute(90)->by($visitor($request)));
        RateLimiter::for('events', fn (Request $request) => Limit::perMinute(60)->by($visitor($request)));
        RateLimiter::for('signup', fn (Request $request) => [
            Limit::perMinute(6)->by($visitor($request)),
            Limit::perHour(60)->by($request->ip()),
        ]);
        RateLimiter::for('audio', fn (Request $request) => [
            Limit::perMinute(3)->by($visitor($request)),
            Limit::perHour(10)->by($visitor($request)),
            Limit::perHour(60)->by($request->ip()),
        ]);
    }
}
