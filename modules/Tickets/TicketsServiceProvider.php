<?php

namespace Modules\Tickets;

use Illuminate\Support\ServiceProvider;

/**
 * Always loaded, even when the module is disabled.
 *
 * Migrations and the fiscalization of paid orders must work regardless of the flag.
 * Only routes and the profile section will depend on config('modules.tickets.enabled').
 */
class TicketsServiceProvider extends ServiceProvider
{
    //
}
