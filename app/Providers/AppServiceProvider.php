<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Nothing here on purpose.
        //
        // We deliberately do NOT run migrations or database queries during boot.
        //
        // Why? During deployment (Composer scripts, vendor:publish), Laravel
        // boots the application before the database exists. Any DB query here
        // would crash the build with "database file does not exist".
        //
        // Migrations are run separately: `php artisan migrate --force`
        // This command is called manually after deployment, or in the
        // Wasmer build settings as a post-deploy command.
    }
}
