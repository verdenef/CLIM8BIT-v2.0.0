<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_receives_the_signed_in_user_without_the_password(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();

        $this->get('/')->assertOk()->assertViewHas('page.props.user', null);
        $page = $this->actingAs($user)->get('/')->assertOk()->viewData('page');

        $this->assertStringNotContainsString($user->password, json_encode($page));
        $this->assertStringContainsString($user->email, json_encode($page));
    }

    public function test_register_signs_the_user_in(): void
    {
        $this->register('ana@example.com')->assertCreated()
            ->assertJsonPath('user.email', 'ana@example.com')
            ->assertJsonPath('user.temperature_unit', 'C')
            ->assertJsonMissingPath('user.password');

        $this->assertAuthenticated();
        $this->assertTrue(Hash::check('password123', User::first()->password));
    }

    public function test_register_rejects_a_taken_email_and_a_short_password(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->register('ana@example.com')->assertJsonValidationErrors('email');
        $this->register('ben@example.com', 'short')->assertJsonValidationErrors('password');
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create();

        $this->postJson('/login', ['email' => $user->email, 'password' => 'wrong'])->assertJsonValidationErrors('email');
        $this->assertGuest();

        $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])->assertOk();
        $this->assertAuthenticatedAs($user);

        $this->postJson('/logout')->assertOk();
        $this->assertGuest();
    }

    public function test_repeated_login_attempts_are_blocked(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $ignored) {
            $this->postJson('/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable();
        }

        $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
    }

    public function test_profile_changes(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user);

        $this->putJson('/user/email', ['email' => 'new@example.com', 'password' => 'wrong'])->assertJsonValidationErrors('password');
        $this->putJson('/user/email', ['email' => $other->email, 'password' => 'password'])->assertJsonValidationErrors('email');
        $this->putJson('/user/email', ['email' => 'new@example.com', 'password' => 'password'])->assertOk()->assertJsonPath('user.email', 'new@example.com');
        $this->putJson('/user/username', ['username' => 'pixel'])->assertOk()->assertJsonPath('user.name', 'pixel');
        $this->putJson('/user/preferences', ['temperature_unit' => 'F'])->assertOk()->assertJsonPath('user.temperature_unit', 'F');
        $this->putJson('/user/preferences', ['temperature_unit' => 'K'])->assertJsonValidationErrors('temperature_unit');
        $this->putJson('/user/password', ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertOk();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_deleting_the_account_requires_the_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->deleteJson('/user', ['password' => 'wrong'])->assertJsonValidationErrors('password');
        $this->assertModelExists($user);

        $this->deleteJson('/user', ['password' => 'password'])->assertOk();
        $this->assertModelMissing($user);
    }

    public function test_guests_cannot_use_account_routes(): void
    {
        $this->putJson('/user/username', ['username' => 'pixel'])->assertUnauthorized();
        $this->getJson('/api/favorites')->assertUnauthorized();
        $this->getJson('/api/recent-searches')->assertUnauthorized();
    }

    private function register(string $email, string $password = 'password123')
    {
        return $this->postJson('/register', [
            'name' => 'Ana',
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }
}
