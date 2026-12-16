<?php

namespace App\Repositories\CloudSynced;

use App\Exceptions\CloudSyncException;
use App\Models\RecentSearch;
use App\Models\User;
use App\Repositories\Contracts\RecentSearchRepository;
use App\Services\FirebaseService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CloudSyncedRecentSearchRepository implements RecentSearchRepository
{
    public function __construct(
        private readonly RecentSearchRepository $local,
        private readonly FirebaseService $firebase,
    ) {}

    public function allFor(User $user): Collection
    {
        $documents = $this->firebase->getCollection('recent_searches', 'user_id', $user->id);

        if ($documents !== null) {
            $this->replaceLocal($user, $documents);
        }

        return $this->local->allFor($user);
    }

    public function record(User $user, string $city, string $country): RecentSearch
    {
        return DB::transaction(function () use ($user, $city, $country) {
            $documents = $this->firebase->getCollection('recent_searches', 'user_id', $user->id) ?? [];
            $this->replaceLocal($user, $documents);
            $search = $this->local->record($user, $city, $country);

            $saved = $this->firebase->setDocument('recent_searches', (string) $search->id, [
                'id' => $search->id,
                'user_id' => $user->id,
                'city' => $city,
                'country' => $country,
                'searched_at' => $search->searched_at->toIso8601String(),
            ]);

            if (! $saved) {
                throw new CloudSyncException("Could not save recent search {$search->id}");
            }

            // Remove the documents that this search replaced or pushed out of the list.
            $kept = $this->local->allFor($user)->map(fn ($s) => $s->city.'|'.$s->country);
            $seen = [$city.'|'.$country => true];
            foreach ($this->newestFirst($documents) as $document) {
                $key = ($document['city'] ?? '').'|'.($document['country'] ?? '');
                if (isset($seen[$key]) || ! $kept->contains($key)) {
                    $this->firebase->deleteDocument('recent_searches', $document['_document']);
                }
                $seen[$key] = true;
            }

            return $search;
        });
    }

    public function clear(User $user): void
    {
        if (! $this->firebase->deleteWhere('recent_searches', 'user_id', $user->id)) {
            throw new CloudSyncException("Could not clear recent searches for user {$user->id}");
        }

        $this->local->clear($user);
    }

    private function replaceLocal(User $user, array $documents): void
    {
        DB::transaction(function () use ($user, $documents) {
            $this->local->clear($user);

            collect($this->newestFirst($documents))
                ->filter(fn ($d) => ! empty($d['city']) && ! empty($d['country']))
                ->unique(fn ($d) => $d['city'].'|'.$d['country'])
                ->take(self::LIMIT)
                ->each(fn ($d) => $user->recentSearches()->create([
                    'city' => $d['city'],
                    'country' => $d['country'],
                    'searched_at' => $d['searched_at'] ?? now(),
                ]));
        });
    }

    private function newestFirst(array $documents): array
    {
        usort($documents, fn ($a, $b) => strcmp($b['searched_at'] ?? '', $a['searched_at'] ?? ''));

        return $documents;
    }
}
