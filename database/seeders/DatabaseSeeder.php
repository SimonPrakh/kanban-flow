<?php

namespace Database\Seeders;

use App\Models\Board;
use App\Models\Comment;
use App\Models\Label;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seed roles and permissions first
        $this->call(RoleSeeder::class);

        // Create admin user
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);
        $admin->assignRole('admin');

        // Create manager
        $manager = User::factory()->create([
            'name' => 'Manager User',
            'email' => 'manager@example.com',
        ]);
        $manager->assignRole('manager');

        // Create regular users
        $users = User::factory(5)->create();
        $users->each(fn($user) => $user->assignRole('member'));

        // Create boards with tasks
        Board::factory(3)
            ->for($manager, 'owner')
            ->has(
                Task::factory(5)
                    ->has(Subtask::factory(3))
                    ->has(Comment::factory(2))
            )
            ->has(Label::factory(4))
            ->create()
            ->each(function ($board) use ($users) {
                // Attach random members to boards
                $board->members()->attach(
                    $users->random(3)->pluck('id')->toArray(),
                    ['role' => 'member']
                );
            });
    }
}
