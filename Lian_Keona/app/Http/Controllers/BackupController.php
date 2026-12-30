<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    private const MAX_UPLOAD_KB = 512 * 1024;

    public function store(Request $request, BackupService $backups): RedirectResponse
    {
        $name = $backups->create();
        ActivityLog::record($request->user(), 'backup created', "Created {$name}");

        return back()->with('status', "The backup {$name} was created.");
    }

    public function show(Request $request, BackupService $backups, string $name): BinaryFileResponse
    {
        $path = $backups->path($name);
        ActivityLog::record($request->user(), 'backup downloaded', "Downloaded {$name}");

        return response()->download($path);
    }

    /**
     * Restores a stored backup, or the uploaded file when no name is given.
     */
    public function restore(Request $request, BackupService $backups, ?string $name = null): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
            'file' => [$name === null ? 'required' : 'exclude', 'file', 'extensions:sql', 'max:'.self::MAX_UPLOAD_KB],
        ]);
        $user = $request->user();
        $source = $name ?? $request->file('file')->getClientOriginalName();
        $safetyBackup = $backups->restore($name === null ? $request->file('file')->getRealPath() : $backups->path($name));

        /* Accounts may differ in the restored data, so everyone signs in again. */
        DB::table('sessions')->delete();
        DB::table('personal_access_tokens')->delete();
        ActivityLog::create([
            'user_id' => User::whereKey($user->id)->where('username', $user->username)->value('id'),
            'action' => 'backup restored',
            'description' => "{$user->username} restored {$source}. The data from before is in {$safetyBackup}",
            'date_time' => now(),
        ]);
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'The backup was restored. Please log in again.');
    }
}
