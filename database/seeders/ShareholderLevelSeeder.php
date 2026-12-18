<?php

namespace Database\Seeders;

use App\Models\ShareholderLevel;
use Illuminate\Database\Seeder;

class ShareholderLevelSeeder extends Seeder
{
    public function run(): void
    {
        $levels = [
            ['small', 'Small Shareholder', 5_000_000],
            ['middle', 'Middle Shareholder', 20_000_000],
            ['big', 'Big Shareholder', 50_000_000],
        ];

        foreach ($levels as [$code, $name, $amountKobo]) {
            ShareholderLevel::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'amount_kobo' => $amountKobo,
                    'currency' => 'NGN',
                    'is_enabled' => false,
                ],
            );
        }
    }
}
