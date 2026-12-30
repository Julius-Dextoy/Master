<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveReminderScheduleRequest;
use App\Http\Requests\SaveSettingsRequest;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(BackupService $backups, string $tab = 'general'): View
    {
        return view('settings.edit', [
            'backups' => $tab === 'backup' ? $backups->all() : [],
            'logs' => $tab === 'logs' ? ActivityLog::with('user')->latest('date_time')->limit(50)->get() : [],
            'settings' => Setting::values(),
            'tab' => $tab,
        ]);
    }

    public function update(SaveSettingsRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            Setting::saveValues($request->settings());
            ActivityLog::record($request->user(), 'settings updated', "Updated the {$request->validated('section')} settings");
        });

        return back()->with('status', 'The settings were saved.');
    }

    /**
     * Loan statuses follow the new schedule right away instead of after the next daily check.
     */
    public function updateReminders(SaveReminderScheduleRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            Setting::saveValues($request->settings());
            ActivityLog::record($request->user(), 'settings updated', 'Updated the reminder schedule');
        });
        Artisan::call('loans:refresh-status');

        return back()->with('status', 'The reminder schedule was saved.');
    }
}
