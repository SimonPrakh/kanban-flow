<?php

namespace Tests\Feature\Api;

use App\Models\Board;
use App\Models\Label;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LabelTest extends TestCase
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

    public function test_user_can_list_labels(): void
    {
        Label::factory()->count(5)->for($this->board)->create();

        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/labels?board_id={$this->board->id}");

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data');
    }

    public function test_user_can_create_label(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/labels', [
            'name' => 'Bug',
            'color' => '#EF4444',
            'board_id' => $this->board->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Bug')
            ->assertJsonPath('data.color', '#EF4444');
    }

    public function test_user_can_view_label(): void
    {
        $label = Label::factory()->for($this->board)->create();

        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/labels/{$label->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $label->id);
    }

    public function test_user_can_update_label(): void
    {
        $label = Label::factory()->for($this->board)->create();

        Sanctum::actingAs($this->user);

        $response = $this->putJson("/api/labels/{$label->id}", [
            'name' => 'Updated Label',
            'color' => '#10B981',
            'board_id' => $this->board->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Updated Label');
    }

    public function test_user_can_delete_label(): void
    {
        $label = Label::factory()->for($this->board)->create();

        Sanctum::actingAs($this->user);

        $response = $this->deleteJson("/api/labels/{$label->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('labels', ['id' => $label->id]);
    }

    public function test_labels_can_be_searched(): void
    {
        Label::factory()->for($this->board)->create(['name' => 'Bug']);
        Label::factory()->for($this->board)->create(['name' => 'Feature']);

        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/labels?board_id={$this->board->id}&search=Bug");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Bug');
    }

    public function test_user_cannot_access_labels_from_other_board(): void
    {
        $otherBoard = Board::factory()->create();
        $label = Label::factory()->for($otherBoard)->create();

        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/labels/{$label->id}");

        $response->assertStatus(403);
    }

    public function test_label_validation(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/labels', [
            'name' => '',
            'color' => 'invalid',
            'board_id' => 999,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'color', 'board_id']);
    }
}
