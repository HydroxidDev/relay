<?php

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // On Wasmer (production), run setup once on first boot.
        // Uses a cache key so it only runs once, not on every request.
        if (app()->environment('production')) {
            $this->runOnce();
        }
    }

    private function runOnce(): void
    {
        // If we already ran setup this deploy, skip it
        if (Cache::get('setup_done')) {
            return;
        }

        try {
            DB::connection()->getPdo(); // Will throw if DB is not reachable

            Artisan::call('migrate', ['--force' => true]);

            if (!file_exists(public_path('storage'))) {
                Artisan::call('storage:link');
            }

            // Remember for 1 hour — redeploy clears the cache automatically
            Cache::put('setup_done', true, now()->addHour());

        } catch (\Exception $e) {
            // DB not ready — will retry on next request
        }
    }
}
