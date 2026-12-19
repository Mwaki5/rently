<?php

namespace App\Models;

use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Models\Concerns\BelongsToAccount;
use Database\Factories\MaintenanceRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'account_id',
    'unit_id',
    'tenant_id',
    'title',
    'description',
    'priority',
    'status',
    'attachment_path',
    'attachment_name',
    'resolved_at',
])]
class MaintenanceRequest extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<MaintenanceRequestFactory> */
    use HasFactory;

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [
            MaintenanceStatus::Open->value,
            MaintenanceStatus::InProgress->value,
        ]);
    }

    public function isResolved(): bool
    {
        return $this->status === MaintenanceStatus::Resolved;
    }

    public function hasAttachment(): bool
    {
        return filled($this->attachment_path);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => MaintenancePriority::class,
            'status' => MaintenanceStatus::class,
            'resolved_at' => 'datetime',
        ];
    }
}
