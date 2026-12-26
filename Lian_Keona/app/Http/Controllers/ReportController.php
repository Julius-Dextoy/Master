<?php

namespace App\Http\Controllers;

use App\Services\SampleData;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(SampleData $sample): View
    {
        return view('reports.index', [
            'types' => $sample->reportTypes(),
            'reports' => $sample->generatedReports(),
            'summary' => $sample->reportSummary(),
        ]);
    }
}
