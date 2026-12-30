<?php

namespace App\Models;

use App\Enums\ReportType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['type', 'date_from', 'date_to', 'loan_status', 'channel', 'collector_id', 'format'])]
class Report extends Model
{
    public const FORMATS = ['PDF', 'Excel'];

    public const LOAN_STATUSES = ['Active', 'Overdue', 'Fully Paid'];

    public const CHANNELS = ['Counter', 'Collector', 'Online'];

    protected $table = 'tbl_reports';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(Collector::class);
    }

    /**
     * The last day that overdue payments are counted for.
     */
    public function asOf(): CarbonInterface
    {
        return $this->date_to->isFuture() ? today() : $this->date_to;
    }

    public function period(): string
    {
        return match ($this->type) {
            ReportType::BorrowerStatus => 'As of '.today()->format('m/d/Y'),
            ReportType::OverdueAging => 'As of '.$this->asOf()->format('m/d/Y'),
            default => $this->date_from->format('m/d/Y').' – '.$this->date_to->format('m/d/Y'),
        };
    }

    public function filterText(): string
    {
        return implode(' | ', array_filter([
            $this->loan_status ? "Loan Status: {$this->loan_status}" : null,
            $this->channel ? "Channel: {$this->channel}" : null,
            $this->collector ? "Collector: {$this->collector->fullName()}" : null,
        ]));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => ReportType::class, 'date_from' => 'date', 'date_to' => 'date'];
    }
}
