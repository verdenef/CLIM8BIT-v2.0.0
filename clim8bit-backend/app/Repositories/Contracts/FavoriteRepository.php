<?php

namespace App\Repositories\Contracts;

use App\Models\Favorite;
use App\Models\User;
use Illuminate\Support\Collection;

interface FavoriteRepository
{
    /** @return Collection<int, Favorite> newest first */
    public function allFor(User $user): Collection;

    /** @param array{city: string, country: string, nickname?: ?string} $attributes */
    public function add(User $user, array $attributes): Favorite;

    public function rename(Favorite $favorite, ?string $nickname): Favorite;

    public function remove(Favorite $favorite): void;
}
