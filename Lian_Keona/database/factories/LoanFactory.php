<?php

namespace Database\Factories;

use App\Enums\LoanStatus;
use App\Models\Borrower;
use App\Models\Loan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'borrower_id' => Borrower::factory(),
            'amount' => 10000,
            'interest_rate' => 10,
            'term_weeks' => 10,
            'weekly_fee' => 1100,
            'start_date' => today(),
            'due_date' => today()->addWeek(),
            'balance' => 11000,
            'status' => LoanStatus::Active,
        ];
    }
}
