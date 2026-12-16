<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Database\Factories\UnitTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'account_id',
    'name',
    'monthly_rent',
    'deposit_amount',
    'description',
])]
class UnitType extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<UnitTypeFactory> */
    use HasFactory;

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monthly_rent' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
        ];
    }
}
