<?php

namespace App\Policies;

use App\Models\Food;
use Illuminate\Database\Eloquent\Model;

class FoodPolicy extends LookupPolicy
{
    protected function isInUse(Model $model): bool
    {
        // Any other model counts as "in use" so it can never be deleted through this policy.
        return ! $model instanceof Food || $model->ingredients()->exists();
    }
}
