<?php

use App\Models\Customer;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Tickets\Models\Event;
use Modules\Tickets\PurchaseTickets;

/**
 * Switches the flag off between loading the config and registering the providers,
 * because the provider reads it only once, while the app boots.
 */
trait BootsWithTicketsDisabled
{
    public function createApplication()
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';

        $app->afterBootstrapping(
            LoadConfiguration::class,
            fn ($app) => $app['config']->set('modules.tickets.enabled', false),
        );
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}

uses(BootsWithTicketsDisabled::class, RefreshDatabase::class);

beforeEach(function () {
    Sanctum::actingAs(User::factory()->create());
});

test('its routes return 404', function () {
    $event = Event::factory()->create();
    $order = app(PurchaseTickets::class)->handle(Customer::factory()->create()->id, $event->id, 1);

    $this->getJson('/api/tickets/events')->assertNotFound();
    $this->getJson("/api/tickets/events/{$event->id}")->assertNotFound();
    $this->postJson('/api/tickets/orders')->assertNotFound();
    $this->getJson("/api/tickets/orders/{$order->id}")->assertNotFound();
});

test('its section is gone from the profile, but the data is kept', function () {
    $customer = Customer::factory()->create();
    app(PurchaseTickets::class)->handle($customer->id, Event::factory()->create()->id, 1);

    $this->getJson("/api/customers/{$customer->id}")->assertOk()->assertJsonMissingPath('data.modules.tickets');

    $this->assertDatabaseHas('ticket_orders', ['customer_id' => $customer->id]);
});

test('its migrations and seeder still run', function () {
    expect(app('migrator')->paths())->toContain(base_path('modules/Tickets/Database/Migrations'));

    $this->seed(DatabaseSeeder::class);

    expect(Event::count())->toBeGreaterThan(0);
});
