<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubtaskFactory extends Factory
{
    public function definition(): array
    {
        $isCompleted = fake()->boolean(30);

        return [
            'title' => fake()->sentence(3),
            'task_id' => Task::factory(),
            'user_id' => User::factory(),
            'is_completed' => $isCompleted,
            'position' => fake()->numberBetween(0, 50),
            'completed_at' => $isCompleted ? fake()->dateTimeThisMonth() : null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_completed' => true,
            'completed_at' => now(),
        ]);
    }
}
