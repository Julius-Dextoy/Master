<?php

namespace App\Http\Controllers;

use App\Services\SampleData;
use Illuminate\View\View;

class SmsController extends Controller
{
    public function index(SampleData $sample): View
    {
        return view('sms.index', ['matches' => $sample->smsMatches()]);
    }

    public function reminders(SampleData $sample, string $tab = 'due-soon'): View
    {
        return view('sms.reminders', [
            'dueSoon' => $sample->dueSoon(),
            'overdue' => $sample->overdue(),
            'tab' => $tab,
        ]);
    }
}
