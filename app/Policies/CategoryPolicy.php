<?php

namespace App\Policies;

use App\Models\Category;
use Illuminate\Database\Eloquent\Model;

class CategoryPolicy extends LookupPolicy
{
    protected function isInUse(Model $model): bool
    {
        // Any other model counts as "in use" so it can never be deleted through this policy.
        return ! $model instanceof Category || $model->recipes()->exists();
    }
}
