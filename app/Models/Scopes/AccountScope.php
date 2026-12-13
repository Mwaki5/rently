<?php

namespace App\Models\Scopes;

use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class AccountScope implements Scope
{
    /**
     * Constrain every query to the current account.
     *
     * Failing closed is intentional: a missing context is a programming error,
     * not permission to query every account.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $accountId = app(Tenancy::class)->requireId();

        $builder->where($model->qualifyColumn('account_id'), $accountId);
    }
}
