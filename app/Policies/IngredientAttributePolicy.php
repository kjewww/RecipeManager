<?php

namespace App\Policies;

use App\Models\IngredientAttribute;
use Illuminate\Database\Eloquent\Model;

class IngredientAttributePolicy extends LookupPolicy
{
    protected function isInUse(Model $model): bool
    {
        // Any other model counts as "in use" so it can never be deleted through this policy.
        return ! $model instanceof IngredientAttribute || $model->ingredients()->exists();
    }
}
