<?php

namespace Tests\Fixtures\FakeModule;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class FakeModuleSeeder extends Seeder
{
    public function run(): void
    {
        Customer::create(['name' => 'Fake Module', 'email' => 'fake-module@example.com']);
    }
}
