<?php

use App\Models\Customer;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Fixtures\FakeModule\FakeModuleServiceProvider;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Add the module the way a real one is added, with a config entry, and let the core read the list again.
    config(['modules.fake' => ['provider' => FakeModuleServiceProvider::class, 'enabled' => true]]);
    (new AppServiceProvider($this->app))->register();
});

test('a module in the config adds its section to the customer profile', function () {
    Sanctum::actingAs(User::factory()->create());
    $customer = Customer::factory()->create();

    $this->getJson("/api/customers/{$customer->id}")
        ->assertOk()
        ->assertJsonPath('data.name', $customer->name)
        ->assertJsonPath('data.modules.fake', ['customer_id' => $customer->id]);
});

test('a module in the config has its seeder run by DatabaseSeeder', function () {
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseHas('customers', ['email' => 'fake-module@example.com']);
});
