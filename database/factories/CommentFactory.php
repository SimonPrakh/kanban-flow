<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CommentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'body' => fake()->paragraph(),
            'task_id' => Task::factory(),
            'user_id' => User::factory(),
            'parent_id' => null,
            'is_edited' => fake()->boolean(10),
        ];
    }

    public function reply(): static
    {
        return $this->state(fn(array $attributes) => [
            'parent_id' => self::factory(),
        ]);
    }
}
