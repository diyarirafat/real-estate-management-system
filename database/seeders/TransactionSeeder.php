<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Transaction;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::where('name', 'Branch 1')->firstOrFail();

        $transactions = [
            [
                'type' => 'income',
                'amount' => 1500,
                'description' => 'Property sale commission',
                'transaction_date' => '2026-12-10',
            ],
            [
                'type' => 'income',
                'amount' => 400,
                'description' => 'Rental commission',
                'transaction_date' => '2026-12-12',
            ],
            [
                'type' => 'expense',
                'amount' => 500,
                'description' => 'Office rent',
                'transaction_date' => '2026-12-14',
            ],
            [
                'type' => 'expense',
                'amount' => 100,
                'description' => 'Electricity bill',
                'transaction_date' => '2026-12-15',
            ],
        ];

        foreach ($transactions as $transaction) {
            Transaction::firstOrCreate(
                [
                    'branch_id' => $branch->id,
                    'description' => $transaction['description'],
                    'transaction_date' => $transaction['transaction_date'],
                ],
                $transaction
            );
        }
    }
}
