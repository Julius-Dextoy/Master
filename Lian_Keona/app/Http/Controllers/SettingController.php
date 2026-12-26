<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(string $tab = 'general'): View
    {
        return view('settings.edit', [
            'logs' => $tab === 'logs' ? ActivityLog::with('user')->latest('date_time')->limit(50)->get() : [],
            'tab' => $tab,
        ]);
    }
}
