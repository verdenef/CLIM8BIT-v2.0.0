<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavedCitiesTest extends TestCase
{
    use RefreshDatabase;

    public function test_favorites_can_be_added_renamed_and_removed(): void
    {
        $this->actingAs(User::factory()->create());

        $id = $this->postJson('/api/favorites', ['city' => 'Butuan', 'country' => 'PH'])
            ->assertCreated()->assertJsonCount(1, 'favorites')->json('favorites.0.id');

        $this->putJson("/api/favorites/{$id}", ['nickname' => 'Home'])->assertOk()->assertJsonPath('favorites.0.nickname', 'Home');
        $this->getJson('/api/favorites')->assertOk()->assertJsonPath('favorites.0.id', $id);
        $this->deleteJson("/api/favorites/{$id}")->assertOk()->assertJsonCount(0, 'favorites');
    }

    public function test_favorites_are_limited_to_three_and_not_duplicated(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['Butuan', 'Cebu', 'Davao'] as $city) {
            $this->postJson('/api/favorites', ['city' => $city, 'country' => 'PH'])->assertCreated();
        }

        $this->postJson('/api/favorites', ['city' => 'Cebu', 'country' => 'PH'])->assertOk()->assertJsonCount(3, 'favorites');
        $this->postJson('/api/favorites', ['city' => 'Manila', 'country' => 'PH'])->assertUnprocessable();
    }

    public function test_users_cannot_change_each_others_favorites(): void
    {
        $owner = User::factory()->create();
        $favorite = $owner->favorites()->create(['city' => 'Butuan', 'country' => 'PH']);
        $this->actingAs(User::factory()->create());

        $this->putJson("/api/favorites/{$favorite->id}", ['nickname' => 'Mine'])->assertNotFound();
        $this->deleteJson("/api/favorites/{$favorite->id}")->assertNotFound();
        $this->assertModelExists($favorite);
    }

    public function test_recent_searches_keep_the_latest_ten_without_duplicates(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([...range(1, 12), 5] as $number) {
            $this->travel(1)->minutes();
            $this->postJson('/api/recent-searches', ['city' => "City {$number}", 'country' => 'PH'])->assertOk();
        }

        $this->getJson('/api/recent-searches')->assertJsonCount(10, 'recent_searches')
            ->assertJsonPath('recent_searches.0.city', 'City 5')
            ->assertJsonPath('recent_searches.1.city', 'City 12');

        $this->deleteJson('/api/recent-searches')->assertOk();
        $this->getJson('/api/recent-searches')->assertJsonCount(0, 'recent_searches');
    }
}
