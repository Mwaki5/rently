<?php

namespace App\Models;

use App\Enums\InvoiceType;
use App\Models\Concerns\BelongsToAccount;
use Database\Factories\InvoiceLineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'account_id',
    'invoice_id',
    'type',
    'description',
    'amount',
])]
class InvoiceLine extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<InvoiceLineFactory> */
    use HasFactory;

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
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
            'amount' => 'decimal:2',
        ];
    }
}
