<?php

namespace App\Auth;

use App\Repositories\Contracts\UserRepository;
use Illuminate\Auth\EloquentUserProvider;

/** Resolves the signed-in user through the repository, so a session also works on a fresh server instance. */
class RepositoryUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier)
    {
        return app(UserRepository::class)->findById((int) $identifier);
    }
}
