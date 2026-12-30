<?php

namespace App\Services;

use App\Models\Report;
use App\Models\Setting;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

/**
 * The Excel file of a report. Text is always written as text, so a name can never run as a formula.
 */
class ReportSheet extends StringValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithStrictNullComparison, WithTitle
{
    /**
     * @param  array{summary: array<string, int|float|string>, columns: list<string>, rows: list<list<int|float|string>>}  $result
     */
    public function __construct(private Report $report, private array $result)
    {
        $this->setNumericConversion(false);
    }

    /**
     * @return array<int, array<int, int|float|string>>
     */
    public function array(): array
    {
        return [
            [Setting::read('system_name')],
            [$this->report->type->label()],
            ['Period: '.$this->report->period()],
            [$this->report->filterText()],
            [],
            ...array_map(null, array_keys($this->result['summary']), array_values($this->result['summary'])),
            [],
            $this->result['columns'],
            ...$this->result['rows'],
        ];
    }

    public function title(): string
    {
        return $this->report->type->label();
    }
}
