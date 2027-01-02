<?php

namespace Database\Factories;

use App\Models\DailyList;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyList>
 */
class DailyListFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'date' => fake()->unique()->dateTimeBetween('-5 years', '-1 day')->format('Y-m-d'),
        ];
    }
}
