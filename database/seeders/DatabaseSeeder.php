<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * The container tag that modules use to register their seeders.
     */
    public const MODULE_SEEDERS = 'module-seeders';

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => 'password'],
        );

        $this->call(CustomerSeeder::class);

        foreach (app()->tagged(self::MODULE_SEEDERS) as $seeder) {
            $this->call($seeder::class);
        }
    }
}
