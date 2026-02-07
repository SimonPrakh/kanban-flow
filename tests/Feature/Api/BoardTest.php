<?php

namespace Tests\Feature\Api;

use App\Models\Board;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
        $this->user = User::factory()->create();
        $this->user->assignRole('member');
    }

    public function test_user_can_list_own_boards(): void
    {
        Board::factory()->count(3)->for($this->user, 'owner')->create();
        Board::factory()->count(2)->create();

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/boards');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_user_can_create_board(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/boards', [
            'name' => 'Test Board',
            'description' => 'Test description',
            'color' => '#3B82F6',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Test Board');

        $this->assertDatabaseHas('boards', ['name' => 'Test Board']);
    }

    public function test_user_can_view_own_board(): void
    {
        $board = Board::factory()->for($this->user, 'owner')->create();

        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/boards/{$board->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $board->id);
    }

    public function test_user_cannot_view_other_users_board(): void
    {
        $board = Board::factory()->create();

        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/boards/{$board->id}");

        $response->assertStatus(403);
    }

    public function test_user_can_update_own_board(): void
    {
        $board = Board::factory()->for($this->user, 'owner')->create();

        Sanctum::actingAs($this->user);

        $response = $this->putJson("/api/boards/{$board->id}", [
            'name' => 'Updated Board',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Updated Board');
    }

    public function test_user_can_delete_own_board(): void
    {
        $board = Board::factory()->for($this->user, 'owner')->create();

        Sanctum::actingAs($this->user);

        $response = $this->deleteJson("/api/boards/{$board->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('boards', ['id' => $board->id]);
    }

    public function test_member_can_view_shared_board(): void
    {
        $owner = User::factory()->create();
        $board = Board::factory()->for($owner, 'owner')->create();
        $board->members()->attach($this->user->id, ['role' => 'member']);

        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/boards/{$board->id}");

        $response->assertStatus(200);
    }

    public function test_owner_can_add_member(): void
    {
        $board = Board::factory()->for($this->user, 'owner')->create();
        $newMember = User::factory()->create();

        Sanctum::actingAs($this->user);

        $response = $this->postJson("/api/boards/{$board->id}/members", [
            'user_id' => $newMember->id,
            'role' => 'member',
        ]);

        $response->assertStatus(200);
        $this->assertTrue($board->members()->where('user_id', $newMember->id)->exists());
    }

    public function test_owner_can_remove_member(): void
    {
        $board = Board::factory()->for($this->user, 'owner')->create();
        $member = User::factory()->create();
        $board->members()->attach($member->id, ['role' => 'member']);

        Sanctum::actingAs($this->user);

        $response = $this->deleteJson("/api/boards/{$board->id}/members/{$member->id}");

        $response->assertStatus(200);
        $this->assertFalse($board->members()->where('user_id', $member->id)->exists());
    }

    public function test_boards_can_be_filtered_by_archived(): void
    {
        Board::factory()->for($this->user, 'owner')->create(['is_archived' => false]);
        Board::factory()->for($this->user, 'owner')->create(['is_archived' => true]);

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/boards?archived=false');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_boards_can_be_searched(): void
    {
        Board::factory()->for($this->user, 'owner')->create(['name' => 'Project Alpha']);
        Board::factory()->for($this->user, 'owner')->create(['name' => 'Project Beta']);

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/boards?search=Alpha');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Project Alpha');
    }
}
