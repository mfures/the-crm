<?php

use App\Models\Customer;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Modules\Tickets\Models\Event;
use Modules\Tickets\Models\FiscalizationStatus;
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

test('a paid order is still reported, also when its job was lost or has failed', function () {
    Http::fakeSequence()->pushStatus(500)->push(['confirmation_number' => 'FISC-1']);
    $order = app(PurchaseTickets::class)->handle(Customer::factory()->create()->id, Event::factory()->create()->id, 1);
    $work = fn () => $this->artisan('queue:work', ['--once' => true, '--sleep' => 0])->run();

    DB::table('jobs')->delete();
    $this->travel(2)->minutes();
    $this->artisan('tickets:recover-fiscalizations')->assertSuccessful()->run();
    $work();
    expect($order->fiscalization->refresh())->attempts->toBe(1);

    DB::table('jobs')->delete();
    $order->fiscalization->update(['status' => FiscalizationStatus::Failed]);
    $this->artisan('tickets:retry-fiscalizations')->assertSuccessful()->run();
    $work();

    expect($order->fiscalization->refresh())->status->toBe(FiscalizationStatus::Confirmed);
});

test('recovery is still scheduled every minute', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains($event->command, 'tickets:recover-fiscalizations'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('* * * * *');
});
