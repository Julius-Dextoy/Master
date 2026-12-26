<?php

namespace Database\Factories;

use App\Models\Loan;
use App\Models\PaymentSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentSchedule>
 */
class PaymentScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'loan_id' => Loan::factory(),
            'week_no' => 1,
            'due_date' => today()->addWeek(),
            'amount_due' => 1100,
            'amount_paid' => 0,
            'status' => 'Pending',
        ];
    }
}
