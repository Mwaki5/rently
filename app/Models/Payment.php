<?php

namespace App\Models;

use App\Enums\PaymentChannel;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Concerns\BelongsToAccount;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'account_id',
    'invoice_id',
    'serial',
    'number',
    'amount',
    'paid_on',
    'method',
    'channel',
    'status',
    'reference',
    'provider',
    'provider_reference',
    'payload',
    'failure_reason',
    'notes',
    'confirmed_at',
    'voided_at',
    'void_reason',
])]
class Payment extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /**
     * Whether the money is confirmed and counts towards an invoice balance.
     */
    public function isSettled(): bool
    {
        return $this->status === PaymentStatus::Settled && ! $this->isVoided();
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatus::Pending && ! $this->isVoided();
    }

    public function isFailed(): bool
    {
        return $this->status === PaymentStatus::Failed;
    }

    /**
     * Limit the query to confirmed payments that count towards balances.
     */
    public function scopeSettled(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), PaymentStatus::Settled)
            ->whereNull($query->qualifyColumn('voided_at'));
    }

    /**
     * Limit the query to payments awaiting provider confirmation.
     */
    public function scopePending(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), PaymentStatus::Pending)
            ->whereNull($query->qualifyColumn('voided_at'));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_on' => 'date',
            'method' => PaymentMethod::class,
            'channel' => PaymentChannel::class,
            'status' => PaymentStatus::class,
            'payload' => 'array',
            'confirmed_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }
}
