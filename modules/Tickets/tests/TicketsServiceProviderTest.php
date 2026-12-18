<?php

use Illuminate\Support\Facades\Process;
use Modules\Tickets\TicketsServiceProvider;

test('the provider is loaded whether the module is enabled or not', function (string $flag) {
    // A separate process boots the app with the real environment variable. Changing the config
    // here would be too late, because the providers of this app are already registered.
    $script = sprintf(
        'echo json_encode([config("modules.tickets.enabled"), app()->providerIsLoaded(%s::class)]);',
        TicketsServiceProvider::class,
    );

    $output = Process::path(base_path())
        ->env(['MODULE_TICKETS_ENABLED' => $flag])
        ->run([PHP_BINARY, 'artisan', 'tinker', '--execute', $script])
        ->throw()
        ->output();

    expect(trim($output))->toBe("[{$flag},true]");
})->with(['true', 'false']);
