<?php

namespace App\Repositories\CloudSynced;

use App\Exceptions\CloudSyncException;
use App\Models\User;
use App\Repositories\Contracts\UserRepository;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\DB;

/**
 * Adds Firestore to another UserRepository. Firestore is the source of truth;
 * the wrapped repository is a local copy that may be empty or out of date.
 */
class CloudSyncedUserRepository implements UserRepository
{
    public function __construct(
        private readonly UserRepository $local,
        private readonly FirebaseService $firebase,
    ) {}

    /** Runs on every signed-in request, so the local copy is used when there is one. */
    public function findById(int $id): ?User
    {
        if ($user = $this->local->findById($id)) {
            return $user;
        }

        $document = $this->firebase->getDocument('users', (string) $id);

        return $document ? $this->storeLocally($document) : null;
    }

    /** Used to sign in and to check for taken emails, so Firestore is asked first. */
    public function findByEmail(string $email): ?User
    {
        $documents = $this->firebase->getCollection('users', 'email', $email);

        if ($documents === null) {
            return $this->local->findByEmail($email);
        }

        return $documents ? $this->storeLocally($documents[0]) : null;
    }

    public function create(array $attributes): User
    {
        return DB::transaction(function () use ($attributes) {
            User::where('email', $attributes['email'])->delete(); // Stale local copy of a deleted account.

            return $this->push($this->local->create($attributes));
        });
    }

    public function update(User $user, array $attributes): User
    {
        return DB::transaction(fn () => $this->push($this->local->update($user, $attributes)));
    }

    public function delete(User $user): void
    {
        $id = $user->id;

        DB::transaction(function () use ($user, $id) {
            $this->local->delete($user);

            // The account goes last, so a failed attempt can be repeated.
            $deleted = $this->firebase->deleteWhere('favorites', 'user_id', $id)
                && $this->firebase->deleteWhere('recent_searches', 'user_id', $id)
                && $this->firebase->deleteDocument('users', (string) $id);

            if (! $deleted) {
                throw new CloudSyncException("Could not delete user {$id}");
            }
        });
    }

    private function push(User $user): User
    {
        $saved = $this->firebase->setDocument('users', (string) $user->id, [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'password' => $user->password,
            'temperature_unit' => $user->temperature_unit ?? 'C',
            'created_at' => $user->created_at?->toIso8601String(),
            'updated_at' => $user->updated_at?->toIso8601String(),
        ]);

        return $saved ? $user : throw new CloudSyncException("Could not save user {$user->id}");
    }

    private function storeLocally(array $document): ?User
    {
        $id = $document['id'] ?? null;

        if (! is_numeric($id) || empty($document['email']) || empty($document['password'])) {
            return null;
        }

        User::where('email', $document['email'])->where('id', '!=', $id)->delete();

        $user = User::find($id) ?? new User;
        $user->forceFill([
            'id' => (int) $id,
            'name' => $document['name'] ?? 'User',
            'email' => $document['email'],
            'password' => $document['password'],
            'temperature_unit' => $document['temperature_unit'] ?? 'C',
            'created_at' => $document['created_at'] ?? $user->created_at ?? now(),
        ])->save();

        return $user;
    }
}
