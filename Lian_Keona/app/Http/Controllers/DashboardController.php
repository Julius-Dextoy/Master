<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardRequest;
use App\Services\DashboardSummary;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardRequest $request, DashboardSummary $summary): View
    {
        [$from, $to] = $request->period();

        $weeks = $summary->weekly($from, $to);

        return view('dashboard', [
            'summary' => $summary->get(),
            'report' => $summary->report($weeks),
            'weeks' => $weeks,
            'from' => $from,
            'to' => $to,
        ]);
    }
}
