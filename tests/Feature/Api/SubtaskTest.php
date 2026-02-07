<?php

namespace Tests\Feature\Api;

use App\Models\Board;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SubtaskTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Board $board;
    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
        $this->user = User::factory()->create();
        $this->user->assignRole('member');
        $this->board = Board::factory()->for($this->user, 'owner')->create();
        $this->task = Task::factory()->for($this->board)->for($this->user, 'author')->create();
    }

    public function test_user_can_list_subtasks(): void
    {
        Subtask::factory()->count(3)->for($this->task)->for($this->user, 'author')->create();

        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/subtasks?task_id={$this->task->id}");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_user_can_create_subtask(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/subtasks', [
            'title' => 'New Subtask',
            'task_id' => $this->task->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'New Subtask');
    }

    public function test_user_can_toggle_subtask(): void
    {
        $subtask = Subtask::factory()
            ->for($this->task)
            ->for($this->user, 'author')
            ->create(['is_completed' => false]);

        Sanctum::actingAs($this->user);

        $response = $this->postJson("/api/subtasks/{$subtask->id}/toggle");

        $response->assertStatus(200)
            ->assertJsonPath('data.is_completed', true);

        $response = $this->postJson("/api/subtasks/{$subtask->id}/toggle");

        $response->assertJsonPath('data.is_completed', false);
    }

    public function test_user_can_reorder_subtasks(): void
    {
        $subtasks = Subtask::factory()
            ->count(3)
            ->for($this->task)
            ->for($this->user, 'author')
            ->create();

        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/subtasks/reorder', [
            'subtasks' => [
                ['id' => $subtasks[0]->id, 'position' => 2],
                ['id' => $subtasks[1]->id, 'position' => 0],
                ['id' => $subtasks[2]->id, 'position' => 1],
            ],
        ]);

        $response->assertStatus(200);

        $this->assertEquals(2, $subtasks[0]->fresh()->position);
        $this->assertEquals(0, $subtasks[1]->fresh()->position);
        $this->assertEquals(1, $subtasks[2]->fresh()->position);
    }

    public function test_user_can_update_subtask(): void
    {
        $subtask = Subtask::factory()
            ->for($this->task)
            ->for($this->user, 'author')
            ->create();

        Sanctum::actingAs($this->user);

        $response = $this->putJson("/api/subtasks/{$subtask->id}", [
            'title' => 'Updated Subtask',
            'task_id' => $this->task->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'Updated Subtask');
    }

    public function test_user_can_delete_subtask(): void
    {
        $subtask = Subtask::factory()
            ->for($this->task)
            ->for($this->user, 'author')
            ->create();

        Sanctum::actingAs($this->user);

        $response = $this->deleteJson("/api/subtasks/{$subtask->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('subtasks', ['id' => $subtask->id]);
    }
}
