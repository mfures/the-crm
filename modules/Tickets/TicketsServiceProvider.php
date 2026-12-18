<?php

namespace Modules\Tickets;

use App\Profile\ProfileSection;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Tickets\Database\Seeders\TicketsSeeder;

/**
 * Always loaded, even when the module is disabled.
 *
 * Migrations, seeders and the fiscalization of paid orders must work regardless of the flag.
 * Only routes and the profile section depend on config('modules.tickets.enabled').
 */
class TicketsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(TicketsSeeder::class, DatabaseSeeder::MODULE_SEEDERS);

        if (config('modules.tickets.enabled')) {
            $this->app->tag(TicketsProfileSection::class, ProfileSection::class);
        }
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        if (config('modules.tickets.enabled')) {
            Route::prefix('api/tickets')
                ->middleware(['api', 'auth:sanctum'])
                ->group(__DIR__.'/routes/api.php');
        }
    }
}
