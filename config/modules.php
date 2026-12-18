<?php

use Modules\Tickets\TicketsServiceProvider;

/*
 * The only place in the core that names modules.
 *
 * Every provider listed here is always registered. "enabled" is for the module itself:
 * its provider reads the flag and decides what to switch off.
 */
return [

    'tickets' => [
        'provider' => TicketsServiceProvider::class,
        'enabled' => env('MODULE_TICKETS_ENABLED', true),
    ],

];
