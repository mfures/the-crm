<?php

namespace Modules\Tickets\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Tickets\Models\Event;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->sentence(3),
            'starts_at' => now()->addMonth(),
            'price_cents' => 2500,
            'capacity' => 100,
            'sold' => 0,
        ];
    }
}
