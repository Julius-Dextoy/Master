<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Collector;
use App\Models\Remittance;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RemittanceService
{
    /**
     * Collected payments that the collector has not handed over yet.
     */
    public function unremitted(Collector $collector): float
    {
        return round((float) $collector->transactions()->posted()->sum('amount')
            - (float) $collector->remittances()->where('status', '!=', 'Rejected')->sum('amount'), 2);
    }

    /**
     * Sending the same form twice returns the first remittance.
     *
     * @param  array{amount: int|float|string, submission_key: string, remarks?: string|null}  $data
     */
    public function submit(Collector $collector, array $data, User $user): Remittance
    {
        return DB::transaction(function () use ($collector, $data, $user): Remittance {
            $collector = Collector::lockForUpdate()->findOrFail($collector->id);
            $submitted = $collector->remittances()->where('submission_key', $data['submission_key'])->first();

            if ($submitted !== null) {
                return $submitted;
            }

            $unremitted = $this->unremitted($collector);

            if (round((float) $data['amount'], 2) > $unremitted) {
                throw ValidationException::withMessages(['amount' => 'The amount is higher than your unremitted collections of ₱'.number_format(max($unremitted, 0), 2).'.']);
            }

            $remittance = $collector->remittances()->make([...$data, 'remittance_date' => today()]);
            $remittance->forceFill(['status' => 'Pending'])->save();
            ActivityLog::record($user, 'remittance submitted', "Remittance {$remittance->id}: ₱{$remittance->amount} from {$collector->fullName()}");

            return $remittance;
        });
    }

    public function review(Remittance $remittance, string $status, ?string $remarks, User $user): void
    {
        DB::transaction(function () use ($remittance, $status, $remarks, $user): void {
            Collector::lockForUpdate()->findOrFail($remittance->collector_id);
            $remittance = Remittance::lockForUpdate()->with('collector')->findOrFail($remittance->id);

            if ($remittance->status !== 'Pending') {
                throw ValidationException::withMessages(['remittance' => 'This remittance has already been reviewed.']);
            }

            $remittance->forceFill([
                'status' => $status,
                'remarks' => $remarks ?? $remittance->remarks,
                'verified_by' => $user->id,
                'verified_at' => now(),
            ])->save();
            ActivityLog::record($user, 'remittance '.strtolower($status), "Remittance {$remittance->id}: ₱{$remittance->amount} from {$remittance->collector->fullName()}");
        });
    }
}
