<?php

namespace App\Repositories\Contracts;

use App\Models\User;

interface UserRepository
{
    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    /** @param array{name: string, email: string, password: string} $attributes */
    public function create(array $attributes): User;

    public function update(User $user, array $attributes): User;

    /** Deletes the user together with their favorites and recent searches. */
    public function delete(User $user): void;
}
