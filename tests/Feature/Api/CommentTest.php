<?php

namespace Tests\Feature\Api;

use App\Models\Board;
use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CommentTest extends TestCase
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

    public function test_user_can_list_comments(): void
    {
        Comment::factory()->count(5)->for($this->task)->for($this->user, 'author')->create();

        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/comments?task_id={$this->task->id}");

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data');
    }

    public function test_user_can_create_comment(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/comments', [
            'body' => 'This is a test comment',
            'task_id' => $this->task->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.body', 'This is a test comment');
    }

    public function test_user_can_reply_to_comment(): void
    {
        $parentComment = Comment::factory()
            ->for($this->task)
            ->for($this->user, 'author')
            ->create();

        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/comments', [
            'body' => 'This is a reply',
            'task_id' => $this->task->id,
            'parent_id' => $parentComment->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.parent_id', $parentComment->id);
    }

    public function test_user_can_edit_own_comment(): void
    {
        $comment = Comment::factory()
            ->for($this->task)
            ->for($this->user, 'author')
            ->create();

        Sanctum::actingAs($this->user);

        $response = $this->putJson("/api/comments/{$comment->id}", [
            'body' => 'Updated comment',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.body', 'Updated comment')
            ->assertJsonPath('data.is_edited', true);
    }

    public function test_user_cannot_edit_other_users_comment(): void
    {
        $otherUser = User::factory()->create();
        $this->board->members()->attach($otherUser->id, ['role' => 'member']);

        $comment = Comment::factory()
            ->for($this->task)
            ->for($otherUser, 'author')
            ->create();

        Sanctum::actingAs($this->user);

        $response = $this->putJson("/api/comments/{$comment->id}", [
            'body' => 'Updated comment',
        ]);

        $response->assertStatus(403);
    }

    public function test_user_can_delete_own_comment(): void
    {
        $comment = Comment::factory()
            ->for($this->task)
            ->for($this->user, 'author')
            ->create();

        Sanctum::actingAs($this->user);

        $response = $this->deleteJson("/api/comments/{$comment->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('comments', ['id' => $comment->id]);
    }

    public function test_board_owner_can_delete_any_comment(): void
    {
        $otherUser = User::factory()->create();
        $this->board->members()->attach($otherUser->id, ['role' => 'member']);

        $comment = Comment::factory()
            ->for($this->task)
            ->for($otherUser, 'author')
            ->create();

        Sanctum::actingAs($this->user);

        $response = $this->deleteJson("/api/comments/{$comment->id}");

        $response->assertStatus(200);
    }

    public function test_user_can_get_comment_replies(): void
    {
        $parentComment = Comment::factory()
            ->for($this->task)
            ->for($this->user, 'author')
            ->create();

        Comment::factory()
            ->count(3)
            ->for($this->task)
            ->for($this->user, 'author')
            ->create(['parent_id' => $parentComment->id]);

        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/comments/{$parentComment->id}/replies");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_root_only_filter_works(): void
    {
        $parentComment = Comment::factory()
            ->for($this->task)
            ->for($this->user, 'author')
            ->create();

        Comment::factory()
            ->for($this->task)
            ->for($this->user, 'author')
            ->create(['parent_id' => $parentComment->id]);

        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/comments?task_id={$this->task->id}&root_only=true");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }
}
