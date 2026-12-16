<?php

namespace App\Repositories\CloudSynced;

use App\Exceptions\CloudSyncException;
use App\Models\Favorite;
use App\Models\User;
use App\Repositories\Contracts\FavoriteRepository;
use App\Services\FirebaseService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CloudSyncedFavoriteRepository implements FavoriteRepository
{
    public function __construct(
        private readonly FavoriteRepository $local,
        private readonly FirebaseService $firebase,
    ) {}

    public function allFor(User $user): Collection
    {
        $documents = $this->firebase->getCollection('favorites', 'user_id', $user->id);

        // null means Firestore could not be reached; an empty list is a real answer.
        if ($documents !== null) {
            $this->replaceLocal($user, $documents);
        }

        return $this->local->allFor($user);
    }

    public function add(User $user, array $attributes): Favorite
    {
        return DB::transaction(fn () => $this->push($this->local->add($user, $attributes)));
    }

    public function rename(Favorite $favorite, ?string $nickname): Favorite
    {
        return DB::transaction(fn () => $this->push($this->local->rename($favorite, $nickname)));
    }

    public function remove(Favorite $favorite): void
    {
        DB::transaction(function () use ($favorite) {
            $this->local->remove($favorite);

            if (! $this->firebase->deleteDocument('favorites', (string) $favorite->id)) {
                throw new CloudSyncException("Could not delete favorite {$favorite->id}");
            }
        });
    }

    private function push(Favorite $favorite): Favorite
    {
        $saved = $this->firebase->setDocument('favorites', (string) $favorite->id, [
            'id' => $favorite->id,
            'user_id' => $favorite->user_id,
            'city' => $favorite->city,
            'country' => $favorite->country,
            'nickname' => $favorite->nickname,
            'created_at' => $favorite->created_at?->toIso8601String(),
            'updated_at' => $favorite->updated_at?->toIso8601String(),
        ]);

        return $saved ? $favorite : throw new CloudSyncException("Could not save favorite {$favorite->id}");
    }

    private function replaceLocal(User $user, array $documents): void
    {
        $rows = collect($documents)
            ->filter(fn ($d) => is_numeric($d['id'] ?? null) && ! empty($d['city']) && ! empty($d['country']))
            ->unique(fn ($d) => $d['city'].'|'.$d['country']);

        DB::transaction(function () use ($user, $rows) {
            Favorite::where('user_id', $user->id)->orWhereIn('id', $rows->pluck('id'))->delete();

            foreach ($rows as $row) {
                (new Favorite)->forceFill([
                    'id' => (int) $row['id'],
                    'user_id' => $user->id,
                    'city' => $row['city'],
                    'country' => $row['country'],
                    'nickname' => $row['nickname'] ?? null,
                    'created_at' => $row['created_at'] ?? $row['updated_at'] ?? now(),
                ])->save();
            }
        });
    }
}
