<?php

namespace Tests\Feature\Api;

use App\Models\Board;
use App\Models\Label;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Board $board;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
        $this->user = User::factory()->create();
        $this->user->assignRole('member');
        $this->board = Board::factory()->for($this->user, 'owner')->create();
    }

    public function test_user_can_list_tasks(): void
    {
        Task::factory()->count(5)->for($this->board)->for($this->user, 'author')->create();

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/tasks');

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data');
    }

    public function test_user_can_create_task(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/tasks', [
            'title' => 'New Task',
            'description' => 'Task description',
            'board_id' => $this->board->id,
            'priority' => 'high',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'New Task');

        $this->assertDatabaseHas('tasks', ['title' => 'New Task']);
    }

    public function test_user_can_view_task(): void
    {
        $task = Task::factory()->for($this->board)->for($this->user, 'author')->create();

        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/tasks/{$task->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $task->id);
    }

    public function test_user_can_update_task(): void
    {
        $task = Task::factory()->for($this->board)->for($this->user, 'author')->create();

        Sanctum::actingAs($this->user);

        $response = $this->putJson("/api/tasks/{$task->id}", [
            'title' => 'Updated Task',
            'board_id' => $this->board->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'Updated Task');
    }

    public function test_user_can_delete_task(): void
    {
        $task = Task::factory()->for($this->board)->for($this->user, 'author')->create();

        Sanctum::actingAs($this->user);

        $response = $this->deleteJson("/api/tasks/{$task->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_user_can_complete_task(): void
    {
        $task = Task::factory()->for($this->board)->for($this->user, 'author')->create();

        Sanctum::actingAs($this->user);

        $response = $this->postJson("/api/tasks/{$task->id}/complete");

        $response->assertStatus(200)
            ->assertJsonPath('data.is_completed', true);
    }

    public function test_user_can_reopen_task(): void
    {
        $task = Task::factory()->for($this->board)->for($this->user, 'author')
            ->create(['is_completed' => true, 'status' => 'done']);

        Sanctum::actingAs($this->user);

        $response = $this->postJson("/api/tasks/{$task->id}/reopen");

        $response->assertStatus(200)
            ->assertJsonPath('data.is_completed', false);
    }

    public function test_tasks_can_be_filtered_by_status(): void
    {
        Task::factory()->for($this->board)->for($this->user, 'author')
            ->create(['status' => 'todo']);
        Task::factory()->for($this->board)->for($this->user, 'author')
            ->create(['status' => 'in_progress']);

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/tasks?status=todo');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_tasks_can_be_filtered_by_priority(): void
    {
        Task::factory()->for($this->board)->for($this->user, 'author')
            ->create(['priority' => 'high']);
        Task::factory()->for($this->board)->for($this->user, 'author')
            ->create(['priority' => 'low']);

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/tasks?priority=high');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_tasks_can_be_filtered_by_my_tasks(): void
    {
        Task::factory()->for($this->board)->for($this->user, 'author')
            ->create(['assignee_id' => $this->user->id]);
        Task::factory()->for($this->board)->for($this->user, 'author')
            ->create(['assignee_id' => null]);

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/tasks?my_tasks=true');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_task_can_have_labels(): void
    {
        $label = Label::factory()->for($this->board)->create();

        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/tasks', [
            'title' => 'Task with labels',
            'board_id' => $this->board->id,
            'labels' => [$label->id],
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('label_task', [
            'label_id' => $label->id,
        ]);
    }

    public function test_user_cannot_access_task_from_other_board(): void
    {
        $otherBoard = Board::factory()->create();
        $task = Task::factory()->for($otherBoard)->create();

        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/tasks/{$task->id}");

        $response->assertStatus(403);
    }
}
