<?php

namespace App\Policies;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Model;

class TagPolicy extends LookupPolicy
{
    protected function isInUse(Model $model): bool
    {
        // Any other model counts as "in use" so it can never be deleted through this policy.
        return ! $model instanceof Tag || $model->recipes()->exists();
    }
}
