<?php

namespace Database\Factories;

use App\Models\Borrower;
use App\Models\LoanRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoanRequest>
 */
class LoanRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'borrower_id' => Borrower::factory(),
            'user_id' => User::factory(),
            'amount' => 10000,
            'interest_rate' => 10,
            'term_weeks' => 10,
            'start_date' => today(),
            'status' => 'Pending',
        ];
    }
}
