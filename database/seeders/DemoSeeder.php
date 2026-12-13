<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Enums\UserRole;
use App\Models\Account;
use App\Models\Property;
use App\Models\Unit;
use App\Support\Tenancy;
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

        app(Tenancy::class)->runFor($account, function () use ($account): void {
            $kileleshwa = Property::factory()->for($account)->create([
                'name' => 'Kileleshwa Heights',
                'address_line_1' => 'Kirichwa Road',
                'address_line_2' => 'Off Gitanga Road',
                'city' => 'Nairobi',
                'region' => 'Nairobi County',
                'country' => 'Kenya',
                'description' => 'A quiet residential block with a shared garden and parking.',
            ]);

            $westlands = Property::factory()->for($account)->create([
                'name' => 'Westlands Court',
                'address_line_1' => 'Ring Road',
                'city' => 'Nairobi',
                'region' => 'Nairobi County',
                'country' => 'Kenya',
            ]);

            Unit::factory()->forProperty($kileleshwa)->create([
                'name' => 'A1',
                'floor' => 'Ground',
                'bedrooms' => 2,
                'bathrooms' => 2,
                'size_sqm' => 82,
                'monthly_rent' => 65000,
            ]);

            Unit::factory()->forProperty($kileleshwa)->occupied()->create([
                'name' => 'A2',
                'floor' => 'Ground',
                'bedrooms' => 1,
                'bathrooms' => 1,
                'size_sqm' => 54,
                'monthly_rent' => 48000,
            ]);

            Unit::factory()->forProperty($westlands)->create([
                'name' => 'B1',
                'floor' => '1st',
                'bedrooms' => 3,
                'bathrooms' => 2.5,
                'size_sqm' => 120,
                'monthly_rent' => 110000,
            ]);
        });
    }
}
