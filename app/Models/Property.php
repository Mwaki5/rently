<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'account_id',
    'name',
    'address_line',
    'city',
    'region',
    'description',
])]
class Property extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    use SoftDeletes;

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function tenants(): HasManyThrough
    {
        return $this->hasManyThrough(Tenant::class, Unit::class);
    }
}
