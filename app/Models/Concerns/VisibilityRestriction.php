<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait VisibilityRestriction
{
    /**
     * Changes visibility of returned data based on user type.
     * Admins can see everything, regular users can only see models they created themselves
     */
    public function ScopeVisibilityRestriction(Builder $query, ?User $user): Builder
    {
        if ($user?->hasRole('admin')) {
            return $query;
        }

        return $query->where(
            $this->getTable().'.user_id',
            $user->id
        );
    }
}
