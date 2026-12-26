<?php

namespace Database\Factories;

use App\Models\Loan;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'loan_id' => Loan::factory(),
            'amount' => 1100,
            'date' => today(),
            'payment_method' => 'counter',
            'reference_no' => fake()->unique()->numerify('REF-########'),
            'status' => 'posted',
        ];
    }
}
