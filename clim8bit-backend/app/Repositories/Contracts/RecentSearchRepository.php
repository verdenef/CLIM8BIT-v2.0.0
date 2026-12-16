<?php

namespace App\Repositories\Contracts;

use App\Models\RecentSearch;
use App\Models\User;
use Illuminate\Support\Collection;

interface RecentSearchRepository
{
    public const LIMIT = 10;

    /** @return Collection<int, RecentSearch> newest first, at most LIMIT */
    public function allFor(User $user): Collection;

    /** Records a search, replacing an earlier one for the same city. */
    public function record(User $user, string $city, string $country): RecentSearch;

    public function clear(User $user): void;
}
