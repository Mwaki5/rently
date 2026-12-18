<?php

namespace App\Support;

use App\Enums\AuditAction;
use App\Enums\LeaseStatus;
use App\Enums\TenantStatus;
use App\Enums\UnitStatus;
use App\Models\Account;
use App\Models\Lease;
use App\Models\Tenant;
use App\Models\Unit;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TenantLifecycle
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Create a tenant and, when a unit is chosen, start their lease.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(Account $account, array $attributes): Tenant
    {
        return DB::transaction(function () use ($account, $attributes): Tenant {
            $unit = $this->resolveUnit($attributes['unit_id'] ?? null);

            if ($unit !== null) {
                $this->ensureUnitIsAvailable($unit);
            }

            $tenant = $account->tenants()->create([
                ...Arr::except($attributes, ['deposit_amount', 'lease_ends_on', 'monthly_rent']),
                'unit_id' => $unit?->id,
                'status' => TenantStatus::Active,
            ]);

            if ($unit !== null) {
                $unit->update(['status' => UnitStatus::Occupied]);

                $lease = $this->createLease($tenant, $unit, $attributes);

                $issuer = app(InvoiceIssuer::class);
                $issuer->issueDeposit($lease);
                $issuer->issueFirstMonthRent($lease);
            }

            $this->audit->log(
                AuditAction::TenantCreated,
                $account,
                "Added tenant {$tenant->name}",
                subject: $tenant,
                properties: ['unit' => $unit?->name],
            );

            return $tenant;
        });
    }

    /**
     * Update a tenant and keep the unit status and active lease in sync.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Tenant $tenant, array $attributes): Tenant
    {
        return DB::transaction(function () use ($tenant, $attributes): Tenant {
            $tenant = Tenant::query()->lockForUpdate()->findOrFail($tenant->id);
            $lease = $tenant->activeLease()->lockForUpdate()->first();

            $unit = $this->resolveUnit($attributes['unit_id'] ?? null);
            $previousUnitId = $tenant->unit_id;

            if ($lease !== null) {
                if ($unit === null) {
                    throw ValidationException::withMessages([
                        'unit_id' => 'End the tenancy instead of removing the unit.',
                    ]);
                }

                if ($unit->id !== $lease->unit_id) {
                    $this->ensureUnitIsAvailable($unit);
                    $this->releaseUnit($tenant);
                }
            } elseif ($unit !== null && ($unit->id !== $previousUnitId || ! $tenant->isActive())) {
                $this->ensureUnitIsAvailable($unit);
                $this->releaseUnit($tenant);
            }

            $tenant->fill([
                ...Arr::except($attributes, ['deposit_amount', 'lease_ends_on', 'monthly_rent']),
                'unit_id' => $unit?->id,
            ]);

            $tenant->save();

            if ($unit !== null) {
                $unit->update(['status' => UnitStatus::Occupied]);
            }

            if ($lease !== null) {
                $lease->update([
                    'unit_id' => $unit->id,
                    'monthly_rent' => $unit->unitType?->monthly_rent ?? $unit->monthly_rent,
                ]);
            } elseif ($unit !== null && ($unit->id !== $previousUnitId || ! $tenant->isActive())) {
                $tenant->update([
                    'status' => TenantStatus::Active,
                    'move_out_date' => null,
                ]);

                $newLease = $this->createLease($tenant, $unit, $attributes);

                $issuer = app(InvoiceIssuer::class);
                $issuer->issueDeposit($newLease);
                $issuer->issueFirstMonthRent($newLease);
            }

            $this->audit->log(
                AuditAction::TenantUpdated,
                (int) $tenant->account_id,
                "Updated tenant {$tenant->name}",
                subject: $tenant,
            );

            return $tenant;
        });
    }

    /**
     * End a tenancy, release the unit and settle the deposit.
     *
     * @param  array{damage_amount?: mixed, damage_notes?: ?string, refund_now?: bool, refunded_on?: mixed, refund_method?: mixed, refund_reference?: ?string}  $settlement
     */
    public function end(Tenant $tenant, ?CarbonInterface $moveOutDate = null, array $settlement = []): Tenant
    {
        return DB::transaction(function () use ($tenant, $moveOutDate, $settlement): Tenant {
            $tenant = Tenant::query()->lockForUpdate()->findOrFail($tenant->id);

            if (! $tenant->isActive()) {
                throw ValidationException::withMessages([
                    'tenant' => 'This tenancy has already ended.',
                ]);
            }

            $lease = $tenant->activeLease()->lockForUpdate()->first();
            $endedOn = $moveOutDate ?? now();

            $this->releaseUnit($tenant);

            $tenant->update([
                'status' => TenantStatus::Ended,
                'move_out_date' => $endedOn,
            ]);

            if ($lease !== null) {
                $this->closeLease($lease, $endedOn, $settlement);
            }

            $this->audit->log(
                AuditAction::TenancyEnded,
                (int) $tenant->account_id,
                "Ended tenancy for {$tenant->name}",
                subject: $tenant,
                properties: ['move_out_date' => $endedOn->toDateString()],
            );

            return $tenant;
        });
    }

    /**
     * Soft delete a tenant when no financial records exist.
     */
    public function delete(Tenant $tenant): void
    {
        DB::transaction(function () use ($tenant): void {
            $tenant = Tenant::query()->lockForUpdate()->findOrFail($tenant->id);

            if ($tenant->invoices()->exists()) {
                throw ValidationException::withMessages([
                    'tenant' => 'This tenant has invoices. End the tenancy instead of deleting the record.',
                ]);
            }

            if ($tenant->isActive()) {
                $this->releaseUnit($tenant);
            }

            $accountId = (int) $tenant->account_id;
            $name = $tenant->name;

            $tenant->leases()->delete();
            $tenant->delete();

            $this->audit->log(
                AuditAction::TenantDeleted,
                $accountId,
                "Deleted tenant {$name}",
                subject: $tenant,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createLease(Tenant $tenant, Unit $unit, array $attributes): Lease
    {
        return $tenant->leases()->create([
            'account_id' => $tenant->account_id,
            'unit_id' => $unit->id,
            'status' => LeaseStatus::Active,
            'starts_on' => $tenant->move_in_date,
            'ends_on' => $attributes['lease_ends_on'] ?? null,
            'monthly_rent' => $unit->unitType?->monthly_rent ?? $unit->monthly_rent,
            'deposit_amount' => $attributes['deposit_amount'] ?? 0,
        ]);
    }

    /**
     * @param  array<string, mixed>  $settlement
     */
    private function closeLease(Lease $lease, CarbonInterface $endedOn, array $settlement): void
    {
        $lease = Lease::query()->lockForUpdate()->findOrFail($lease->id);
        $lease->load('depositInvoice');

        $damages = round((float) ($settlement['damage_amount'] ?? 0), 2);

        $lease->update([
            'status' => LeaseStatus::Ended,
            'ended_on' => $endedOn,
            'damage_amount' => $damages,
            'damage_notes' => $settlement['damage_notes'] ?? null,
        ]);

        $held = $lease->depositHeld();

        if ($held <= 0) {
            $lease->update(['settled_at' => now()]);

            return;
        }

        if (! ($settlement['refund_now'] ?? false)) {
            return;
        }

        $lease->update([
            'deposit_refund_amount' => $lease->refundDue(),
            'deposit_refunded_on' => $settlement['refunded_on'] ?? $endedOn,
            'refund_method' => $settlement['refund_method'],
            'refund_reference' => $settlement['refund_reference'] ?? null,
            'settled_at' => now(),
        ]);
    }

    private function resolveUnit(mixed $unitId): ?Unit
    {
        if ($unitId === null || $unitId === '') {
            return null;
        }

        $unit = Unit::query()->lockForUpdate()->find($unitId);

        if ($unit === null) {
            throw ValidationException::withMessages([
                'unit_id' => 'That unit is not available in this account.',
            ]);
        }

        return $unit;
    }

    private function ensureUnitIsAvailable(Unit $unit): void
    {
        $hasActiveTenant = Tenant::query()
            ->active()
            ->where('unit_id', $unit->id)
            ->exists();

        $hasActiveLease = Lease::query()
            ->active()
            ->where('unit_id', $unit->id)
            ->exists();

        if ($unit->status !== UnitStatus::Vacant || $hasActiveTenant || $hasActiveLease) {
            throw ValidationException::withMessages([
                'unit_id' => 'That unit is not vacant.',
            ]);
        }
    }

    private function releaseUnit(Tenant $tenant): void
    {
        if ($tenant->unit_id === null) {
            return;
        }

        $unit = Unit::query()->lockForUpdate()->find($tenant->unit_id);

        if ($unit === null || $unit->status !== UnitStatus::Occupied) {
            return;
        }

        $hasAnotherActiveTenant = Tenant::query()
            ->active()
            ->where('unit_id', $unit->id)
            ->whereKeyNot($tenant->id)
            ->exists();

        if (! $hasAnotherActiveTenant) {
            $unit->update(['status' => UnitStatus::Vacant]);
        }
    }
}
