<?php

namespace Database\Factories;

use App\Models\Board;
use Illuminate\Database\Eloquent\Factories\Factory;

class LabelFactory extends Factory
{
    protected static array $labelNames = [
        'Bug', 'Feature', 'Enhancement', 'Documentation',
        'Frontend', 'Backend', 'API', 'Database',
        'Critical', 'Nice to have', 'Blocked', 'In Review',
    ];

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(self::$labelNames),
            'color' => fake()->hexColor(),
            'board_id' => Board::factory(),
        ];
    }
}
