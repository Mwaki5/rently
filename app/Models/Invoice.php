<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Concerns\BelongsToAccount;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'account_id',
    'lease_id',
    'tenant_id',
    'serial',
    'number',
    'type',
    'status',
    'issued_on',
    'due_on',
    'period_start',
    'period_end',
    'total_amount',
    'amount_paid',
    'voided_at',
    'void_reason',
    'notes',
])]
class Invoice extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Limit the query to invoices that still carry a balance.
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [InvoiceStatus::Issued->value, InvoiceStatus::Partial->value]);
    }

    public function isVoided(): bool
    {
        return $this->status === InvoiceStatus::Void;
    }

    public function isPaid(): bool
    {
        return $this->status === InvoiceStatus::Paid;
    }

    public function balance(): float
    {
        if ($this->isVoided()) {
            return 0.0;
        }

        return max(0.0, round((float) $this->total_amount - (float) $this->amount_paid, 2));
    }

    public function isOverdue(): bool
    {
        return $this->status->isOpen()
            && $this->due_on->isBefore(today())
            && $this->balance() > 0;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => InvoiceType::class,
            'status' => InvoiceStatus::class,
            'issued_on' => 'date',
            'due_on' => 'date',
            'period_start' => 'date',
            'period_end' => 'date',
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'voided_at' => 'datetime',
        ];
    }
}
