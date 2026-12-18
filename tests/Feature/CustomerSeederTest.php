<?php

use App\Models\Customer;
use Database\Seeders\CustomerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('seeding twice does not create duplicate customers', function () {
    $this->seed(CustomerSeeder::class);
    $this->seed(CustomerSeeder::class);

    expect(Customer::count())->toBe(20);
});
