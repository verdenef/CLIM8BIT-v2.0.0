<?php

namespace App\Repositories\Eloquent;

use App\Models\Favorite;
use App\Models\User;
use App\Repositories\Contracts\FavoriteRepository;
use Illuminate\Support\Collection;

class EloquentFavoriteRepository implements FavoriteRepository
{
    public function allFor(User $user): Collection
    {
        return $user->favorites()->orderByDesc('created_at')->get();
    }

    public function add(User $user, array $attributes): Favorite
    {
        return $user->favorites()->create($attributes);
    }

    public function rename(Favorite $favorite, ?string $nickname): Favorite
    {
        $favorite->update(['nickname' => $nickname]);

        return $favorite;
    }

    public function remove(Favorite $favorite): void
    {
        $favorite->delete();
    }
}
