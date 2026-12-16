<?php

namespace App\Repositories\Eloquent;

use App\Models\RecentSearch;
use App\Models\User;
use App\Repositories\Contracts\RecentSearchRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentRecentSearchRepository implements RecentSearchRepository
{
    public function allFor(User $user): Collection
    {
        return $user->recentSearches()->orderByDesc('searched_at')->limit(self::LIMIT)->get();
    }

    public function record(User $user, string $city, string $country): RecentSearch
    {
        return DB::transaction(function () use ($user, $city, $country) {
            $user->recentSearches()->where('city', $city)->where('country', $country)->delete();
            $search = $user->recentSearches()->create([
                'city' => $city,
                'country' => $country,
                'searched_at' => now(),
            ]);
            $user->recentSearches()->whereNotIn('id', $this->allFor($user)->modelKeys())->delete();

            return $search;
        });
    }

    public function clear(User $user): void
    {
        $user->recentSearches()->delete();
    }
}
