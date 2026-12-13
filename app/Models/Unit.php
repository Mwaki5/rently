<?php

namespace App\Models;

use App\Enums\UnitStatus;
use App\Models\Concerns\BelongsToAccount;
use Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'account_id',
    'property_id',
    'name',
    'floor',
    'bedrooms',
    'bathrooms',
    'size_sqm',
    'monthly_rent',
    'status',
    'description',
])]
class Unit extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<UnitFactory> */
    use HasFactory;

    use SoftDeletes;

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bedrooms' => 'integer',
            'bathrooms' => 'decimal:1',
            'size_sqm' => 'decimal:2',
            'monthly_rent' => 'decimal:2',
            'status' => UnitStatus::class,
        ];
    }
}
