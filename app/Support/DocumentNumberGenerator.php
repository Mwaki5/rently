<?php

namespace App\Support;

use App\Models\Account;
use Illuminate\Support\Facades\DB;

class DocumentNumberGenerator
{
    /**
     * @return array{0: int, 1: string}
     */
    public function nextInvoiceNumber(int $accountId, int $year): array
    {
        return $this->next($accountId, 'INV', $year);
    }

    /**
     * @return array{0: int, 1: string}
     */
    public function nextReceiptNumber(int $accountId, int $year): array
    {
        return $this->next($accountId, 'RCT', $year);
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function next(int $accountId, string $name, int $year): array
    {
        return DB::transaction(function () use ($accountId, $name, $year): array {
            Account::query()->lockForUpdate()->findOrFail($accountId);

            $sequence = DB::table('document_number_sequences')
                ->where('account_id', $accountId)
                ->where('name', $name)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                $serial = 1;
                $now = now();

                DB::table('document_number_sequences')->insert([
                    'account_id' => $accountId,
                    'name' => $name,
                    'count' => $serial,
                    'year' => $year,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $serial = $sequence->count + 1;

                DB::table('document_number_sequences')
                    ->where('id', $sequence->id)
                    ->update([
                        'count' => $serial,
                        'updated_at' => now(),
                    ]);
            }

            return [$serial, sprintf('%s-%04d/%02d', $name, $serial, $year % 100)];
        });
    }
}
