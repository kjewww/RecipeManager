<?php

namespace App\Policies;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Model;

class UnitPolicy extends LookupPolicy
{
    protected function isInUse(Model $model): bool
    {
        // Any other model counts as "in use" so it can never be deleted through this policy.
        return ! $model instanceof Unit || $model->ingredients()->exists();
    }
}
