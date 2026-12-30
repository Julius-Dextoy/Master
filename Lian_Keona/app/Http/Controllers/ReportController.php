<?php

namespace App\Http\Controllers;

use App\Enums\ReportType;
use App\Http\Requests\DashboardRequest;
use App\Http\Requests\GenerateReportRequest;
use App\Models\ActivityLog;
use App\Models\Collector;
use App\Models\Report;
use App\Models\Setting;
use App\Services\DashboardSummary;
use App\Services\ReportService;
use App\Services\ReportSheet;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    private const RECENT_REPORTS = 10;

    public function index(): View
    {
        return view('reports.index', $this->pageData());
    }

    public function generate(GenerateReportRequest $request): RedirectResponse
    {
        $report = new Report($request->choices());
        $report->user()->associate($request->user())->save();
        ActivityLog::record($request->user(), 'report generated', "{$report->type->label()}, {$report->period()}");

        return redirect()->route('reports.preview', $report);
    }

    public function preview(Report $report, ReportService $reports): View
    {
        return view('reports.index', [...$this->pageData(), 'report' => $report, 'result' => $reports->build($report)]);
    }

    public function export(Request $request, Report $report, ReportService $reports): Response
    {
        $format = $request->validate(['format' => ['nullable', 'in:'.implode(',', Report::FORMATS)]])['format'] ?? $report->format;
        $result = $reports->build($report);
        $fileName = Str::slug($report->type->label()).'-'.$report->id;
        ActivityLog::record($request->user(), 'report exported', "{$report->type->label()}, {$report->period()}, {$format}");

        if ($format === 'Excel') {
            return Excel::download(new ReportSheet($report, $result), "{$fileName}.xlsx");
        }

        return $this->pdf($report->type->label(), $report->period(), $report->filterText(), $request, $result)->download("{$fileName}.pdf");
    }

    public function exportDashboard(DashboardRequest $request, DashboardSummary $summary): Response
    {
        [$from, $to] = $request->period();
        $period = $from->format('m/d/Y').' – '.$to->format('m/d/Y');
        $weeks = $summary->weekly($from, $to);
        ActivityLog::record($request->user(), 'report exported', "Lending Report, {$period}, PDF");

        return $this->pdf('Lending Report', $period, '', $request, [
            'summary' => $summary->report($weeks),
            'columns' => ['Week', 'Expected', 'Collected'],
            'rows' => array_map(array_values(...), $weeks),
        ])->download('lending-report.pdf');
    }

    /**
     * @param  array{summary: array<string, int|float|string>, columns: list<string>, rows: list<list<int|float|string>>}  $result
     */
    private function pdf(string $name, string $period, string $filters, Request $request, array $result): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView('reports.pdf', [
            ...$result,
            'systemName' => Setting::read('system_name'), 'name' => $name, 'period' => $period, 'filters' => $filters,
            'generatedBy' => $request->user()->username,
        ])->setPaper('a4', count($result['columns']) > 5 ? 'landscape' : 'portrait');
    }

    /**
     * @return array<string, mixed>
     */
    private function pageData(): array
    {
        return [
            'types' => ReportType::cases(),
            'reports' => Report::with('user')->latest('id')->limit(self::RECENT_REPORTS)->get(),
            'collectorOptions' => Collector::listed()->options(),
        ];
    }
}
