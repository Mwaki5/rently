<?php

namespace App\Models;

use App\Enums\TenantStatus;
use App\Models\Concerns\BelongsToAccount;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'account_id',
    'unit_id',
    'user_id',
    'name',
    'email',
    'phone',
    'id_number',
    'next_of_kin_name',
    'next_of_kin_phone',
    'status',
    'move_in_date',
    'move_out_date',
    'notes',
])]
class Tenant extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    use SoftDeletes;

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    public function activeLease(): HasOne
    {
        return $this->hasOne(Lease::class)->active();
    }

    public function latestLease(): HasOne
    {
        return $this->hasOne(Lease::class)->latestOfMany();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    /**
     * Limit the query to tenants who currently occupy a unit.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), TenantStatus::Active);
    }

    public function isActive(): bool
    {
        return $this->status === TenantStatus::Active;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'move_in_date' => 'date',
            'move_out_date' => 'date',
        ];
    }
}
