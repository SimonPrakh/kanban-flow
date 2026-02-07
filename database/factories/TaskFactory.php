<?php

namespace Database\Factories;

use App\Models\Board;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    public function definition(): array
    {
        $statuses = [Task::STATUS_TODO, Task::STATUS_IN_PROGRESS, Task::STATUS_REVIEW, Task::STATUS_DONE];
        $priorities = [Task::PRIORITY_LOW, Task::PRIORITY_MEDIUM, Task::PRIORITY_HIGH, Task::PRIORITY_URGENT];
        $isCompleted = fake()->boolean(20);

        return [
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraphs(2, true),
            'board_id' => Board::factory(),
            'user_id' => User::factory(),
            'assignee_id' => fake()->optional(0.7)->passthrough(User::factory()),
            'status' => fake()->randomElement($statuses),
            'priority' => fake()->randomElement($priorities),
            'due_date' => fake()->optional(0.6)->dateTimeBetween('now', '+30 days'),
            'position' => fake()->numberBetween(0, 100),
            'estimated_hours' => fake()->optional()->numberBetween(1, 40),
            'is_completed' => $isCompleted,
            'completed_at' => $isCompleted ? fake()->dateTimeThisMonth() : null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_completed' => true,
            'completed_at' => now(),
            'status' => Task::STATUS_DONE,
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn(array $attributes) => [
            'due_date' => fake()->dateTimeBetween('-2 weeks', '-1 day'),
            'is_completed' => false,
        ]);
    }

    public function urgent(): static
    {
        return $this->state(fn(array $attributes) => [
            'priority' => Task::PRIORITY_URGENT,
        ]);
    }
}
