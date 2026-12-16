<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\Support\FakeFirestore;
use Tests\TestCase;

class CloudSyncTest extends TestCase
{
    use RefreshDatabase;

    private FakeFirestore $firestore;

    protected function setUp(): void
    {
        parent::setUp();
        $this->firestore = $this->useFakeFirestore();
    }

    public function test_accounts_created_on_different_instances_do_not_overwrite_each_other(): void
    {
        $this->register('ana@example.com');
        $this->startFreshInstance();
        $this->register('ben@example.com');

        $emails = array_column($this->firestore->data['users'], 'email');
        $this->assertEqualsCanonicalizing(['ana@example.com', 'ben@example.com'], $emails);
    }

    public function test_a_session_keeps_its_own_user_on_a_fresh_instance(): void
    {
        $id = $this->register('ana@example.com')->json('user.id');
        $this->wipeDatabase();
        Auth::forgetGuards();

        $this->putJson('/user/username', ['username' => 'pixel'])->assertOk()
            ->assertJsonPath('user.id', $id)
            ->assertJsonPath('user.email', 'ana@example.com');
    }

    public function test_login_uses_the_current_password_not_a_stale_local_copy(): void
    {
        $id = $this->register('ana@example.com')->json('user.id');
        Auth::forgetGuards();
        $this->flushSession();
        $this->firestore->data['users'][$id]['password'] = bcrypt('changed-elsewhere');

        $this->postJson('/login', ['email' => 'ana@example.com', 'password' => 'password123'])->assertUnprocessable();
        $this->postJson('/login', ['email' => 'ana@example.com', 'password' => 'changed-elsewhere'])->assertOk();
    }

    public function test_an_email_taken_on_another_instance_is_rejected(): void
    {
        $this->register('ana@example.com');
        $this->startFreshInstance();

        $this->register('ana@example.com')->assertJsonValidationErrors('email');
    }

    public function test_favorites_keep_their_ids_across_instances(): void
    {
        $this->register('ana@example.com');
        $id = $this->postJson('/api/favorites', ['city' => 'Butuan', 'country' => 'PH'])->json('favorites.0.id');
        $this->wipeDatabase();
        Auth::forgetGuards();

        $this->getJson('/api/favorites')->assertJsonPath('favorites.0.id', $id);
        $this->deleteJson("/api/favorites/{$id}")->assertOk();
        $this->assertSame([], $this->firestore->data['favorites']);
    }

    public function test_recent_searches_are_pruned_and_cleared_in_firestore(): void
    {
        $userId = $this->register('ana@example.com')->json('user.id');
        // Written by earlier versions: the document name differs from its id field.
        $this->firestore->data['recent_searches']['legacyName'] = [
            'id' => '1', 'user_id' => $userId, 'city' => 'Cebu', 'country' => 'PH', 'searched_at' => '2026-01-01T00:00:00+00:00',
        ];

        $this->postJson('/api/recent-searches', ['city' => 'Cebu', 'country' => 'PH'])->assertOk();
        $this->assertArrayNotHasKey('legacyName', $this->firestore->data['recent_searches']);
        $this->assertCount(1, $this->firestore->data['recent_searches']);

        $this->firestore->data['recent_searches']['legacyName'] = ['id' => '1', 'user_id' => $userId, 'city' => 'Davao', 'country' => 'PH'];
        $this->deleteJson('/api/recent-searches')->assertOk();
        $this->assertSame([], $this->firestore->data['recent_searches']);
    }

    public function test_deleting_an_account_removes_all_of_its_cloud_data(): void
    {
        $this->register('ana@example.com');
        $this->postJson('/api/favorites', ['city' => 'Butuan', 'country' => 'PH']);
        $this->postJson('/api/recent-searches', ['city' => 'Butuan', 'country' => 'PH']);

        $this->deleteJson('/user', ['password' => 'password123'])->assertOk();

        $this->assertSame(['users' => [], 'favorites' => [], 'recent_searches' => []], $this->firestore->data);
    }

    public function test_an_outage_never_reports_unsaved_changes_as_saved(): void
    {
        $this->register('ana@example.com');
        $this->postJson('/api/favorites', ['city' => 'Butuan', 'country' => 'PH'])->assertCreated();
        $this->firestore->online = false;

        $this->getJson('/api/favorites')->assertOk()->assertJsonCount(1, 'favorites');
        $this->postJson('/api/favorites', ['city' => 'Cebu', 'country' => 'PH'])->assertServiceUnavailable();
        $this->getJson('/api/favorites')->assertJsonCount(1, 'favorites');

        $this->startFreshInstance();
        $this->register('ben@example.com')->assertServiceUnavailable();
        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    private function register(string $email)
    {
        return $this->postJson('/register', [
            'name' => 'Ana', 'email' => $email, 'password' => 'password123', 'password_confirmation' => 'password123',
        ]);
    }

    /** A different visitor on a Vercel instance that has no local data yet. */
    private function startFreshInstance(): void
    {
        $this->wipeDatabase();
        Auth::forgetGuards();
        $this->flushSession();
    }

    private function wipeDatabase(): void
    {
        foreach (['favorites', 'recent_searches', 'users'] as $table) {
            DB::table($table)->delete();
        }
        DB::table('sqlite_sequence')->delete(); // A new database file starts counting from 1 again.
    }
}
