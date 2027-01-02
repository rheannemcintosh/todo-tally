<?php

namespace Database\Factories;

use App\Models\DailyList;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'daily_list_id' => DailyList::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->text(200),
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (): array => ['completed_at' => now()]);
    }
}
