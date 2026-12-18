<?php

namespace Tests\Fixtures\FakeModule;

use App\Profile\ProfileSection;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\ServiceProvider;

class FakeModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(FakeProfileSection::class, ProfileSection::class);
        $this->app->tag(FakeModuleSeeder::class, DatabaseSeeder::MODULE_SEEDERS);
    }
}
