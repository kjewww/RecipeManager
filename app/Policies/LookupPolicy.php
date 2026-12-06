<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared rules for the small lookup tables (categories, foods, units, ingredient attributes, tags):
 * everyone may read them, only admins may change them, and nothing still in use may be deleted.
 */
abstract class LookupPolicy
{
    /**
     * Whether the record is still referenced and therefore must not be deleted.
     */
    abstract protected function isInUse(Model $model): bool;

    public function before(User $user, string $ability): ?bool
    {
        if (in_array($ability, ['delete', 'forceDelete'])) {
            return null;
        }

        if ($user->admin) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Model $model): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->admin && ! $this->isInUse($model);
    }

    public function restore(User $user, Model $model): bool
    {
        return false;
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return $user->admin && ! $this->isInUse($model);
    }
}
