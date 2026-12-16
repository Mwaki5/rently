<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\LeaseStatus;
use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToAccount;
use Database\Factories\LeaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'account_id',
    'tenant_id',
    'unit_id',
    'status',
    'starts_on',
    'ends_on',
    'ended_on',
    'monthly_rent',
    'deposit_amount',
    'damage_amount',
    'damage_notes',
    'deposit_refund_amount',
    'deposit_refunded_on',
    'refund_method',
    'refund_reference',
    'settled_at',
    'notes',
])]
class Lease extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<LeaseFactory> */
    use HasFactory;

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, Invoice::class);
    }

    public function depositInvoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->ofMany(['id' => 'MAX'], function (Builder $query): void {
            $query
                ->where('type', InvoiceType::Deposit->value)
                ->where('status', '!=', InvoiceStatus::Void->value);
        });
    }

    /**
     * Lock the current deposit invoice without the aggregate query used by the relationship.
     */
    public function lockCurrentDepositInvoice(): ?Invoice
    {
        return $this->invoices()
            ->where('type', InvoiceType::Deposit->value)
            ->where('status', '!=', InvoiceStatus::Void->value)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();
    }

    public function rentInvoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->where('type', InvoiceType::Rent->value);
    }

    /**
     * Limit the query to leases that are currently running.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), LeaseStatus::Active);
    }

    public function isActive(): bool
    {
        return $this->status === LeaseStatus::Active;
    }

    /**
     * The amount of deposit actually collected for this lease.
     */
    public function depositHeld(): float
    {
        $invoice = $this->relationLoaded('depositInvoice')
            ? $this->depositInvoice
            : $this->depositInvoice()->first();

        if ($invoice === null || $invoice->isVoided()) {
            return 0.0;
        }

        return (float) $invoice->amount_paid;
    }

    /**
     * The refund the tenant is due after the recorded damages.
     */
    public function refundDue(): float
    {
        return max(0.0, round($this->depositHeld() - (float) $this->damage_amount, 2));
    }

    /**
     * Damages that exceed the deposit actually collected.
     */
    public function uncoveredDamages(): float
    {
        return max(0.0, round((float) $this->damage_amount - $this->depositHeld(), 2));
    }

    public function hasRefundBeenPaid(): bool
    {
        return $this->deposit_refunded_on !== null;
    }

    public function isSettled(): bool
    {
        return $this->settled_at !== null;
    }

    /**
     * The total still owed across this lease's open invoices.
     */
    public function outstandingBalance(): float
    {
        $invoices = $this->relationLoaded('invoices')
            ? $this->invoices
            : $this->invoices()->get();

        return round($invoices
            ->reject(fn (Invoice $invoice): bool => $invoice->isVoided())
            ->sum(fn (Invoice $invoice): float => $invoice->balance()), 2);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LeaseStatus::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'ended_on' => 'date',
            'monthly_rent' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'damage_amount' => 'decimal:2',
            'deposit_refund_amount' => 'decimal:2',
            'deposit_refunded_on' => 'date',
            'refund_method' => PaymentMethod::class,
            'settled_at' => 'datetime',
        ];
    }
}
