<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Account;
use App\Models\Property;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;
use App\Support\InvoiceIssuer;
use App\Support\InvoiceLedger;
use App\Support\Tenancy;
use App\Support\TenantLifecycle;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Seed a demonstration account with one owner, properties and units.
     *
     * The demo account is useful for manual testing only. Never run this
     * seeder against a production database.
     */
    public function run(): void
    {
        $account = Account::query()->firstOrCreate(
            ['name' => 'Rently Demo'],
            [
                'type' => AccountType::Organisation,
                'currency' => 'KES',
                'status' => AccountStatus::Active,
                'approved_at' => now(),
            ],
        );

        $owner = $account->users()->firstOrCreate(
            ['email' => 'owner@rently.test'],
            [
                'name' => 'Demo Owner',
                'phone' => '+254712345678',
                'role' => UserRole::Owner,
                'password' => 'password123',
            ],
        );

        $owner->forceFill(['email_verified_at' => now()])->save();

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@rently.test'],
            [
                'account_id' => null,
                'name' => 'Platform Admin',
                'phone' => '+254700000001',
                'role' => UserRole::SuperAdmin,
                'password' => 'password123',
            ],
        );

        $admin->forceFill(['email_verified_at' => now()])->save();

        app(Tenancy::class)->runFor($account, function () use ($account): void {
            $kileleshwa = Property::factory()->for($account)->create([
                'name' => 'Kileleshwa Heights',
                'address_line' => 'Kirichwa Road, off Gitanga Road',
                'city' => 'Nairobi',
                'region' => 'Nairobi County',
                'description' => 'A quiet residential block with a shared garden and parking.',
            ]);

            $westlands = Property::factory()->for($account)->create([
                'name' => 'Westlands Court',
                'address_line' => 'Ring Road',
                'city' => 'Nairobi',
                'region' => 'Nairobi County',
            ]);

            $twoBedroom = UnitType::factory()->forAccount($account)->create([
                'name' => 'Two Bedroom',
                'monthly_rent' => 65000,
                'deposit_amount' => 65000,
            ]);

            $oneBedroom = UnitType::factory()->forAccount($account)->create([
                'name' => 'One Bedroom',
                'monthly_rent' => 48000,
                'deposit_amount' => 48000,
            ]);

            $threeBedroom = UnitType::factory()->forAccount($account)->create([
                'name' => 'Three Bedroom',
                'monthly_rent' => 110000,
                'deposit_amount' => 110000,
            ]);

            Unit::factory()->ofType($twoBedroom)->forProperty($kileleshwa)->create([
                'name' => 'A1',
            ]);

            $a2 = Unit::factory()->ofType($oneBedroom)->forProperty($kileleshwa)->create([
                'name' => 'A2',
            ]);

            $b1 = Unit::factory()->ofType($threeBedroom)->forProperty($westlands)->create([
                'name' => 'B1',
            ]);

            app(TenantLifecycle::class)->create($account, [
                'name' => 'Grace Mwangi',
                'phone' => '+254798765432',
                'email' => 'grace@example.test',
                'id_number' => '28374651',
                'next_of_kin_name' => 'Mary Mwangi',
                'next_of_kin_phone' => '+254733555666',
                'unit_id' => $a2->id,
                'move_in_date' => now()->subMonths(8)->toDateString(),
                'monthly_rent' => 48000,
                'deposit_amount' => 48000,
                'lease_ends_on' => now()->addMonths(4)->toDateString(),
                'notes' => 'Pays by M-Pesa on the fifth of each month.',
            ]);

            $grace = $account->tenants()->where('phone', '+254798765432')->firstOrFail();
            $graceLease = $grace->activeLease()->firstOrFail();

            $ledger = app(InvoiceLedger::class);
            $issuer = app(InvoiceIssuer::class);

            $ledger->recordPayment($graceLease->depositInvoice()->firstOrFail(), [
                'amount' => $graceLease->deposit_amount,
                'paid_on' => $graceLease->starts_on,
                'method' => PaymentMethod::Mpesa,
                'reference' => 'MPESA-DEPOSIT-GRACE',
            ]);

            $monthsInvoiced = $graceLease->starts_on->diffInMonths(now());
            $rentInvoice = $graceLease->rentInvoices()->orderBy('period_start')->firstOrFail();

            for ($month = 0; $month <= $monthsInvoiced; $month++) {
                if ($month > 0) {
                    $rentInvoice = $issuer->issueNextRent($graceLease);
                }

                $ledger->recordPayment($rentInvoice, [
                    'amount' => $rentInvoice->total_amount,
                    'paid_on' => $rentInvoice->period_start,
                    'method' => PaymentMethod::Mpesa,
                    'reference' => 'MPESA-RENT-'.strtoupper($rentInvoice->period_start->format('My')),
                ]);
            }

            app(TenantLifecycle::class)->create($account, [
                'name' => 'Peter Otieno',
                'phone' => '+254711223344',
                'email' => 'peter@example.test',
                'unit_id' => $b1->id,
                'move_in_date' => now()->subYears(2)->toDateString(),
                'monthly_rent' => 110000,
                'deposit_amount' => 110000,
                'notes' => 'Moved out after a job transfer to Mombasa.',
            ]);

            $peter = $account->tenants()->where('phone', '+254711223344')->firstOrFail();
            $peterLease = $peter->activeLease()->firstOrFail();

            $ledger->recordPayment($peterLease->depositInvoice()->firstOrFail(), [
                'amount' => $peterLease->deposit_amount,
                'paid_on' => $peterLease->starts_on,
                'method' => PaymentMethod::BankTransfer,
                'reference' => 'KCB-DEPOSIT-PETER',
            ]);

            $peterRent = $peterLease->rentInvoices()->orderBy('period_start')->firstOrFail();

            $ledger->recordPayment($peterRent, [
                'amount' => $peterRent->total_amount,
                'paid_on' => $peterRent->period_start,
                'method' => PaymentMethod::BankTransfer,
                'reference' => 'KCB-RENT-PETER',
            ]);

            app(TenantLifecycle::class)->end($peter, now()->subMonths(3), [
                'damage_amount' => 30000,
                'damage_notes' => 'Broken window pane and repainting of the living room wall.',
                'refund_now' => true,
                'refunded_on' => now()->subMonths(3)->addDay(),
                'refund_method' => PaymentMethod::BankTransfer,
                'refund_reference' => 'KCB-REFUND-PETER',
            ]);
        });
    }
}
